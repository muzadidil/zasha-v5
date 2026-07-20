<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengumuman admin (maintenance, perbaikan, info penting) — dibuat via
 * Filament, langsung di-broadcast sebagai FCM push saat dibuat (lihat
 * `AnnouncementResource\Pages\CreateAnnouncement::afterCreate()`).
 *
 * @property int    $id
 * @property string $judul
 * @property string $deskripsi
 * @property string $target 'pelanggan'|'mitra'|'semua'
 */
class Announcement extends Model
{
    protected $fillable = [
        'judul', 'deskripsi', 'target',
    ];
}
