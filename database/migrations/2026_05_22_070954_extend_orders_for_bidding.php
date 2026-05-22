<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap A Bidding: extend orders untuk model bidding ala inDrive.
 *
 * Strategi: KEEP status FCFS lama (pending|diambil|selesai|expired|cancelled)
 * + TAMBAH status bidding (mencari|nego|sepakat|berjalan|batal). Order lama
 * tetap accessible dengan helper isPending()/isDiambil()/dst. Order baru
 * pakai isMencari()/isNego()/isSepakat()/isBerjalan()/isBatal().
 *
 * Kolom baru:
 *  - harga_ajuan      : harga awal yang dipasang pelanggan (≥ kategori.harga_minimum)
 *  - harga_sepakat    : harga final setelah accept offer
 *  - pin              : 6 digit kode konfirmasi ketemu mitra↔pelanggan
 *  - pin_confirmed_at : timestamp PIN diinput mitra (komisi dipotong saat ini)
 *  - batal_at, batal_reason : audit batal
 */
return new class extends Migration
{
    public function up(): void
    {
        // Extend enum status — pakai raw ALTER MODIFY (MySQL/MariaDB only).
        // SQLite (testing) skip — kolom diperlakukan string, terima value apa saja.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                "ALTER TABLE orders MODIFY COLUMN status "
                . "ENUM('pending','diambil','selesai','expired','cancelled',"
                . "'mencari','nego','sepakat','berjalan','batal') "
                . "NOT NULL DEFAULT 'pending'"
            );
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('harga_ajuan')->nullable()->after('budget');
            $table->unsignedInteger('harga_sepakat')->nullable()->after('harga_ajuan');
            $table->string('pin', 6)->nullable()->after('harga_sepakat');
            $table->timestamp('pin_confirmed_at')->nullable()->after('pin');
            $table->timestamp('batal_at')->nullable()->after('pin_confirmed_at');
            $table->string('batal_reason', 500)->nullable()->after('batal_at');

            // Index untuk query board mitra (cari + nego per kategori)
            $table->index(['status', 'kategori_id'], 'orders_status_kategori_idx');
        });
    }

    public function down(): void
    {
        // Set status bidding back to legacy mapping sebelum rollback enum
        DB::table('orders')->where('status', 'mencari')->update(['status' => 'pending']);
        DB::table('orders')->where('status', 'nego')->update(['status' => 'pending']);
        DB::table('orders')->where('status', 'sepakat')->update(['status' => 'diambil']);
        DB::table('orders')->where('status', 'berjalan')->update(['status' => 'diambil']);
        DB::table('orders')->where('status', 'batal')->update(['status' => 'cancelled']);

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                "ALTER TABLE orders MODIFY COLUMN status "
                . "ENUM('pending','diambil','selesai','expired','cancelled') "
                . "NOT NULL DEFAULT 'pending'"
            );
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_status_kategori_idx');
            $table->dropColumn([
                'harga_ajuan',
                'harga_sepakat',
                'pin',
                'pin_confirmed_at',
                'batal_at',
                'batal_reason',
            ]);
        });
    }
};
