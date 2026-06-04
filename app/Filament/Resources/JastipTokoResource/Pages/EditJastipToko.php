<?php

namespace App\Filament\Resources\JastipTokoResource\Pages;

use App\Filament\Resources\JastipTokoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditJastipToko extends EditRecord
{
    protected static string $resource = JastipTokoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
}
