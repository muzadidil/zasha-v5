<?php

namespace App\Http\Controllers\Api\Bidding;

use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\Zasha;
use App\Models\Pelanggan;

/**
 * BiddingPresenter — single source of truth untuk shape JSON bidding API.
 *
 * PRIVACY RULES (penting, hardcoded di presenter biar gak bisa accidentally
 * bocor di controller):
 *
 * 1. PIN order — cuma boleh muncul untuk PELANGGAN OWNER + status sepakat.
 *    Mitra TIDAK PERNAH dapat PIN via API. Mitra tanya pelanggan face-to-face.
 *
 * 2. HP MITRA — di list offer (pelanggan lihat tawaran masuk), HP TIDAK
 *    ditampilkan. Cuma nama, rating, total_order. HP mitra muncul HANYA
 *    setelah status sepakat di endpoint pelanggan show order.
 *    Tujuan: cegah deal di luar app sebelum sepakat (lose komisi 5%).
 *
 * 3. HP PELANGGAN + alamat lengkap — muncul ke mitra HANYA setelah sepakat
 *    (di /board/{uuid} show, /my-orders, /confirm-pin response).
 *    Sebelum sepakat: alamat cuma area (kelurahan/kecamatan dari snippet).
 *
 * Helper methods PRIVATE-by-convention: dipanggil dari Api\Bidding\*
 * controller saja.
 */
class BiddingPresenter
{
    /* =========================================================================
     | ORDER
     | =======================================================================*/

    /**
     * Base order shape — netral, tanpa data sensitif (no HP, no PIN).
     *
     * Tambahkan flag $audience untuk control field tambahan:
     *  - 'pelanggan'    : owner — include PIN kalau sepakat, full alamat, HP mitra
     *                     kalau sudah sepakat
     *  - 'mitra_board'  : sebelum offer diterima — sensor (no HP pel, no PIN,
     *                     alamat snippet)
     *  - 'mitra_active' : mitra menang offer — full alamat + HP pelanggan
     *                     (sudah sepakat, butuh kontak)
     */
    public static function order(Order $order, string $audience): array
    {
        $order->loadMissing(['kategoriRef:id,nama,icon,harga_minimum', 'zasha:id,nama,hp,rating_avg,total_order', 'pelanggan:id,nama,hp']);

        $base = [
            'uuid'              => $order->uuid,
            'status'            => $order->status,
            'kategori'          => $order->kategoriRef ? [
                'id'             => $order->kategoriRef->id,
                'nama'           => $order->kategoriRef->nama,
                'icon'           => $order->kategoriRef->icon,
                'harga_minimum'  => (int) $order->kategoriRef->harga_minimum,
            ] : ['nama' => $order->kategori],
            'title'             => $order->title,
            'deskripsi'         => $order->deskripsi,
            'rincian'           => $order->rincian,
            'harga_ajuan'       => (int) ($order->harga_ajuan ?? 0),
            'harga_sepakat'     => $order->harga_sepakat !== null ? (int) $order->harga_sepakat : null,
            'komisi'            => (float) ($order->komisi ?? 0),
            'metode_bayar'      => $order->metode_bayar,
            'timeout_at'        => $order->timeout_at?->toIso8601String(),
            'matched_at'        => $order->matched_at?->toIso8601String(),
            'pin_confirmed_at'  => $order->pin_confirmed_at?->toIso8601String(),
            'batal_at'          => $order->batal_at?->toIso8601String(),
            'batal_reason'      => $order->batal_reason,
            'created_at'        => $order->created_at?->toIso8601String(),
        ];

        // Lokasi: lat/lng tampil ke audience yang sudah deal (untuk peta navigasi)
        if ($audience === 'pelanggan' || $audience === 'mitra_active') {
            $base['lokasi_lat'] = $order->lokasi_lat;
            $base['lokasi_lng'] = $order->lokasi_lng;
            $base['alamat']     = $order->alamat;
        } else {
            // mitra_board → alamat snippet (area only, max 40 char)
            $base['alamat_area'] = $order->alamat
                ? \Illuminate\Support\Str::limit($order->alamat, 40, '...')
                : null;
            // Tidak tampilkan lokasi_lat/lng → cegah mitra "ngintai" lokasi
            // sebelum offer diterima
        }

        // Pelanggan info (visible to mitra yang sudah ACTIVE, pelanggan sendiri)
        if ($audience === 'pelanggan') {
            // Pelanggan owner — gak butuh data pelanggan sendiri eksplisit
            // (Flutter sudah punya dari /profile)
        } elseif ($audience === 'mitra_active') {
            $base['pelanggan'] = $order->pelanggan ? [
                'nama' => $order->pelanggan->nama,
                'hp'   => $order->pelanggan->hp,
            ] : null;
        } else {
            // mitra_board: cuma nama pelanggan, NO hp
            $base['pelanggan'] = $order->pelanggan ? [
                'nama' => $order->pelanggan->nama,
            ] : null;
        }

        // Mitra info (visible ke pelanggan owner kalau sudah sepakat)
        $alreadyMatched = in_array($order->status, [
            Order::STATUS_SEPAKAT,
            Order::STATUS_BERJALAN,
            Order::STATUS_SELESAI,
        ], true);

        if ($audience === 'pelanggan' && $alreadyMatched && $order->zasha) {
            $base['zasha'] = [
                'id'          => $order->zasha->id,
                'nama'        => $order->zasha->nama,
                'hp'          => $order->zasha->hp,  // HP mitra → hanya setelah sepakat
                'rating_avg'  => (float) ($order->zasha->rating_avg ?? 0),
                'total_order' => (int) ($order->zasha->total_order ?? 0),
            ];
        }

        // Live tracking lokasi mitra (Step 4a).
        // Privacy: HANYA expose ke pelanggan owner + saat status=sepakat
        // (window live tracking aktif). Setelah PIN confirm (status=selesai),
        // mitra sudah ketemu pelanggan → tracking tidak perlu dan tidak
        // boleh di-expose lagi (privacy mitra).
        if (
            $audience === 'pelanggan'
            && $order->status === Order::STATUS_SEPAKAT
            && $order->lokasi_mitra_lat !== null
            && $order->lokasi_mitra_lng !== null
        ) {
            $base['mitra_location'] = [
                'lat'        => (float) $order->lokasi_mitra_lat,
                'lng'        => (float) $order->lokasi_mitra_lng,
                'updated_at' => $order->lokasi_mitra_updated_at?->toIso8601String(),
            ];
        }

        return $base;
    }

