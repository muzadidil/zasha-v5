<?php

namespace App\Filament\Resources\AnnouncementResource\Pages;

use App\Filament\Resources\AnnouncementResource;
use Filament\Resources\Pages\ViewRecord;

/**
 * Read-only — pengumuman sudah terkirim, tidak ada Edit/re-send dari sini
 * (lihat catatan di AnnouncementResource).
 */
class ViewAnnouncement extends ViewRecord
{
    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
