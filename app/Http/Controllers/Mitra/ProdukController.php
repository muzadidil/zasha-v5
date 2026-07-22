<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\JastipProdukVarian;
use App\Models\JastipProdukVarianGroup;
use App\Models\JastipToko;
use App\Models\ProdukKategori;
use App\Services\ProdukImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

        $kategoris = ProdukKategori::active()->ordered()->get();

        return view('mitra.produk.create', compact('toko', 'kategoris'));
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
            'nama'                => ['required', 'string', 'max:200'],
            'deskripsi'           => ['nullable', 'string', 'max:1000'],
            'produk_kategori_id'  => ['nullable', 'integer', 'exists:produk_kategoris,id'],
            'harga'               => ['required', 'numeric', 'min:0'],
            'stok'                => ['required', 'integer', 'min:0'],
            'foto'                => ['nullable', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'    => 'Nama produk wajib diisi.',
            'harga.required'   => 'Harga wajib diisi.',
            'harga.min'        => 'Harga tidak boleh negatif.',
            'stok.required'    => 'Stok wajib diisi.',
            'stok.min'         => 'Stok tidak boleh negatif.',
            'foto.image'       => 'File harus berupa gambar.',
            'foto.max'         => 'Ukuran foto maksimal 10 MB.',
            'foto.mimes'       => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            // Kompres (max 800px, WebP) sebelum simpan — foto mentah dari HP
            // bisa 1-2 MB dan bikin etalase publik lambat.
            $fotoPath = app(ProdukImageService::class)->store($request->file('foto'));
        }

        // Snapshot string lama tetap diisi dari nama kategori — supaya app
        // pelanggan versi lama (baca kolom `kategori`) tidak menerima data kosong.
        $kategoriId = $validated['produk_kategori_id'] ?? null;
        $kategoriNama = $kategoriId !== null
            ? ProdukKategori::find($kategoriId)?->nama
            : null;

        $produk = $toko->produks()->create([
            'nama'                => $validated['nama'],
            'deskripsi'           => $validated['deskripsi'] ?? null,
            'kategori'            => $kategoriNama,
            'produk_kategori_id'  => $kategoriId,
            'harga'               => $validated['harga'],
            'stok'                => (int) $validated['stok'],
            'foto'                => $fotoPath,
            'is_tersedia'         => true,
            'is_promo'            => false,
            'urutan'              => 0,
        ]);

        $this->syncVarianGroups($produk, $request->input('varian_groups', []));

        return redirect()->route('mitra.produk.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    /* =========================================================================
     | GET /mitra/produk/{id}/edit — form edit produk
     | =======================================================================*/
    public function edit(int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        // findOrFail scoped ke toko mitra login — produk orang lain → 404
        $produk = $toko->produks()
            ->with('varianGroups.varians')
            ->findOrFail($id);
        $kategoris = ProdukKategori::active()->ordered()->get();

        return view('mitra.produk.edit', compact('toko', 'produk', 'kategoris'));
    }

    /* =========================================================================
     | PUT /mitra/produk/{id} — simpan perubahan produk
     | =======================================================================*/
    public function update(Request $request, int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $produk = $toko->produks()->findOrFail($id);

        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:200'],
            'deskripsi'          => ['nullable', 'string', 'max:1000'],
            'produk_kategori_id' => ['nullable', 'integer', 'exists:produk_kategoris,id'],
            'harga'              => ['required', 'numeric', 'min:0'],
            'stok'               => ['required', 'integer', 'min:0'],
            'foto'               => ['nullable', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'  => 'Nama produk wajib diisi.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.min'      => 'Harga tidak boleh negatif.',
            'stok.required'  => 'Stok wajib diisi.',
            'stok.min'       => 'Stok tidak boleh negatif.',
            'foto.image'     => 'File harus berupa gambar.',
            'foto.max'       => 'Ukuran foto maksimal 10 MB.',
            'foto.mimes'     => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        $fotoPath = $produk->foto; // default: pakai foto lama
        if ($request->hasFile('foto')) {
            // Kompres (max 800px, WebP) + service yang hapus foto lama
            // setelah yang baru sukses tersimpan.
            $fotoPath = app(ProdukImageService::class)->store($request->file('foto'), $produk->foto);
        }

        // Snapshot string lama tetap diisi dari nama kategori — supaya app
        // pelanggan versi lama (baca kolom `kategori`) tidak menerima data kosong.
        $kategoriId = $validated['produk_kategori_id'] ?? null;
        $kategoriNama = $kategoriId !== null
            ? ProdukKategori::find($kategoriId)?->nama
            : null;

        $produk->update([
            'nama'               => $validated['nama'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'kategori'           => $kategoriNama,
            'produk_kategori_id' => $kategoriId,
            'harga'              => $validated['harga'],
            'stok'               => (int) $validated['stok'],
            'foto'               => $fotoPath,
        ]);

        $this->syncVarianGroups($produk, $request->input('varian_groups', []));

        return redirect()->route('mitra.produk.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    /* =========================================================================
     | DELETE /mitra/produk/{id} — soft delete produk
     | =======================================================================*/
    public function destroy(int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        // Scoped ke toko mitra login — produk orang lain → 404
        $produk = $toko->produks()->findOrFail($id);
        $produk->delete(); // soft delete (JastipProduk pakai SoftDeletes)

        return redirect()->route('mitra.produk.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    /* =========================================================================
     | Helper — simpan grup varian + varian dari form
     | =======================================================================*/

    /**
     * Replace strategy: hapus semua grup+varian lama produk ini (cascade
     * delete varian ikut terhapus), lalu insert ulang dari input form.
     * Grup tanpa nama atau tanpa varian di-skip.
     */
    private function syncVarianGroups(JastipProduk $produk, array $varianGroups): void
    {
        DB::transaction(function () use ($produk, $varianGroups) {
            $produk->varianGroups()->delete();

            foreach ($varianGroups as $urutan => $groupData) {
                $namaGroup = trim($groupData['nama'] ?? '');
                $variansInput = $groupData['varians'] ?? [];

                if ($namaGroup === '' || empty($variansInput)) {
                    continue;
                }

                $group = JastipProdukVarianGroup::create([
                    'jastip_produk_id' => $produk->id,
                    'nama'             => $namaGroup,
                    'wajib'            => ! empty($groupData['wajib']),
                    'maks_pilih'       => max(1, (int) ($groupData['maks_pilih'] ?? 1)),
                    'urutan'           => $urutan,
                ]);

                foreach ($variansInput as $vUrutan => $varianData) {
                    $namaVarian = trim($varianData['nama'] ?? '');
                    if ($namaVarian === '') {
                        continue;
                    }

                    // Sub-opsi: input teks dipisah koma → array of string
                    // (dropdown yang muncul setelah pelanggan centang varian).
                    $subopsi = collect(explode(',', (string) ($varianData['subopsi_text'] ?? '')))
                        ->map(fn ($s) => mb_substr(trim($s), 0, 100))
                        ->filter(fn ($s) => $s !== '')
                        ->unique()
                        ->take(20)
                        ->values()
                        ->all();

                    JastipProdukVarian::create([
                        'group_id'     => $group->id,
                        'nama'         => $namaVarian,
                        'tambah_harga' => (float) ($varianData['tambah_harga'] ?? 0),
                        'subopsi'      => $subopsi === [] ? null : $subopsi,
                        'urutan'       => $vUrutan,
                    ]);
                }
            }
        });
    }
}
