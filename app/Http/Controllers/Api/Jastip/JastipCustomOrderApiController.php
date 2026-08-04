<?php

namespace App\Http\Controllers\Api\Jastip;

use App\Exceptions\BiddingException;
use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\OrderJastipPickup;
use App\Services\BiddingService;
use App\Services\DistanceService;
use App\Services\JastipMultiWarungOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * JastipCustomOrderApiController — order Jastip Custom (belanja bebas,
 * TANPA katalog produk). Pelanggan input sendiri 1+ alamat toko/tempat
 * belanja (bukan pilih dari daftar warung/produk terdaftar) — beda dari
 * JastipOrderApiController (order dari katalog toko jastip terdaftar).
 *
 * REUSE BiddingService::createOrder (masuk jalur bidding generik — order
 * TIDAK terikat toko/mitra manapun, semua mitra aktif kategori Jastip bisa
 * nego, sama seperti kategori jastip/kurir generik lain di §7.1.1
 * CLAUDE.md). Yang berbeda dari kategori jastip biasa: bisa >1 titik
 * pickup, ongkir dihitung via JastipMultiWarungOngkirService (pola sama
 * dengan multi-warung katalog, lihat dokumentasi service tsb).
 *
 * Endpoint:
 *  POST /api/v1/pelanggan/orders/jastip-custom
 */
class JastipCustomOrderApiController extends Controller
{
    public function __construct(
        private readonly BiddingService $bidding,
        private readonly JastipMultiWarungOngkirService $ongkirService,
        private readonly DistanceService $distance,
    ) {
    }

    /**
     * Body JSON:
     *  kategori_id  int                            wajib — kategori jastip (butuh_alamat_pickup=true)
     *  pickups      [{alamat, lat, lng}]           wajib, min 1 — titik-titik belanja
     *  lokasi_lat   float                          wajib — lokasi antar (pelanggan)
     *  lokasi_lng   float                          wajib
     *  alamat       string                         wajib — alamat antar
     *  deskripsi    string?                        opsional — rincian belanjaan
     *  title        string?                        opsional
     *  metode_bayar string?                        opsional, default cash
     *  timeout_type string?                         opsional, default singkat
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kategori_id'          => ['required', 'integer'],
            'pickups'              => ['required', 'array', 'min:1', 'max:10'],
            'pickups.*.alamat'     => ['required', 'string', 'max:500'],
            'pickups.*.lat'        => ['required', 'numeric', 'between:-90,90'],
            'pickups.*.lng'        => ['required', 'numeric', 'between:-180,180'],
            'lokasi_lat'           => ['required', 'numeric', 'between:-90,90'],
            'lokasi_lng'           => ['required', 'numeric', 'between:-180,180'],
            'alamat'               => ['required', 'string', 'max:500'],
            'deskripsi'            => ['nullable', 'string', 'max:2000'],
            'title'                => ['nullable', 'string', 'max:150'],
            'metode_bayar'         => ['nullable', 'string', 'in:cash,transfer,emoney'],
            'timeout_type'         => ['nullable', 'string', 'in:singkat,panjang'],
        ]);

        $pelanggan = $request->user();

        $kategori = Kategori::query()
            ->where('id', $validated['kategori_id'])
            ->where('is_active', true)
            ->where('butuh_alamat_pickup', true)
            ->first();

        if ($kategori === null) {
            return response()->json([
                'message' => 'Kategori tidak ditemukan, nonaktif, atau bukan kategori jastip/kurir.',
            ], 422);
        }

        // Ongkir dihitung dari titik pickup TERJAUH (jangkar) — pola sama
        // persis dengan multi-warung katalog (JastipOrderApiController).
        $titikLokasi = array_map(
            fn ($p) => ['lat' => (float) $p['lat'], 'lng' => (float) $p['lng']],
            $validated['pickups'],
        );

        $ongkir = $this->ongkirService->hitung(
            titikLokasi: $titikLokasi,
            latPelanggan: (float) $validated['lokasi_lat'],
            lngPelanggan: (float) $validated['lokasi_lng'],
            tarifPerKm: (float) ($kategori->tarif_per_km ?? 0),
        );

        $anchor = $this->ongkirService->anchor(
            $titikLokasi,
            (float) $validated['lokasi_lat'],
            (float) $validated['lokasi_lng'],
        );

        $anchorAlamat = collect($validated['pickups'])
            ->first(fn ($p) => (float) $p['lat'] === $anchor['lat'] && (float) $p['lng'] === $anchor['lng'])['alamat']
            ?? $validated['pickups'][0]['alamat'];

        try {
            $order = DB::transaction(function () use ($validated, $pelanggan, $kategori, $ongkir, $anchor, $anchorAlamat) {
                $order = $this->bidding->createOrder([
                    'kategori_id'       => $kategori->id,
                    'title'             => $validated['title'] ?? null,
                    'deskripsi'         => $validated['deskripsi'] ?? null,
                    'harga_ajuan'       => $ongkir,
                    'lokasi_lat'        => $validated['lokasi_lat'],
                    'lokasi_lng'        => $validated['lokasi_lng'],
                    'alamat'            => $validated['alamat'],
                    'alamat_pickup'     => $anchorAlamat,
                    'alamat_pickup_lat' => $anchor['lat'],
                    'alamat_pickup_lng' => $anchor['lng'],
                    'metode_bayar'      => $validated['metode_bayar'] ?? 'cash',
                    'timeout_type'      => $validated['timeout_type'] ?? 'singkat',
                ], $pelanggan);

                foreach ($validated['pickups'] as $i => $pickup) {
                    OrderJastipPickup::create([
                        'order_id' => $order->id,
                        'alamat'   => $pickup['alamat'],
                        'lat'      => $pickup['lat'],
                        'lng'      => $pickup['lng'],
                        'urutan'   => $i,
                    ]);
                }

                return $order;
            });
        } catch (OrderException|BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $order->load('jastipPickups');

        return response()->json([
            'message' => 'Order jastip custom berhasil dibuat. Menunggu tawaran mitra.',
            'data'    => [
                'uuid'        => $order->uuid,
                'status'      => $order->status,
                'kategori'    => $order->kategori,
                'title'       => $order->title,
                'harga_ajuan' => (int) $order->harga_ajuan,
                'alamat'      => $order->alamat,
                'pickups'     => $order->jastipPickups->map(fn ($p) => [
                    'alamat' => $p->alamat,
                    'lat'    => (float) $p->lat,
                    'lng'    => (float) $p->lng,
                    'urutan' => $p->urutan,
                ])->all(),
                'created_at'  => $order->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
