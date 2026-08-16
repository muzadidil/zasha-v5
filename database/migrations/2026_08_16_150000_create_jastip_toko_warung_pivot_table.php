<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Warung Master — jastip_warung berhenti jadi child eksklusif 1 toko,
 * jadi entitas independen yang banyak toko bisa "gabung" (many-to-many).
 *
 * Lihat solution_and_problem/sub/2.1-warung-master-backend.md untuk latar
 * belakang lengkap. Keputusan user 16 Agustus 2026: warung fisik yang sama
 * TIDAK boleh punya baris data duplikat — mitra lain "gabung" ke data yang
 * sudah ada, bukan bikin baris baru.
 *
 * Migrasi data: setiap baris jastip_warung existing sudah exclusive milik
 * 1 toko (jastip_toko_id NOT NULL) — baris pivot 1:1 dibuat otomatis dari
 * data itu SEBELUM kolom jastip_toko_id didrop, supaya tidak ada data
 * hilang. Ini TIDAK melakukan dedup otomatis (fuzzy match nama+lokasi) —
 * dedup existing duplicates (kalau ada) sengaja dibiarkan manual/admin,
 * lihat laporan hasil query di file sub-tugas di atas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jastip_toko_warung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jastip_toko_id')->constrained('jastip_toko')->cascadeOnDelete();
            $table->foreignId('jastip_warung_id')->constrained('jastip_warung')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['jastip_toko_id', 'jastip_warung_id']);
        });

        DB::table('jastip_warung')
            ->whereNotNull('jastip_toko_id')
            ->orderBy('id')
            ->select('id', 'jastip_toko_id')
            ->chunkById(500, function ($rows) {
                $now = now();
                DB::table('jastip_toko_warung')->insert(
                    $rows->map(fn ($r) => [
                        'jastip_toko_id'   => $r->jastip_toko_id,
                        'jastip_warung_id' => $r->id,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ])->all()
                );
            });

        Schema::table('jastip_warung', function (Blueprint $table) {
            $table->dropForeign(['jastip_toko_id']);
            $table->dropIndex(['jastip_toko_id', 'is_aktif']);
            $table->dropColumn('jastip_toko_id');
        });
    }

    public function down(): void
    {
        Schema::table('jastip_warung', function (Blueprint $table) {
            $table->foreignId('jastip_toko_id')->nullable()->after('id')->constrained('jastip_toko')->cascadeOnDelete();
            $table->index(['jastip_toko_id', 'is_aktif']);
        });

        // Rollback ambil toko PERTAMA yang gabung ke tiap warung (baris
        // pivot terlama) — sesuai model lama "1 warung = 1 toko". Warung
        // yang sudah punya >1 toko gabung akan kehilangan asosiasi ke toko
        // lainnya saat rollback (skema lama tidak punya tempat menyimpan
        // itu) — expected, bukan bug rollback.
        $firstOwner = DB::table('jastip_toko_warung')
            ->select('jastip_warung_id', DB::raw('MIN(jastip_toko_id) as toko_id'))
            ->groupBy('jastip_warung_id')
            ->get();

        foreach ($firstOwner as $row) {
            DB::table('jastip_warung')
                ->where('id', $row->jastip_warung_id)
                ->update(['jastip_toko_id' => $row->toko_id]);
        }

        Schema::table('jastip_warung', function (Blueprint $table) {
            $table->foreignId('jastip_toko_id')->nullable(false)->change();
        });

        Schema::dropIfExists('jastip_toko_warung');
    }
};
