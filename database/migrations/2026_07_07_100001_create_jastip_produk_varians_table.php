<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_produk_varians', function (Blueprint $table) {
            $table->id();

            $table->foreignId('group_id')
                  ->constrained('jastip_produk_varian_groups')
                  ->cascadeOnDelete();

            $table->string('nama', 100); // "Cokelat", "Keju", "Susu"
            $table->decimal('tambah_harga', 12, 2)->default(0);
            $table->unsignedInteger('urutan')->default(0);

            $table->timestamps();

            $table->index(['group_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jastip_produk_varians');
    }
};
