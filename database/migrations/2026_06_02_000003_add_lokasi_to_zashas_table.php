<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->decimal('lokasi_lat', 10, 8)->nullable()->after('fcm_token');
            $table->decimal('lokasi_lng', 11, 8)->nullable()->after('lokasi_lat');
        });
    }

    public function down(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->dropColumn(['lokasi_lat', 'lokasi_lng']);
        });
    }
};
