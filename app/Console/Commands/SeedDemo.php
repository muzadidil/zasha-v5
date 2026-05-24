<?php

namespace App\Console\Commands;

use App\Models\Kategori;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;
use App\Models\Zasha;
use App\Services\OrderService;
use App\Services\RatingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * artisan zasha:seed-demo [--fresh]
 *
 * Seed data dummy untuk E2E testing manual:
 *   - 5 Pelanggan (status active)
 *   - 3 Mitra (1 pending verifikasi, 2 active dengan saldo + rating)
 *   - 10 Order dengan state berbeda (pending, diambil, selesai, expired)
 *   - 4 Rating (untuk yang status selesai)
 *
 * Flag --fresh akan hapus data dummy existing dulu (cari by prefix hp 0899).
 *
 * Password semua user: "rahasia123" untuk gampang login manual.
 */
class SeedDemo extends Command
{
    protected $signature = 'zasha:seed-demo {--fresh : Hapus data demo existing sebelum seed}';

    protected $description = 'Seed data dummy untuk E2E testing manual';

    /** Prefix HP yang dipakai untuk identify data demo (gampang cleanup). */
    public const HP_PREFIX = '0899';

    public function handle(OrderService $orderService, RatingService $ratingService): int
    {
        $this->info('=== Zasha — Demo Data Seeder ===');
        $this->newLine();

        if ($this->option('fresh')) {
            $this->cleanup();
        }

        // Pastikan kategori sudah ada
        if (Kategori::count() === 0) {
            $this->error('Tabel kategori kosong. Jalankan dulu: php artisan db:seed --class=KategoriSeeder');
            return self::FAILURE;
        }

        DB::beginTransaction();
        try {
            $pelanggans = $this->seedPelanggans();
            $zashas = $this->seedZashas();
            $orders = $this->seedOrders($pelanggans, $zashas, $orderService);
            $this->seedRatings($orders, $ratingService);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Seed gagal: ' . $e->getMessage());
            $this->line($e->getTraceAsString());
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('✓ Demo data siap! Login pakai password: <fg=cyan>rahasia123</>');
        $this->newLine();
        $this->table(['Role', 'HP', 'Nama', 'Notes'], [
            ['Pelanggan',  '089912340001', 'Ani Pelanggan',      'Tier 1, active'],
            ['Pelanggan',  '089912340002', 'Budi Pelanggan',     'Tier 1, active'],
            ['Pelanggan',  '089912340003', 'Citra Pelanggan',    'Tier 1, active'],
            ['Pelanggan',  '089912340004', 'Dedi Pelanggan',     'Tier 1, active'],
            ['Pelanggan',  '089912340005', 'Eka Pelanggan',      'Tier 1, active'],
            ['Mitra',      '089987650001', 'Joko Mitra',         'Active, saldo 50k, rating 4.5'],
            ['Mitra',      '089987650002', 'Saskia Mitra',       'Active, saldo 20k (low), rating 5.0'],
            ['Mitra',      '089987650003', 'Hendra Mitra',       'Pending verifikasi (dashboard amber)'],
            ['Admin',      '—',            'admin@zasha.online', 'Filament /muzadidil, password: password'],
        ]);

        $this->newLine();
        $this->line('Cleanup nanti: <fg=cyan>php artisan zasha:seed-demo --fresh</> (sebelum seed ulang)');

        return self::SUCCESS;
    }

    /* =========================================================================
     | Cleanup
     | =======================================================================*/

    protected function cleanup(): void
    {
        $this->warn('→ Menghapus data demo existing...');

        // Hapus rating untuk order yang akan dihapus
        $orderIds = Order::query()
            ->whereHas('pelanggan', fn ($q) => $q->where('hp', 'like', self::HP_PREFIX.'%'))
            ->pluck('id');
        Rating::whereIn('order_id', $orderIds)->forceDelete();
        Order::whereIn('id', $orderIds)->forceDelete();

        // Hapus pelanggan & zasha (force karena soft delete)
        $delPel  = Pelanggan::where('hp', 'like', self::HP_PREFIX.'%')->forceDelete();
        $delZsh  = Zasha::where('hp', 'like', self::HP_PREFIX.'%')->forceDelete();

        $this->line("  ✓ {$delPel} pelanggan, {$delZsh} zasha, ".count($orderIds)." order dihapus.");
        $this->newLine();
    }

    /* =========================================================================
     | Seeders
     | =======================================================================*/

    protected function seedPelanggans(): array
    {
        $this->components->task('Seed 5 pelanggan', function () use (&$pelanggans) {
            $names = ['Ani Pelanggan', 'Budi Pelanggan', 'Citra Pelanggan', 'Dedi Pelanggan', 'Eka Pelanggan'];
            $pelanggans = [];
            foreach ($names as $i => $nama) {
                $pelanggans[] = Pelanggan::create([
                    'uuid'           => (string) Str::uuid(),
                    'nama'           => $nama,
                    'hp'             => '08991234000' . ($i + 1),
                    'password'       => 'rahasia123',
                    'status'         => 'active',
                    'hp_verified_at' => now(),
                ]);
            }
            return true;
        });

        return $pelanggans;
    }

    protected function seedZashas(): array
    {
        $this->components->task('Seed 3 mitra', function () use (&$zashas) {
            $configs = [
                [
                    'nama'    => 'Joko Mitra',
                    'hp'      => '089987650001',
                    'nik'     => '3509112233445001',
                    'status'  => 'active',
                    'saldo'   => 50000,
                    'rating'  => 4.5,
                    'verifiedByAdmin' => true,
                ],
                [
                    'nama'    => 'Saskia Mitra',
                    'hp'      => '089987650002',
                    'nik'     => '3509112233445002',
                    'status'  => 'active',
                    'saldo'   => 20000,    // low saldo (di bawah 25k threshold board)
                    'rating'  => 5.0,
                    'verifiedByAdmin' => true,
                ],
                [
                    'nama'    => 'Hendra Mitra',
                    'hp'      => '089987650003',
                    'nik'     => '3509112233445003',
                    'status'  => 'pending',     // belum diverifikasi admin
                    'saldo'   => 0,
                    'rating'  => 0,
                    'verifiedByAdmin' => false,
                ],
            ];

            $zashas = [];
            foreach ($configs as $cfg) {
                $z = Zasha::create([
                    'uuid'           => (string) Str::uuid(),
                    'nama'           => $cfg['nama'],
                    'hp'             => $cfg['hp'],
                    'ktp_nik'        => $cfg['nik'],
                    'password'       => 'rahasia123',
                    'status'         => $cfg['status'],
                    'rating_avg'     => $cfg['rating'],
                    'hp_verified_at' => now(),
                    'verified_at'    => $cfg['verifiedByAdmin'] ? now() : null,
                ]);
                if ($cfg['saldo'] > 0) {
                    // Seed ke walletKomisi (konvensi sama dgn welcome bonus).
                    $z->walletKomisi()->depositFloat((float) $cfg['saldo'], ['type' => 'seed_demo']);
                }
                $zashas[] = $z;
            }
            return true;
        });

        return $zashas;
    }

    protected function seedOrders(array $pelanggans, array $zashas, OrderService $orderService): array
    {
        $orders = [];

        $this->components->task('Seed 10 order (mixed status)', function () use (&$orders, $pelanggans, $zashas, $orderService) {
            // Hanya kategori non-sensitif (yang sensitif → moderation_status=review)
            $kategoris = Kategori::active()->where('is_sensitif', false)->get();
            if ($kategoris->isEmpty()) {
                $kategoris = Kategori::active()->get();
            }

            // 4 order PENDING (siap diambil mitra)
            for ($i = 0; $i < 4; $i++) {
                $pel = $pelanggans[$i % count($pelanggans)];
                $kat = $kategoris->random();
                $orders[] = $orderService->createOrder([
                    'kategori_id'  => $kat->id,
                    'deskripsi'    => $this->sampleDeskripsi($kat->nama, $i),
                    'budget'       => [25000, 50000, 75000, 100000][$i],
                    'metode_bayar' => 'cash',
                    'alamat'       => 'Jl Demo No.' . ($i + 1) . ', Jember',
                    'timeout_type' => 'singkat',
                    'timeout_at'   => now()->addHours(2),
                ], $pel);
            }

            // 3 order DIAMBIL (oleh Joko mitra) — masih aktif
            $joko = $zashas[0];
            for ($i = 0; $i < 3; $i++) {
                $pel = $pelanggans[($i + 1) % count($pelanggans)];
                $kat = $kategoris->random();
                $order = $orderService->createOrder([
                    'kategori_id'  => $kat->id,
                    'deskripsi'    => 'AKTIF — ' . $this->sampleDeskripsi($kat->nama, $i + 10),
                    'budget'       => 40000,
                    'metode_bayar' => 'transfer',
                    'alamat'       => 'Jl Aktif No.' . ($i + 1) . ', Jember',
                    'timeout_type' => 'singkat',
                    'timeout_at'   => now()->addHours(2),
                ], $pel);

                // Pastikan Joko punya saldo cukup setiap iterasi
                $joko->refresh();
                if ($joko->saldoTotal() < $order->komisi) {
                    $joko->walletUtama()->depositFloat(10000, ['type' => 'seed_topup']);
                }
                $orderService->takeOrder($order, $joko->refresh());
                $orders[] = $order->refresh();
            }

            // 2 order SELESAI (Joko complete + rate barengan biar tidak ke-block by canTakeOrder)
            $ratingService = app(\App\Services\RatingService::class);
            for ($i = 0; $i < 2; $i++) {
                $pel = $pelanggans[$i];
                $kat = $kategoris->random();
                $order = $orderService->createOrder([
                    'kategori_id'  => $kat->id,
                    'deskripsi'    => 'SELESAI — ' . $this->sampleDeskripsi($kat->nama, $i + 20),
                    'budget'       => 30000,
                    'metode_bayar' => 'cash',
                    'alamat'       => 'Jl Selesai No.' . ($i + 1) . ', Jember',
                    'timeout_type' => 'singkat',
                    'timeout_at'   => now()->addHours(2),
                ], $pel);

                $joko->refresh();
                if ($joko->saldoTotal() < $order->komisi) {
                    $joko->walletUtama()->depositFloat(10000, ['type' => 'seed_topup']);
                }
                $orderService->takeOrder($order, $joko->refresh());
                $orderService->completeOrder($order->refresh());

                // Zasha rate pelanggan SEKARANG biar canTakeOrder lewat untuk iter berikutnya
                $ratingService->createRating(
                    order:    $order->refresh(),
                    fromType: Rating::FROM_ZASHA,
                    fromId:   $joko->id,
                    toType:   Rating::TO_PELANGGAN,
                    toId:     $pel->id,
                    bintang:  5,
                    komentar: 'Pelanggan ramah dan bayar tepat waktu.',
                );

                $orders[] = $order->refresh();
            }

            // 1 order EXPIRED (timeout sudah lewat, tidak ada yang ambil)
            $pel = $pelanggans[4];
            $kat = $kategoris->random();
            $expired = $orderService->createOrder([
                'kategori_id'  => $kat->id,
                'deskripsi'    => 'EXPIRED — ' . $this->sampleDeskripsi($kat->nama, 99),
                'budget'       => 60000,
                'metode_bayar' => 'cash',
                'alamat'       => 'Jl Expired, Jember',
                'timeout_type' => 'singkat',
                'timeout_at'   => now()->subMinutes(10), // sudah lewat
            ], $pel);
            $expired->forceFill(['status' => 'expired'])->save();
            $orders[] = $expired->refresh();

            return true;
        });

        return $orders;
    }

    protected function seedRatings(array $orders, RatingService $ratingService): void
    {
        $this->components->task('Seed rating pelanggan→zasha (1 dari 2 selesai)', function () use ($orders, $ratingService) {
            // Note: zasha→pelanggan rating sudah dibikin saat seedOrders (biar canTakeOrder lewat).
            // Di sini cuma rate pelanggan→zasha untuk 1 order (yang ke-2 sengaja dibiarkan
            // belum di-rating, biar tester bisa lihat banner kedip merah di /order/saya).
            $selesai = collect($orders)->filter(fn ($o) => $o->status === 'selesai')->values();

            if ($selesai->isNotEmpty()) {
                $first = $selesai->first();
                $ratingService->createRating(
                    order:    $first->refresh(),
                    fromType: Rating::FROM_PELANGGAN,
                    fromId:   $first->pelanggan_id,
                    toType:   Rating::TO_ZASHA,
                    toId:     $first->zasha_id,
                    bintang:  5,
                    komentar: 'Cepat dan rapi, recommended!',
                );
            }
            return true;
        });
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    protected function sampleDeskripsi(string $kategori, int $seed): string
    {
        $samples = [
            'Jastip Beli'        => ['Beli kopi 5 sachet di Indomaret', 'Beli nasi padang Pak Anton', 'Beli rokok Surya 16 + air mineral'],
            'Antar Makanan'      => ['Pesan ayam geprek di Kantin Mbak Yu', 'Antar pizza dari Mall Roxy', 'Beli nasi gudeg di Jl Trunojoyo'],
            'Ojek Motor'         => ['Antar ke RSUD Soebandi', 'Antar anak ke sekolah SMP 3', 'Jemput di Stasiun Jember'],
            'Pindahan'           => ['Pindah kos 1 kasur + 2 kardus', 'Angkut motor mogok ke bengkel', 'Pindah ke daerah Tegalboto'],
            'Tukang'             => ['Perbaiki kran bocor di kamar mandi', 'Pasang gypsum 3 ruangan', 'Cat ulang dinding luar'],
            'Bersih Rumah'       => ['Bersih kos 2 kamar', 'Cleaning rumah 3 kamar', 'Cuci karpet besar'],
            'Jasa Koder'         => ['Bikin landing page sederhana', 'Fix bug login PHP', 'Setup Laravel di shared hosting'],
            'Desain'             => ['Logo toko olshop', 'Banner promo Instagram', 'Brosur event 17 Agustus'],
            'Servis Elektronik'  => ['Servis kulkas tidak dingin', 'Cek AC bunyi kasar', 'Ganti baterai laptop'],
        ];

        $list = $samples[$kategori] ?? ['Order kategori '.$kategori];
        return $list[$seed % count($list)];
    }
}
