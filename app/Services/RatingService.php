<?php

namespace App\Services;

use App\Exceptions\RatingException;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;
use App\Models\Zasha;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * RatingService — semua operasi rating dua arah.
 *
 * Caller (Controller / Filament) hanya boleh memanggil method di sini,
 * tidak boleh insert ke tabel `ratings` langsung (Service Pattern STRICT).
 *
 * Side effect: setelah createRating dengan to_type=zasha, kolom `rating_avg`
 * di tabel zashas dihitung ulang dari nilai rata-rata seluruh rating.
 */
class RatingService
{
    /* =========================================================================
     | 1. CREATE RATING
     | =======================================================================*/

    /**
     * Buat rating dari salah satu pihak ke pihak lain untuk order tertentu.
     *
     * @throws RatingException
     */
    public function createRating(
        Order $order,
        string $fromType,
        int $fromId,
        string $toType,
        int $toId,
        int $bintang,
        ?string $komentar = null,
    ): Rating {
        // (a) Status order harus selesai
        if (! $order->isSelesai()) {
            throw RatingException::orderBelumSelesai($order->status);
        }

        // (b) Arah rating valid: harus pelanggan ↔ zasha (tidak sama)
        $valid = [Rating::FROM_PELANGGAN, Rating::FROM_ZASHA];
        if (! in_array($fromType, $valid, true) || ! in_array($toType, $valid, true)) {
            throw RatingException::arahInvalid($fromType, $toType);
        }
        if ($fromType === $toType) {
            throw RatingException::arahInvalid($fromType, $toType);
        }

        // (c) Pengirim & penerima harus peserta order ini
        $this->assertPesertaOrder($order, $fromType, $fromId, 'Pengirim');
        $this->assertPesertaOrder($order, $toType, $toId, 'Penerima');

        // (d) Bintang dalam range
        if ($bintang < Rating::BINTANG_MIN || $bintang > Rating::BINTANG_MAX) {
            throw RatingException::bintangInvalid($bintang);
        }

        // (e) Belum pernah rating sebelumnya (unique composite di DB)
        $exists = Rating::where('order_id', $order->id)
            ->where('from_type', $fromType)
            ->exists();
        if ($exists) {
            throw RatingException::sudahPernahRating();
        }

        // (f) Insert + recalculate rating_avg dalam satu transaksi
        $rating = DB::transaction(function () use ($order, $fromType, $fromId, $toType, $toId, $bintang, $komentar) {
            $rating = Rating::create([
                'order_id'  => $order->id,
                'from_type' => $fromType,
                'from_id'   => $fromId,
                'to_type'   => $toType,
                'to_id'     => $toId,
                'bintang'   => $bintang,
                'komentar'  => $komentar,
            ]);

            if ($toType === Rating::TO_ZASHA) {
                $this->recalcZashaRatingAvg($toId);
            }

            return $rating;
        });

        // Dispatch notif ke mitra kalau pelanggan yg kasih rating ke zasha.
        // Di luar transaksi (broadcastNow sync — kalau gagal, rating tetap valid).
        if ($toType === Rating::TO_ZASHA) {
            $this->dispatchRatingNotifToZasha($order, $bintang, $toId);
        }

        return $rating;
    }

