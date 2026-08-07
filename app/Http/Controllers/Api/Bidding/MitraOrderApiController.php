<?php

namespace App\Http\Controllers\Api\Bidding;

use App\Events\MitraLocationUpdated;
use App\Exceptions\BiddingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Bidding\ConfirmPinRequest;
use App\Models\Order;
use App\Models\OrderJastipPickupItem;
use App\Services\BiddingService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * API Bidding — MITRA ORDER AKTIF (auth:sanctum_zasha).
 *
 * Endpoint:
 *  - GET   /api/v1/bidding/my-orders?status=...        → list order mitra
 *  - POST  /api/v1/bidding/orders/{uuid}/confirm-pin   → confirmPin (potong komisi)
 *  - POST  /api/v1/bidding/orders/{uuid}/selesai       → selesai
 *  - POST  /api/v1/bidding/orders/{uuid}/batal         → batal (pelanggan ga datang)
 *  - POST  /api/v1/bidding/orders/{uuid}/location      → live tracking (Step 4a)
 *
 * Mitra-only: order yang zasha_id == auth user. Presenter audience
 * 'mitra_active' → full alamat + HP pelanggan (untuk koordinasi).
 *
 * UANG: confirmPin delegate ke BiddingService::confirmPin (atomic
 * lockForUpdate + cek saldo). Controller JANGAN duplikasi logika uang.
 */
class MitraOrderApiController extends Controller
{
    public function __construct(protected BiddingService $bidding)
    {
    }

