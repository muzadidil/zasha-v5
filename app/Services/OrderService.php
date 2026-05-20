<?php

namespace App\Services;

use App\Events\NotifikasiBaru;
use App\Events\OrderStatusChanged;
use App\Exceptions\OrderException;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;
use App\Models\Zasha;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * OrderService
 *
 * Mengelola seluruh logika bisnis Order (Service Pattern).
 * Controller / Filament Resource HANYA memanggil method service ini —
 * mereka tidak boleh memanipulasi field status / wallet langsung.
 *
 * Aturan keuangan:
 *  - Komisi 5% dipotong saat takeOrder, di dalam DB::transaction.
 *  - Jika order cancel/expired setelah take, komisi tetap HANGUS
 *    (no refund — MASTER SPEC § 4.2).
 */
class OrderService
{
    /* =========================================================================
     | 1. CREATE ORDER
     | =======================================================================*/

    /**
     * Buat order baru dari pelanggan.
     *
     * Auto-detect:
     *  - is_fisik / is_malam / is_luar_kota / is_kategori_sensitif
     *  - tier_required (1 atau 2)
     *  - moderation_status (clean / blocked)
     *
     * @throws OrderException jika deskripsi mengandung keyword blacklist
     */
    public function createOrder(array $data, Pelanggan $pelanggan): Order
    {
        $deskripsi = (string) ($data['deskripsi'] ?? '');
        $title     = (string) ($data['title'] ?? '');

        // 1. Cek blacklist keyword di title + deskripsi (lapis 1 moderasi)
        if ($hit = $this->detectBlacklistKeyword($title.' '.$deskripsi)) {
            throw OrderException::moderationBlocked($hit);
        }

        // 2. Resolve kategori (master kategoris kalau ada, fallback string)
        //
        //    Aturan:
        //    - kategori_id diberikan       → pakai master, snapshot nama ke kolom string
        //    - hanya kategori (string)     → free-form (cocok untuk legacy / kategori baru)
        //    - Tidak ada keduanya          → throw exception
        [$kategoriId, $kategoriNama, $masterSensitif] = $this->resolveKategori($data);

        // 3. Decode rincian JSON string → array (form kirim sebagai string)
        $rincian = $this->normalizeRincian($data['rincian'] ?? null);

        // 4. Alamat dikirim langsung dari form (sudah divalidasi di FormRequest)

        // 5. Form baru tidak meminta is_fisik / is_luar_kota / metode_bayar —
        //    set default sesuai use-case dominan: order fisik dalam kota, cash.
        $isFisik    = (bool) ($data['is_fisik'] ?? true);
        $isLuarKota = (bool) ($data['is_luar_kota'] ?? false);
        // Hitung timeout_at di server (bukan client) — eliminate clock skew.
        // Form kirim timeout_seconds (durasi), kita anchor ke now() di sini.
        $timeoutAt  = now()->addSeconds((int) ($data['timeout_seconds'] ?? 900));
        $isMalam    = $this->detectMalam(null);
        // is_sensitif: prioritaskan flag master, lalu fallback ke keyword scan
        $isSensitif = $masterSensitif || $this->detectKategoriSensitif($kategoriNama, $title.' '.$deskripsi);

        // 5. Hitung tier_required (lihat MASTER SPEC § 6)
        $tier = $this->resolveTierRequired(
            budget: (float) $data['budget'],
            isFisik: $isFisik,
            isMalam: $isMalam,
            isLuarKota: $isLuarKota,
            isSensitif: $isSensitif,
        );

        // 6. Tentukan moderation_status awal — sensitif masuk review
        $moderationStatus = $isSensitif ? 'review' : 'clean';

        return DB::transaction(function () use ($data, $pelanggan, $kategoriId, $kategoriNama, $title, $rincian, $isFisik, $isLuarKota, $isMalam, $isSensitif, $tier, $moderationStatus, $timeoutAt) {
            return Order::create([
                'pelanggan_id'         => $pelanggan->id,
                'kategori_id'          => $kategoriId,
                'kategori'             => $kategoriNama,
                'title'                => $title !== '' ? $title : null,
                // Form ringkas: deskripsi opsional. Fallback ke title supaya
                // kolom DB non-null + Zasha tetap dapat konteks order.
                'deskripsi'            => trim((string) ($data['deskripsi'] ?? '')) !== ''
                                            ? $data['deskripsi']
                                            : $title,
                'rincian'              => $rincian,
                'budget'               => $data['budget'],
                'lokasi_lat'           => $data['lokasi_lat'],
                'lokasi_lng'           => $data['lokasi_lng'],
                'alamat'               => $data['alamat'],
                'metode_bayar'         => $data['metode_bayar'] ?? 'cash',
                'metode_bayar_detail'  => $data['metode_bayar_detail'] ?? null,
                'timeout_type'         => $data['timeout_type'] ?? 'singkat',
                'timeout_at'           => $timeoutAt,
                'tier_required'        => (string) $tier,
                'is_fisik'             => $isFisik,
                'is_malam'             => $isMalam,
                'is_luar_kota'         => $isLuarKota,
                'is_kategori_sensitif' => $isSensitif,
                'moderation_status'    => $moderationStatus,
                'status'               => 'pending',
            ]);
        });
    }

