<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\OrderTrendChart;
use App\Filament\Widgets\OverviewStats;
use App\Filament\Widgets\PendingZashaTable;
use App\Filament\Widgets\RecentOrdersTable;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Custom Dashboard untuk Zasha Tower.
 *
 * Layout:
 *  1. Stats overview (6 KPI cards)
 *  2. Order & komisi trend chart (30 hari default)
 *  3. Order terbaru (10)
 *  4. Antrian verifikasi zasha
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationIcon = 'heroicon-o-home';

    public function getColumns(): int|string|array
    {
        return [
            'default' => 1,
            'sm'      => 2,
            'lg'      => 3,
        ];
    }

    public function getWidgets(): array
    {
        return [
            OverviewStats::class,
            OrderTrendChart::class,
            RecentOrdersTable::class,
            PendingZashaTable::class,
        ];
    }
}
