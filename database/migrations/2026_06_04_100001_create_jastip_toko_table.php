<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_toko', function (Blueprint $table) {
            $table->id();

            // FK ke mitra. 1 mitra = 1 toko (Fase 1).
            $table->foreignId('zasha_id')
                  ->unique()
                  ->constrained('zashas')
                  ->cascadeOnDelete();

            $table->string('nama_toko', 150);
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->string('alamat')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->boolean('is_aktif')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jastip_toko');
    }
};