    /**
     * Fire NotifikasiBaruZasha saat zasha dapat rating baru. Silent-fail
     * pada error broadcast (sync ShouldBroadcastNow) supaya tidak rollback
     * data rating yang sudah commit.
     */
    private function dispatchRatingNotifToZasha(Order $order, int $bintang, int $zashaId): void
    {
        try {
            $pelangganNama = $order->pelanggan?->nama ?? 'Pelanggan';
            $orderLabel = $order->title ?: \Illuminate\Support\Str::limit($order->deskripsi, 40);
            $stars = str_repeat('⭐', max(1, min(5, $bintang)));

            event(new \App\Events\NotifikasiBaruZasha(
                zashaId: $zashaId,
                title: 'Kamu dapat rating baru!',
                body: "{$pelangganNama} kasih {$bintang} bintang {$stars} untuk order: {$orderLabel}.",
                url: route('mitra.board.show', $order->uuid),
                type: 'rating',
            ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('NotifikasiBaruZasha (rating) dispatch failed', [
                'zasha_id' => $zashaId,
                'order_uuid' => $order->uuid,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /* =========================================================================
     | 2. STATISTIK
     | =======================================================================*/

    /**
     * @return array{avg: float, total: int, breakdown: array<int,int>}
     */
    public function getZashaRatingStats(Zasha $zasha): array
    {
        return $this->buildStats(
            Rating::query()->toZasha($zasha->id)
        );
    }

    /**
     * @return array{avg: float, total: int, breakdown: array<int,int>}
     */
    public function getPelangganRatingStats(Pelanggan $pelanggan): array
    {
        return $this->buildStats(
            Rating::query()->toPelanggan($pelanggan->id)
        );
    }

    /* =========================================================================
     | 3. CEK STATUS RATING PER ORDER
     | =======================================================================*/

    /**
     * Zasha sudah rating order ini (sebagai pengirim) ke pelanggan?
     */
    public function hasZashaRatedOrder(Order $order, Zasha $zasha): bool
    {
        return Rating::where('order_id', $order->id)
            ->where('from_type', Rating::FROM_ZASHA)
            ->where('from_id', $zasha->id)
            ->exists();
    }

    /**
     * Pelanggan sudah rating order ini (sebagai pengirim) ke zasha?
     */
    public function hasPelangganRatedOrder(Order $order, Pelanggan $pelanggan): bool
    {
        return Rating::where('order_id', $order->id)
            ->where('from_type', Rating::FROM_PELANGGAN)
            ->where('from_id', $pelanggan->id)
            ->exists();
    }

    /* =========================================================================
     | 4. PENDING RATINGS (untuk badge merah kedip-kedip di app)
     | =======================================================================*/

    /**
     * Order2 selesai dimana zasha ini belum kasih rating ke pelanggan.
     */
    public function getPendingRatingsForZasha(Zasha $zasha): Collection
    {
        return Order::query()
            ->where('zasha_id', $zasha->id)
            ->where('status', 'selesai')
            ->whereDoesntHave('ratings', function ($q) use ($zasha) {
                $q->where('from_type', Rating::FROM_ZASHA)
                    ->where('from_id', $zasha->id);
            })
            ->get();
    }

    /**
     * Order2 selesai dimana pelanggan ini belum kasih rating ke zasha.
     */
    public function getPendingRatingsForPelanggan(Pelanggan $pelanggan): Collection
    {
        return Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->where('status', 'selesai')
            ->whereDoesntHave('ratings', function ($q) use ($pelanggan) {
                $q->where('from_type', Rating::FROM_PELANGGAN)
                    ->where('from_id', $pelanggan->id);
            })
            ->get();
    }

    /* =========================================================================
     | Helpers privat
     | =======================================================================*/

    /**
     * Recalculate rating_avg di tabel zashas dari rata-rata semua rating
     * yang diterima zasha ini. Dipanggil setelah createRating to_type=zasha.
     */
    protected function recalcZashaRatingAvg(int $zashaId): void
    {
        $avg = (float) (Rating::query()->toZasha($zashaId)->avg('bintang') ?? 0);

        Zasha::query()
            ->whereKey($zashaId)
            ->update(['rating_avg' => round($avg, 2)]);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Rating>  $query
     * @return array{avg: float, total: int, breakdown: array<int,int>}
     */
    protected function buildStats($query): array
    {
        $base = clone $query;

        $total = (int) $base->count();
        $avg   = (float) ($base->avg('bintang') ?? 0);

        // Breakdown 5..1 (default 0 supaya UI tidak harus check key)
        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $rows = (clone $query)
            ->select('bintang', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('bintang')
            ->pluck('jumlah', 'bintang');

        foreach ($rows as $star => $count) {
            $breakdown[(int) $star] = (int) $count;
        }

        return [
            'avg'       => round($avg, 2),
            'total'     => $total,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Pastikan $type/$id adalah peserta resmi order tersebut.
     *
     * @throws RatingException
     */
    protected function assertPesertaOrder(Order $order, string $type, int $id, string $label): void
    {
        $valid = match ($type) {
            Rating::FROM_PELANGGAN => $order->pelanggan_id === $id,
            Rating::FROM_ZASHA     => $order->zasha_id === $id,
            default                => false,
        };

        if (! $valid) {
            throw RatingException::pihakBukanPesertaOrder("{$label} ({$type})");
        }
    }
}
