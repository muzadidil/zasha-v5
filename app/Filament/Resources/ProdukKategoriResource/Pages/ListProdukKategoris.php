<?php

namespace App\Filament\Resources\ProdukKategoriResource\Pages;

use App\Filament\Resources\ProdukKategoriResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProdukKategoris extends ListRecords
{
    protected static string $resource = ProdukKategoriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Kategori Produk'),
        ];
    }
}
