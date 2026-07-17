<?php

namespace App\Filament\Resources\SatuanProdukResource\Pages;

use App\Filament\Resources\SatuanProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSatuanProduks extends ListRecords
{
    protected static string $resource = SatuanProdukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Satuan'),
        ];
    }
}
