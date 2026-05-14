<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Report;
use App\Models\TopupRequest;
use App\Models\Zasha;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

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
    /** Auto-refresh tiap 2 menit (sebelumnya 30s — terlalu agresif di shared hosting). */
    protected static ?string $pollingInterval = '120s';

    /** Urutan widget di dashboard. */
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // 7 query agregat di-cache selama 60 detik. Dashboard polling tiap
        // 120s berarti maksimal 1 query batch per render (cache miss saja).
        // Trade-off: data delay maks 60s, balasannya DB shared hosting tidak
        // ke-spam tiap admin buka dashboard.
        $s = Cache::remember('admin:overview-stats', 60, function () {
            return [
                'pelangganActive' => Pelanggan::where('status', 'active')->count(),
                'zashaActive'     => Zasha::where('status', 'active')->count(),
                'zashaPending'    => Zasha::where('status', 'pending')->count(),
                'orderToday'      => Order::whereDate('created_at', today())->count(),
                'orderYday'       => Order::whereDate('created_at', today()->subDay())->count(),
                'komisiToday'     => (float) Order::whereDate('matched_at', today())
                    ->where('status', '!=', 'pending')
                    ->sum('komisi'),
                'pendingReports'  => Report::pending()->count(),
                'pendingTopups'   => TopupRequest::pending()->count(),
            ];
        });

        $pelangganActive = $s['pelangganActive'];
        $zashaActive     = $s['zashaActive'];
        $zashaPending    = $s['zashaPending'];
        $orderToday      = $s['orderToday'];
        $orderDelta      = $orderToday - $s['orderYday'];
        $komisiToday     = $s['komisiToday'];
        $pendingReports  = $s['pendingReports'];
        $pendingTopups   = $s['pendingTopups'];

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
