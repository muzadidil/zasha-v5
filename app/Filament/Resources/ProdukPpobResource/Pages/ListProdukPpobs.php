<?php

namespace App\Filament\Resources\ProdukPpobResource\Pages;

use App\Filament\Resources\ProdukPpobResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProdukPpobs extends ListRecords
{
    protected static string $resource = ProdukPpobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sync')
                ->label('Sync dari Digiflazz')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Sync produk dari Digiflazz?')
                ->modalDescription('Harga modal & status stok akan diperbarui. Markup dan status aktif yang sudah diisi admin TIDAK akan tertimpa.')
                ->action(fn () => ProdukPpobResource::runSync()),
        ];
    }
}
