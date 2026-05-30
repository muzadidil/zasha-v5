<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\ZashaAlamat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Alamat tersimpan zasha (mitra) — API Flutter (auth:sanctum_zasha).
 *
 * Mirror dari Api\Pelanggan\AlamatApiController (shape JSON, validate, present,
 * findOwnedOr404) + logic dari web Mitra\AlamatController (max 5, auto-default
 * alamat pertama, atomic unset default lama, auto-promote tertua saat destroy).
 *
 * Service Pattern lite: logic sederhana inline (ikut precedent web mitra).
 * is_default invariant (max 1 per zasha) di-enforce di sini, atomic dalam
 * DB::transaction.
 */
class AlamatApiController extends Controller
{
    /** Batas alamat per mitra (anti-abuse storage). */
    public const MAX_ALAMAT = 5;

    /* =========================================================================
     | GET /api/v1/zasha/alamats
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $zasha   = $request->user();
        $alamats = $zasha->alamats()->get();

        return response()->json([
            'alamats' => $alamats->map(fn (ZashaAlamat $a) => $this->present($a))->all(),
            'max'     => self::MAX_ALAMAT,
            'total'   => $alamats->count(),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/alamats
     | =======================================================================*/
    public function store(Request $request): JsonResponse
    {
        $zasha = $request->user();

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        if ($zasha->alamats()->count() >= self::MAX_ALAMAT) {
            return response()->json([
                'message' => 'Maksimal ' . self::MAX_ALAMAT . ' alamat tersimpan. Hapus yang tidak terpakai dulu.',
            ], 422);
        }

        $data = $request->only(['label', 'alamat', 'lokasi_lat', 'lokasi_lng', 'is_default']);

        $alamat = DB::transaction(function () use ($zasha, $data) {
            $isDefault = (bool) ($data['is_default'] ?? false);

            // Alamat pertama → otomatis default.
            if ($zasha->alamats()->count() === 0) {
                $isDefault = true;
            }

            if ($isDefault) {
                $zasha->alamats()->where('is_default', true)->update(['is_default' => false]);
            }

            return ZashaAlamat::create([
                'zasha_id'   => $zasha->id,
                'label'      => $data['label'],
                'alamat'     => $data['alamat'],
                'lokasi_lat' => $data['lokasi_lat'] ?? null,
                'lokasi_lng' => $data['lokasi_lng'] ?? null,
                'is_default' => $isDefault,
            ]);
        });

        return response()->json([
            'message' => 'Alamat "' . $alamat->label . '" berhasil disimpan.',
            'alamat'  => $this->present($alamat),
        ], 201);
    }

    /* =========================================================================
     | PUT /api/v1/zasha/alamats/{id}
     | =======================================================================*/
    public function update(Request $request, int $id): JsonResponse
    {
        $zasha  = $request->user();
        $alamat = $this->findOwnedOr404($zasha, $id);
        if ($alamat === null) {
            return response()->json(['message' => 'Alamat tidak ditemukan.'], 404);
        }

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        $data = $request->only(['label', 'alamat', 'lokasi_lat', 'lokasi_lng', 'is_default']);

        $alamat = DB::transaction(function () use ($zasha, $alamat, $data) {
            $isDefault = (bool) ($data['is_default'] ?? false);

            // Flip ke default (sebelumnya bukan) → unset default lama dulu.
            if ($isDefault && ! $alamat->is_default) {
                $zasha->alamats()->where('is_default', true)->update(['is_default' => false]);
            }

            $alamat->update([
                'label'      => $data['label'],
                'alamat'     => $data['alamat'],
                'lokasi_lat' => $data['lokasi_lat'] ?? null,
                'lokasi_lng' => $data['lokasi_lng'] ?? null,
                'is_default' => $isDefault,
            ]);

            return $alamat->refresh();
        });

        return response()->json([
            'message' => 'Alamat berhasil diperbarui.',
            'alamat'  => $this->present($alamat),
        ]);
    }

    /* =========================================================================
     | DELETE /api/v1/zasha/alamats/{id}
     | =======================================================================*/
    public function destroy(Request $request, int $id): JsonResponse
    {
        $zasha  = $request->user();
        $alamat = $this->findOwnedOr404($zasha, $id);
        if ($alamat === null) {
            return response()->json(['message' => 'Alamat tidak ditemukan.'], 404);
        }

        DB::transaction(function () use ($zasha, $alamat) {
            $wasDefault = $alamat->is_default;
            $alamat->delete();

            // Kalau yang dihapus default, promote alamat tertua jadi default.
            if ($wasDefault) {
                $zasha->alamats()->orderBy('created_at')->first()?->update(['is_default' => true]);
            }
        });

        return response()->json(['message' => 'Alamat berhasil dihapus.']);
    }

    /* =========================================================================
     | POST /api/v1/zasha/alamats/{id}/default
     | =======================================================================*/
    public function setDefault(Request $request, int $id): JsonResponse
    {
        $zasha  = $request->user();
        $alamat = $this->findOwnedOr404($zasha, $id);
        if ($alamat === null) {
            return response()->json(['message' => 'Alamat tidak ditemukan.'], 404);
        }

        $alamat = DB::transaction(function () use ($zasha, $alamat) {
            $zasha->alamats()->where('is_default', true)->update(['is_default' => false]);
            $alamat->update(['is_default' => true]);

            return $alamat->refresh();
        });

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
     * Pakai findOwnedOr404 (bukan firstOrFail) supaya API return 404 JSON
     * konsisten, bukan HTML ModelNotFoundException default.
     */
    private function findOwnedOr404($zasha, int $id): ?ZashaAlamat
    {
        return ZashaAlamat::query()
            ->where('id', $id)
            ->where('zasha_id', $zasha->id)
            ->first();
    }

    private function present(ZashaAlamat $alamat): array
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
