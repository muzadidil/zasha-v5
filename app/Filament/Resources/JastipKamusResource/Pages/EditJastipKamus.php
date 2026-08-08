<?php

namespace App\Filament\Resources\JastipKamusResource\Pages;

use App\Filament\Resources\JastipKamusResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditJastipKamus extends EditRecord
{
    protected static string $resource = JastipKamusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->requiresConfirmation(),
        ];
    }
}
