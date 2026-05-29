<?php

namespace App\Http\Controllers\Api\Pelanggan;

use App\Exceptions\BugReportException;
use App\Http\Controllers\Controller;
use App\Services\BugReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Laporan API — Lapor Penyalahgunaan + Lapor Bug dari pelanggan
 * (auth:sanctum_pelanggan).
 *
 * Satu endpoint, dua jenis laporan beda via field `kategori`:
 *   - abuse : penyalahgunaan platform (spam, penipuan, konten ilegal, dst)
 *   - bug   : bug aplikasi (UI rusak, error, fitur tidak jalan)
 *
 * Service Pattern STRICT: insert ke tabel `bug_reports` lewat
 * BugReportService. Controller cuma resolve user + validate + format
 * response.
 *
 * Anti-spam: throttle 5/jam per user di route definition.
 */
class LaporanApiController extends Controller
{
    public function __construct(protected BugReportService $service)
    {
    }

    /**
     * POST /api/v1/pelanggan/laporan
     *
     * Body:
     *   kategori   : 'abuse' | 'bug'                  (required)
     *   title      : string 3–200                      (required)
     *   deskripsi  : string 10–5000                    (required)
     *   severity   : 'low'|'medium'|'high'|'critical'  (optional, default 'low')
     *
     * Response 201:
     *   { id, uuid, status, created_at }
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'kategori'  => ['required', 'string', 'in:abuse,bug'],
            'title'     => ['required', 'string', 'min:3', 'max:200'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:5000'],
            'severity'  => ['nullable', 'string', 'in:low,medium,high,critical'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $p = $request->user();

        try {
            $bug = $this->service->create([
                'reporter_id'      => (int) $p->id,
                'reporter_name'    => $p->nama,
                'reporter_contact' => $p->hp,
                'kategori'         => $request->string('kategori')->toString(),
                'title'            => $request->string('title')->toString(),
                'deskripsi'        => $request->string('deskripsi')->toString(),
                'severity'         => $request->input('severity'),
            ]);
        } catch (BugReportException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'id'         => (int) $bug->id,
            'uuid'       => (string) $bug->uuid,
            'status'     => (string) $bug->status,
            'created_at' => $bug->created_at?->toIso8601String(),
        ], 201);
    }
}
