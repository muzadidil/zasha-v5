<?php

namespace App\Filament\Resources\AppReleaseResource\Pages;

use App\Filament\Resources\AppReleaseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAppRelease extends EditRecord
{
    protected static string $resource = AppReleaseResource::class;

    // Tombol "Hapus" dihilangkan — baris tidak boleh dihapus dari UI.
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Kembali')
                ->url(static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
