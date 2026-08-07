<?php

namespace App\Http\Controllers\Api\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Services\JastipMultiWarungOngkirService;
use App\Services\OsrmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/pelanggan/order/estimasi-harga
 *
 * Hitung estimasi harga order berdasarkan jarak pickup → tujuan.
 * Hanya berlaku untuk kategori yang mengaktifkan estimasi_harga_aktif = true.
 * Gunakan hasil ini sebagai default harga_ajuan di form order Flutter.
 *
 * Bidding flow tidak diubah — ini endpoint info saja, bukan mutasi.
 *
 * Jastip multi-lokasi (§1/§3 MASTER SPEC): kalau request kirim `pickups[]`
 * dengan >1 titik, estimasi TIDAK BOLEH lagi pakai jarak 1-titik
 * (pickup_lat/lng tunggal) — harus lewat
 * JastipMultiWarungOngkirService::hitung() (anchor→pelanggan + biaya
 * mampir tiap titik lain), supaya angka yang pelanggan lihat di form live
 * sudah benar SEBELUM submit. `pickups` absent/1 titik → perilaku lama
 * (OSRM 2-titik) tidak berubah sama sekali.
 */
class EstimasiHargaController extends Controller
{
    public function __construct(
        private OsrmService $osrm,
        private JastipMultiWarungOngkirService $multiWarungOngkir,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kategori_id' => ['required', 'integer', 'exists:kategoris,id'],
            'pickup_lat'  => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng'  => ['required', 'numeric', 'between:-180,180'],
            'tujuan_lat'  => ['required', 'numeric', 'between:-90,90'],
            'tujuan_lng'  => ['required', 'numeric', 'between:-180,180'],
            // Multi-titik jemput opsional (Jastip multi-lokasi) — kalau
            // dikirim >1 elemen, ongkir dihitung via hitung() bukan OSRM
            // 2-titik. Koordinat SAJA yang dibutuhkan disini (§1: estimasi
            // ongkir independen dari rincian item belanjaan).
            'pickups'            => ['nullable', 'array'],
            'pickups.*.lat'      => ['required_with:pickups', 'numeric', 'between:-90,90'],
            'pickups.*.lng'      => ['required_with:pickups', 'numeric', 'between:-180,180'],
        ]);

        $kategori = Kategori::find($data['kategori_id']);

        if (! $kategori->is_active) {
            return response()->json([
                'message' => 'Kategori tidak aktif.',
            ], 422);
        }

        if (! $kategori->estimasi_harga_aktif) {
            return response()->json([
                'message' => 'Estimasi harga tidak tersedia untuk kategori ini.',
            ], 422);
        }

        $pickups = $data['pickups'] ?? [];

        if (count($pickups) > 1) {
            $titikLokasi = array_map(
                fn ($p) => ['lat' => (float) $p['lat'], 'lng' => (float) $p['lng']],
                $pickups,
            );

            $rinci = $this->multiWarungOngkir->hitungRinci(
                $titikLokasi,
                (float) $data['tujuan_lat'],
                (float) $data['tujuan_lng'],
                (float) $kategori->tarif_per_km,
            );

            // jarak_km ditampilkan sebagai info kasar (anchor→pelanggan) —
            // Flutter form live-estimate sudah cukup dgn estimasi_harga,
            // jarak_km cuma pelengkap tampilan (bukan sumber kalkulasi utama
            // di sisi client, hitung() sudah final di server).
            $anchor = $this->multiWarungOngkir->anchor(
                $titikLokasi,
                (float) $data['tujuan_lat'],
                (float) $data['tujuan_lng'],
            );
            $jarakKm = $this->osrm->getJarak(
                $anchor['lat'], $anchor['lng'],
                (float) $data['tujuan_lat'], (float) $data['tujuan_lng'],
            )['jarak_km'];

            return response()->json([
                'jarak_km'       => $jarakKm,
                'estimasi_harga' => $rinci['total'],
                'tarif_per_km'   => $kategori->tarif_per_km,
                'sumber'         => 'multi_warung',
                // Breakdown per lokasi ("Rp3.000 dari lokasi 1 + Rp4.000
                // dari lokasi 2" — spec §2.4). Urutan array SAMA dengan
                // urutan `pickups` yang dikirim client, supaya gampang
                // dipasangkan ke nama lokasi di sisi Flutter (endpoint ini
                // hanya terima lat/lng, tidak tahu nama alamatnya).
                'rincian_ongkir' => $rinci['rincian'],
            ]);
        }

        $result = $this->osrm->getJarak(
            (float) $data['pickup_lat'],
            (float) $data['pickup_lng'],
            (float) $data['tujuan_lat'],
            (float) $data['tujuan_lng'],
        );

        $estimasiHarga = $this->osrm->estimasiHarga(
            $result['jarak_km'],
            $kategori->tarif_per_km,
        );

        return response()->json([
            'jarak_km'       => $result['jarak_km'],
            'estimasi_harga' => $estimasiHarga,
            'tarif_per_km'   => $kategori->tarif_per_km,
            'sumber'         => $result['sumber'],
        ]);
    }
}
