<?php

namespace App\Services;

use App\Exceptions\ReportException;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;
use App\Models\Report;
use App\Models\Zasha;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ReportService — operasi laporan pelanggaran (lapis 3 moderasi).
 *
 * Caller (Controller / Filament) hanya boleh memanggil method di service
 * ini, tidak boleh insert/update tabel `reports` langsung (Service Pattern).
 */
class ReportService
{
    /* =========================================================================
     | 1. CREATE REPORT
     | =======================================================================*/

    /**
     * Buat laporan baru dari pelapor (pelanggan/zasha) terhadap target.
     *
     * @throws ReportException
     */
    public function createReport(
        string $reporterType,
        int $reporterId,
        string $targetType,
        int $targetId,
        string $kategori,
        string $deskripsi,
    ): Report {
        // (a) Validasi jenis
        if (! in_array($reporterType, [Report::REPORTER_PELANGGAN, Report::REPORTER_ZASHA], true)) {
            throw ReportException::reporterTidakValid($reporterType);
        }
        if (! in_array($targetType, [
            Report::TARGET_ORDER, Report::TARGET_RATING,
            Report::TARGET_PELANGGAN, Report::TARGET_ZASHA,
        ], true)) {
            throw ReportException::targetTidakValid($targetType);
        }
        if (! in_array($kategori, Report::KATEGORI_VALID, true)) {
            throw ReportException::kategoriTidakValid($kategori);
        }

        // (b) Target harus ada di DB (anti laporan ke ID gaib)
        if (! $this->targetExists($targetType, $targetId)) {
            throw ReportException::targetTidakDitemukan($targetType, $targetId);
        }

        // (c) Pelapor tidak boleh melaporkan dirinya sendiri
        if ($this->isReportingSelf($reporterType, $reporterId, $targetType, $targetId)) {
            throw ReportException::reporterAdalahTarget();
        }

        // (d) Anti-duplikat (1 user × 1 target = 1 laporan)
        $exists = Report::query()
            ->byReporter($reporterType, $reporterId)
            ->forTarget($targetType, $targetId)
            ->exists();
        if ($exists) {
            throw ReportException::sudahPernahLapor();
        }

        return Report::create([
            'reporter_type' => $reporterType,
            'reporter_id'   => $reporterId,
            'target_type'   => $targetType,
            'target_id'     => $targetId,
            'kategori'      => $kategori,
            'deskripsi'     => $deskripsi,
            'status'        => Report::STATUS_PENDING,
        ]);
    }

    /* =========================================================================
     | 2. RESOLVE / DISMISS
     | =======================================================================*/

    /**
     * Tandai report sudah ditindaklanjuti.
     *
     * @throws ReportException
     */
    public function resolveReport(Report $report, ?int $adminUserId, string $resolusi): Report
    {
        if (! $report->isPending()) {
            throw ReportException::bukanPending($report->status);
        }

        return DB::transaction(function () use ($report, $adminUserId, $resolusi) {
            $report->forceFill([
                'status'      => Report::STATUS_RESOLVED,
                'resolusi'    => $resolusi,
                'resolved_by' => $adminUserId,
                'resolved_at' => now(),
            ])->save();

            return $report->refresh();
        });
    }

    /**
     * Tolak/abaikan laporan yang tidak valid.
     *
     * @throws ReportException
     */
    public function dismissReport(Report $report, ?int $adminUserId, string $alasan): Report
    {
        if (! $report->isPending()) {
            throw ReportException::bukanPending($report->status);
        }

        return DB::transaction(function () use ($report, $adminUserId, $alasan) {
            $report->forceFill([
                'status'      => Report::STATUS_DISMISSED,
                'resolusi'    => $alasan,
                'resolved_by' => $adminUserId,
                'resolved_at' => now(),
            ])->save();

            return $report->refresh();
        });
    }

    /* =========================================================================
     | 3. QUERIES
     | =======================================================================*/

    /** Antrian admin: laporan pending, paling lama dulu. */
    public function getPendingReports(): Collection
    {
        return Report::query()
            ->pending()
            ->orderBy('created_at')
            ->get();
    }

    /** Berapa kali target tertentu dilaporkan. */
    public function countReportsForTarget(string $targetType, int $targetId): int
    {
        return Report::query()
            ->forTarget($targetType, $targetId)
            ->count();
    }

    /* =========================================================================
     | Helpers privat
     | =======================================================================*/

    private function targetExists(string $type, int $id): bool
    {
        $model = match ($type) {
            Report::TARGET_ORDER     => Order::class,
            Report::TARGET_RATING    => Rating::class,
            Report::TARGET_PELANGGAN => Pelanggan::class,
            Report::TARGET_ZASHA     => Zasha::class,
            default                  => null,
        };

        if ($model === null) {
            return false;
        }

        return $model::query()->whereKey($id)->exists();
    }

    /**
     * Cek apakah pelapor melaporkan dirinya sendiri (pelanggan→pelanggan, zasha→zasha).
     *
     * Catatan: tidak men-cek lewat order (pelanggan melaporkan order miliknya sendiri
     * masih valid, mungkin untuk menarik order tertentu — keputusan domain).
     */
    private function isReportingSelf(string $reporterType, int $reporterId, string $targetType, int $targetId): bool
    {
        if ($reporterType === Report::REPORTER_PELANGGAN && $targetType === Report::TARGET_PELANGGAN) {
            return $reporterId === $targetId;
        }
        if ($reporterType === Report::REPORTER_ZASHA && $targetType === Report::TARGET_ZASHA) {
            return $reporterId === $targetId;
        }
        return false;
    }
}
