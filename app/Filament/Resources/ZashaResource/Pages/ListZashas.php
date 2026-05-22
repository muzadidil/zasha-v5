<?php

namespace App\Filament\Resources\ZashaResource\Pages;

use App\Filament\Resources\ZashaResource;
use App\Models\Zasha;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

/**
 * Halaman list Zasha dengan tab filter cepat by status.
 * Tab "Pending" diutamakan karena merupakan antrian kerja admin verifikasi.
 */
class ListZashas extends ListRecords
{
    protected static string $resource = ZashaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Zasha'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),

            'pending' => Tab::make('Pending Verifikasi')
                ->icon('heroicon-o-clock')
                ->badge(fn () => Zasha::where('status', 'pending')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending')),

            'active' => Tab::make('Aktif')
                ->icon('heroicon-o-check-badge')
                ->badge(fn () => Zasha::where('status', 'active')->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active')),

            'suspended' => Tab::make('Suspended')
                ->icon('heroicon-o-pause-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'suspended')),

            'blacklisted' => Tab::make('Blacklisted')
                ->icon('heroicon-o-no-symbol')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'blacklisted')),
        ];
    }
}
