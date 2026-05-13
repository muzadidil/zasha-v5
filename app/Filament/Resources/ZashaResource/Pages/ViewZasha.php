<?php

namespace App\Filament\Resources\ZashaResource\Pages;

use App\Filament\Resources\ZashaResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

/**
 * Halaman view read-only untuk Zasha.
 *
 * Berguna saat admin sedang review verifikasi dan tidak ingin
 * mengubah data secara tidak sengaja. Tombol Approve/Reject/Suspend
 * tetap muncul lewat header actions ketika status memungkinkan.
 */
class ViewZasha extends ViewRecord
{
    protected static string $resource = ZashaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
