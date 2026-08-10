<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipWarung;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * CRUD warung (sub-toko fisik) milik toko jastip mitra — API Flutter
 * (auth:sanctum_zasha). Mirror pola Api\Mitra\AlamatApiController.
 *
 * Konteks bisnis: 1 mitra bisa reselling dari BEBERAPA warung fisik berbeda
 * (mis. "Toko Mas Anton" buka 09.00-15.00, "Makki Qohwah" buka 18.00-21.00),
 * masing-masing punya lokasi + jam operasional sendiri. Produk pilih warung
 * asalnya (nullable — kosong = pakai lokasi/jam toko langsung).
 *
 * Lihat docs/fitur/warung-per-produk.md untuk aturan bisnis lengkap.
 */
class WarungApiController extends Controller
{
    /** Batas warung per toko (anti-abuse storage, generous — bisa direvisi). */
    public const MAX_WARUNG = 1000;

    /* =========================================================================
     | GET /api/v1/zasha/toko/warungs
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;
        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $warungs = $toko->warungs()->orderBy('nama')->get();

        return response()->json([
            'warungs' => $warungs->map(fn (JastipWarung $w) => $this->present($w))->all(),
            'max'     => self::MAX_WARUNG,
            'total'   => $warungs->count(),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/warungs
     | =======================================================================*/
    public function store(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;
        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        if ($toko->warungs()->count() >= self::MAX_WARUNG) {
            return response()->json([
                'message' => 'Maksimal ' . self::MAX_WARUNG . ' warung. Hapus yang tidak terpakai dulu.',
            ], 422);
        }

        $data = $request->only(['nama', 'alamat', 'lat', 'lng', 'jam_buka', 'jam_tutup', 'is_aktif']);

        $warung = JastipWarung::create([
            'jastip_toko_id' => $toko->id,
            'nama'           => $data['nama'],
            'alamat'         => $data['alamat'] ?? null,
            'lat'            => $data['lat'] ?? null,
            'lng'            => $data['lng'] ?? null,
            'jam_buka'       => $data['jam_buka'] ?? null,
            'jam_tutup'      => $data['jam_tutup'] ?? null,
            'is_aktif'       => $data['is_aktif'] ?? true,
        ]);

        return response()->json([
            'message' => 'Warung "' . $warung->nama . '" berhasil disimpan.',
            'warung'  => $this->present($warung),
        ], 201);
    }

    /* =========================================================================
     | PUT /api/v1/zasha/toko/warungs/{id}
     | =======================================================================*/
    public function update(Request $request, int $id): JsonResponse
    {
        $toko   = $request->user()->jastipToko;
        $warung = $toko !== null ? $this->findOwnedOr404($toko, $id) : null;
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan.'], 404);
        }

        if (($validationResponse = $this->validateBody($request)) !== null) {
            return $validationResponse;
        }

        $data = $request->only(['nama', 'alamat', 'lat', 'lng', 'jam_buka', 'jam_tutup', 'is_aktif']);

        $warung->update([
            'nama'      => $data['nama'],
            'alamat'    => $data['alamat'] ?? null,
            'lat'       => $data['lat'] ?? null,
            'lng'       => $data['lng'] ?? null,
            'jam_buka'  => $data['jam_buka'] ?? null,
            'jam_tutup' => $data['jam_tutup'] ?? null,
            'is_aktif'  => $data['is_aktif'] ?? $warung->is_aktif,
        ]);

        return response()->json([
            'message' => 'Warung berhasil diperbarui.',
            'warung'  => $this->present($warung->refresh()),
        ]);
    }

    /* =========================================================================
     | DELETE /api/v1/zasha/toko/warungs/{id}
     | =======================================================================*/
    public function destroy(Request $request, int $id): JsonResponse
    {
        $toko   = $request->user()->jastipToko;
        $warung = $toko !== null ? $this->findOwnedOr404($toko, $id) : null;
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan.'], 404);
        }

        // Produk yang masih assign ke warung ini otomatis warung_id -> null
        // (FK nullOnDelete di migration) — fallback ke lokasi/jam toko
        // langsung, TIDAK ikut terhapus.
        $warung->delete();

        return response()->json(['message' => 'Warung berhasil dihapus.']);
    }

    /* =========================================================================
     | Helpers
     | =======================================================================*/

    private function validateBody(Request $request): ?JsonResponse
    {
        // lat/lng WAJIB (2 Agustus 2026) — dulu nullable dengan fallback ke
        // lokasi akun mitra (JastipToko::latEfektif()), yang menyebabkan
        // ongkir dihitung dari lokasi yang salah kalau warung belum diisi
        // koordinatnya. Warung = lokasi fisik tempat mitra jemput barang,
        // TIDAK boleh dianggap "lengkap" tanpa koordinat sendiri.
        $validator = Validator::make($request->all(), [
            'nama'       => ['required', 'string', 'max:150'],
            'alamat'     => ['nullable', 'string', 'max:500'],
            'lat'        => ['required', 'numeric', 'between:-90,90'],
            'lng'        => ['required', 'numeric', 'between:-180,180'],
            'jam_buka'   => ['nullable', 'date_format:H:i'],
            'jam_tutup'  => ['nullable', 'date_format:H:i'],
            'is_aktif'   => ['nullable', 'boolean'],
        ], [
            'lat.required' => 'Lokasi warung wajib diisi — pilih di peta dulu.',
            'lng.required' => 'Lokasi warung wajib diisi — pilih di peta dulu.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return null;
    }

    private function findOwnedOr404($toko, int $id): ?JastipWarung
    {
        return JastipWarung::query()
            ->where('id', $id)
            ->where('jastip_toko_id', $toko->id)
            ->first();
    }

    private function present(JastipWarung $warung): array
    {
        return [
            'id'          => $warung->id,
            'nama'        => $warung->nama,
            'alamat'      => $warung->alamat,
            'lat'         => $warung->lat !== null ? (float) $warung->lat : null,
            'lng'         => $warung->lng !== null ? (float) $warung->lng : null,
            'jam_buka'    => $warung->jam_buka !== null ? substr($warung->jam_buka, 0, 5) : null,
            'jam_tutup'   => $warung->jam_tutup !== null ? substr($warung->jam_tutup, 0, 5) : null,
            'sedang_buka' => $warung->sedangBuka(),
            'is_aktif'    => (bool) $warung->is_aktif,
            'created_at'  => $warung->created_at?->toIso8601String(),
            'updated_at'  => $warung->updated_at?->toIso8601String(),
        ];
    }
}
