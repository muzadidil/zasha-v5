<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_file_path_to_app_releases_table
 *
 * Platform 'web' beralih dari link URL ke UPLOAD FILE APK. Kolom `file_path`
 * menyimpan path file APK (disk 'public'). Kolom `url` TETAP dipertahankan —
 * dipakai platform 'playstore' & 'ios' (link store).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_releases', function (Blueprint $table) {
            // Path APK di disk 'public' (mis. app-releases/xxxx.apk). Null = belum upload.
            if (! Schema::hasColumn('app_releases', 'file_path')) {
                $table->string('file_path', 500)->nullable()->after('url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('app_releases', function (Blueprint $table) {
            if (Schema::hasColumn('app_releases', 'file_path')) {
                $table->dropColumn('file_path');
            }
        });
    }
};
