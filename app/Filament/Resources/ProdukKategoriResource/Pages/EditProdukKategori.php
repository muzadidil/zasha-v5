<?php

namespace App\Filament\Resources\ProdukKategoriResource\Pages;

use App\Filament\Resources\ProdukKategoriResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProdukKategori extends EditRecord
{
    protected static string $resource = ProdukKategoriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->requiresConfirmation(),
            Actions\ForceDeleteAction::make()->requiresConfirmation(),
            Actions\RestoreAction::make(),
        ];
    }
}
