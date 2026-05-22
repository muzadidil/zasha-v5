<?php

namespace App\Filament\Resources\TopupRequestResource\Pages;

use App\Filament\Resources\TopupRequestResource;
use App\Models\TopupRequest;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListTopupRequests extends ListRecords
{
    protected static string $resource = TopupRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Topup Manual'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),

            'pending' => Tab::make('Pending')
                ->icon('heroicon-o-clock')
                ->badge(fn () => TopupRequest::pending()->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TopupRequest::STATUS_PENDING)),

            'paid' => Tab::make('Paid')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TopupRequest::STATUS_PAID)),

            'failed' => Tab::make('Failed')
                ->icon('heroicon-o-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TopupRequest::STATUS_FAILED)),

            'expired' => Tab::make('Expired')
                ->icon('heroicon-o-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TopupRequest::STATUS_EXPIRED)),

            'reversed' => Tab::make('Reversed')
                ->icon('heroicon-o-arrow-uturn-left')
                ->badge(fn () => TopupRequest::reversed()->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TopupRequest::STATUS_REVERSED)),
        ];
    }
}
