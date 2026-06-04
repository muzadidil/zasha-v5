<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->string('kategori', 80)->nullable()->after('deskripsi');
            $table->boolean('is_promo')->default(false)->after('is_tersedia');

            $table->index('kategori');   // filter by kategori cepat
            $table->index('is_promo');   // endpoint /promo cepat
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropIndex(['kategori']);
            $table->dropIndex(['is_promo']);
            $table->dropColumn(['kategori', 'is_promo']);
        });
    }
};
