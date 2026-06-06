<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_produk', function (Blueprint $table) {
            $table->id();

            $table->foreignId('toko_id')
                  ->constrained('jastip_toko')
                  ->cascadeOnDelete();

            $table->string('nama', 200);
            $table->text('deskripsi')->nullable();
            $table->decimal('harga', 12, 2);
            $table->string('foto')->nullable();
            $table->boolean('is_tersedia')->default(true);
            $table->unsignedInteger('urutan')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['toko_id', 'urutan']); // sort produk per toko
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jastip_produk');
    }
};
