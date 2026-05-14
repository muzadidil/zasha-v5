<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel settings — key-value store untuk konfigurasi runtime yang
 * admin bisa edit via UI (kredensial API, feature flags, dll).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('text');     // text|password|boolean|json|textarea
            $table->string('group', 50)->default('app');     // tokopay|google_maps|firebase|app
            $table->string('label', 200);
            $table->text('description')->nullable();
            $table->boolean('is_secret')->default(false);
            $table->integer('urutan')->default(0);
            $table->timestamps();

            $table->index(['group', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
