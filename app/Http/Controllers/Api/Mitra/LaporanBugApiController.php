<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Exceptions\BugReportException;
use App\Http\Controllers\Controller;
use App\Models\BugReport;
use App\Models\Zasha;
use App\Services\BugReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * LaporanBugApiController (Mitra) — mirror LaporanApiController pelanggan,
 * tapi guard sanctum_zasha dan reporter_type='zasha'.
 *
 * Reuse tabel bug_reports + BugReportService::create().
 * Tidak ada migration — kolom reporter_type sudah mendukung nilai 'zasha'.
 */
class LaporanBugApiController extends Controller
{
    public function __construct(private readonly BugReportService $service) {}

    /**
     * POST /api/v1/zasha/laporan-bug
     *
     * Body: { kategori, title, deskripsi, severity? }
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kategori'  => ['required', 'string', 'in:' . implode(',', BugReportService::KATEGORI_VALID)],
            'title'     => ['required', 'string', 'min:' . BugReportService::TITLE_MIN, 'max:' . BugReportService::TITLE_MAX],
            'deskripsi' => ['required', 'string', 'min:' . BugReportService::DESKRIPSI_MIN, 'max:' . BugReportService::DESKRIPSI_MAX],
            'severity'  => ['nullable', 'string', 'in:' . implode(',', [BugReport::SEVERITY_LOW, BugReport::SEVERITY_MEDIUM, BugReport::SEVERITY_HIGH, BugReport::SEVERITY_CRITICAL])],
        ]);

        /** @var Zasha $zasha */
        $zasha = $request->user();

        try {
            $report = $this->service->create([
                'reporter_type'    => BugReport::REPORTER_ZASHA,
                'reporter_id'      => $zasha->id,
                'reporter_name'    => $zasha->nama,
                'reporter_contact' => $zasha->hp,
                ...$validated,
            ]);
        } catch (BugReportException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'id'         => $report->id,
            'uuid'       => $report->uuid,
            'status'     => $report->status,
            'created_at' => $report->created_at->toIso8601String(),
        ], 201);
    }
}
