<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_kamus', function (Blueprint $table) {
            $table->id();

            // Case-insensitive match dipegang di kode (query pakai LOWER()),
            // kolom ini simpan nama apa adanya (casing ketikan pertama/terakhir)
            // buat ditampilkan. Unique di sini asumsi nama_item sudah
            // dinormalisasi lowercase sebelum insert — lihat JastipKamusService.
            $table->string('nama_item', 255)->unique();
            $table->unsignedInteger('harga_satuan_terakhir')->default(0);
            $table->unsignedInteger('jumlah_dipakai')->default(1);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jastip_kamus');
    }
};
