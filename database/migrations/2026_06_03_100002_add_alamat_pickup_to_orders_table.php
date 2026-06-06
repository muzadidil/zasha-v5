<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('alamat_pickup')->nullable()->after('alamat');
            $table->decimal('alamat_pickup_lat', 10, 7)->nullable()->after('alamat_pickup');
            $table->decimal('alamat_pickup_lng', 10, 7)->nullable()->after('alamat_pickup_lat');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['alamat_pickup', 'alamat_pickup_lat', 'alamat_pickup_lng']);
        });
    }
};
