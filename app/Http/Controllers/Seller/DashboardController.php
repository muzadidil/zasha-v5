<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\JastipToko;
use Illuminate\Support\Facades\Auth;

/**
 * DashboardController — beranda portal seller (seller.zasha.online/beranda).
 *
 * Sebelumnya route beranda cuma `redirect()` ke daftar warung; sekarang
 * jadi halaman ringkasan sendiri (statistik toko + pintasan + checklist
 * kelengkapan data) supaya seller punya titik masuk yang jelas.
 *
 * SELLER-ONLY: view `seller.beranda` TIDAK di-share dengan domain mitra
 * (beda dari view mitra/warung/* & mitra/produk/* yang sengaja reused
 * dua domain, lihat docblock Mitra\WarungController). Mitra punya
 * beranda sendiri yang jauh lebih luas (board order, saldo, dst).
 *
 * Semua query di sini scoped ke toko milik zasha yang login. Seller tanpa
 * toko / belum diizinkan kelola produk tetap dapat halaman ini (dengan
 * empty-state yang menjelaskan langkah berikutnya), BUKAN redirect —
 * supaya tidak ada loop redirect dengan warung.index yang juga menolak.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $zasha = Auth::guard('zasha')->user();
        $toko  = JastipToko::where('zasha_id', $zasha->id)->first();

        $stats = [
            'warung'          => 0,
            'produk'          => 0,
            'produk_tersedia' => 0,
            'produk_habis'    => 0,
        ];

        $produkTerbaru = collect();
        $warungs       = collect();

        if ($toko && $toko->boleh_kelola_produk) {
            $warungs = $toko->warungs()->orderBy('nama')->get();

            $stats['warung']          = $warungs->count();
            $stats['produk']          = JastipProduk::where('toko_id', $toko->id)->count();
            $stats['produk_tersedia'] = JastipProduk::where('toko_id', $toko->id)
                ->where('is_tersedia', true)->where('stok', '>', 0)->count();
            $stats['produk_habis']    = JastipProduk::where('toko_id', $toko->id)
                ->where(fn ($q) => $q->where('stok', '<=', 0)->orWhere('is_tersedia', false))
                ->count();

            $produkTerbaru = JastipProduk::where('toko_id', $toko->id)
                // produkMaster.media — supaya foto_utama_url (fallback foto
                // master saat produk belum punya foto sendiri, case-3 § A1)
                // tidak N+1. Kolom di-select manual jadi produk_master_id
                // WAJIB ikut, kalau tidak relasi produkMaster tidak resolve.
                ->with('produkMaster.media')
                ->latest('id')
                ->take(5)
                ->get(['id', 'nama', 'harga', 'stok', 'foto', 'is_tersedia', 'produk_master_id']);
        }

        // Checklist kelengkapan — dipakai kartu "Lengkapi tokomu" di view.
        // Sengaja dihitung di controller (bukan di Blade) supaya view tetap
        // bebas logic dan gampang ditambah item baru di satu tempat.
        $checklist = [
            [
                'label' => 'Toko sudah aktif',
                'done'  => (bool) ($toko?->is_aktif),
                'hint'  => 'Toko dinonaktifkan tidak muncul di pencarian pelanggan.',
            ],
            [
                'label' => 'Foto & deskripsi toko terisi',
                'done'  => ! empty($toko?->foto) && ! empty($toko?->deskripsi),
                'hint'  => 'Toko dengan foto lebih dipercaya pelanggan.',
            ],
            [
                'label' => 'Punya minimal 1 warung',
                'done'  => $stats['warung'] > 0,
                'hint'  => 'Warung adalah lokasi fisik tempat produkmu diambil kurir.',
            ],
            [
                'label' => 'Punya minimal 1 produk',
                'done'  => $stats['produk'] > 0,
                'hint'  => 'Tambah produk dari Produk Master — cukup isi harga & stok.',
            ],
        ];

        return view('seller.beranda', compact('toko', 'stats', 'produkTerbaru', 'warungs', 'checklist'));
    }
}
