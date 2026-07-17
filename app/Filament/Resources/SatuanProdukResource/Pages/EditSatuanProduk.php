<?php

namespace App\Filament\Resources\SatuanProdukResource\Pages;

use App\Filament\Resources\SatuanProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSatuanProduk extends EditRecord
{
    protected static string $resource = SatuanProdukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->requiresConfirmation(),
        ];
    }
}