    /* =========================================================================
     | GET /bidding/my-orders?status={sepakat|berjalan|selesai}
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $zasha = $request->user();

        $status = $request->query('status');
        $validStatuses = [
            Order::STATUS_SEPAKAT,
            Order::STATUS_BERJALAN,
            Order::STATUS_SELESAI,
            Order::STATUS_BATAL,
        ];

        $query = Order::query()
            ->where('zasha_id', $zasha->id)
            ->with(['kategoriRef:id,nama,icon,harga_minimum', 'pelanggan:id,nama,hp'])
            ->latest('matched_at');

        if (in_array($status, $validStatuses, true)) {
            $query->where('status', $status);
        } else {
            // Default: order yang aktif (sepakat + berjalan)
            $query->whereIn('status', [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN]);
        }

        $orders = $query->paginate(20);

        return response()->json([
            'orders' => $orders->getCollection()
                ->map(fn (Order $o) => BiddingPresenter::order($o, 'mitra_active'))
                ->all(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'per_page'     => $orders->perPage(),
                'total'        => $orders->total(),
            ],
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/confirm-pin (POTONG KOMISI — UANG)
     | =======================================================================*/
    public function confirmPin(ConfirmPinRequest $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        try {
            // SERVICE handle atomic transaction + lockForUpdate + cek saldo.
            // Kalau saldo kurang → BiddingException::saldoKurangUntukKomisi
            // (saldo TIDAK ke-touch, order TETAP sepakat — mitra bisa topup
            // → coba PIN lagi).
            $berjalan = $this->bidding->confirmPin($order, $zasha, (string) $request->input('pin'));
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ModelNotFoundException $e) {
            // Defense-in-depth: kalau ada findOrFail di chain (mis. system
            // upline mismatch yg lolos guard di KomisiPayoutService) → kasih
            // pesan friendly + log detail untuk admin debug. Saldo & status
            // order TIDAK ke-touch (DB::transaction di service rollback otomatis).
            Log::error('confirmPin model not found (likely system config issue)', [
                'order_uuid' => $uuid,
                'zasha_id'   => $zasha->id,
                'model'      => $e->getModel(),
                'ids'        => $e->getIds(),
                'message'    => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Konfigurasi sistem bermasalah, hubungi admin.'], 422);
        }

        return response()->json([
            'message'        => 'PIN berhasil! Komisi sudah dipotong. Selesaikan ordernya.',
            'order'          => BiddingPresenter::order($berjalan, 'mitra_active'),
            'komisi_dipotong'=> (float) $berjalan->komisi,
            // saldoTotal = komisi + utama (backward-compat single `saldo` field
            // untuk Flutter app deployed).
            'saldo'          => $zasha->fresh()->saldoTotal(),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/selesai
     | =======================================================================*/

    /**
     * Idempoten: confirmPin sekarang langsung finalize order ke status=selesai
     * (PIN = handshake terakhir). Endpoint ini cuma backward-compat untuk build
     * Flutter lama yang masih tap "Tandai Selesai" — kalau status sudah
     * `selesai` (mayoritas kasus), return 200 no-op. Tidak throw error supaya
     * double-tap atau client lama gak nampilin error palsu.
     *
     * Status `berjalan` (data lama pre-perubahan) tetap di-handle via
     * BiddingService::selesai sebagai fallback.
     */
    public function selesai(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        // Idempoten: kalau sudah selesai, return apa adanya (no-op success).
        if ($order->status === Order::STATUS_SELESAI) {
            return response()->json([
                'message' => 'Order sudah selesai.',
                'order'   => BiddingPresenter::order($order, 'mitra_active'),
            ]);
        }

        try {
            $selesai = $this->bidding->selesai($order);
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Order selesai. Tunggu pelanggan kasih rating.',
            'order'   => BiddingPresenter::order($selesai, 'mitra_active'),
        ]);
    }

    /* =========================================================================
     | GET /bidding/orders/{uuid}/audit-harga (mitra verifikasi rincian ongkir)
     | =======================================================================*/

    /**
     * Rincian perhitungan harga_ajuan (ongkir) untuk order kategori
     * tipe_lokasi (ojek/jastip/kurir) — supaya mitra bisa audit nominal
     * yang mereka terima, bukan cuma angka akhir. Lihat
     * docs/rencana/refactor-3-titik-jastip-ojek.md §5.
     *
     * Read-only, tidak mutasi apa pun — boleh dipanggil order manapun milik
     * mitra (tidak dibatasi status), termasuk yang sudah selesai (audit
     * histori).
     */
    public function auditHarga(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $order = Order::query()->where('uuid', $uuid)->with('kategoriRef')->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        $detail = $order->ojekDetail ?? $order->jastipDetail ?? $order->kurirDetail;
        if ($detail === null) {
            return response()->json([
                'message' => 'Order ini bukan kategori Ojek/Jastip/Kurir — tidak ada rincian ongkir per-titik.',
            ], 422);
        }

        $jemputLat = $detail->jemput_lat;
        $jemputLng = $detail->jemput_lng;
        $titikKeduaLat = $detail->tujuan_lat ?? $detail->antar_lat;
        $titikKeduaLng = $detail->tujuan_lng ?? $detail->antar_lng;

        $distance = app(\App\Services\DistanceService::class);
        $jarakKm  = $distance->haversineKm($jemputLat, $jemputLng, $titikKeduaLat, $titikKeduaLng);
        $tarifPerKm = (int) ($order->kategoriRef->tarif_per_km ?? 0);

        return response()->json([
            'data' => [
                'jemput_alamat' => $detail->jemput_alamat,
                'titik_kedua_alamat' => $detail->tujuan_alamat ?? $detail->antar_alamat,
                'jarak_km'      => round($jarakKm, 2),
                'tarif_per_km'  => $tarifPerKm,
                'harga_ajuan'   => (int) $order->harga_ajuan,
                'harga_sepakat' => $order->harga_sepakat !== null ? (int) $order->harga_sepakat : null,
                'catatan'       => 'harga_ajuan = jarak_km × tarif_per_km (dibulatkan). harga_sepakat = hasil nego, bisa beda dari harga_ajuan.',
            ],
        ]);
    }

    /* =========================================================================
     | PATCH /bidding/orders/{uuid}/pickup-items/{itemId}/harga
     | (mitra koreksi harga satuan rincian item, mis. "gorengan naik")
     | =======================================================================*/

    /**
     * Mitra koreksi `harga_satuan` satu baris rincian item milik titik
     * pickup (OrderJastipPickupItem) — OVERWRITE LANGSUNG, tanpa histori
     * harga asli pelanggan (keputusan Muzadidil, lihat
     * docs/rencana/refactor-3-titik-jastip-ojek.md). Total per titik &
     * total keseluruhan otomatis ikut berubah di response berikutnya
     * (dihitung on-the-fly dari qty × harga_satuan, tidak disimpan redundan).
     *
     * Guard: hanya mitra PEMENANG order (zasha_id match) + status
     * sepakat/berjalan (belum ketemu pelanggan sampai proses berjalan) —
     * setelah selesai/batal terkunci, konsisten dengan window live tracking
     * (updateLocation) di atas.
     *
     * Tidak ada notifikasi ke pelanggan (keputusan: update diam-diam,
     * pelanggan lihat total terbaru saat buka detail order).
     */
    public function updatePickupItemHarga(Request $request, string $uuid, int $itemId): JsonResponse
    {
        $zasha = $request->user();

        $validator = Validator::make($request->all(), [
            'harga_satuan' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if (! in_array($order->status, [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN], true)) {
            return response()->json([
                'message' => 'Koreksi harga item cuma bisa saat status sepakat/berjalan. Status saat ini: ' . $order->status . '.',
            ], 422);
        }

        // Scoped ketat: item harus milik SALAH SATU titik pickup order ini
        // (bukan sekadar exists di tabel) — cegah mitra edit item order lain
        // lewat tebak-tebak ID.
        $item = OrderJastipPickupItem::query()
            ->where('id', $itemId)
            ->whereHas('pickup', fn ($q) => $q->where('order_id', $order->id))
            ->first();

        if ($item === null) {
            return response()->json(['message' => 'Item rincian tidak ditemukan.'], 404);
        }

        $item->forceFill(['harga_satuan' => (int) $request->input('harga_satuan')])->save();

        return response()->json([
            'message' => 'Harga item diperbarui.',
            'order'   => BiddingPresenter::order($order->fresh(), 'mitra_active'),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/location (Step 4a — live tracking mitra)
     | =======================================================================*/

    /**
     * Mitra share posisi GPS realtime ke pelanggan.
     *
     * Privacy guard:
     *  - Hanya MITRA PEMENANG (zasha_id match) yang boleh update.
     *  - Hanya saat status=SEPAKAT atau BERJALAN (window live tracking
     *    valid — mencakup fase menuju pelanggan/PIN confirm DAN fase
     *    pengantaran/belanja setelahnya). Setelah order selesai, tracking
     *    tidak perlu (dan tidak boleh, untuk privacy mitra).
     *  - Tidak ada throttle di service; route-level pakai throttle:12,1 (max
     *    update per ~5 detik, cegah abuse battery / bandwidth).
     *
     * Broadcast Pusher MitraLocationUpdated ke channel order.{uuid} setiap
     * order aktif mitra setelah save sukses — pelanggan owner terima push
     * langsung, no polling. ->toOthers() supaya mitra yang trigger update
     * tidak terima echo balik (kalau kebetulan subscribe channel sama).
     *
     * {uuid} di URL berperan sebagai TIKET OTORISASI (order mana yang mitra
     * klaim sedang dikerjakan), bukan satu-satunya sasaran update — lihat
     * catatan multi-order di badan method.
     */
    public function updateLocation(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $validator = Validator::make($request->all(), [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }
        if (! in_array($order->status, [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN], true)) {
            return response()->json([
                'message' => 'Live tracking cuma aktif saat status sepakat/berjalan. Status saat ini: ' . $order->status . '.',
            ], 422);
        }

        $now = now();
        $lat = (float) $request->input('lat');
        $lng = (float) $request->input('lng');

        // Layer Firebase (Item 1) — tulis SEMUA order aktif kurir ke RTDB
        // setiap request (murah, memang untuk ini RTDB dipakai). MySQL
        // di bawah tetap ditulis tapi di-throttle per order kalau fitur
        // ini aktif — lihat LiveTrackingService::shouldWriteMysql().
        $liveTracking = app(\App\Services\Firebase\LiveTrackingService::class);

        // Multi-order satu toko (keputusan 1 Agustus 2026): kurir bisa membawa
        // beberapa pesanan sekaligus dari toko yang sama. Satu titik GPS milik
        // satu kurir, jadi app CUKUP kirim 1 request — backend yang menyebar ke
        // seluruh order aktifnya. Kalau app yang loop per order, kurir yang
        // bawa 5 pesanan mengirim 5 request tiap 5 detik: boros baterai &
        // kuota padahal dia seharian di jalan.
        //
        // $order sudah divalidasi (milik kurir + status sepakat/berjalan) —
        // query di bawah memakai filter yang sama, jadi dia pasti ikut
        // terambil. Untuk kurir single-order hasilnya persis seperti dulu.
        $orders = Order::query()
            ->where('zasha_id', $zasha->id)
            ->whereIn('status', [Order::STATUS_SEPAKAT, Order::STATUS_BERJALAN])
            ->get();

        foreach ($orders as $aktif) {
            // RTDB dulu — murah, ditulis setiap kali tanpa throttle.
            $liveTracking->push($aktif, $lat, $lng);

            // MySQL: throttled kalau fitur RTDB aktif, kalau tidak persis
            // perilaku lama (ditulis tiap request).
            if ($liveTracking->shouldWriteMysql($aktif)) {
                $aktif->forceFill([
                    'lokasi_mitra_lat'        => $lat,
                    'lokasi_mitra_lng'        => $lng,
                    'lokasi_mitra_updated_at' => $now,
                ])->save();
            }

            // Tiap order punya channel sendiri (order.{uuid}) — pelanggan yang
            // menunggu di antrean tetap melihat kurirnya bergerak realtime,
            // bukan diam sampai gilirannya tiba. Broadcast dibungkus try/catch
            // supaya satu channel bermasalah tidak menggagalkan sisanya
            // maupun response ke kurir.
            //
            // Bisa dimatikan (config firebase.lokasi.broadcast_pusher=false)
            // setelah rollout Flutter baca RTDB selesai, untuk hemat kuota.
            if (config('firebase.lokasi.broadcast_pusher', true)) {
                try {
                    broadcast(new MitraLocationUpdated($aktif))->toOthers();
                } catch (\Throwable $e) {
                    Log::warning('updateLocation: broadcast gagal', [
                        'order_id' => $aktif->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json([
            'message'    => 'Lokasi diperbarui.',
            'updated_at' => $now->toIso8601String(),
            // Berapa order yang ikut ter-update — app mitra memakainya untuk
            // peringatan lunak "kamu sedang membawa N pesanan".
            'orders'     => $orders->count(),
        ]);
    }

    /* =========================================================================
     | POST /bidding/orders/{uuid}/batal (mitra batal — pelanggan ga datang)
     | =======================================================================*/
    public function batal(Request $request, string $uuid): JsonResponse
    {
        $zasha = $request->user();

        $validator = Validator::make($request->all(), [
            'reason' => ['required', 'string', 'max:500'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::query()->where('uuid', $uuid)->first();
        if ($order === null) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->zasha_id !== $zasha->id) {
            return response()->json(['message' => 'Bukan order kamu.'], 403);
        }

        try {
            // Mitra cuma boleh batal kalau status SEPAKAT (belum PIN).
            // Service guard di STATUS_BERJALAN sudah block.
            $batal = $this->bidding->batal($order, (string) $request->input('reason'), null, $zasha);
        } catch (BiddingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Order dibatalkan.',
            'order'   => BiddingPresenter::order($batal, 'mitra_active'),
        ]);
    }
}
