<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add avatar column ke zashas (mirror dari pelanggans).
 *
 * Storage: path relatif ke disk 'public' (mis. "avatars/{uuid}.webp").
 * URL public di-resolve via Zasha::getAvatarUrlAttribute().
 * Nullable — default tampil inisial sampai mitra upload.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->string('avatar', 255)->nullable()->after('hp');
        });
    }

    public function down(): void
    {
        Schema::table('zashas', function (Blueprint $table) {
            $table->dropColumn('avatar');
        });
    }
};
