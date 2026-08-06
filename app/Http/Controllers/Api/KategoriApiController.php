<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Kategori API — list master kategori order untuk Flutter app.
 *
 * Public endpoint (tidak butuh auth): kategori adalah data master,
 * sama untuk semua user, tidak sensitif. Flutter cache di sisi client
 * juga boleh — sumbernya stabil.
 *
 * Cache 5 menit di Redis/database driver. Trade-off: admin edit
 * kategori (via Filament) butuh max 5 menit muncul di Flutter.
 * Acceptable karena kategori rarely changed (master data).
 *
 * Untuk invalidate manual setelah edit besar: php artisan cache:forget
 * api.kategoris.active. Tidak di-wire event observer karena kompleksitas
 * tidak sepadan.
 */
class KategoriApiController extends Controller
{
    /** Cache key — single source of truth. */
    protected const CACHE_KEY = 'api.kategoris.active';

    /** Cache TTL (5 menit). Kategori jarang berubah. */
    protected const CACHE_TTL_SECONDS = 300;

    /**
     * GET /api/v1/kategoris
     *
     * Return: { "data": [{ id, nama, slug, icon, harga_minimum }, ...] }
     *
     * Sorted: urutan ASC → nama ASC (scopeOrdered di model).
     * Filter: is_active = true (scopeActive di model).
     */
    public function index(): JsonResponse
    {
        $data = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            return Kategori::query()
                ->active()
                ->ordered()
                ->withCount([
                    // mitra_count: hanya mitra status=active di pivot kategori_zasha
                    'zashas as mitra_count' => fn ($q) => $q->where('zashas.status', 'active'),
                    // order_count: semua order di kategori ini (semua status)
                    'orders as order_count',
                ])
                ->with([
                    'rincianVarians' => fn ($q) => $q->ordered(),
                    'rincianItems'   => fn ($q) => $q->ordered(),
                ])
                ->get(['id', 'nama', 'slug', 'icon', 'harga_minimum', 'butuh_alamat_pickup', 'tipe_lokasi', 'estimasi_harga_aktif', 'tarif_per_km', 'label_alamat_pickup', 'label_alamat_tujuan', 'label_varian', 'butuh_jadwal', 'boleh_tawar_bawah'])
                ->map(fn (Kategori $k) => [
                    'id'                   => (int) $k->id,
                    'nama'                 => (string) $k->nama,
                    'slug'                 => (string) $k->slug,
                    'icon'                 => $k->icon,
                    'icon_image_url'       => $k->icon_image_url,
                    'harga_minimum'        => (int) $k->harga_minimum,
                    'butuh_alamat_pickup'  => (bool) $k->butuh_alamat_pickup,
                    // null = kategori 1-titik biasa. 'ojek'/'jastip'/'kurir' =
                    // 3 titik (driver live + jemput + tujuan) — lihat migration
                    // 2026_08_04_140000_add_tipe_lokasi_to_kategoris_table.
                    'tipe_lokasi'          => $k->tipe_lokasi,
                    'estimasi_harga_aktif' => (bool) $k->estimasi_harga_aktif,
                    'tarif_per_km'         => (int) $k->tarif_per_km,
                    // Label dinamis kartu 2-titik (ojek: "Jemput Saya Di" / "Antar
                    // Ke"). Null = Flutter fallback ke copy default jastip.
                    'label_alamat_pickup'  => $k->label_alamat_pickup,
                    'label_alamat_tujuan'  => $k->label_alamat_tujuan,
                    'mitra_count'          => (int) $k->mitra_count,
                    'order_count'          => (int) $k->order_count,
                    // Template rincian harga (admin) — form order Flutter render
                    // ceklis item + plus/minus jumlah. Kosong = form manual biasa.
                    'butuh_jadwal'         => (bool) $k->butuh_jadwal,
                    // true = tombol minus aktif, harga item boleh turun di bawah
                    // template (patokan pasaran). false = template = lantai harga.
                    'boleh_tawar_bawah'    => (bool) $k->boleh_tawar_bawah,
                    'label_varian'         => $k->label_varian,
                    'rincian_varians'      => $k->rincianVarians->map(fn ($v) => [
                        'id'   => (int) $v->id,
                        'nama' => (string) $v->nama,
                    ])->values()->all(),
                    'rincian_items'        => $k->rincianItems->map(fn ($i) => [
                        'id'            => (int) $i->id,
                        'varian_id'     => $i->varian_id !== null ? (int) $i->varian_id : null,
                        'nama'          => (string) $i->nama,
                        'harga_minimum' => (int) $i->harga_minimum,
                        'satuan'        => (string) $i->satuan,
                    ])->values()->all(),
                ])
                ->values()
                ->all();
        });

        return response()->json(['data' => $data]);
    }
}
