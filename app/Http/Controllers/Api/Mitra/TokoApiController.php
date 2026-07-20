<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipToko;
use App\Services\ProdukImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * TokoApiController — toggle buka/tutup + jam operasional + foto profil/
 * cover toko jastip milik mitra login.
 *
 * Terpisah dari ProdukApiController karena guard-nya beda: di sini cukup
 * mitra punya jastipToko (tanpa syarat boleh_kelola_produk, yang itu izin
 * khusus kelola produk — bukan syarat buka/tutup toko / jam operasional /
 * foto toko).
 */
class TokoApiController extends Controller
{
    /* =========================================================================
     | PATCH /api/v1/zasha/toko/toggle-aktif — toggle status buka/tutup toko
     | =======================================================================*/
    public function toggleAktif(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;

        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko.',
            ], 404);
        }

        $toko->update(['is_aktif' => ! $toko->is_aktif]);

        return response()->json(['is_aktif' => $toko->is_aktif]);
    }

    /* =========================================================================
     | GET /api/v1/zasha/toko — profil toko milik mitra login (jam operasional,
     | foto, dkk). Dipakai app mitra buat prefill form jam operasional &
     | halaman Pengaturan Toko.
     | =======================================================================*/
    public function show(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;

        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko.',
            ], 404);
        }

        return response()->json($this->presentToko($toko));
    }

    /* =========================================================================
     | PUT /api/v1/zasha/toko/jam-operasional — mitra atur sendiri jam buka/
     | tutup tokonya. Null/kosong di salah satu/keduanya = toko dianggap
     | buka 24 jam (konsisten dengan behavior Filament & JastipToko::sedangBuka()).
     | =======================================================================*/
    public function updateJamOperasional(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;

        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko.',
            ], 404);
        }

        $validated = $request->validate([
            'jam_buka'  => ['nullable', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'date_format:H:i'],
        ], [
            'jam_buka.date_format'  => 'Format jam buka tidak valid.',
            'jam_tutup.date_format' => 'Format jam tutup tidak valid.',
        ]);

        $toko->update([
            'jam_buka'  => $validated['jam_buka'] ?? null,
            'jam_tutup' => $validated['jam_tutup'] ?? null,
        ]);

        return response()->json([
            'message' => 'Jam operasional berhasil diperbarui.',
            'toko'    => $this->presentToko($toko),
        ]);
    }

    /* =========================================================================
     | PUT /api/v1/zasha/toko/tarif — mitra atur sendiri tarif ongkir per km.
     | Dibaca LANGSUNG (tanpa cache) oleh JastipOrderApiController::estimasiOngkir
     | & MitraJastipOrderController — perubahan langsung berlaku untuk order
     | berikutnya. Null/kosong = ongkir diurus di luar app / flat rate
     | (fallback Rp 10.000 di kalkulasi, lihat catatan di kedua controller itu).
     | =======================================================================*/
    public function updateTarif(Request $request): JsonResponse
    {
        $toko = $request->user()->jastipToko;

        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko.',
            ], 404);
        }

        $validated = $request->validate([
            'tarif_per_km' => ['nullable', 'numeric', 'min:0', 'max:50000'],
        ], [
            'tarif_per_km.numeric' => 'Tarif per km harus berupa angka.',
            'tarif_per_km.min'     => 'Tarif per km tidak boleh negatif.',
            'tarif_per_km.max'     => 'Tarif per km maksimal Rp 50.000.',
        ]);

        $toko->update([
            'tarif_per_km' => $validated['tarif_per_km'] ?? null,
        ]);

        return response()->json([
            'message' => 'Tarif ongkir berhasil diperbarui.',
            'toko'    => $this->presentToko($toko),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/foto — mitra ganti foto profil/logo toko
     | sendiri. Sebelumnya cuma bisa diisi admin lewat Filament.
     | =======================================================================*/
    public function uploadFoto(Request $request, ProdukImageService $imageService): JsonResponse
    {
        return $this->uploadFotoField($request, $imageService, 'foto');
    }

    /* =========================================================================
     | POST /api/v1/zasha/toko/cover — mitra ganti foto background/cover
     | toko sendiri. Sebelumnya cuma bisa diisi admin lewat Filament.
     | =======================================================================*/
    public function uploadCover(Request $request, ProdukImageService $imageService): JsonResponse
    {
        return $this->uploadFotoField($request, $imageService, 'foto_cover');
    }

    /**
     * Handler bersama untuk upload foto profil & cover toko — validasi +
     * kompresi (ProdukImageService, 600px WebP q70, sama seperti foto
     * produk & foto toko via Filament) identik untuk keduanya, cuma beda
     * kolom target & prefix path disk.
     */
    private function uploadFotoField(
        Request $request,
        ProdukImageService $imageService,
        string $column,
    ): JsonResponse {
        $toko = $request->user()->jastipToko;

        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko.',
            ], 404);
        }

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'foto.required' => 'Pilih foto dulu.',
            'foto.image'    => 'File harus berupa gambar.',
            'foto.mimes'    => 'Format harus JPG, PNG, atau WebP.',
            'foto.max'      => 'Ukuran maksimal 10 MB.',
        ]);

        $path = $imageService->store($request->file('foto'), $toko->{$column}, 'jastip/toko');
        $toko->update([$column => $path]);

        return response()->json([
            'message' => $column === 'foto'
                ? 'Foto profil toko berhasil diperbarui.'
                : 'Foto cover toko berhasil diperbarui.',
            'toko' => $this->presentToko($toko),
        ]);
    }

    /** Shape response toko konsisten untuk show() & update*(). */
    private function presentToko(JastipToko $toko): array
    {
        return [
            'id'             => $toko->id,
            'nama_toko'      => $toko->nama_toko,
            'is_aktif'       => (bool) $toko->is_aktif,
            'foto_url'       => $toko->foto ? Storage::disk('public')->url($toko->foto) : null,
            'foto_cover_url' => $toko->foto_cover ? Storage::disk('public')->url($toko->foto_cover) : null,
            'tarif_per_km'   => $toko->tarif_per_km !== null ? (float) $toko->tarif_per_km : null,
            // Trim ke H:i (kolom TIME balas H:i:s) — konsisten dengan
            // format yang dikirim mitra saat update & dipakai TimePicker.
            'jam_buka'    => $toko->jam_buka !== null ? substr($toko->jam_buka, 0, 5) : null,
            'jam_tutup'   => $toko->jam_tutup !== null ? substr($toko->jam_tutup, 0, 5) : null,
            'sedang_buka' => $toko->sedangBuka(),
        ];
    }
}