    /**
     * Normalize input rincian.
     *
     * Form kirim sebagai JSON string (hasil JSON.stringify dari Alpine state).
     * Bisa juga sudah berupa array (mis. dari API client). Return null kalau
     * input kosong / tidak valid — kolom DB nullable.
     *
     * @param  mixed  $raw  string JSON | array | null
     * @return ?array<int, array{keterangan: string, nominal: float}>
     */
    protected function normalizeRincian(mixed $raw): ?array
    {
        if ($raw === null || $raw === '' || $raw === '[]') {
            return null;
        }

        // Sudah array (dari API client / test)
        if (is_array($raw)) {
            $items = $raw;
        } else {
            $decoded = json_decode((string) $raw, true);
            if (! is_array($decoded)) {
                return null;
            }
            $items = $decoded;
        }

        // Sanitize tiap row — buang yang keterangan kosong / nominal non-numeric.
        $clean = [];
        foreach ($items as $row) {
            if (! is_array($row)) {
                continue;
            }
            $ket = trim((string) ($row['keterangan'] ?? ''));
            $nom = $row['nominal'] ?? null;
            if ($ket === '' || ! is_numeric($nom)) {
                continue;
            }
            $clean[] = [
                'keterangan' => $ket,
                'nominal'    => (float) $nom,
            ];
        }

        return $clean === [] ? null : $clean;
    }

    /**
     * Resolve input kategori dari createOrder data.
     *
     * @return array{0: ?int, 1: string, 2: bool}  [kategori_id, nama_snapshot, is_sensitif_master]
     *
     * @throws OrderException jika kategori_id tidak ditemukan ATAU tidak active
     */
    protected function resolveKategori(array $data): array
    {
        // Path 1: kategori_id diberikan (preferred)
        if (! empty($data['kategori_id'])) {
            $kategori = Kategori::query()
                ->where('id', $data['kategori_id'])
                ->where('is_active', true)
                ->first();

            if ($kategori === null) {
                throw new OrderException('Kategori tidak ditemukan atau sudah dinonaktifkan.');
            }

            return [$kategori->id, $kategori->nama, $kategori->is_sensitif];
        }

        // Path 2: free-form string (legacy / kategori baru yang belum di-seed)
        $nama = trim((string) ($data['kategori'] ?? ''));
        if ($nama === '') {
            throw new OrderException('Kategori wajib diisi (kategori_id atau kategori).');
        }

        return [null, $nama, false];
    }

    /* =========================================================================
     | 2. TAKE ORDER (FCFS + Potong komisi)
     | =======================================================================*/

