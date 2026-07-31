<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jastip kurir-talangan — order produk toko boleh diantar mitra LAIN saat
 * pemilik toko sedang mengantar order lain.
 *
 * Kenapa butuh kolom, tidak cukup diturunkan dari `zasha_id`:
 * state "sudah dibuka ke kurir tapi belum ada yang ambil" tidak bisa
 * dibedakan dari "belum dibuka" — dua-duanya `zasha_id = null` + status nego.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Kapan order dilempar ke kurir lain (null = masih eksklusif toko).
            $table->timestamp('kurir_dibuka_at')->nullable()->after('alamat_pickup_lng');

            // Kapan pemilik toko menyerahkan barang + kurir menalangi harga
            // barang. Gate sebelum kurir boleh mulai mengantar.
            $table->timestamp('barang_diserahkan_at')->nullable()->after('kurir_dibuka_at');

            // Nominal yang ditalangi kurir ke toko — snapshot `budget` saat
            // kurir mengambil order (bukan saat serah-terima), supaya angka
            // yang disepakati kurir tidak berubah di tengah jalan.
            $table->decimal('talangan_kurir', 12, 2)->nullable()->after('barang_diserahkan_at');

            // Board kurir query WHERE kurir_dibuka_at IS NOT NULL + status.
            $table->index(['status', 'kurir_dibuka_at'], 'orders_kurir_board_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_kurir_board_idx');
            $table->dropColumn(['kurir_dibuka_at', 'barang_diserahkan_at', 'talangan_kurir']);
        });
    }
};
