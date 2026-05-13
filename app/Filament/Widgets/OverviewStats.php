<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Report;
use App\Models\TopupRequest;
use App\Models\Zasha;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Dashboard widget: ringkasan health system Zasha.
 *
 * Menampilkan 6 KPI:
 *  - Total Pelanggan aktif
 *  - Total Zasha aktif (+ pending verifikasi sebagai trigger)
 *  - Order hari ini (+ delta vs kemarin)
 *  - Komisi terkumpul hari ini
 *  - Pending Report
 *  - Pending Topup
 */
class OverviewStats extends BaseWidget
{
    /** Auto-refresh interval (cocok untuk dashboard live). */
    protected static ?string $pollingInterval = '30s';

    /** Urutan widget di dashboard. */
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // === Pelanggan ===
        $pelangganActive = Pelanggan::where('status', 'active')->count();

        // === Zasha ===
        $zashaActive  = Zasha::where('status', 'active')->count();
        $zashaPending = Zasha::where('status', 'pending')->count();

        // === Order hari ini vs kemarin ===
        $orderToday = Order::whereDate('created_at', today())->count();
        $orderYday  = Order::whereDate('created_at', today()->subDay())->count();
        $orderDelta = $orderToday - $orderYday;

        // === Komisi hari ini ===
        $komisiToday = (float) Order::whereDate('matched_at', today())
            ->where('status', '!=', 'pending')
            ->sum('komisi');

        // === Antrian admin ===
        $pendingReports = Report::pending()->count();
        $pendingTopups  = TopupRequest::pending()->count();

        return [
            Stat::make('Pelanggan Aktif', number_format($pelangganActive, 0, ',', '.'))
                ->description('Total pelanggan aktif')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success')
                ->icon('heroicon-o-user-circle'),

            Stat::make('Zasha Aktif', number_format($zashaActive, 0, ',', '.'))
                ->description($zashaPending > 0
                    ? "+{$zashaPending} menunggu verifikasi"
                    : 'Tidak ada antrian verifikasi')
                ->descriptionIcon($zashaPending > 0 ? 'heroicon-m-clock' : 'heroicon-m-check-badge')
                ->color($zashaPending > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-identification'),

            Stat::make('Order Hari Ini', number_format($orderToday, 0, ',', '.'))
                ->description($orderDelta >= 0
                    ? "+{$orderDelta} dari kemarin"
                    : "{$orderDelta} dari kemarin")
                ->descriptionIcon($orderDelta >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($orderDelta >= 0 ? 'success' : 'danger')
                ->icon('heroicon-o-clipboard-document-list'),

            Stat::make('Komisi Hari Ini', 'Rp '.number_format($komisiToday, 0, ',', '.'))
                ->description('Total komisi 5% terkumpul')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->icon('heroicon-o-currency-dollar'),

            Stat::make('Report Pending', number_format($pendingReports, 0, ',', '.'))
                ->description($pendingReports > 0 ? 'Butuh review admin' : 'Bersih')
                ->descriptionIcon($pendingReports > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($pendingReports > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-flag'),

            Stat::make('Topup Pending', number_format($pendingTopups, 0, ',', '.'))
                ->description($pendingTopups > 0 ? 'Menunggu konfirmasi pembayaran' : 'Tidak ada antrian')
                ->descriptionIcon($pendingTopups > 0 ? 'heroicon-m-clock' : 'heroicon-m-check-circle')
                ->color($pendingTopups > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-credit-card'),
        ];
    }
}
