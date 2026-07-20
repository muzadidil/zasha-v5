<?php

namespace App\Filament\Resources\AnnouncementResource\Pages;

use App\Filament\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Models\Pelanggan;
use App\Models\Zasha;
use App\Services\FcmService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

/**
 * Setelah pengumuman disimpan, LANGSUNG broadcast FCM ke target yang
 * dipilih — per-token (bukan topic subscription, ikut pola FcmService
 * existing yang sudah dipakai order/chat/jastip). Best-effort: token
 * expired/gagal di-skip individual (lihat FcmService::sendMulticast),
 * tidak pernah menggagalkan penyimpanan pengumuman itu sendiri.
 */
class CreateAnnouncement extends CreateRecord
{
    protected static string $resource = AnnouncementResource::class;

    protected function afterCreate(): void
    {
        /** @var Announcement $announcement */
        $announcement = $this->record;

        $sent = self::broadcast($announcement);

        Notification::make()
            ->title('Pengumuman terkirim.')
            ->body("Push notification terkirim ke {$sent} device.")
            ->success()
            ->send();
    }

    /**
     * Kirim FCM ke semua token target. Return jumlah token yang dituju
     * (bukan jumlah yang sukses — FCM multicast gagal per-token di-log,
     * tidak dilempar ke sini, lihat FcmService::sendMulticast).
     */
    public static function broadcast(Announcement $announcement): int
    {
        $tokens = [];

        if (in_array($announcement->target, ['pelanggan', 'semua'], true)) {
            $tokens = array_merge(
                $tokens,
                Pelanggan::query()->whereNotNull('fcm_token')->pluck('fcm_token')->all(),
            );
        }

        if (in_array($announcement->target, ['mitra', 'semua'], true)) {
            $tokens = array_merge(
                $tokens,
                Zasha::query()->whereNotNull('fcm_token')->pluck('fcm_token')->all(),
            );
        }

        $tokens = array_values(array_unique(array_filter($tokens)));

        if (empty($tokens)) {
            return 0;
        }

        // Deskripsi ringkas untuk body notifikasi tray (system layer motong
        // panjang otomatis, tapi dipotong manual juga supaya rapi di semua
        // device) — deskripsi LENGKAP tetap dikirim utuh di `data.deskripsi`
        // buat popup di app.
        $bodyRingkas = Str::limit($announcement->deskripsi, 120);

        FcmService::sendMulticast($tokens, $announcement->judul, $bodyRingkas, [
            'type'             => 'announcement',
            'announcement_id'  => (string) $announcement->id,
            'judul'            => $announcement->judul,
            'deskripsi'        => $announcement->deskripsi,
        ]);

        return count($tokens);
    }
}
