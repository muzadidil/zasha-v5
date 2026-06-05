<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // FK ke toko jastip — null = bukan order jastip (order jasa biasa).
            // SET NULL on delete: toko dihapus → order tetap ada, FK jadi null.
            $table->unsignedBigInteger('jastip_toko_id')->nullable()->after('kategori_id');
            $table->foreign('jastip_toko_id')
                  ->references('id')->on('jastip_toko')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['jastip_toko_id']);
            $table->dropColumn('jastip_toko_id');
        });
    }
};
