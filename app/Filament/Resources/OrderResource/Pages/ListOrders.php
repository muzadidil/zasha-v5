<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

/**
 * Halaman list Order dengan tab cepat by status.
 * Tab "Pending" dan "Blocked" diutamakan untuk antrian kerja admin.
 */
class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Tambah Order'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),

            'pending' => Tab::make('Pending')
                ->icon('heroicon-o-clock')
                ->badge(fn () => Order::where('status', 'pending')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending')),

            'diambil' => Tab::make('Diambil')
                ->icon('heroicon-o-bolt')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'diambil')),

            'selesai' => Tab::make('Selesai')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'selesai')),

            'expired' => Tab::make('Expired')
                ->icon('heroicon-o-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'expired')),

            'blocked' => Tab::make('Blocked')
                ->icon('heroicon-o-shield-exclamation')
                ->badge(fn () => Order::where('moderation_status', 'blocked')->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('moderation_status', 'blocked')),
        ];
    }
}
