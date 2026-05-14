<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export Order ke Excel — admin Zasha untuk akunting/laporan bulanan.
 *
 * Penggunaan: di OrderResource action header `Export` atau bulk action.
 * Konstruktor terima Builder query agar bisa dipakai untuk seluruh data
 * atau filtered subset (lihat OrderResource).
 *
 * Catatan format kolom:
 *  - Budget, Komisi: format Rp (number, bukan currency Excel — agar
 *    bisa di-sum dengan aman di Excel formula)
 *  - Status: text, jangan auto-detect
 *  - UUID: text supaya angka panjang tidak ke-scientific
 */
class OrderExport implements
    FromQuery,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithColumnFormatting,
    WithTitle,
    ShouldAutoSize
{
    public function __construct(protected ?Builder $query = null)
    {
    }

    public function query(): Builder
    {
        return ($this->query ?? Order::query())
            ->with(['pelanggan:id,nama,hp', 'zasha:id,nama,hp', 'kategoriRef:id,nama'])
            ->latest('created_at');
    }

    public function headings(): array
    {
        return [
            'UUID',
            'Tanggal Order',
            'Kategori',
            'Deskripsi',
            'Pelanggan',
            'HP Pelanggan',
            'Mitra (Zasha)',
            'HP Mitra',
            'Budget (Rp)',
            'Komisi (Rp)',
            'Metode Bayar',
            'Status',
            'Tier Required',
            'Diambil At',
            'Selesai/Updated At',
        ];
    }

    public function map($order): array
    {
        return [
            $order->uuid,
            $order->created_at?->format('Y-m-d H:i'),
            $order->kategoriRef?->nama ?? $order->kategori,
            $order->deskripsi,
            $order->pelanggan?->nama ?? '-',
            $order->pelanggan?->hp ?? '-',
            $order->zasha?->nama ?? '-',
            $order->zasha?->hp ?? '-',
            (float) $order->budget,
            (float) $order->komisi,
            strtoupper(str_replace('_', ' ', (string) $order->metode_bayar)),
            ucfirst((string) $order->status),
            'Tier '.$order->tier_required,
            $order->matched_at?->format('Y-m-d H:i') ?? '-',
            $order->updated_at?->format('Y-m-d H:i') ?? '-',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'I' => NumberFormat::FORMAT_NUMBER, // Budget
            'J' => NumberFormat::FORMAT_NUMBER, // Komisi
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            // Header bold + navy bg + white text
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2F65']],
            ],
        ];
    }

    public function title(): string
    {
        return 'Orders';
    }
}
