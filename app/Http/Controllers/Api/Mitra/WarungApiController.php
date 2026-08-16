<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipWarung;
use App\Services\DistanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * CRUD + search/gabung Warung Master — API Flutter (auth:sanctum_zasha).
 * Mirror pola Api\Mitra\AlamatApiController.
 *
 * Konteks bisnis (refactor 16 Agustus 2026 — lihat
 * solution_and_problem/sub/2.1-warung-master-backend.md): warung fisik
 * adalah data SHARED antar mitra (many-to-many via jastip_toko_warung),
 * bukan lagi milik eksklusif 1 toko. Alur wajib: cari & pilih warung
 * existing dulu (search()), baru "gabung" (join()) atau "buat baru"
 * (store() — otomatis jadi anggota pertama). Produk boleh sama persis
 * antar warung berbeda, yang tidak boleh duplikat cuma DATA warungnya.
 *
 * Lihat docs/fitur/warung-per-produk.md untuk aturan bisnis produk.
 */
class WarungApiController extends Controller
{
    /** Batas warung per toko (anti-abuse storage, generous — bisa direvisi). */
    public const MAX_WARUNG = 1000;

    /**
     * Radius (meter) untuk anggap warung existing "sama" saat search —
     * default masuk akal (belum keputusan final user, lihat bagian
     * "Pertanyaan balik" di file sub-tugas 2.1). Dipakai bareng LIKE nama
     * supaya tidak match nama sama tapi beda kota.
     */
    private const SEARCH_RADIUS_METER = 100;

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
     | GET /api/v1/zasha/warungs/search?nama=...&lat=...&lng=...
     |
     | Alur "cari & pilih dulu, baru isi produk" — dipanggil SEBELUM store()
     | supaya mitra tidak bikin baris warung baru untuk warung fisik yang
     | sudah ada. Filter nama (LIKE) DAN radius lokasi sekaligus supaya
     | tidak match nama sama tapi beda kota (mis. dua "Warung Bu Asri" di
     | kota berbeda).
     | =======================================================================*/
    public function search(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:150'],
            'lat'  => ['required', 'numeric', 'between:-90,90'],
            'lng'  => ['required', 'numeric', 'between:-180,180'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $nama = (string) $request->input('nama');
        $lat  = (float) $request->input('lat');
        $lng  = (float) $request->input('lng');

        $distance = app(DistanceService::class);

        $kandidat = JastipWarung::query()
            ->where('nama', 'like', '%' . $nama . '%')
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->get();

        $hasil = $kandidat
            ->filter(function (JastipWarung $w) use ($distance, $lat, $lng) {
                $meter = $distance->haversineKm($lat, $lng, (float) $w->lat, (float) $w->lng) * 1000;

                return $meter <= self::SEARCH_RADIUS_METER;
            })
            ->values();

        return response()->json([
            'warungs' => $hasil->map(fn (JastipWarung $w) => $this->present($w))->all(),
            'radius_meter' => self::SEARCH_RADIUS_METER,
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/warungs/{id}/gabung — "gabung" ke warung existing.
     |
     | TIDAK membuat row jastip_warung baru — cuma insert pivot
     | jastip_toko_warung (toko ini + warung yang dipilih).
     | =======================================================================*/
    public function join(Request $request, int $id): JsonResponse
    {
        $toko = $request->user()->jastipToko;
        if ($toko === null) {
            return response()->json(['message' => 'Anda tidak memiliki toko jastip.'], 403);
        }

        $warung = JastipWarung::find($id);
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan.'], 404);
        }

        if ($toko->warungs()->count() >= self::MAX_WARUNG) {
            return response()->json([
                'message' => 'Maksimal ' . self::MAX_WARUNG . ' warung. Hapus yang tidak terpakai dulu.',
            ], 422);
        }

        $toko->warungs()->syncWithoutDetaching([$warung->id]);

        return response()->json([
            'message' => 'Berhasil gabung ke warung "' . $warung->nama . '".',
            'warung'  => $this->present($warung),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/warungs
     |
     | "Buat baru" — flow dipakai kalau search() tidak menemukan warung yang
     | cocok. Toko pembuat otomatis jadi anggota pertama (pivot) warung itu.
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
            'nama'           => $data['nama'],
            'alamat'         => $data['alamat'] ?? null,
            'lat'            => $data['lat'] ?? null,
            'lng'            => $data['lng'] ?? null,
            'jam_buka'       => $data['jam_buka'] ?? null,
            'jam_tutup'      => $data['jam_tutup'] ?? null,
            'is_aktif'       => $data['is_aktif'] ?? true,
        ]);

        $toko->warungs()->attach($warung->id);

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
     |
     | Warung sekarang shared antar toko — "hapus" dari sisi 1 toko berarti
     | LEPAS (detach pivot), bukan hapus datanya warung, KECUALI toko ini
     | anggota terakhir (baru soft-delete row jastip_warung-nya juga, biar
     | tidak ada warung yatim di database).
     | =======================================================================*/
    public function destroy(Request $request, int $id): JsonResponse
    {
        $toko   = $request->user()->jastipToko;
        $warung = $toko !== null ? $this->findOwnedOr404($toko, $id) : null;
        if ($warung === null) {
            return response()->json(['message' => 'Warung tidak ditemukan.'], 404);
        }

        $toko->warungs()->detach($warung->id);

        if ($warung->tokos()->count() === 0) {
            // Produk yang masih assign ke warung ini otomatis warung_id ->
            // null (FK nullOnDelete di migration) — fallback ke lokasi/jam
            // toko langsung, TIDAK ikut terhapus.
            $warung->delete();
        }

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

    /**
     * "Owned" sekarang berarti "toko ini anggota warung itu" (pivot), bukan
     * lagi pemilik eksklusif — siapa saja yang gabung boleh update/delete
     * untuk saat ini (lihat bagian 3 "Siapa boleh edit" di file sub-tugas
     * 2.1 — permission granular BELUM diputuskan user).
     */
    private function findOwnedOr404($toko, int $id): ?JastipWarung
    {
        return $toko->warungs()->where('jastip_warung.id', $id)->first();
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
