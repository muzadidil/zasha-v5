<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom `tipe_harga` di jastip_produk_varian_groups — menentukan
 * cara hitung `tambah_harga` varian di grup ini:
 *   - 'ganti'    : harga varian MENGGANTIKAN harga dasar produk (cocok
 *                  untuk grup ukuran — Standard/Extra/Jumbo, tiap opsi
 *                  harga produk berbeda). tambah_harga = harga - harga_dasar.
 *   - 'tambahan' : harga varian DITAMBAHKAN ke harga dasar (cocok untuk
 *                  topping/addon — boleh 0 = gratis). tambah_harga = harga.
 *
 * Default 'ganti' — SENGAJA supaya SEMUA grup yang sudah ada (dibuat
 * sebelum kolom ini ada) tetap punya tambah_harga PERSIS SAMA seperti
 * sebelumnya (zero silent change ke data existing). Grup topping yang
 * kadung salah hitung (mis. harga Rp 1 jadi tambah_harga minus besar)
 * TETAP perlu mitra edit manual + ganti ke 'tambahan' supaya kehitung
 * benar — tidak ada auto-backfill karena sistem tidak bisa tahu otomatis
 * mana grup yang SEHARUSNYA "tambahan" vs "ganti".
 *
 * Form mitra (produk_form_screen.dart) default GRUP BARU ke 'tambahan'
 * (lebih aman/umum — topping/addon lebih sering dipakai daripada varian
 * ganti-harga).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk_varian_groups', function (Blueprint $table) {
            $table->enum('tipe_harga', ['ganti', 'tambahan'])->default('ganti')->after('maks_pilih');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk_varian_groups', function (Blueprint $table) {
            $table->dropColumn('tipe_harga');
        });
    }
};
