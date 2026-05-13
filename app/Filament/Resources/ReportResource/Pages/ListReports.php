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
            'semua' => Tab::make('Semua'),

            'pending' => Tab::make('Pending')
                ->icon('heroicon-o-clock')
                ->badge(fn () => Report::pending()->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', Report::STATUS_PENDING)),

            'resolved' => Tab::make('Resolved')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', Report::STATUS_RESOLVED)),

            'dismissed' => Tab::make('Dismissed')
                ->icon('heroicon-o-x-circle')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', Report::STATUS_DISMISSED)),
        ];
    }
}
