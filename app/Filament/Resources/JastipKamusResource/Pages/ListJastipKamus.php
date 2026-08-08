<?php

namespace App\Filament\Resources\JastipKamusResource\Pages;

use App\Filament\Resources\JastipKamusResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListJastipKamus extends ListRecords
{
    protected static string $resource = JastipKamusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
