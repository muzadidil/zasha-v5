<?php

namespace App\Http\Controllers\Api\Pelanggan;

use App\Exceptions\AlamatException;
use App\Http\Controllers\Controller;
use App\Models\PelangganAlamat;
use App\Services\PelangganAlamatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Alamat tersimpan pelanggan — API Flutter (auth:sanctum_pelanggan).
 *
 * Service Pattern STRICT: semua logic bisnis (max 5, auto-default, atomic
 * toggle, promote-on-destroy) di PelangganAlamatService. Controller cuma
 * resolve owned-by + validate + format response.
 *
 * Counterpart web Blade: App\Http\Controllers\Pelanggan\AlamatController.
 * Keduanya panggil service yang sama → behavior identik.
 */
class AlamatApiController extends Controller
{
    public function __construct(protected PelangganAlamatService $service)
    {
    }

    /* =========================================================================
     | GET /api/v1/pelanggan/alamats
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $pelanggan = $request->user();

        $alamats = $this->service->list($pelanggan);

        return response()->json([
            'alamats' => $alamats->map(fn (PelangganAlamat $a) => $this->present($a))->all(),
            'max'     => PelangganAlamatService::MAX_ALAMAT_PER_PELANGGAN,
            'total'   => $alamats->count(),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/pelanggan/alamats
     | =======================================================================*/
    public function store(Request $request): JsonResponse
    {
        $pelanggan = $request->user();

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        try {
            $alamat = $this->service->create($pelanggan, $request->only([
                'label', 'alamat', 'lokasi_lat', 'lokasi_lng', 'is_default',
            ]));
        } catch (AlamatException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Alamat "' . $alamat->label . '" berhasil disimpan.',
            'alamat'  => $this->present($alamat),
        ], 201);
    }

    /* =========================================================================
     | PUT /api/v1/pelanggan/alamats/{id}
     | =======================================================================*/
    public function update(Request $request, int $id): JsonResponse
    {
        $pelanggan = $request->user();

        $alamat = $this->findOwnedOr404($pelanggan, $id);
        if ($alamat === null) {
            return response()->json(['message' => 'Alamat tidak ditemukan.'], 404);
        }

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        $alamat = $this->service->update($alamat, $request->only([
            'label', 'alamat', 'lokasi_lat', 'lokasi_lng', 'is_default',
        ]));

        return response()->json([
            'message' => 'Alamat berhasil diperbarui.',
            'alamat'  => $this->present($alamat),
        ]);
    }

    /* =========================================================================
     | DELETE /api/v1/pelanggan/alamats/{id}
     | =======================================================================*/
    public function destroy(Request $request, int $id): JsonResponse
    {
        $pelanggan = $request->user();

        $alamat = $this->findOwnedOr404($pelanggan, $id);
        if ($alamat === null) {
            return response()->json(['message' => 'Alamat tidak ditemukan.'], 404);
        }

        $this->service->destroy($alamat);

        return response()->json(['message' => 'Alamat berhasil dihapus.']);
    }

    /* =========================================================================
     | POST /api/v1/pelanggan/alamats/{id}/default
     | =======================================================================*/
    public function setDefault(Request $request, int $id): JsonResponse
    {
        $pelanggan = $request->user();

        $alamat = $this->findOwnedOr404($pelanggan, $id);
        if ($alamat === null) {
            return response()->json(['message' => 'Alamat tidak ditemukan.'], 404);
        }

        $alamat = $this->service->setDefault($alamat);

        return response()->json([
            'message' => '"' . $alamat->label . '" dijadikan alamat default.',
            'alamat'  => $this->present($alamat),
        ]);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function validateBody(Request $request): ?JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'label'      => ['required', 'string', 'max:50'],
            'alamat'     => ['required', 'string', 'min:5', 'max:500'],
            'lokasi_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return null;
    }

    /**
     * Pakai `findOwnedOr404` (bukan service `loadOwned`) supaya API return
     * 404 JSON yang konsisten — service throw ModelNotFoundException kalau
     * tidak ada, yang di-render Laravel jadi HTML by default.
     */
    private function findOwnedOr404($pelanggan, int $id): ?PelangganAlamat
    {
        return PelangganAlamat::query()
            ->where('id', $id)
            ->where('pelanggan_id', $pelanggan->id)
            ->first();
    }

    private function present(PelangganAlamat $alamat): array
    {
        return [
            'id'         => $alamat->id,
            'label'      => $alamat->label,
            'alamat'     => $alamat->alamat,
            'lokasi_lat' => $alamat->lokasi_lat !== null ? (float) $alamat->lokasi_lat : null,
            'lokasi_lng' => $alamat->lokasi_lng !== null ? (float) $alamat->lokasi_lng : null,
            'is_default' => (bool) $alamat->is_default,
            'created_at' => $alamat->created_at?->toIso8601String(),
            'updated_at' => $alamat->updated_at?->toIso8601String(),
        ];
    }
}
