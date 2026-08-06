<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data-only backfill (bukan schema) — keputusan produk 6 Agustus 2026:
 * semua produk existing dianggap boleh diantar kurir lain by default.
 * Kolom `boleh_kurir_lain` (migration 2026_08_03_135300) default FALSE
 * untuk keamanan saat fitur baru diluncurkan, tapi ini bikin SEMUA produk
 * lama terkunci ke pemilik toko sampai mitra sengaja toggle manual satu-
 * satu — dalam praktiknya nyaris tidak ada order yang bisa dilempar ke
 * kurir. Lihat JastipKurirService::bolehDilempar() + DOKUMENTASI_ZASHA.md.
 *
 * Sengaja tidak reversible ke state sebelumnya di down() — tidak ada cara
 * membedakan "false karena belum di-backfill" dari "false karena mitra
 * sengaja mematikannya lagi setelah migration ini jalan".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('jastip_produk')
            ->where('boleh_kurir_lain', false)
            ->update(['boleh_kurir_lain' => true]);
    }

    public function down(): void
    {
        // Sengaja no-op — lihat catatan di atas.
    }
};
