<?php

namespace App\Filament\Resources\ZashaResource\Pages;

use App\Filament\Resources\ZashaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditZasha extends EditRecord
{
    protected static string $resource = ZashaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()->requiresConfirmation(),
            Actions\ForceDeleteAction::make()->requiresConfirmation(),
            Actions\RestoreAction::make(),
        ];
    }
}
