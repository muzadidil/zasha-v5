<?php

namespace App\Filament\Resources\ModerationKeywordResource\Pages;

use App\Filament\Resources\ModerationKeywordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditModerationKeyword extends EditRecord
{
    protected static string $resource = ModerationKeywordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->requiresConfirmation(),
            Actions\ForceDeleteAction::make()->requiresConfirmation(),
            Actions\RestoreAction::make(),
        ];
    }
}