    /**
     * Zasha mengambil order (FCFS).
     *
     * Atomic transaction:
     *  1. Lock baris order (FOR UPDATE)
     *  2. Validasi status, moderation, tag eksklusif
     *  3. Cek saldo zasha ≥ komisi
     *  4. Potong saldo komisi
     *  5. Update order (status=diambil, zasha_id, matched_at)
     *
     * @throws OrderException
     */
    public function takeOrder(Order $order, Zasha $zasha): Order
    {
        // Gate: zasha wajib selesaikan rating order sebelumnya dulu
        if (! $this->canTakeOrder($zasha)) {
            throw OrderException::notTakeable('selesaikan rating order sebelumnya dulu.');
        }

        return DB::transaction(function () use ($order, $zasha) {
            // Lock baris order agar tidak ada race condition (FCFS).
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();

            if ($locked === null) {
                throw OrderException::notTakeable('order tidak ditemukan.');
            }

            // (a) Status & moderation
            if (! $locked->isPending()) {
                throw OrderException::notTakeable("status saat ini '{$locked->status}', bukan pending.");
            }
            if ($locked->moderation_status !== 'clean') {
                throw OrderException::notTakeable('order sedang dalam moderasi.');
            }

            // (b) Timeout
            if ($locked->isExpiredByTime()) {
                $locked->forceFill(['status' => 'expired'])->save();
                throw OrderException::notTakeable('order sudah expired.');
            }

            // (c) Tag eksklusif (booking ulang 5 menit)
            if ($locked->isTagAktif() && $locked->tag_zasha_id !== $zasha->id) {
                throw OrderException::tagEksklusif("Zasha ID {$locked->tag_zasha_id}");
            }

            // (d) Zasha sendiri harus aktif
            if (! $zasha->isActive()) {
                throw OrderException::notTakeable("Zasha berstatus '{$zasha->status}', tidak boleh ambil order.");
            }

            // (e) Saldo cukup?
            $komisi = (float) $locked->komisi;
            $saldo  = (float) $zasha->balanceFloat;

            if ($saldo < $komisi) {
                throw OrderException::saldoTidakCukup($komisi, $saldo);
            }

            // (f) Potong saldo komisi (di depan). Hangus jika nanti cancel.
            $zasha->withdrawFloat($komisi, [
                'type'        => 'komisi_order',
                'order_id'    => $locked->id,
                'order_uuid'  => $locked->uuid,
                'description' => "Komisi 5% order {$locked->uuid}",
            ]);

            // (g) Update statistik kumulatif zasha
            $zasha->increment('total_komisi_dibayar', $komisi);

            // (h) Update order
            $locked->forceFill([
                'status'     => 'diambil',
                'zasha_id'   => $zasha->id,
                'matched_at' => now(),
            ])->save();

            $fresh = $locked->refresh();
            $this->broadcastStatus($fresh);

            return $fresh;
        });
    }

    /* =========================================================================
     | 3. COMPLETE ORDER
     | =======================================================================*/

    /**
     * Tandai order selesai. Increment total_order zasha.
     *
     * @throws OrderException
     */
    public function completeOrder(Order $order): Order
    {
        if (! $order->isDiambil()) {
            throw OrderException::invalidTransition($order->status, 'selesai');
        }

        return DB::transaction(function () use ($order) {
            $order->forceFill(['status' => 'selesai'])->save();

            if ($order->zasha) {
                $order->zasha->increment('total_order');
            }

            $fresh = $order->refresh();
            $this->broadcastStatus($fresh);

            return $fresh;
        });
    }

    /* =========================================================================
     | 4. EXPIRE ORDER
     | =======================================================================*/

    /**
     * Tandai order expired (oleh scheduler atau admin manual).
     * Hanya bisa dipanggil saat status pending + timeout sudah lewat.
     *
     * @throws OrderException
     */
    public function expireOrder(Order $order): Order
    {
        if (! $order->isPending()) {
            throw OrderException::invalidTransition($order->status, 'expired');
        }
        if (! $order->isExpiredByTime()) {
            throw OrderException::invalidTransition('pending (belum timeout)', 'expired');
        }

        $order->forceFill(['status' => 'expired', 'expired_at' => now()])->save();

        $fresh = $order->refresh();
        $this->broadcastStatus($fresh);

        return $fresh;
    }

