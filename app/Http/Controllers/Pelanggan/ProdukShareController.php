<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Halaman share publik untuk 1 produk jastip (no-auth).
 *
 * Dipakai 2 tujuan sekaligus:
 *  1. Meta tag Open Graph (og:title/description/image) — dibaca WhatsApp/
 *     Telegram/dll saat link di-share, jadi muncul preview card.
 *  2. Target Android App Links (path SAMA PERSIS dengan route in-app
 *     Flutter '/jastip/produk/:id') — kalau domain sudah diverifikasi lewat
 *     .well-known/assetlinks.json, klik link ini langsung buka app tanpa
 *     nyentuh halaman ini sama sekali. Halaman ini jadi fallback untuk:
 *     app belum terinstall, verifikasi belum jalan, atau browser desktop.
 */
class ProdukShareController extends Controller
{
    public function show(int $id, Request $request): View
    {
        $produk = JastipProduk::query()
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->whereHas('toko', fn ($q) => $q->where('is_aktif', true)->whereNull('deleted_at'))
            ->with('toko:id,nama_toko')
            ->firstOrFail();

        $hargaFinal = $produk->harga_promo ?? $produk->harga;

        return view('public.produk-share', [
            'produk'    => $produk,
            'fotoUrl'   => $this->fotoUrl($produk->foto),
            'harga'     => (float) $hargaFinal,
            'deepLink'  => url("/jastip/produk/{$produk->id}"),
            'isAndroid' => str_contains($request->userAgent() ?? '', 'Android'),
        ]);
    }

    private function fotoUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
