<?php

namespace App\Http\Controllers\Api\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipProduk;
use App\Models\JastipProdukFoto;
use App\Models\JastipProdukVarian;
use App\Models\JastipProdukVarianGroup;
use App\Models\ProdukKategori;
use App\Models\SatuanProduk;
use App\Services\ProdukImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * ProdukApiController — kelola produk jastip milik mitra via app Flutter.
 *
 * Versi API dari Mitra\ProdukController (web/Blade) — logic & validasi
 * disalin persis, guard Sanctum (auth:sanctum_zasha) menggantikan guard
 * session. Reuse ProdukImageService yang sama (tidak dibuat ulang).
 *
 * Gate izin (sama seperti web, 2 kondisi gagal):
 *  1. Belum punya toko (mitra->jastipToko null) → 403
 *  2. Punya toko tapi boleh_kelola_produk=false → 403
 *
 * Multi-gambar (Tahap A, 17 Juli 2026): field `fotos[]` (max 5 total,
 * termasuk kolom `foto` lama). Foto pertama disinkron ke kolom `foto`
 * lama (backward compat endpoint pelanggan yang masih baca `foto_url`
 * dari foto tunggal). Foto ke-2 s/d ke-5 masuk tabel `jastip_produk_fotos`.
 *
 * Varian (Tahap B, 17 Juli 2026): field `varian_groups` (JSON string) +
 * `varian_fotos[groupIndex][varianIndex]` (file, opsional per varian).
 * Strategy UPSERT (match by id, BUKAN replace-all seperti syncVarianGroups
 * di web) — supaya foto varian tidak ikut terhapus tiap kali mitra edit
 * produk. Harga varian ABSOLUT (kolom `harga`, diisi mitra) — kolom
 * `tambah_harga` (delta) lama tetap dihitung otomatis dari
 * `harga - harga dasar produk` supaya `JastipOrderApiController` (checkout
 * pelanggan, TIDAK disentuh di sini) tetap hitung total harga order benar
 * tanpa perlu diubah. Lihat `upsertVarianGroups()`.
 */
class ProdukApiController extends Controller
{
    /**
     * Resolve toko milik mitra login + cek izin. Return null kalau lolos
     * gate tidak terpenuhi — caller yang tanggung jawab return 403.
     */
    private function resolveToko(Request $request): ?\App\Models\JastipToko
    {
        $mitra = $request->user();
        $toko = $mitra->jastipToko;

        if ($toko === null || ! $toko->boleh_kelola_produk) {
            return null;
        }

        return $toko;
    }

