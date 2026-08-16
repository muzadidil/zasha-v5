<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Warung Master — model permission ala GitHub (owner + kontributor +
 * transfer ownership), dikonfirmasi user 16 Agustus 2026:
 * "seller yang di undang untuk bisa edit, mirip kontributor di github,
 * bahkan kepemilikan bisa di pindah".
 *
 * Lihat solution_and_problem/sub/2.1-warung-master-backend.md bagian
 * "2. Siapa boleh edit data master warung" untuk desain lengkap. 3 role
 * dipilih (bukan 2) — opsi ini disebut eksplisit sebagai pilihan bebas
 * di file sub-tugas, dipilih supaya "gabung jual produk" (join()) tidak
 * otomatis memberi hak edit, sesuai instruksi user bahwa dua hal itu
 * harus terpisah maknanya:
 *
 * - `owner` — toko yang PERTAMA membuat warung (via store()). Tepat 1
 *   per warung. Boleh edit + undang kontributor baru + transfer owner.
 * - `kontributor` — toko yang DIUNDANG owner (via endpoint undang()).
 *   Boleh edit data warung, TIDAK boleh undang/transfer.
 * - `anggota` — toko yang "gabung" via join() TANPA diundang. Boleh
 *   jual produk dari warung ini, TIDAK boleh edit data warung sama
 *   sekali.
 *
 * Migrasi data existing: SEMUA baris pivot yang sudah ada (25 baris,
 * hasil backfill migration sebelumnya, 1 toko per warung waktu itu)
 * diisi role='owner' — konsisten dengan kondisi asal sebelum warung jadi
 * shared (toko itu memang satu-satunya pemilik saat itu).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_toko_warung', function (Blueprint $table) {
            $table->enum('role', ['owner', 'kontributor', 'anggota'])
                ->default('anggota')
                ->after('jastip_warung_id');
        });

        DB::table('jastip_toko_warung')->update(['role' => 'owner']);
    }

    public function down(): void
    {
        Schema::table('jastip_toko_warung', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
