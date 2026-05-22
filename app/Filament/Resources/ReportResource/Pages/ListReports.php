<?php

namespace App\Filament\Resources\ReportResource\Pages;

use App\Filament\Resources\ReportResource;
use App\Models\Report;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Report'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(fn () => Report::count()),

            'pelanggan' => Tab::make('Lapor Pelanggan')
                ->icon('heroicon-o-user')
                ->badge(fn () => Report::where('target_type', Report::TARGET_PELANGGAN)->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('target_type', Report::TARGET_PELANGGAN)),

            'mitra' => Tab::make('Lapor Mitra')
                ->icon('heroicon-o-briefcase')
                ->badge(fn () => Report::where('target_type', Report::TARGET_ZASHA)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('target_type', Report::TARGET_ZASHA)),

            'pending' => Tab::make('Pending')
                ->icon('heroicon-o-clock')
                ->badge(fn () => Report::pending()->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Report::STATUS_PENDING)),

            'resolved' => Tab::make('Resolved')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Report::STATUS_RESOLVED)),

            'dismissed' => Tab::make('Dismissed')
                ->icon('heroicon-o-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Report::STATUS_DISMISSED)),
        ];
    }
}
