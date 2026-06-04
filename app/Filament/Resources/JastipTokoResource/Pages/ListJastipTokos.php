<?php

namespace App\Filament\Resources\JastipTokoResource\Pages;

use App\Filament\Resources\JastipTokoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListJastipTokos extends ListRecords
{
    protected static string $resource = JastipTokoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
