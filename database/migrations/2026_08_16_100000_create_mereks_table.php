<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_mereks_table
 *
 * Master merek (Sabun Giv, Indomie, Aqua, dst) — entitas tersendiri
 * (bukan teks bebas) supaya seller bisa telusuri "semua produk Wings"
 * saat mencari produk_master. Lihat docs/solution_and_problem/
 * case-3-detail-produk.md poin 4 "Merek sebagai entitas tersendiri".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mereks', function (Blueprint $table) {
            $table->id();

            $table->string('nama', 100)->unique();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mereks');
    }
};
