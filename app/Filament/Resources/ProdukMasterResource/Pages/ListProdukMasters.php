<?php

namespace App\Filament\Resources\ProdukMasterResource\Pages;

use App\Filament\Resources\ProdukMasterResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProdukMasters extends ListRecords
{
    protected static string $resource = ProdukMasterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Produk Master'),
        ];
    }
}
