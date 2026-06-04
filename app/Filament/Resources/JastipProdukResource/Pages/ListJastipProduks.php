<?php

namespace App\Filament\Resources\JastipProdukResource\Pages;

use App\Filament\Resources\JastipProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListJastipProduks extends ListRecords
{
    protected static string $resource = JastipProdukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
