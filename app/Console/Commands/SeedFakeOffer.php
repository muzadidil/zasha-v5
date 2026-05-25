<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderOffer;
use App\Models\Zasha;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Suntik 1 offer palsu dari "Mitra Test" ke order bidding terakhir.
 *
 * Buat smoke-test flow bidding pelanggan tanpa harus punya mitra beneran
 * yang submit offer. Idempotent per (order, mitra) — re-run aman.
 *
 * Catatan: bidding orders pakai status mencari/nego (STATUSES_BIDDABLE),
 * BUKAN pending. 'pending' itu legacy FCFS.
 */
class SeedFakeOffer extends Command
{
    protected $signature = 'bidding:fake-offer';

    protected $description =
        'Suntik 1 offer palsu dari "Mitra Test" ke order bidding terakhir ' .
        '(status mencari/nego). Buat smoke-test flow bidding pelanggan.';

    public function handle(): int
    {
        // 1. Cari order bidding aktif terakhir (mencari/nego).
        $order = Order::whereIn('status', Order::STATUSES_BIDDABLE)
            ->latest()
            ->first();

        if (! $order) {
            $this->error(
                'Tidak ada order bidding aktif (status mencari/nego). ' .
                'Buat order dulu dari app pelanggan.'
            );
            return self::FAILURE;
        }

        // 2. firstOrCreate mitra test. NIK 16 digit, prefix 3509 (Jember).
        //    Bukan Zasha System (id=1/15) supaya offer kelihatan dari mitra
        //    "biasa" di UI pelanggan.
        $mitra = Zasha::firstOrCreate(
            ['ktp_nik' => '3509000000000999'],
            [
                'nama'         => 'Mitra Test',
                'email'        => 'mitra.test@zasha.local',
                'hp'           => '081200000999',
                'password'     => Hash::make('mitratest123'),
                'status'       => 'active',
                'rating_avg'   => 4.8,
                'total_order'  => 120,
                'bonus_aktif'  => true,
                'verified_at'  => now(),
            ]
        );

        // 3. updateOrCreate offer — idempotent untuk pasangan (order, mitra).
        //    Unique constraint DB di (order_id, zasha_id), jadi bare create
        //    akan fail di run kedua. updateOrCreate refresh harga + reset status.
        $hargaTawar = (int) ($order->harga_ajuan ?? 10000) + 5000;

        $offer = OrderOffer::updateOrCreate(
            [
                'order_id' => $order->id,
                'zasha_id' => $mitra->id,
            ],
            [
                'harga_tawar' => $hargaTawar,
                'status'      => OrderOffer::STATUS_PENDING,
                'accepted_at' => null,
                'rejected_at' => null,
            ]
        );

        // 4. Echo hasil — biar gampang kross-check dari app Flutter.
        $this->info('✓ Offer berhasil disuntik');
        $this->newLine();
        $this->line("  Order UUID   : {$order->uuid}");
        $this->line("  Order status : {$order->status}");
        $this->line('  Harga ajuan  : Rp ' . number_format((float) $order->harga_ajuan, 0, ',', '.'));
        $this->newLine();
        $this->line("  Offer ID     : {$offer->id}");
        $this->line('  Harga tawar  : Rp ' . number_format($offer->harga_tawar, 0, ',', '.'));
        $this->line("  Offer status : {$offer->status}");
        $this->newLine();
        $this->line("  Mitra ID     : {$mitra->id}");
        $this->line("  Mitra nama   : {$mitra->nama}");
        $this->line("  Mitra rating : {$mitra->rating_avg} \u{2605} ({$mitra->total_order} order)");
        $this->newLine();
        $this->comment(
            'Buka Flutter → navigasi keluar lalu balik ke bidding screen agar ' .
            'polling refresh & offer muncul. (Bug polling status sudah diperbaiki ' .
            'di branch fix/bidding-poll-status — pastikan sudah merged.)'
        );

        return self::SUCCESS;
    }
}
