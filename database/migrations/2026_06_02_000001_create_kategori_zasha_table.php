<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_zasha', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zasha_id')->constrained('zashas')->cascadeOnDelete();
            $table->foreignId('kategori_id')->constrained('kategoris')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['zasha_id', 'kategori_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_zasha');
    }
};
