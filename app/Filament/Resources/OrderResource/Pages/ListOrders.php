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

            /* --- Bidding (Tahap A) --- */
            'mencari' => Tab::make('Mencari')
                ->icon('heroicon-o-magnifying-glass')
                ->badge(fn () => Order::where('status', Order::STATUS_MENCARI)->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Order::STATUS_MENCARI)),

            'nego' => Tab::make('Nego')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->badge(fn () => Order::where('status', Order::STATUS_NEGO)->count() ?: null)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Order::STATUS_NEGO)),

            'sepakat' => Tab::make('Sepakat')
                ->icon('heroicon-o-hand-thumb-up')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Order::STATUS_SEPAKAT)),

            'berjalan' => Tab::make('Berjalan')
                ->icon('heroicon-o-bolt')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Order::STATUS_BERJALAN)),

            'selesai' => Tab::make('Selesai')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Order::STATUS_SELESAI)),

            'batal' => Tab::make('Batal')
                ->icon('heroicon-o-x-mark')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Order::STATUS_BATAL)),

            /* --- Legacy + Expired + Blocked --- */
            'legacy' => Tab::make('Legacy FCFS')
                ->icon('heroicon-o-archive-box')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    Order::STATUS_PENDING, Order::STATUS_DIAMBIL, Order::STATUS_CANCELLED,
                ])),

            'expired' => Tab::make('Expired')
                ->icon('heroicon-o-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Order::STATUS_EXPIRED)),

            'blocked' => Tab::make('Blocked')
                ->icon('heroicon-o-shield-exclamation')
                ->badge(fn () => Order::where('moderation_status', 'blocked')->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('moderation_status', 'blocked')),
        ];
    }
}
