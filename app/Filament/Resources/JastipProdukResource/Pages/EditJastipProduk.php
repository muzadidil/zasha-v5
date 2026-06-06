<?php

namespace App\Filament\Resources\JastipProdukResource\Pages;

use App\Filament\Resources\JastipProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditJastipProduk extends EditRecord
{
    protected static string $resource = JastipProdukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
}
