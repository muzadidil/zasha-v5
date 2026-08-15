<?php

namespace App\Filament\Resources\ProdukMasterResource\Pages;

use App\Filament\Resources\ProdukMasterResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProdukMaster extends EditRecord
{
    protected static string $resource = ProdukMasterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->requiresConfirmation(),
            Actions\ForceDeleteAction::make()->requiresConfirmation(),
            Actions\RestoreAction::make(),
        ];
    }
}
