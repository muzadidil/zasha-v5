<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel `notifications` standar Laravel — backing store untuk
 * Notifiable trait di model App\Models\Pelanggan.
 *
 * Beda dari tabel custom `notifikasis` (legacy web Blade): tabel ini
 * dipakai sistem Notification bawaan Laravel — kompatibel dgn database
 * channel (Notification::send($pelanggan, new ...)) yang nanti dipakai
 * di LAYER 2 (event hook order) untuk Flutter pelanggan.
 *
 * Schema mengikuti notifications.stub bawaan Laravel:
 *  - id           UUID primary
 *  - type         FQCN notification class
 *  - notifiable   morph (type + id) → App\Models\Pelanggan
 *  - data         JSON payload (title/body/icon/data bebas)
 *  - read_at      nullable timestamp
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
