<?php

namespace App\Http\Controllers\Mitra;

use App\Exports\JastipProdukTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\JastipProdukVarianImport;
use App\Models\JastipProduk;
use App\Models\JastipProdukFoto;
use App\Models\JastipProdukVarian;
use App\Models\JastipProdukVarianGroup;
use App\Models\JastipToko;
use App\Models\ProdukKategori;
use App\Models\SatuanProduk;
use App\Services\ProdukImageService;
use App\Services\VarianGroupSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/**
 * ProdukController — kelola produk jastip milik mitra via web.
 *
 * Guard: zasha (session). Mitra hanya bisa akses produk toko miliknya sendiri.
 *
 * Gate izin (3 kondisi):
 *  1. Belum punya toko → pesan "belum punya toko"
 *  2. Punya toko tapi boleh_kelola_produk=false → pesan "belum diizinkan"
 *  3. Punya toko + diizinkan → akses penuh (hanya toko sendiri)
 *
 * DIPAKAI DUA DOMAIN (sub-tugas 3.3): `mitra.zasha.online/produk` DAN
 * `seller.zasha.online/produk` reuse controller yang SAMA PERSIS — pola
 * domain-aware sama seperti WarungController (lihat docblock kelas itu),
 * TIDAK PERNAH hardcode 'mitra.produk.xxx', selalu lewat routeName().
 */
class ProdukController extends Controller
{
    /**
     * 'mitra' atau 'seller' — dideteksi dari nama route saat ini.
     */
    private function domainPrefix(): string
    {
        return request()->routeIs('seller.*') ? 'seller' : 'mitra';
    }

    /** Bangun nama route lengkap sesuai domain aktif, mis. routeName('produk.index'). */
    private function routeName(string $suffix): string
    {
        return $this->domainPrefix() . '.' . $suffix;
    }

