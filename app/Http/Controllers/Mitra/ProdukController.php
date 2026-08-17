<?php

namespace App\Http\Controllers\Mitra;

use App\Exports\JastipProdukTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\JastipProdukImport;
use App\Models\JastipProduk;
use App\Models\JastipProdukVarian;
use App\Models\JastipProdukVarianGroup;
use App\Models\JastipToko;
use App\Models\ProdukKategori;
use App\Models\SatuanProduk;
use App\Services\ProdukImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        return view('mitra.produk.index', compact('toko', 'produks'), [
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
            // Warung asal produk — kosong = pakai lokasi/jam toko langsung.
            // Rule::exists ikut where jastip_toko_id supaya mitra tidak bisa
            // assign warung milik toko lain.
            'warung_id'           => ['nullable', 'integer', Rule::exists('jastip_warung', 'id')->where('jastip_toko_id', $toko->id)],
            'harga'               => ['required', 'numeric', 'min:0'],
            'stok'                => ['required', 'integer', 'min:0'],
            'berat'               => ['nullable', 'integer', 'min:0'],
            'satuan_berat'        => ['nullable', Rule::in(array_keys(JastipProduk::SATUAN_BERAT_OPTIONS))],
            'is_promo'            => ['nullable', 'boolean'],
            'harga_promo'         => ['nullable', 'numeric', 'min:0', 'lt:harga'],
            // Ongkir per produk — required_if: field persen wajib diisi
            // kalau mode = potongan. Lihat docs/fitur/ongkir-per-produk.md.
            'ongkir_mode'             => ['nullable', Rule::in(array_keys(JastipProduk::ONGKIR_MODE_OPTIONS))],
            'ongkir_potongan_persen'  => ['nullable', 'integer', 'min:1', 'max:99', 'required_if:ongkir_mode,' . JastipProduk::ONGKIR_POTONGAN],
            // Gerbang kurir-relay per produk — lihat JastipKurirService::bolehDilempar().
            'boleh_kurir_lain'        => ['nullable', 'boolean'],
            'foto'                => ['nullable', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'    => 'Nama produk wajib diisi.',
            'harga.required'   => 'Harga wajib diisi.',
            'harga.min'        => 'Harga tidak boleh negatif.',
            'stok.required'    => 'Stok wajib diisi.',
            'stok.min'         => 'Stok tidak boleh negatif.',
            'berat.min'        => 'Berat tidak boleh negatif.',
            'warung_id.exists' => 'Warung tidak ditemukan.',
            'harga_promo.lt'   => 'Harga promo harus lebih murah dari harga asli.',
            'harga_promo.min'  => 'Harga promo tidak boleh negatif.',
            'ongkir_potongan_persen.required_if' => 'Isi persentase potongan ongkir.',
            'ongkir_potongan_persen.min'         => 'Minimal 1%.',
            'ongkir_potongan_persen.max'         => 'Maksimal 99%.',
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
            'foto'                => $fotoPath,
            'is_tersedia'         => true,
            'is_promo'            => $isPromo,
            'harga_promo'         => $isPromo ? $validated['harga_promo'] : null,
            'urutan'              => 0,
            'ongkir_mode'             => $ongkirMode,
            'ongkir_potongan_persen'  => $ongkirMode === JastipProduk::ONGKIR_POTONGAN ? $validated['ongkir_potongan_persen'] : null,
            'boleh_kurir_lain'        => $request->boolean('boleh_kurir_lain'),
        ]);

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
            ->with('varianGroups.varians')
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
            'warung_id'          => ['nullable', 'integer', Rule::exists('jastip_warung', 'id')->where('jastip_toko_id', $toko->id)],
            'harga'              => ['required', 'numeric', 'min:0'],
            'stok'               => ['required', 'integer', 'min:0'],
            'berat'              => ['nullable', 'integer', 'min:0'],
            'satuan_berat'       => ['nullable', Rule::in(array_keys(JastipProduk::SATUAN_BERAT_OPTIONS))],
            'is_promo'           => ['nullable', 'boolean'],
            'harga_promo'        => ['nullable', 'numeric', 'min:0', 'lt:harga'],
            'ongkir_mode'             => ['nullable', Rule::in(array_keys(JastipProduk::ONGKIR_MODE_OPTIONS))],
            'ongkir_potongan_persen'  => ['nullable', 'integer', 'min:1', 'max:99', 'required_if:ongkir_mode,' . JastipProduk::ONGKIR_POTONGAN],
            'boleh_kurir_lain'        => ['nullable', 'boolean'],
            'foto'               => ['nullable', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'nama.required'  => 'Nama produk wajib diisi.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.min'      => 'Harga tidak boleh negatif.',
            'stok.required'  => 'Stok wajib diisi.',
            'stok.min'       => 'Stok tidak boleh negatif.',
            'berat.min'      => 'Berat tidak boleh negatif.',
            'warung_id.exists' => 'Warung tidak ditemukan.',
            'harga_promo.lt'   => 'Harga promo harus lebih murah dari harga asli.',
            'harga_promo.min'  => 'Harga promo tidak boleh negatif.',
            'ongkir_potongan_persen.required_if' => 'Isi persentase potongan ongkir.',
            'ongkir_potongan_persen.min'         => 'Minimal 1%.',
            'ongkir_potongan_persen.max'         => 'Maksimal 99%.',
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

        $import = new JastipProdukImport($toko);
        Excel::import($import, $request->file('file'));

        if ($import->jumlahBerhasil === 0 && ! empty($import->errors)) {
            return redirect()->route($this->routeName('produk.import.form'))
                ->with('warning', 'Tidak ada produk yang berhasil diimpor. Periksa kembali file Anda.')
                ->with('import_errors', $import->errors);
        }

        $pesan = "{$import->jumlahBerhasil} produk berhasil diimpor.";
        if (! empty($import->errors)) {
            $pesan .= ' '.count($import->errors).' baris dilewati karena tidak valid.';
        }

        return redirect()->route($this->routeName('produk.index'))
            ->with('success', $pesan)
            ->with('import_errors', $import->errors);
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
