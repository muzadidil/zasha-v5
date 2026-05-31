<?php

namespace App\Filament\Resources\AppReleaseResource\Pages;

use App\Filament\Resources\AppReleaseResource;
use Filament\Resources\Pages\ListRecords;

class ListAppReleases extends ListRecords
{
    protected static string $resource = AppReleaseResource::class;

    // Tombol "Buat" disembunyikan — 6 baris fix, tidak perlu tambah.
    protected function getHeaderActions(): array
    {
        return [];
    }
}