    /** Layout Blade sesuai domain aktif — dikirim ke view sebagai $layout. */
    private function layoutName(): string
    {
        return 'layouts.' . $this->domainPrefix();
    }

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
            return redirect()->route($this->routeName('produk.index'))
                ->with('info', 'Anda belum punya toko. Hubungi admin untuk mendapatkan toko.');
        }

        if (! $toko->boleh_kelola_produk) {
            return redirect()->route($this->routeName('produk.index'))
                ->with('warning', 'Toko Anda belum diizinkan mengelola produk. Hubungi admin.');
        }

        return $toko;
    }

    /* =========================================================================
     | GET /mitra/produk — daftar produk
     | =======================================================================*/
    public function index(Request $request)
    {
        $zasha = Auth::guard('zasha')->user();

        $toko = JastipToko::where('zasha_id', $zasha->id)->first();

        // Tidak punya toko atau belum diizinkan → tampilkan view dengan pesan
        $produks = null;
        $warungs = collect();
        $warungId = $request->integer('warung_id') ?: null;

        if ($toko && $toko->boleh_kelola_produk) {
            $warungs = $toko->warungs()->get();

            $produks = $toko->produks()
                // 'produkMaster.media' — supaya foto_utama_url (fallback ke foto
                // Produk Master saat produk belum punya foto sendiri) tidak N+1.
                ->with(['warung:id,nama', 'produkMaster.media'])
                ->when($warungId !== null, fn ($q) => $q->where('warung_id', $warungId))
                ->orderBy('urutan')
                ->orderBy('nama')
                ->get();
        }

        return view('mitra.produk.index', compact('toko', 'produks', 'warungs', 'warungId'), [
            'prefix' => $this->domainPrefix(),
            'layout' => $this->layoutName(),
        ]);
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
        $satuans = SatuanProduk::ordered()->get();
        $warungs = $toko->warungs()->get();

        return view('mitra.produk.create', compact('toko', 'kategoris', 'satuans', 'warungs'), [
            'prefix' => $this->domainPrefix(),
            'layout' => $this->layoutName(),
        ]);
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
            'satuan_produk_id'    => ['nullable', 'integer', 'exists:satuan_produks,id'],
            // Warung asal produk — WAJIB (case-13: warung_id nullable
            // bikin produk hilang dari etalase per-warung pelanggan).
            // Cek kepemilikan lewat tabel pivot jastip_toko_warung (bukan
            // kolom jastip_toko_id di jastip_warung — sudah dihapus migration
            // 2026_08_16_150000, lihat bug-4 solution_and_problem) supaya
            // mitra tidak bisa assign warung milik toko lain.
            'warung_id'           => ['required', 'integer', Rule::exists('jastip_toko_warung', 'jastip_warung_id')->where('jastip_toko_id', $toko->id)],
            'harga'               => ['required', 'numeric', 'min:0'],
            'stok'                => ['required', 'integer', 'min:0'],
            'berat'               => ['nullable', 'integer', 'min:0'],
            'satuan_berat'        => ['nullable', Rule::in(array_keys(JastipProduk::SATUAN_BERAT_OPTIONS))],
            'panjang'             => ['nullable', 'numeric', 'min:0'],
            'lebar'               => ['nullable', 'numeric', 'min:0'],
            'tinggi'              => ['nullable', 'numeric', 'min:0'],
            'mudah_pecah'         => ['nullable', 'boolean'],
            'makhluk_hidup'       => ['nullable', 'boolean'],
            'is_promo'            => ['nullable', 'boolean'],
            'harga_promo'         => ['nullable', 'numeric', 'min:0', 'lt:harga'],
            // Ongkir per produk — required_if: field persen wajib diisi
            // kalau mode = potongan. Lihat docs/fitur/ongkir-per-produk.md.
            'ongkir_mode'             => ['nullable', Rule::in(array_keys(JastipProduk::ONGKIR_MODE_OPTIONS))],
            'ongkir_potongan_persen'  => ['nullable', 'integer', 'min:1', 'max:99', 'required_if:ongkir_mode,' . JastipProduk::ONGKIR_POTONGAN],
            // Gerbang kurir-relay per produk — lihat JastipKurirService::bolehDilempar().
            'boleh_kurir_lain'        => ['nullable', 'boolean'],
            'fotos'              => ['nullable', 'array', 'max:5'],
            'fotos.*'            => ['image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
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
        ]);

        $fotoFiles = $request->file('fotos', []);
        $imageService = app(ProdukImageService::class);

        // Foto pertama (urutan 0) disimpan ke kolom `foto` lama — backward
        // compat untuk pelanggan app yang masih baca foto tunggal. Pola
        // sama persis dengan ProdukApiController::store() (Flutter).
        $fotoPath = ! empty($fotoFiles) ? $imageService->store($fotoFiles[0]) : null;

        // Snapshot string lama tetap diisi dari nama kategori — supaya app
        // pelanggan versi lama (baca kolom `kategori`) tidak menerima data kosong.
        $kategoriId = $validated['produk_kategori_id'] ?? null;
        $kategoriNama = $kategoriId !== null
            ? ProdukKategori::find($kategoriId)?->nama
            : null;

        $isPromo = $request->boolean('is_promo') && isset($validated['harga_promo']);
        $ongkirMode = $validated['ongkir_mode'] ?? JastipProduk::ONGKIR_NORMAL;

        $produk = $toko->produks()->create([
            'nama'                => $validated['nama'],
            'deskripsi'           => $validated['deskripsi'] ?? null,
            'kategori'            => $kategoriNama,
            'produk_kategori_id'  => $kategoriId,
            'satuan_produk_id'    => $validated['satuan_produk_id'] ?? null,
            'warung_id'           => $validated['warung_id'] ?? null,
            'harga'               => $validated['harga'],
            'stok'                => (int) $validated['stok'],
            'berat'               => $validated['berat'] ?? null,
            'satuan_berat'        => $validated['satuan_berat'] ?? null,
            'panjang'             => $validated['panjang'] ?? null,
            'lebar'               => $validated['lebar'] ?? null,
            'tinggi'              => $validated['tinggi'] ?? null,
            'mudah_pecah'         => $request->boolean('mudah_pecah'),
            'makhluk_hidup'       => $request->boolean('makhluk_hidup'),
            'foto'                => $fotoPath,
            'is_tersedia'         => true,
            'is_promo'            => $isPromo,
            'harga_promo'         => $isPromo ? $validated['harga_promo'] : null,
            'urutan'              => 0,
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

        $this->syncVarianGroups($produk, $request->input('varian_groups', []));

        return redirect()->route($this->routeName('produk.index'))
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
            ->with('varianGroups.varians', 'fotos')
            ->findOrFail($id);
        $kategoris = ProdukKategori::active()->ordered()->get();
        $satuans = SatuanProduk::ordered()->get();
        $warungs = $toko->warungs()->get();

        return view('mitra.produk.edit', compact('toko', 'produk', 'kategoris', 'satuans', 'warungs'), [
            'prefix' => $this->domainPrefix(),
            'layout' => $this->layoutName(),
        ]);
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
            'satuan_produk_id'   => ['nullable', 'integer', 'exists:satuan_produks,id'],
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
            'ongkir_mode'             => ['nullable', Rule::in(array_keys(JastipProduk::ONGKIR_MODE_OPTIONS))],
            'ongkir_potongan_persen'  => ['nullable', 'integer', 'min:1', 'max:99', 'required_if:ongkir_mode,' . JastipProduk::ONGKIR_POTONGAN],
            'boleh_kurir_lain'        => ['nullable', 'boolean'],
            'fotos'              => ['nullable', 'array', 'max:5'],
            'fotos.*'            => ['image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
            'hapus_foto_ids'     => ['nullable', 'array'],
            'hapus_foto_ids.*'   => ['integer'],
        ], [
            'nama.required'  => 'Nama produk wajib diisi.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.min'      => 'Harga tidak boleh negatif.',
            'stok.required'  => 'Stok wajib diisi.',
            'stok.min'       => 'Stok tidak boleh negatif.',
            'berat.min'      => 'Berat tidak boleh negatif.',
            'warung_id.required' => 'Pilih warung asal produk.',
            'warung_id.exists' => 'Warung tidak ditemukan.',
            'harga_promo.lt'   => 'Harga promo harus lebih murah dari harga asli.',
            'harga_promo.min'  => 'Harga promo tidak boleh negatif.',
            'ongkir_potongan_persen.required_if' => 'Isi persentase potongan ongkir.',
            'ongkir_potongan_persen.min'         => 'Minimal 1%.',
            'ongkir_potongan_persen.max'         => 'Maksimal 99%.',
            'fotos.max'      => 'Maksimal 5 foto per produk.',
            'fotos.*.image'  => 'File harus berupa gambar.',
            'fotos.*.max'    => 'Ukuran tiap foto maksimal 10 MB.',
            'fotos.*.mimes'  => 'Format foto: jpg, jpeg, png, atau webp.',
        ]);

        // ID 0 = sentinel untuk foto pertama (kolom `foto` lama, tidak
        // punya row di jastip_produk_fotos). ID lain = jastip_produk_fotos.id.
        // Pola sama persis dengan ProdukApiController::update() (Flutter).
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
            return redirect()->back()->withInput()
                ->with('warning', 'Total foto produk maksimal 5. Hapus foto lama dulu sebelum menambah.');
        }

        $imageService = app(ProdukImageService::class);
        $fotoPath = $produk->foto; // default: pakai foto lama

        DB::transaction(function () use (
            $produk,
            $hapusFotoPertama,
            $hapusFotoLainIds,
            $sisaFotoLain,
            $fotoBaruFiles,
            $imageService,
            &$fotoPath
        ) {
            // Hapus foto non-pertama yang diminta: file fisik + record.
            if (! empty($hapusFotoLainIds)) {
                $toDelete = $produk->fotos->whereIn('id', $hapusFotoLainIds);
                foreach ($toDelete as $foto) {
                    Storage::disk('public')->delete($foto->path);
                    $foto->delete();
                }
            }

            if ($hapusFotoPertama) {
                if ($produk->foto) {
                    Storage::disk('public')->delete($produk->foto);
                }
                // Promosikan foto tersisa paling awal jadi foto pertama
                // (kolom `foto`) — backward compat supaya kolom `foto`
                // selalu terisi kalau masih ada foto sama sekali.
                $promoted = $sisaFotoLain->first();
                if ($promoted) {
                    $fotoPath = $promoted->path;
                    $promoted->delete();
                    $sisaFotoLain = $sisaFotoLain->reject(
                        fn ($f) => $f->id === $promoted->id
                    );
                } else {
                    $fotoPath = null;
                }
            }

            // Foto baru: kalau belum ada foto pertama sama sekali, foto
            // baru pertama jadi foto pertama (kolom `foto`). Sisanya masuk
            // tabel jastip_produk_fotos, urutan lanjutan dari yang tersisa.
            $fotoBaruFiles = array_values($fotoBaruFiles);
            $startIdx = 0;
            if ($fotoPath === null && ! empty($fotoBaruFiles)) {
                $fotoPath = $imageService->store($fotoBaruFiles[0]);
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
            'satuan_produk_id'   => $validated['satuan_produk_id'] ?? null,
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
            'foto'               => $fotoPath,
            'is_promo'           => $isPromo,
            'harga_promo'        => $isPromo ? $validated['harga_promo'] : null,
            'ongkir_mode'             => $ongkirMode,
            'ongkir_potongan_persen'  => $ongkirMode === JastipProduk::ONGKIR_POTONGAN ? $validated['ongkir_potongan_persen'] : null,
            'boleh_kurir_lain'        => $request->boolean('boleh_kurir_lain'),
        ]);

        $this->syncVarianGroups($produk, $request->input('varian_groups', []));

        return redirect()->route($this->routeName('produk.index'))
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

        return redirect()->route($this->routeName('produk.index'))
            ->with('success', 'Produk berhasil dihapus.');
    }

    /* =========================================================================
     | GET /mitra/produk/import — form bulk upload Excel
     | =======================================================================*/
    public function importForm()
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        return view('mitra.produk.import', compact('toko'), [
            'prefix' => $this->domainPrefix(),
            'layout' => $this->layoutName(),
        ]);
    }

    /* =========================================================================
     | GET /mitra/produk/import/template — unduh template Excel
     | =======================================================================*/
    public function importTemplate()
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        return Excel::download(new JastipProdukTemplateExport, 'template-produk-jastip.xlsx');
    }

    /* =========================================================================
     | POST /mitra/produk/import — proses bulk upload Excel
     | =======================================================================*/
    public function importStore(Request $request)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes'    => 'Format CSV tidak didukung, gunakan file Excel (.xlsx/.xls) dari template yang disediakan.',
            'file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        $import = new JastipProdukVarianImport($toko, app(VarianGroupSyncService::class));

        // Excel::import bisa melempar macam-macam (file korup, sheet tidak
        // sesuai, formula aneh, memori habis). SEBELUM ini tidak ditangkap
        // sama sekali → seller cuma lihat HALAMAN 500 tanpa petunjuk apa pun
        // (dilaporkan 22 Agustus 2026). Sekarang: exception dicatat lengkap
        // ke log (untuk diagnosis) lalu seller dapat pesan yang bisa
        // ditindaklanjuti.
        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            Log::error('ProdukController::importStore gagal', [
                'toko_id'   => $toko->id,
                'nama_file' => $request->file('file')?->getClientOriginalName(),
                'error'     => $e->getMessage(),
                'trace'     => $e->getTraceAsString(),
            ]);

            return redirect()->route($this->routeName('produk.import.form'))
                ->with('warning', 'File tidak bisa dibaca. Pastikan memakai template terbaru '
                    .'(tombol "Download Template" di halaman ini) dan file tidak rusak. '
                    .'Kalau masih gagal, hubungi admin.');
        }

        // Sheet 'Produk' tidak ada = file bukan dari template terbaru.
        // Dicek DULUAN sebelum cek $errors, karena dalam kasus ini $errors
        // memang kosong (tidak ada satu baris pun yang sempat dibaca) —
        // pesan "periksa kembali file Anda" di bawah akan menyesatkan.
        if ($import->sheetProdukHilang()) {
            return redirect()->route($this->routeName('produk.import.form'))
                ->with('warning', 'File ini tidak punya sheet bernama "Produk", '
                    .'jadi tidak ada yang bisa diimpor. Kemungkinan besar kamu memakai '
                    .'template versi lama. Silakan tekan "Download Template" di halaman '
                    .'ini, isi ulang datanya di file baru itu, lalu upload lagi.');
        }

        $errors = $import->errors();

        if ($import->jumlahProdukBerhasil() === 0 && ! empty($errors)) {
            return redirect()->route($this->routeName('produk.import.form'))
                ->with('warning', 'Tidak ada produk yang berhasil diimpor. Periksa kembali file Anda.')
                ->with('import_errors', $errors);
        }

        $pesan = "{$import->jumlahProdukBerhasil()} produk berhasil diimpor.";
        if (! empty($errors)) {
            $pesan .= ' '.count($errors).' baris dilewati karena tidak valid.';
        }

        return redirect()->route($this->routeName('produk.index'))
            ->with('success', $pesan)
            ->with('import_errors', $errors);
    }

    /* =========================================================================
     | GET /mitra/produk/foto-massal — form upload foto massal
     | =======================================================================*/
    public function fotoBulkForm()
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $tanpaFoto = $toko->produks()->whereNull('foto')->orderBy('nama')->pluck('nama');

        return view('mitra.produk.foto-massal', compact('toko', 'tanpaFoto'), [
            'prefix' => $this->domainPrefix(),
            'layout' => $this->layoutName(),
        ]);
    }

    /* =========================================================================
     | POST /mitra/produk/foto-massal — proses upload foto massal
     |
     | Cocokkan tiap file ke produk milik toko ini by NAMA FILE (tanpa
     | ekstensi) == NAMA PRODUK, case-insensitive + trim. Kolektif: file
     | yang cocok tetap diproses walau ada yang gagal cocok — bukan fail-all
     | (pola sama dengan JastipProdukImport).
     | =======================================================================*/
    public function fotoBulkStore(Request $request, ProdukImageService $imageService)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $request->validate([
            'fotos'   => ['required', 'array', 'min:1', 'max:50'],
            'fotos.*' => ['image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'fotos.required' => 'Pilih minimal 1 foto.',
            'fotos.max'      => 'Maksimal 50 foto per upload — sisanya upload di batch berikutnya.',
            'fotos.*.image'  => 'Salah satu file bukan gambar yang valid.',
            'fotos.*.max'    => 'Salah satu foto melebihi 2 MB.',
            'fotos.*.mimes'  => 'Format foto harus JPG, PNG, atau WebP.',
        ]);

        // Map nama produk (lowercase, trim) -> produk, di-scope ke toko ini.
        $produkByNama = $toko->produks()->get()
            ->keyBy(fn (JastipProduk $p) => mb_strtolower(trim($p->nama)));

        $berhasil = 0;
        $gagal = []; // nama file => alasan

        foreach ($request->file('fotos', []) as $file) {
            $namaFile = mb_strtolower(trim(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)));
            $produk = $produkByNama->get($namaFile);

            if ($produk === null) {
                $gagal[$file->getClientOriginalName()] = 'Tidak ada produk dengan nama persis "'.pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'".';

                continue;
            }

            $fotoPath = $imageService->store($file, $produk->foto);
            $produk->update(['foto' => $fotoPath]);
            $berhasil++;
        }

        if ($berhasil === 0 && ! empty($gagal)) {
            return redirect()->route($this->routeName('produk.foto.massal.form'))
                ->with('warning', 'Tidak ada foto yang berhasil dipasang. Cek nama file harus PERSIS sama dengan nama produk.')
                ->with('foto_errors', $gagal);
        }

        $pesan = "{$berhasil} foto berhasil dipasang.";
        if (! empty($gagal)) {
            $pesan .= ' '.count($gagal).' file dilewati karena nama tidak cocok produk manapun.';
        }

        return redirect()->route($this->routeName('produk.index'))
            ->with('success', $pesan)
            ->with('foto_errors', $gagal);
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

                $tipeHarga = ($groupData['tipe_harga'] ?? 'tambahan') === 'ganti' ? 'ganti' : 'tambahan';

                $group = JastipProdukVarianGroup::create([
                    'jastip_produk_id' => $produk->id,
                    'nama'             => $namaGroup,
                    'wajib'            => ! empty($groupData['wajib']),
                    'maks_pilih'       => max(1, (int) ($groupData['maks_pilih'] ?? 1)),
                    'tipe_harga'       => $tipeHarga,
                    'urutan'           => $urutan,
                ]);

                foreach ($variansInput as $vUrutan => $varianData) {
                    $namaVarian = trim($varianData['nama'] ?? '');
                    if ($namaVarian === '') {
                        continue;
                    }

                    // Sub-opsi: input teks dipisah koma, harga opsional pakai
                    // "=harga" (mis. "1 sendok, Extra cabe=5000") → disimpan
                    // sebagai [{nama, harga}] via sanitizeSubopsi.
                    $subopsi = JastipProdukVarian::sanitizeSubopsi(
                        explode(',', (string) ($varianData['subopsi_text'] ?? ''))
                    );

                    JastipProdukVarian::create([
                        'group_id'     => $group->id,
                        'nama'         => $namaVarian,
                        'tambah_harga' => (float) ($varianData['tambah_harga'] ?? 0),
                        'subopsi'      => $subopsi,
                        'urutan'       => $vUrutan,
                    ]);
                }
            }
        });
    }
}
