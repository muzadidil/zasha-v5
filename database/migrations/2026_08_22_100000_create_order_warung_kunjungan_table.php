<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pelacakan kunjungan kurir per WARUNG untuk order jastip KATALOG — case-28
 * Tahap A.
 *
 * ⚠️ SENGAJA tabel sendiri, BUKAN `order_jastip_pickups`.
 * Tabel itu milik Jastip Custom, dan semua gerbang multi-lokasi di backend
 * memakai `jastipPickups()->count() > 1` TANPA cek jalur order. Begitu order
 * katalog diberi baris pickup, gerbang itu aktif — salah satunya
 * (`confirmHandoverPin`/`selesaikanHandover`) memindahkan order
 * berjalan→selesai TANPA memotong komisi, karena komisi katalog dipotong di
 * method lain. Lihat case-28 §3.
 *
 * `kunci` = penanda titik, SAMA PERSIS dengan yang dipakai
 * JastipTitikJemputService: 'w{warung_id}' atau 'toko' untuk produk yang
 * tidak di-assign ke warung mana pun. Dipakai string (bukan FK warung_id
 * nullable) supaya unique constraint (order_id, kunci) benar-benar
 * menjaga — di MySQL, NULL dianggap berbeda satu sama lain sehingga
 * kolom nullable TIDAK bisa dipakai mencegah duplikat titik 'toko'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_warung_kunjungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('kunci', 32);
            // Disimpan apa adanya untuk audit/tampilan riwayat — kalau warung
            // dihapus kemudian, catatan kunjungan tetap terbaca.
            $table->unsignedBigInteger('warung_id')->nullable();
            $table->timestamp('visited_at');
            $table->timestamps();

            $table->unique(['order_id', 'kunci']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_warung_kunjungan');
    }
};
