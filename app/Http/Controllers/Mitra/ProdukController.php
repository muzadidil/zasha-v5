<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\JastipToko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * ProdukController — kelola produk jastip milik mitra via web.
 *
 * Guard: zasha (session). Mitra hanya bisa akses produk toko miliknya sendiri.
 *
 * Gate izin (3 kondisi):
 *  1. Belum punya toko → pesan "belum punya toko"
 *  2. Punya toko tapi boleh_kelola_produk=false → pesan "belum diizinkan"
 *  3. Punya toko + diizinkan → akses penuh (hanya toko sendiri)
 */
class ProdukController extends Controller
{
    /**
     * Resolve toko milik mitra login dan cek izin.
     * Return array ['toko' => JastipToko] kalau lolos, atau Response redirect kalau tidak.
     */
    private function resolveTokoOrRedirect(): JastipToko|\Illuminate\Http\RedirectResponse
    {
        $zasha = Auth::guard('zasha')->user();

        $toko = JastipToko::where('zasha_id', $zasha->id)
            ->withTrashed(false)
            ->first();

        if (! $toko) {
            return redirect()->route('mitra.produk.index')
                ->with('info', 'Anda belum punya toko. Hubungi admin untuk mendapatkan toko.');
        }

        if (! $toko->boleh_kelola_produk) {
            return redirect()->route('mitra.produk.index')
                ->with('warning', 'Toko Anda belum diizinkan mengelola produk. Hubungi admin.');
        }

        return $toko;
    }

    /* =========================================================================
     | GET /mitra/produk — daftar produk
     | =======================================================================*/
    public function index()
    {
        $zasha = Auth::guard('zasha')->user();

        $toko = JastipToko::where('zasha_id', $zasha->id)->first();

        // Tidak punya toko atau belum diizinkan → tampilkan view dengan pesan
        $produks = null;
        if ($toko && $toko->boleh_kelola_produk) {
            $produks = $toko->produks()
                ->orderBy('urutan')
                ->orderBy('nama')
                ->get();
        }

        return view('mitra.produk.index', compact('toko', 'produks'));
    }

    /* =========================================================================
     | GET /mitra/produk/tambah — form tambah produk
     | =======================================================================*/
    public function create()
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $kategoriOptions = JastipProduk::KATEGORI_OPTIONS;

        return view('mitra.produk.create', compact('toko', 'kategoriOptions'));
    }

    /* =========================================================================
     | POST /mitra/produk — simpan produk baru
     | =======================================================================*/
    public function store(Request $request)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $validated = $request->validate([
            'nama'      => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'kategori'  => ['nullable', 'string', 'in:' . implode(',', array_keys(JastipProduk::KATEGORI_OPTIONS))],
            'harga'     => ['required', 'numeric', 'min:0'],
            'stok'      => ['required', 'integer', 'min:0'],
            'foto'      => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'    => 'Nama produk wajib diisi.',
            'harga.required'   => 'Harga wajib diisi.',
            'harga.min'        => 'Harga tidak boleh negatif.',
            'stok.required'    => 'Stok wajib diisi.',
            'stok.min'         => 'Stok tidak boleh negatif.',
            'foto.image'       => 'File harus berupa gambar.',
            'foto.max'         => 'Ukuran foto maksimal 2 MB.',
            'foto.mimes'       => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            // Simpan ke disk 'public', folder 'jastip/produk' — sama dengan Filament admin.
            $fotoPath = $request->file('foto')->store('jastip/produk', 'public');
        }

        $toko->produks()->create([
            'nama'        => $validated['nama'],
            'deskripsi'   => $validated['deskripsi'] ?? null,
            'kategori'    => $validated['kategori'] ?? null,
            'harga'       => $validated['harga'],
            'stok'        => (int) $validated['stok'],
            'foto'        => $fotoPath,
            'is_tersedia' => true,
            'is_promo'    => false,
            'urutan'      => 0,
        ]);

        return redirect()->route('mitra.produk.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }
}
