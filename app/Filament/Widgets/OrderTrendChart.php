<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Line chart trend order + komisi 30 hari terakhir.
 *
 * Filter buttons memungkinkan ganti rentang (7 / 30 / 90 hari).
 */
class OrderTrendChart extends ChartWidget
{
    protected static ?string $heading = 'Trend Order & Komisi';

    protected static ?int $sort = 2;

    /** Chart full width di dashboard. */
    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '320px';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return [
            '7'  => '7 Hari',
            '30' => '30 Hari',
            '90' => '90 Hari',
        ];
    }

    protected function getData(): array
    {
        $days = (int) ($this->filter ?? 30);
        $from = today()->subDays($days - 1); // termasuk hari ini

        // === Aggregasi per tanggal (DB groupBy untuk efisiensi) ===
        $rows = Order::query()
            ->selectRaw('DATE(created_at) as tgl, COUNT(*) as total_order, SUM(komisi) as total_komisi')
            ->whereDate('created_at', '>=', $from)
            ->groupBy('tgl')
            ->orderBy('tgl')
            ->get()
            ->keyBy('tgl');

        // === Fill missing dates dengan 0 supaya chart tidak gap ===
        $labels = [];
        $orderCounts = [];
        $komisiTotals = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i);
            $key  = $date->toDateString();
            $row  = $rows->get($key);

            $labels[]       = $date->format('d M');
            $orderCounts[]  = (int) ($row->total_order ?? 0);
            $komisiTotals[] = (float) ($row->total_komisi ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Jumlah Order',
                    'data'            => $orderCounts,
                    'borderColor'     => 'rgb(16, 185, 129)',  // emerald-500
                    'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                    'tension'         => 0.35,
                    'fill'            => true,
                    'yAxisID'         => 'y',
                ],
                [
                    'label'           => 'Komisi (Rp)',
                    'data'            => $komisiTotals,
                    'borderColor'     => 'rgb(245, 158, 11)',  // amber-500
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'borderDash'      => [4, 4],
                    'tension'         => 0.35,
                    'fill'            => false,
                    'yAxisID'         => 'y1',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * Dual-axis: kiri jumlah order, kanan nominal komisi.
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['position' => 'top'],
            ],
            'scales' => [
                'y' => [
                    'type'     => 'linear',
                    'position' => 'left',
                    'title'    => ['display' => true, 'text' => 'Order'],
                    'beginAtZero' => true,
                ],
                'y1' => [
                    'type'     => 'linear',
                    'position' => 'right',
                    'title'    => ['display' => true, 'text' => 'Komisi (Rp)'],
                    'beginAtZero' => true,
                    'grid'     => ['drawOnChartArea' => false],
                ],
            ],
        ];
    }
}
