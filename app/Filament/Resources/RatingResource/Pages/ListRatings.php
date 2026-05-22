<?php

namespace App\Filament\Resources\RatingResource\Pages;

use App\Filament\Resources\RatingResource;
use App\Models\Rating;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListRatings extends ListRecords
{
    protected static string $resource = RatingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Rating Manual'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),

            'pelanggan_to_zasha' => Tab::make('Pelanggan → Zasha')
                ->icon('heroicon-o-arrow-right')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('from_type', Rating::FROM_PELANGGAN)),

            'zasha_to_pelanggan' => Tab::make('Zasha → Pelanggan')
                ->icon('heroicon-o-arrow-left')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('from_type', Rating::FROM_ZASHA)),

            'low' => Tab::make('Rating Rendah (≤ 2 ★)')
                ->icon('heroicon-o-exclamation-triangle')
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('bintang', '<=', 2)),
        ];
    }
}
