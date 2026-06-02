<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_zasha', function (Blueprint $table) {
            // Index standalone untuk query board: WHERE kategori_id IN (...)
            // Unique (zasha_id, kategori_id) sudah ada tapi tidak optimal untuk
            // lookup by kategori_id saja (leading column adalah zasha_id).
            $table->index('kategori_id', 'kategori_zasha_kategori_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('kategori_zasha', function (Blueprint $table) {
            $table->dropIndex('kategori_zasha_kategori_id_idx');
        });
    }
};
