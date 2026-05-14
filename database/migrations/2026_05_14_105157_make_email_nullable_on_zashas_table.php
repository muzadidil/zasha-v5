<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Email Zasha tidak wajib saat register (auth utama via HP + password).
 * Email opsional kalau Zasha mau set di profile nanti.
 *
 * Butuh doctrine/dbal untuk MariaDB change column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
