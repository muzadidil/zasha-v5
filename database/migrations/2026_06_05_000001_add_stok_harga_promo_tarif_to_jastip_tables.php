<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            // harga_promo nullable — kosong berarti tidak sedang promo harga
            $table->decimal('harga_promo', 12, 2)->nullable()->after('harga');
            // stok 0 = tidak terbatas (konvensi MVP: tidak tracking stok ketat)
            $table->unsignedInteger('stok')->default(0)->after('harga_promo');
            // biaya_admin nullable — fee admin per produk, opsional
            $table->decimal('biaya_admin', 12, 2)->nullable()->after('stok');
        });

        Schema::table('jastip_toko', function (Blueprint $table) {
            $table->decimal('tarif_per_km', 10, 2)->nullable()->after('is_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_produk', function (Blueprint $table) {
            $table->dropColumn(['harga_promo', 'stok', 'biaya_admin']);
        });

        Schema::table('jastip_toko', function (Blueprint $table) {
            $table->dropColumn('tarif_per_km');
        });
    }
};