    /**
     * Tambahkan PIN ke payload order. Caller WAJIB pastikan:
     *  - audience pelanggan owner
     *  - status sepakat (PIN belum confirmed)
     */
    public static function orderWithPin(Order $order): array
    {
        return array_merge(
            self::order($order, 'pelanggan'),
            ['pin' => $order->pin],
        );
    }

    /* =========================================================================
     | OFFER
     | =======================================================================*/

    /**
     * Offer untuk pelanggan lihat di list tawaran.
     *
     * PRIVACY: zasha info TANPA HP. Pelanggan baru bisa kontak setelah accept.
     */
    public static function offerForPelanggan(OrderOffer $offer): array
    {
        $offer->loadMissing('zasha:id,nama,rating_avg,total_order');

        return [
            'id'          => $offer->id,
            'harga_tawar' => (int) $offer->harga_tawar,
            'status'      => $offer->status,
            'zasha'       => $offer->zasha ? [
                'id'          => $offer->zasha->id,
                'nama'        => $offer->zasha->nama,
                'rating_avg'  => (float) ($offer->zasha->rating_avg ?? 0),
                'total_order' => (int) ($offer->zasha->total_order ?? 0),
                // NO 'hp' — privacy guard, sengaja
            ] : null,
            'created_at'  => $offer->created_at?->toIso8601String(),
        ];
    }

    /**
     * Offer ringkas untuk mitra (status offer mereka sendiri).
     * Tidak include zasha info (mereka tau sendiri).
     */
    public static function myOffer(OrderOffer $offer): array
    {
        return [
            'id'          => $offer->id,
            'harga_tawar' => (int) $offer->harga_tawar,
            'status'      => $offer->status,
            'accepted_at' => $offer->accepted_at?->toIso8601String(),
            'rejected_at' => $offer->rejected_at?->toIso8601String(),
            'created_at'  => $offer->created_at?->toIso8601String(),
        ];
    }
}