    /**
     * Lazy expire — panggil di polling endpoint. Return true kalau order baru saja di-expire.
     * Silent fail jika order bukan pending atau belum timeout.
     */
    public function expireIfTimeout(Order $order): bool
    {
        if (! $order->isPending() || ! $order->isExpiredByTime()) {
            return false;
        }

        try {
            $this->expireOrder($order);
        } catch (\Throwable) {
            return false;
        }

        return true;
    }

    /* =========================================================================
     | 5. CANCEL ORDER (pelanggan only, pending only)
     | =======================================================================*/

    /**
     * Pelanggan batal order. Hanya boleh saat status pending — setelah
     * diambil zasha, cancel ditolak (MASTER SPEC § 7.5).
     *
     * Dispatch OrderStatusChanged event agar zasha yang lagi liat board
     * dapat real-time signal kalau order ini hilang.
     *
     * @throws OrderException
     */
    public function cancelOrder(Order $order, Pelanggan $pelanggan): Order
    {
        if ($order->pelanggan_id !== $pelanggan->id) {
            throw OrderException::bukanPemilik();
        }
        if (! $order->isPending()) {
            throw OrderException::tidakBisaDicancel($order->status);
        }

        return DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();

            if (! $locked->isPending()) {
                throw OrderException::tidakBisaDicancel($locked->status);
            }

            $locked->forceFill(['status' => 'cancelled'])->save();

            $fresh = $locked->refresh();
            $this->broadcastStatus($fresh);

            return $fresh;
        });
    }

    /* =========================================================================
     | 6. TAG ZASHA UNTUK BOOKING ULANG
     | =======================================================================*/

    /**
     * Tag zasha eksklusif selama 5 menit (pelanggan klik "Order Lagi").
     * Kalau zasha tidak respon dalam 5 menit, order otomatis masuk board terbuka.
     */
    public function tagZashaUntukBookingUlang(Order $order, Zasha $zasha): Order
    {
        $order->forceFill([
            'tag_zasha_id'   => $zasha->id,
            'tag_expired_at' => now()->addMinutes(Order::TAG_EKSKLUSIF_MINUTES),
        ])->save();

        return $order->refresh();
    }

    /* =========================================================================
     | 6. RATING GATING
     | =======================================================================*/

    /**
     * Pelanggan boleh post order baru? — tidak boleh kalau ada order selesai
     * yang belum dia rating ke zasha (MASTER SPEC § 9.1: wajib rating sebelum
     * ambil/post order baru).
     */
    public function canPostNewOrder(Pelanggan $pelanggan): bool
    {
        return ! Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->where('status', 'selesai')
            ->whereDoesntHave('ratings', function ($q) use ($pelanggan) {
                $q->where('from_type', Rating::FROM_PELANGGAN)
                    ->where('from_id', $pelanggan->id);
            })
            ->exists();
    }

    /**
     * Zasha boleh ambil order baru? — tidak boleh kalau ada order selesai
     * yang belum dia rating ke pelanggan.
     */
    public function canTakeOrder(Zasha $zasha): bool
    {
        return ! Order::query()
            ->where('zasha_id', $zasha->id)
            ->where('status', 'selesai')
            ->whereDoesntHave('ratings', function ($q) use ($zasha) {
                $q->where('from_type', Rating::FROM_ZASHA)
                    ->where('from_id', $zasha->id);
            })
            ->exists();
    }

    /* =========================================================================
     | Helpers Privat
     | =======================================================================*/

    /**
     * Dispatch OrderStatusChanged event untuk realtime push ke pelanggan
     * pemilik order. Sekaligus fire NotifikasiBaru untuk badge bell di
     * navbar pelanggan (channel terpisah, broadcastable).
     *
     * Silent fail kalau broadcasting belum di-set (BROADCAST_CONNECTION=null
     * atau Pusher credentials kosong) — order tetap tersimpan, polling
     * fallback di JS yang handle UI update.
     */
    private function broadcastStatus(Order $order): void
    {
        try {
            event(new OrderStatusChanged($order));

            $notif = $this->buildNotifikasiPayload($order);
            if ($notif !== null) {
                event(new NotifikasiBaru(
                    pelangganId: $order->pelanggan_id,
                    title: $notif['title'],
                    body:  $notif['body'],
                    url:   $notif['url'],
                ));
            }
        } catch (\Throwable $e) {
            // Jangan fail keseluruhan transaksi gara-gara broadcasting error
            \Illuminate\Support\Facades\Log::warning('Order broadcast failed', [
                'order_uuid' => $order->uuid,
                'error'      => $e->getMessage(),
            ]);
        }
    }

    /**
     * Build payload notifikasi pelanggan berdasarkan status order baru.
     * Return null kalau transisi tidak relevan untuk pelanggan
     * (mis. pelanggan-cancel-sendiri tidak perlu di-notif balik).
     *
     * @return array{title:string, body:string, url:string}|null
     */
    private function buildNotifikasiPayload(Order $order): ?array
    {
        return match ($order->status) {
            'diambil' => [
                'title' => 'Order diambil!',
                'body'  => 'Order ' . substr($order->uuid, 0, 8) . ' diambil oleh ' . ($order->zasha?->nama ?? 'Zasha') . '.',
                'url'   => route('order.show', $order->uuid),
            ],
            'selesai' => [
                'title' => 'Order selesai — kasih rating',
                'body'  => 'Yuk kasih rating ke Zasha biar dia bisa terima order berikutnya.',
                'url'   => route('order.show', $order->uuid),
            ],
            default => null,
        };
    }

    /**
     * Cari keyword blacklist di deskripsi (delegasi ke ModerasiService).
     * Return keyword yang ditemukan, atau null kalau bersih.
     */
    private function detectBlacklistKeyword(string $deskripsi): ?string
    {
        return app(ModerasiService::class)->detectBlacklist($deskripsi);
    }

    /**
     * Cek apakah deskripsi/kategori masuk kategori sensitif (delegasi ke ModerasiService).
     */
    private function detectKategoriSensitif(string $kategori, string $deskripsi): bool
    {
        return app(ModerasiService::class)->detectSensitif($kategori.' '.$deskripsi) !== null;
    }

    /**
     * Cek apakah timeout_at jatuh pada jam malam (≥ 22:00 atau < 06:00).
     */
    /**
     * Cek apakah order ini diposting di jam malam (≥ 22:00 atau < 06:00).
     *
     * Penting: cek pakai now() (waktu posting), BUKAN timeout_at. Alasan:
     * timeout_at hanya menentukan kapan order expire, tidak mencerminkan
     * konteks "kapan order dibuat" yang relevan untuk tier anti-fraud.
     * Lihat MASTER SPEC § 6 "Waktu: malam (>22:00)".
     */
    private function detectMalam(mixed $timeoutAt): bool
    {
        $jam    = now()->hour;
        $mulai  = (int) config('moderasi.jam_malam.mulai', 22);
        $sampai = (int) config('moderasi.jam_malam.sampai', 6);

        // Jam malam menyeberang tengah malam (cth 22 → 06)
        return $jam >= $mulai || $jam < $sampai;
    }

    /**
     * Tentukan tier_required pelanggan berdasarkan kondisi order.
     * Lihat MASTER SPEC § 6.
     */
    private function resolveTierRequired(
        float $budget,
        bool $isFisik,
        bool $isMalam,
        bool $isLuarKota,
        bool $isSensitif,
    ): int {
        $thresholds = (array) config('moderasi.tier_threshold', []);
        $limitFisik = (float) ($thresholds['limit_fisik'] ?? 250_000);
        $limitWfh   = (float) ($thresholds['limit_wfh']   ?? 5_000_000);

        if ($isFisik && $budget > $limitFisik) {
            return 2;
        }
        if (! $isFisik && $budget > $limitWfh) {
            return 2;
        }
        if ($isMalam || $isLuarKota || $isSensitif) {
            return 2;
        }

        return 1;
    }
}