    /* =========================================================================
     | GET /api/v1/zasha/produk — daftar produk toko mitra login
     | =======================================================================*/
    public function index(Request $request): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        $produks = $toko->produks()
            ->with(['produkKategori:id,nama', 'merek:id,nama', 'satuanProduk:id,nama', 'warung:id,nama', 'fotos', 'varianGroups.varians'])
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return response()->json([
            'produks' => $produks->map(fn (JastipProduk $p) => $this->presentProduk($p))->all(),
        ]);
    }

    /* =========================================================================
     | POST /api/v1/zasha/produk — tambah produk baru
     | =======================================================================*/
    public function store(Request $request): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:200'],
            'deskripsi'          => ['nullable', 'string', 'max:1000'],
            'produk_kategori_id' => ['nullable', 'integer', 'exists:produk_kategoris,id'],
            'merek_id'           => ['nullable', 'integer', 'exists:mereks,id'],
            'satuan_produk_id'   => ['nullable', 'integer', 'exists:satuan_produks,id'],
            'isi_per_satuan'     => ['nullable', 'integer', 'min:0'],
            // Hasil scan barcode sisi seller (case-3 "Produk Master", jalur
            // scan-tidak-ketemu-master) — TIDAK unique, murni jejak untuk
            // admin mencocokkan & mengangkat jadi ProdukMaster nanti.
            'barcode'            => ['nullable', 'string', 'max:64'],
            // Warung asal produk — WAJIB (case-13). Rule::exists ikut where
            // jastip_toko_id supaya mitra tidak bisa assign warung milik
            // toko lain.
            'warung_id'          => ['required', 'integer', Rule::exists('jastip_toko_warung', 'jastip_warung_id')->where('jastip_toko_id', $toko->id)],
            'harga'              => ['required', 'numeric', 'min:0'],
            'stok'               => ['required', 'integer', 'min:0'],
            'berat'              => ['nullable', 'integer', 'min:0'],
            'satuan_berat'       => ['nullable', Rule::in(array_keys(JastipProduk::SATUAN_BERAT_OPTIONS))],
            'panjang'            => ['nullable', 'numeric', 'min:0'],
            'lebar'              => ['nullable', 'numeric', 'min:0'],
            'tinggi'             => ['nullable', 'numeric', 'min:0'],
            'mudah_pecah'        => ['nullable', 'boolean'],
            'makhluk_hidup'      => ['nullable', 'boolean'],
            'is_promo'           => ['nullable', 'boolean'],
            'harga_promo'        => ['nullable', 'numeric', 'min:0', 'lt:harga'],
            // Ongkir per produk — sama aturan dgn form Filament, lihat
            // docs/fitur/ongkir-per-produk.md. required_if: field persen
            // wajib diisi kalau mode = potongan.
            'ongkir_mode'              => ['nullable', Rule::in(array_keys(JastipProduk::ONGKIR_MODE_OPTIONS))],
            'ongkir_potongan_persen'   => ['nullable', 'integer', 'min:1', 'max:99', 'required_if:ongkir_mode,' . JastipProduk::ONGKIR_POTONGAN],
            // Gerbang kurir-relay per produk — lihat JastipKurirService::bolehDilempar().
            'boleh_kurir_lain'         => ['nullable', 'boolean'],
            'fotos'              => ['nullable', 'array', 'max:5'],
            'fotos.*'            => ['image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
            'varian_fotos.*.*'   => ['nullable', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'    => 'Nama produk wajib diisi.',
            'harga.required'   => 'Harga wajib diisi.',
            'harga.min'        => 'Harga tidak boleh negatif.',
            'stok.required'    => 'Stok wajib diisi.',
            'stok.min'         => 'Stok tidak boleh negatif.',
            'berat.min'        => 'Berat tidak boleh negatif.',
            'warung_id.required' => 'Pilih warung asal produk.',
            'warung_id.exists' => 'Warung tidak ditemukan.',
            'harga_promo.lt'   => 'Harga promo harus lebih murah dari harga asli.',
            'harga_promo.min'  => 'Harga promo tidak boleh negatif.',
            'ongkir_potongan_persen.required_if' => 'Isi persentase potongan ongkir.',
            'ongkir_potongan_persen.min'         => 'Minimal 1%.',
            'ongkir_potongan_persen.max'         => 'Maksimal 99%.',
            'fotos.max'        => 'Maksimal 5 foto per produk.',
            'fotos.*.image'    => 'File harus berupa gambar.',
            'fotos.*.max'      => 'Ukuran tiap foto maksimal 10 MB.',
            'fotos.*.mimes'    => 'Format foto: jpg, jpeg, png, atau webp.',
            'varian_fotos.*.*.image' => 'Foto varian harus berupa gambar.',
            'varian_fotos.*.*.max'   => 'Ukuran foto varian maksimal 10 MB.',
            'varian_fotos.*.*.mimes' => 'Format foto varian: jpg, jpeg, png, atau webp.',
        ]);

        // Snapshot string lama tetap diisi dari nama kategori — supaya app
        // pelanggan versi lama (baca kolom `kategori`) tidak menerima data kosong.
        $kategoriId = $validated['produk_kategori_id'] ?? null;
        $kategoriNama = $kategoriId !== null
            ? ProdukKategori::find($kategoriId)?->nama
            : null;

        $fotoFiles = $request->file('fotos', []);
        $imageService = app(ProdukImageService::class);

        // Foto pertama (urutan 0) disimpan ke kolom `foto` lama — backward
        // compat untuk pelanggan app yang masih baca foto tunggal.
        $fotoPathPertama = ! empty($fotoFiles) ? $imageService->store($fotoFiles[0]) : null;

        $isPromo = $request->boolean('is_promo') && isset($validated['harga_promo']);
        $ongkirMode = $validated['ongkir_mode'] ?? JastipProduk::ONGKIR_NORMAL;

        $produk = $toko->produks()->create([
            'nama'               => $validated['nama'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'kategori'           => $kategoriNama,
            'produk_kategori_id' => $kategoriId,
            'merek_id'           => $validated['merek_id'] ?? null,
            'satuan_produk_id'   => $validated['satuan_produk_id'] ?? null,
            'isi_per_satuan'     => $validated['isi_per_satuan'] ?? null,
            'barcode'            => $validated['barcode'] ?? null,
            'warung_id'          => $validated['warung_id'] ?? null,
            'harga'              => $validated['harga'],
            'stok'               => (int) $validated['stok'],
            'berat'              => $validated['berat'] ?? null,
            'satuan_berat'       => $validated['satuan_berat'] ?? null,
            'panjang'            => $validated['panjang'] ?? null,
            'lebar'              => $validated['lebar'] ?? null,
            'tinggi'             => $validated['tinggi'] ?? null,
            'mudah_pecah'        => $request->boolean('mudah_pecah'),
            'makhluk_hidup'      => $request->boolean('makhluk_hidup'),
            'foto'               => $fotoPathPertama,
            'is_tersedia'        => true,
            'is_promo'           => $isPromo,
            'harga_promo'        => $isPromo ? $validated['harga_promo'] : null,
            'urutan'             => 0,
            'ongkir_mode'             => $ongkirMode,
            'ongkir_potongan_persen'  => $ongkirMode === JastipProduk::ONGKIR_POTONGAN ? $validated['ongkir_potongan_persen'] : null,
            'boleh_kurir_lain'        => $request->boolean('boleh_kurir_lain'),
        ]);

        // Foto ke-2 s/d ke-5 masuk tabel jastip_produk_fotos, urutan 1..N.
        foreach (array_slice($fotoFiles, 1) as $i => $file) {
            JastipProdukFoto::create([
                'jastip_produk_id' => $produk->id,
                'path'             => $imageService->store($file),
                'urutan'           => $i + 1,
            ]);
        }

        $varianGroupsInput = $this->parseVarianGroupsInput($request);
        if ($varianGroupsInput === false) {
            return response()->json([
                'message' => 'Format varian_groups tidak valid (harus JSON array).',
            ], 422);
        }
        $this->upsertVarianGroups($produk, $varianGroupsInput, $request);

        $produk->load('produkKategori:id,nama', 'merek:id,nama', 'satuanProduk:id,nama', 'fotos', 'varianGroups.varians');

        return response()->json([
            'message' => 'Produk berhasil ditambahkan.',
            'produk'  => $this->presentProduk($produk),
        ], 201);
    }

    /* =========================================================================
     | PUT /api/v1/zasha/produk/{id} — edit produk
     | =======================================================================*/
    public function update(Request $request, int $id): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        // Scoped ke toko mitra login — produk orang lain → 404
        $produk = $toko->produks()->findOrFail($id);

        $validated = $request->validate([
            'nama'               => ['required', 'string', 'max:200'],
            'deskripsi'          => ['nullable', 'string', 'max:1000'],
            'produk_kategori_id' => ['nullable', 'integer', 'exists:produk_kategoris,id'],
            'merek_id'           => ['nullable', 'integer', 'exists:mereks,id'],
            'satuan_produk_id'   => ['nullable', 'integer', 'exists:satuan_produks,id'],
            'isi_per_satuan'     => ['nullable', 'integer', 'min:0'],
            'barcode'            => ['nullable', 'string', 'max:64'],
            'warung_id'          => ['required', 'integer', Rule::exists('jastip_toko_warung', 'jastip_warung_id')->where('jastip_toko_id', $toko->id)],
            'harga'              => ['required', 'numeric', 'min:0'],
            'stok'               => ['required', 'integer', 'min:0'],
            'berat'              => ['nullable', 'integer', 'min:0'],
            'satuan_berat'       => ['nullable', Rule::in(array_keys(JastipProduk::SATUAN_BERAT_OPTIONS))],
            'panjang'            => ['nullable', 'numeric', 'min:0'],
            'lebar'              => ['nullable', 'numeric', 'min:0'],
            'tinggi'             => ['nullable', 'numeric', 'min:0'],
            'mudah_pecah'        => ['nullable', 'boolean'],
            'makhluk_hidup'      => ['nullable', 'boolean'],
            'is_promo'           => ['nullable', 'boolean'],
            'harga_promo'        => ['nullable', 'numeric', 'min:0', 'lt:harga'],
            'ongkir_mode'              => ['nullable', Rule::in(array_keys(JastipProduk::ONGKIR_MODE_OPTIONS))],
            'ongkir_potongan_persen'   => ['nullable', 'integer', 'min:1', 'max:99', 'required_if:ongkir_mode,' . JastipProduk::ONGKIR_POTONGAN],
            'boleh_kurir_lain'         => ['nullable', 'boolean'],
            'fotos'              => ['nullable', 'array', 'max:5'],
            'fotos.*'            => ['image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
            'hapus_foto_ids'     => ['nullable', 'array'],
            'hapus_foto_ids.*'   => ['integer'],
            'varian_fotos.*.*'   => ['nullable', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'  => 'Nama produk wajib diisi.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.min'      => 'Harga tidak boleh negatif.',
            'stok.required'  => 'Stok wajib diisi.',
            'stok.min'       => 'Stok tidak boleh negatif.',
            'berat.min'      => 'Berat tidak boleh negatif.',
            'warung_id.required' => 'Pilih warung asal produk.',
            'warung_id.exists' => 'Warung tidak ditemukan.',
            'harga_promo.lt'  => 'Harga promo harus lebih murah dari harga asli.',
            'harga_promo.min' => 'Harga promo tidak boleh negatif.',
            'ongkir_potongan_persen.required_if' => 'Isi persentase potongan ongkir.',
            'ongkir_potongan_persen.min'         => 'Minimal 1%.',
            'ongkir_potongan_persen.max'         => 'Maksimal 99%.',
            'fotos.max'      => 'Maksimal 5 foto per produk.',
            'fotos.*.image'  => 'File harus berupa gambar.',
            'fotos.*.max'    => 'Ukuran tiap foto maksimal 10 MB.',
            'varian_fotos.*.*.image' => 'Foto varian harus berupa gambar.',
            'varian_fotos.*.*.max'   => 'Ukuran foto varian maksimal 10 MB.',
            'varian_fotos.*.*.mimes' => 'Format foto varian: jpg, jpeg, png, atau webp.',
            'fotos.*.mimes'  => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        // ID 0 = sentinel untuk foto pertama (kolom `foto` lama, tidak
        // punya row di jastip_produk_fotos). ID lain = jastip_produk_fotos.id.
        $hapusIds = array_map('intval', $validated['hapus_foto_ids'] ?? []);
        $hapusFotoPertama = in_array(0, $hapusIds, true);
        $hapusFotoLainIds = array_values(array_filter($hapusIds, fn ($v) => $v !== 0));

        $fotoLainExisting = $produk->fotos; // Collection<JastipProdukFoto>, sudah terurut
        $sisaFotoLain = $fotoLainExisting->whereNotIn('id', $hapusFotoLainIds);

        $fotoBaruFiles = $request->file('fotos', []);

        // Validasi total foto SETELAH operasi tidak boleh > 5.
        $totalSetelah = ($hapusFotoPertama ? 0 : ($produk->foto ? 1 : 0))
            + $sisaFotoLain->count()
            + count($fotoBaruFiles);
        if ($totalSetelah > 5) {
            return response()->json([
                'message' => 'Total foto produk maksimal 5. Hapus foto lama dulu sebelum menambah.',
            ], 422);
        }

        $imageService = app(ProdukImageService::class);

        DB::transaction(function () use (
            $produk,
            $hapusFotoPertama,
            $hapusFotoLainIds,
            $sisaFotoLain,
            $fotoBaruFiles,
            $imageService
        ) {
            // Hapus foto non-pertama yang diminta: file fisik + record.
            if (! empty($hapusFotoLainIds)) {
                $toDelete = $produk->fotos->whereIn('id', $hapusFotoLainIds);
                foreach ($toDelete as $foto) {
                    Storage::disk('public')->delete($foto->path);
                    $foto->delete();
                }
            }

            $fotoPathPertama = $produk->foto;

            if ($hapusFotoPertama) {
                if ($produk->foto) {
                    Storage::disk('public')->delete($produk->foto);
                }
                // Promosikan foto tersisa paling awal jadi foto pertama
                // (kolom `foto`) — backward compat supaya kolom `foto`
                // selalu terisi kalau masih ada foto sama sekali.
                $promoted = $sisaFotoLain->first();
                if ($promoted) {
                    $fotoPathPertama = $promoted->path;
                    $promoted->delete();
                    $sisaFotoLain = $sisaFotoLain->reject(
                        fn ($f) => $f->id === $promoted->id
                    );
                } else {
                    $fotoPathPertama = null;
                }
            }

            // Foto baru: kalau belum ada foto pertama sama sekali (produk
            // baru dibuat tanpa foto, atau baru saja dihapus semua), foto
            // baru pertama jadi foto pertama (kolom `foto`). Sisanya masuk
            // tabel jastip_produk_fotos, urutan lanjutan dari yang tersisa.
            $fotoBaruFiles = array_values($fotoBaruFiles);
            $startIdx = 0;
            if ($fotoPathPertama === null && ! empty($fotoBaruFiles)) {
                $fotoPathPertama = $imageService->store($fotoBaruFiles[0]);
                $startIdx = 1;
            }

            $urutanLanjutan = $sisaFotoLain->max('urutan');
            $urutanLanjutan = $urutanLanjutan !== null ? $urutanLanjutan + 1 : 1;

            for ($i = $startIdx; $i < count($fotoBaruFiles); $i++) {
                JastipProdukFoto::create([
                    'jastip_produk_id' => $produk->id,
                    'path'             => $imageService->store($fotoBaruFiles[$i]),
                    'urutan'           => $urutanLanjutan++,
                ]);
            }

            $produk->foto = $fotoPathPertama;
            $produk->save();
        });

        // Snapshot string lama tetap diisi dari nama kategori — supaya app
        // pelanggan versi lama (baca kolom `kategori`) tidak menerima data kosong.
        $kategoriId = $validated['produk_kategori_id'] ?? null;
        $kategoriNama = $kategoriId !== null
            ? ProdukKategori::find($kategoriId)?->nama
            : null;

        $isPromo = $request->boolean('is_promo') && isset($validated['harga_promo']);
        $ongkirMode = $validated['ongkir_mode'] ?? JastipProduk::ONGKIR_NORMAL;

        $produk->update([
            'nama'               => $validated['nama'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'kategori'           => $kategoriNama,
            'produk_kategori_id' => $kategoriId,
            'merek_id'           => $validated['merek_id'] ?? null,
            'satuan_produk_id'   => $validated['satuan_produk_id'] ?? null,
            'isi_per_satuan'     => $validated['isi_per_satuan'] ?? null,
            'barcode'            => $validated['barcode'] ?? null,
            'warung_id'          => $validated['warung_id'] ?? null,
            'harga'              => $validated['harga'],
            'stok'               => (int) $validated['stok'],
            'berat'              => $validated['berat'] ?? null,
            'satuan_berat'       => $validated['satuan_berat'] ?? null,
            'panjang'            => $validated['panjang'] ?? null,
            'lebar'              => $validated['lebar'] ?? null,
            'tinggi'             => $validated['tinggi'] ?? null,
            'mudah_pecah'        => $request->boolean('mudah_pecah'),
            'makhluk_hidup'      => $request->boolean('makhluk_hidup'),
            'is_promo'           => $isPromo,
            'harga_promo'        => $isPromo ? $validated['harga_promo'] : null,
            'ongkir_mode'             => $ongkirMode,
            'ongkir_potongan_persen'  => $ongkirMode === JastipProduk::ONGKIR_POTONGAN ? $validated['ongkir_potongan_persen'] : null,
            'boleh_kurir_lain'        => $request->boolean('boleh_kurir_lain'),
        ]);

        // Upsert varian SETELAH harga produk ter-update — tambah_harga
        // (delta) dihitung dari harga dasar produk yang BARU.
        $varianGroupsInput = $this->parseVarianGroupsInput($request);
        if ($varianGroupsInput === false) {
            return response()->json([
                'message' => 'Format varian_groups tidak valid (harus JSON array).',
            ], 422);
        }
        if ($varianGroupsInput !== null) {
            $this->upsertVarianGroups($produk, $varianGroupsInput, $request);
        }

        $produk->load('produkKategori:id,nama', 'merek:id,nama', 'satuanProduk:id,nama', 'fotos', 'varianGroups.varians');

        return response()->json([
            'message' => 'Produk berhasil diperbarui.',
            'produk'  => $this->presentProduk($produk),
        ]);
    }

    /* =========================================================================
     | DELETE /api/v1/zasha/produk/{id} — soft delete produk
     | =======================================================================*/
    public function destroy(Request $request, int $id): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        // Scoped ke toko mitra login — produk orang lain → 404
        $produk = $toko->produks()->findOrFail($id);
        $produk->delete(); // soft delete (JastipProduk pakai SoftDeletes)

        return response()->json(['message' => 'Produk berhasil dihapus.']);
    }

    /* =========================================================================
     | PATCH /api/v1/zasha/produk/{id}/toggle — toggle tampil/sembunyikan
     | =======================================================================*/
    public function toggleTersedia(Request $request, int $id): JsonResponse
    {
        $toko = $this->resolveToko($request);
        if ($toko === null) {
            return response()->json([
                'message' => 'Kamu belum punya toko atau belum diizinkan mengelola produk.',
            ], 403);
        }

        $produk = $toko->produks()->findOrFail($id);
        $produk->update(['is_tersedia' => ! $produk->is_tersedia]);

        return response()->json(['is_tersedia' => $produk->is_tersedia]);
    }

    /* =========================================================================
     | GET /api/v1/zasha/produk-kategori — dropdown kategori produk aktif.
     |
     | Back-compat: TANPA query param sama sekali → tetap array flat lama
     | (SEMUA kategori aktif, tanpa filter tingkat) — caller lama
     | (produk_form_screen.dart versi sebelum sub-tugas 3.10) masih baca
     | bentuk ini.
     |
     | Drill-down (sub-tugas 3.10, port dari JastipApiController::
     | kategoriList() pelanggan): kirim `?drilldown=1` untuk dapat bentuk
     | `{items:[{id,nama,icon,parent_id,has_children}]}` — `?parent_id=`
     | kosong/tidak dikirim = ROOT (scopeRoots), diisi = anak kategori itu.
     | =======================================================================*/
    public function kategoriProduk(Request $request): JsonResponse
    {
        if (! $request->boolean('drilldown')) {
            // parent_id disertakan (18 Agustus 2026) supaya klien bisa
            // menurunkan struktur bertingkat dari SATU fetch flat ini saja
            // (tanpa perlu mode ?drilldown=1 yang fetch per-level) — dipakai
            // form produk manual (dropdown kategori bertingkat, root→anak).
            $kategoris = ProdukKategori::active()->ordered()
                ->get(['id', 'nama', 'icon', 'parent_id', 'tampilkan_dimensi', 'tampilkan_sifat_barang']);

            return response()->json($kategoris);
        }

        $query = ProdukKategori::active()->ordered();
        $query = $request->filled('parent_id')
            ? $query->where('parent_id', $request->input('parent_id'))
            : $query->roots();

        $kategoris = $query->get();

        return response()->json([
            'items' => $kategoris->map(fn (ProdukKategori $k) => [
                'id' => $k->id, 'nama' => $k->nama, 'icon' => $k->icon,
                'parent_id' => $k->parent_id,
                'has_children' => $k->children()->exists(),
                'tampilkan_dimensi' => (bool) $k->tampilkan_dimensi,
                'tampilkan_sifat_barang' => (bool) $k->tampilkan_sifat_barang,
            ])->all(),
        ]);
    }

    /* =========================================================================
     | GET /api/v1/zasha/satuan-produk — dropdown satuan produk
     | =======================================================================*/
    public function satuanProduk(): JsonResponse
    {
        $satuans = SatuanProduk::ordered()->get(['id', 'nama']);

        return response()->json($satuans);
    }

    /* =========================================================================
     | Helper — varian (Tahap B, UPSERT — bukan replace-all)
     | =======================================================================*/

    /**
     * Decode field `varian_groups` (JSON string, dikirim lewat FormData
     * multipart karena ada file `varian_fotos` di request yang sama).
     *
     * @return array<int, array<string, mixed>>|false|null
     *   null  = field tidak dikirim sama sekali (caller: biarkan varian
     *           existing apa adanya, khusus update()).
     *   false = dikirim tapi bukan JSON array valid → caller balas 422.
     *   array = berhasil di-decode.
     */
    private function parseVarianGroupsInput(Request $request): array|false|null
    {
        if (! $request->has('varian_groups')) {
            return null;
        }

        $raw = $request->input('varian_groups');
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return false;
        }

        return $decoded;
    }

    /**
     * UPSERT grup varian + varian dari payload `varian_groups` (JSON,
     * sudah di-decode) + file `varian_fotos[groupIndex][varianIndex]`.
     *
     * Beda dengan syncVarianGroups() di web (replace-all): di sini match
     * by `id` → update existing (foto lama dipertahankan kalau tidak ada
     * file baru), `id` null/tidak ada → create baru. Group/varian existing
     * yang id-nya TIDAK muncul di payload → dihapus (hard delete — foto
     * fisiknya juga dihapus dari disk). Snapshot order jastip
     * (`order_jastip_item_varians`) sudah independen dari row ini (nama+
     * harga di-copy saat order dibuat), jadi order lama tidak terpengaruh
     * walau variannya dihapus di sini kemudian.
     *
     * `tambah_harga` (delta) dihitung otomatis dari `harga - $produk->harga`
     * setiap kali varian dibuat/diupdate — supaya JastipOrderApiController
     * (checkout pelanggan, endpoint TERPISAH, TIDAK disentuh) tetap hitung
     * total harga order dengan benar tanpa perlu tahu soal harga absolut.
     */
    private function upsertVarianGroups(JastipProduk $produk, array $groupsInput, Request $request): void
    {
        $hargaDasarProduk = (float) $produk->harga;
        $imageService = app(ProdukImageService::class);

        DB::transaction(function () use ($produk, $groupsInput, $request, $hargaDasarProduk, $imageService) {
            $groupIdsDipakai = [];

            foreach (array_values($groupsInput) as $groupIdx => $groupData) {
                if (! is_array($groupData)) {
                    continue;
                }

                $namaGroup = trim((string) ($groupData['nama'] ?? ''));
                $variansInput = is_array($groupData['varians'] ?? null) ? $groupData['varians'] : [];

                if ($namaGroup === '' || empty($variansInput)) {
                    // Grup tanpa nama atau tanpa varian di-skip (sama
                    // seperti syncVarianGroups web) — bukan error keras,
                    // biar mitra bisa nyicil isi form tanpa gagal submit.
                    continue;
                }

                $groupId = isset($groupData['id']) ? (int) $groupData['id'] : null;
                $existingGroup = $groupId
                    ? $produk->varianGroups()->whereKey($groupId)->first()
                    : null;

                // 'tambahan' kalau tidak dikirim/tidak valid — default aman
                // untuk grup baru (form mitra kirim eksplisit; klien lama yang
                // belum update tetap dapat semantik "tambahan", BUKAN "ganti"
                // yang jadi biang minus besar kalau harga varian kecil).
                $tipeHarga = in_array($groupData['tipe_harga'] ?? null, ['ganti', 'tambahan'], true)
                    ? $groupData['tipe_harga']
                    : 'tambahan';

                $groupAttrs = [
                    'jastip_produk_id' => $produk->id,
                    'nama'             => $namaGroup,
                    'wajib'            => ! empty($groupData['wajib']),
                    'maks_pilih'       => max(1, (int) ($groupData['maks_pilih'] ?? 1)),
                    'tipe_harga'       => $tipeHarga,
                    'urutan'           => $groupIdx,
                ];

                if ($existingGroup) {
                    $existingGroup->update($groupAttrs);
                    $group = $existingGroup;
                } else {
                    $group = JastipProdukVarianGroup::create($groupAttrs);
                }

                $groupIdsDipakai[] = $group->id;
                $varianIdsDipakai = [];

                foreach (array_values($variansInput) as $varianIdx => $varianData) {
                    if (! is_array($varianData)) {
                        continue;
                    }

                    $namaVarian = trim((string) ($varianData['nama'] ?? ''));
                    if ($namaVarian === '' || ! isset($varianData['harga'])) {
                        continue;
                    }

                    $hargaVarian = (float) $varianData['harga'];
                    // 'ganti': harga varian MENGGANTIKAN harga dasar (grup
                    // ukuran, mis. Standard/Extra beda harga produk).
                    // 'tambahan': harga varian DITAMBAHKAN ke harga dasar
                    // (grup topping/addon, boleh 0 = gratis) — sengaja
                    // TIDAK dikurangi hargaDasarProduk, itu akar bug lama
                    // (mitra isi harga topping kecil mis. Rp 1 → delta jadi
                    // minus besar kalau selalu dianggap "ganti").
                    $tambahHarga = $tipeHarga === 'ganti'
                        ? $hargaVarian - $hargaDasarProduk
                        : $hargaVarian;

                    $varianId = isset($varianData['id']) ? (int) $varianData['id'] : null;
                    $existingVarian = $varianId
                        ? $group->varians()->whereKey($varianId)->first()
                        : null;

                    // Foto varian: file baru di request (key
                    // varian_fotos[groupIdx][varianIdx]) → upload + hapus
                    // foto lama. Tidak ada file baru → pertahankan foto lama.
                    $fotoFile = $request->file("varian_fotos.$groupIdx.$varianIdx");
                    $fotoPath = $existingVarian?->foto;
                    if ($fotoFile) {
                        $fotoPath = $imageService->store($fotoFile, $existingVarian?->foto);
                    }

                    // Sub-opsi: array of string "nama" atau "nama=harga"
                    // (harga opsional, mis. "Extra cabe=5000") atau object
                    // {nama, harga}. Disimpan [{nama, harga}], sanitasi di
                    // JastipProdukVarian::sanitizeSubopsi (trim, dedup,
                    // cap 100 char & 20 opsi).
                    $subopsi = JastipProdukVarian::sanitizeSubopsi($varianData['subopsi'] ?? null);

                    $varianAttrs = [
                        'group_id'     => $group->id,
                        'nama'         => $namaVarian,
                        'harga'        => $hargaVarian,
                        'tambah_harga' => $tambahHarga,
                        'foto'         => $fotoPath,
                        'subopsi'      => $subopsi,
                        'urutan'       => $varianIdx,
                    ];

                    if ($existingVarian) {
                        $existingVarian->update($varianAttrs);
                        $varian = $existingVarian;
                    } else {
                        $varian = JastipProdukVarian::create($varianAttrs);
                    }

                    $varianIdsDipakai[] = $varian->id;
                }

                // Varian existing grup ini yang TIDAK ada di payload → hapus
                // (file foto fisik ikut dihapus).
                $variansToDelete = $group->varians()->whereNotIn('id', $varianIdsDipakai)->get();
                foreach ($variansToDelete as $v) {
                    if ($v->foto) {
                        Storage::disk('public')->delete($v->foto);
                    }
                    $v->delete();
                }
            }

            // Grup produk ini yang TIDAK ada di payload → hapus (cascade
            // varians di dalamnya, termasuk foto fisiknya).
            $groupsToDelete = $produk->varianGroups()->whereNotIn('id', $groupIdsDipakai)->get();
            foreach ($groupsToDelete as $g) {
                foreach ($g->varians as $v) {
                    if ($v->foto) {
                        Storage::disk('public')->delete($v->foto);
                    }
                }
                $g->delete();
            }
        });
    }

    /* =========================================================================
     | Helper — shape response produk konsisten
     | =======================================================================*/
    private function presentProduk(JastipProduk $produk): array
    {
        $fotos = [];
        if ($produk->foto) {
            // ID 0 = sentinel foto pertama (kolom `foto` lama, tidak ada
            // row di jastip_produk_fotos). Lihat catatan di update().
            $fotos[] = [
                'id'     => 0,
                'url'    => Storage::disk('public')->url($produk->foto),
                'urutan' => 0,
            ];
        }
        foreach ($produk->fotos as $foto) {
            $fotos[] = [
                'id'     => $foto->id,
                'url'    => Storage::disk('public')->url($foto->path),
                'urutan' => $foto->urutan,
            ];
        }

        $varianGroups = $produk->varianGroups->map(fn (JastipProdukVarianGroup $g) => [
            'id'         => $g->id,
            'nama'       => $g->nama,
            'wajib'      => $g->wajib,
            'maks_pilih' => $g->maks_pilih,
            'tipe_harga' => $g->tipe_harga,
            'urutan'     => $g->urutan,
            'varians'    => $g->varians->map(fn (JastipProdukVarian $v) => [
                'id'       => $v->id,
                'nama'     => $v->nama,
                'harga'    => $v->harga !== null ? (float) $v->harga : null,
                'foto_url' => $v->foto ? Storage::disk('public')->url($v->foto) : null,
                // Untuk prefill kolom teks form mitra: "nama" atau
                // "nama=harga" kalau sub-opsi punya harga tambahan.
                'subopsi'  => collect($v->subopsiNormalized())
                    ->map(fn ($o) => $o['harga'] > 0 ? "{$o['nama']}={$o['harga']}" : $o['nama'])
                    ->all(),
                'urutan'   => $v->urutan,
            ])->all(),
        ])->all();

        return [
            'id'                => $produk->id,
            'nama'              => $produk->nama,
            'deskripsi'         => $produk->deskripsi,
            'harga'             => (float) $produk->harga,
            'is_promo'          => (bool) $produk->is_promo,
            'harga_promo'       => $produk->harga_promo !== null ? (float) $produk->harga_promo : null,
            'stok'              => $produk->stok,
            'berat'             => $produk->berat,
            'satuan_berat'      => $produk->satuan_berat,
            'panjang'           => $produk->panjang !== null ? (float) $produk->panjang : null,
            'lebar'             => $produk->lebar !== null ? (float) $produk->lebar : null,
            'tinggi'            => $produk->tinggi !== null ? (float) $produk->tinggi : null,
            'mudah_pecah'       => (bool) $produk->mudah_pecah,
            'makhluk_hidup'     => (bool) $produk->makhluk_hidup,
            'is_tersedia'       => $produk->is_tersedia,
            'urutan'            => $produk->urutan,
            'foto_url'          => $produk->foto ? Storage::disk('public')->url($produk->foto) : null,
            'fotos'             => $fotos,
            'varian_groups'     => $varianGroups,
            'kategori_nama'      => $produk->produkKategori?->nama ?? $produk->kategori,
            'produk_kategori_id' => $produk->produk_kategori_id,
            'merek_id'          => $produk->merek_id,
            'merek_nama'        => $produk->merek?->nama,
            'produk_master_id'  => $produk->produk_master_id,
            'barcode'           => $produk->barcode,
            'satuan'            => $produk->satuanProduk?->nama,
            'satuan_produk_id'  => $produk->satuan_produk_id,
            'isi_per_satuan'    => $produk->isi_per_satuan,
            'warung_id'         => $produk->warung_id,
            'warung_nama'       => $produk->warung?->nama,
            'ongkir_mode'             => $produk->ongkir_mode,
            'ongkir_potongan_persen'  => $produk->ongkir_potongan_persen,
            'boleh_kurir_lain'        => (bool) $produk->boleh_kurir_lain,
            'created_at'        => $produk->created_at?->toIso8601String(),
        ];
    }
}
