<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipToko;
use App\Models\JastipWarung;
use App\Models\Zasha;
use App\Services\DistanceService;
use App\Services\ProdukImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * WarungController — kelola warung (sub-toko fisik) via web.
 *
 * Guard: zasha (session). Pola sama persis ProdukController (Case 05).
 * Validasi identik App\Http\Controllers\Api\Mitra\WarungApiController::
 * validateBody() — JANGAN diubah tanpa update keduanya sekaligus.
 *
 * Warung Master (16 Agustus 2026): data warung SHARED antar toko via pivot
 * jastip_toko_warung — lihat solution_and_problem/sub/2.1-warung-master-backend.md.
 *
 * Alur search/gabung/undang/transfer (18 Agustus 2026): versi web dari
 * endpoint API yang sudah live (WarungApiController) — logic bisnisnya
 * SENGAJA DIDUPLIKASI di sini (bukan dipanggil internal ke controller API)
 * karena controller API return JsonResponse sedangkan controller ini
 * return redirect+flash session (pola Blade biasa) — duplikasi logic
 * kecil ini dipilih daripada memaksakan 1 controller melayani 2 kontrak
 * response yang beda total. JAGA KONSISTENSI: perubahan aturan bisnis di
 * WarungApiController (radius, role, dst) WAJIB disinkronkan ke sini juga.
 *
 * Permission ala GitHub (owner/kontributor/anggota, lihat docblock
 * WarungApiController) BERLAKU JUGA di sini — `edit`/`update`/`destroy`
 * cuma boleh diakses toko dengan role boleh-edit (owner/kontributor).
 *
 * DIPAKAI DUA DOMAIN (18 Agustus 2026): `mitra.zasha.online/warung` DAN
 * `seller.zasha.online/warung` reuse controller yang SAMA PERSIS (bukan
 * disalin) — 1 akun zasha bisa berperan mitra dan/atau seller, fiturnya
 * identik. Supaya redirect/nama route/view selalu mengarah ke domain
 * yang SEDANG diakses (bukan hardcode `mitra.`), controller ini
 * "domain-aware" lewat routePrefix()/viewPrefix() — TIDAK PERNAH
 * hardcode string 'mitra.warung.xxx' atau 'mitra.warung.yyy' langsung,
 * selalu lewat kedua helper itu. View Blade juga reused (lihat
 * resources/views/mitra/warung/*.blade.php, dipanggil dari kedua
 * domain).
 *
 * BEDA WARNA PER DOMAIN (21 Agustus 2026): mitra emerald, seller
 * navy/gold. Ini TIDAK diselesaikan dengan menggandakan view — view
 * tetap SATU salinan, warnanya pakai kelas `*-accent-*` yang membaca
 * custom property `--accent-*`. Nilai default (emerald) di
 * resources/css/app.css, override seller di layouts/seller.blade.php.
 * Menambah warna aksen baru = tambah @utility di app.css, BUKAN
 * menyalin view. Lihat blok penjelasan panjang di app.css.
 */
class WarungController extends Controller
{
    private const MAX_WARUNG = \App\Http\Controllers\Api\Mitra\WarungApiController::MAX_WARUNG;

    /** Role yang boleh edit data warung — samakan persis dengan WarungApiController::ROLE_BOLEH_EDIT. */
    private const ROLE_BOLEH_EDIT = ['owner', 'kontributor'];

    /** Samakan persis dengan WarungApiController::SEARCH_RADIUS_METER. */
    private const SEARCH_RADIUS_METER = 100;

    /**
     * 'mitra' atau 'seller' — dideteksi dari nama route saat ini
     * (`mitra.warung.index` vs `seller.warung.index`). Dipakai
     * routeName()/viewName() supaya controller ini domain-agnostic.
     */
    private function domainPrefix(): string
    {
        return request()->routeIs('seller.*') ? 'seller' : 'mitra';
    }

    /** Bangun nama route lengkap sesuai domain aktif, mis. routeName('warung.index'). */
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
     * Resolve toko milik mitra login dan cek izin. Warung adalah sub-fitur
     * produk, jadi pakai gate `boleh_kelola_produk` yang sama.
     */
    private function resolveTokoOrRedirect(): JastipToko|\Illuminate\Http\RedirectResponse
    {
        $zasha = Auth::guard('zasha')->user();

        $toko = JastipToko::where('zasha_id', $zasha->id)->first();

        if (! $toko) {
            return redirect()->route($this->routeName('warung.index'))
                ->with('info', 'Anda belum punya toko. Hubungi admin untuk mendapatkan toko.');
        }

        if (! $toko->boleh_kelola_produk) {
            return redirect()->route($this->routeName('warung.index'))
                ->with('warning', 'Toko Anda belum diizinkan mengelola warung. Hubungi admin.');
        }

        return $toko;
    }

    /* =========================================================================
     | GET /mitra/warung — daftar warung
     | =======================================================================*/
    public function index()
    {
        $zasha = Auth::guard('zasha')->user();
        $toko = JastipToko::where('zasha_id', $zasha->id)->first();

        $warungs = null;
        $kontributorPerWarung = [];
        if ($toko && $toko->boleh_kelola_produk) {
            $warungs = $toko->warungs()->orderBy('nama')->get();

            // Untuk warung yang toko ini owner-nya, siapkan daftar kontributor
            // existing (dipakai dropdown "Pindahkan Kepemilikan" — tanpa ini
            // mitra harus tahu ID toko mentah, tidak user-friendly).
            foreach ($warungs as $warung) {
                if ($warung->pivot->role === 'owner') {
                    $kontributorPerWarung[$warung->id] = $warung->tokos()
                        ->where('role', 'kontributor')
                        ->get(['jastip_toko.id', 'nama_toko'])
                        ->map(fn ($t) => ['id' => $t->id, 'nama' => $t->nama_toko])
                        ->values();
                }
            }
        }

        return view('mitra.warung.index', compact('toko', 'warungs', 'kontributorPerWarung'), [
            'max'    => self::MAX_WARUNG,
            'prefix' => $this->domainPrefix(),
            'layout' => $this->layoutName(),
        ]);
    }

    /* =========================================================================
     | GET /mitra/warung/tambah — form tambah warung (dengan step cari dulu)
     | =======================================================================*/
    public function create()
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        return view('mitra.warung.create', compact('toko'), [
            'prefix' => $this->domainPrefix(),
            'layout' => $this->layoutName(),
        ]);
    }

    /* =========================================================================
     | GET /mitra/warung/cari?nama=...&lat=...&lng= — AJAX, cari warung
     | existing sebelum bikin baru. Return JSON (dipanggil fetch() dari
     | Alpine.js di create.blade.php), BUKAN redirect — satu-satunya method
     | di controller ini yang JSON, karena dipanggil dari JS bukan submit
     | form biasa.
     | =======================================================================*/
    public function search(Request $request)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return response()->json(['message' => 'Tidak diizinkan.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:150'],
            'lat'  => ['required', 'numeric', 'between:-90,90'],
            'lng'  => ['required', 'numeric', 'between:-180,180'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $nama = (string) $request->input('nama');
        $lat  = (float) $request->input('lat');
        $lng  = (float) $request->input('lng');

        $distance = app(DistanceService::class);

        $kandidat = JastipWarung::query()
            ->where('nama', 'like', '%' . $nama . '%')
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->get()
            ->filter(function (JastipWarung $w) use ($distance, $lat, $lng) {
                $meter = $distance->haversineKm($lat, $lng, (float) $w->lat, (float) $w->lng) * 1000;
                return $meter <= self::SEARCH_RADIUS_METER;
            })
            ->values();

        return response()->json([
            'warungs' => $kandidat->map(fn (JastipWarung $w) => [
                'id'        => $w->id,
                'nama'      => $w->nama,
                'alamat'    => $w->alamat,
                'jam_buka'  => $w->jam_buka ? substr($w->jam_buka, 0, 5) : null,
                'jam_tutup' => $w->jam_tutup ? substr($w->jam_tutup, 0, 5) : null,
            ])->all(),
            'radius_meter' => self::SEARCH_RADIUS_METER,
        ]);
    }

    /* =========================================================================
     | POST /mitra/warung/{id}/gabung — gabung ke warung existing hasil
     | pencarian (role 'anggota': boleh jual produk, TIDAK dapat hak edit).
     | =======================================================================*/
    public function join(int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $warung = JastipWarung::find($id);
        if ($warung === null) {
            return redirect()->route($this->routeName('warung.create'))->with('warning', 'Warung tidak ditemukan.');
        }

        if ($toko->warungs()->count() >= self::MAX_WARUNG) {
            return redirect()->route($this->routeName('warung.index'))
                ->with('warning', 'Maksimal '.self::MAX_WARUNG.' warung. Hapus yang tidak terpakai dulu.');
        }

        $toko->warungs()->syncWithoutDetaching([$warung->id => ['role' => 'anggota']]);

        return redirect()->route($this->routeName('warung.index'))
            ->with('success', 'Berhasil gabung ke warung "'.$warung->nama.'".');
    }

    /* =========================================================================
     | POST /mitra/warung/{id}/undang — owner undang toko lain (by nomor HP)
     | jadi kontributor.
     | =======================================================================*/
    public function invite(Request $request, int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $warung = $toko->warungs()->where('jastip_warung.id', $id)->first();
        if ($warung === null) {
            return redirect()->route($this->routeName('warung.index'))->with('warning', 'Warung tidak ditemukan.');
        }
        if ($warung->pivot->role !== 'owner') {
            return redirect()->route($this->routeName('warung.index'))
                ->with('warning', 'Hanya owner warung yang boleh mengundang kontributor.');
        }

        $validated = $request->validate([
            'hp' => ['required', 'string'],
        ], [
            'hp.required' => 'Nomor HP mitra yang diundang wajib diisi.',
        ]);

        $targetZasha = Zasha::query()->where('hp', $validated['hp'])->first();
        if ($targetZasha === null) {
            return redirect()->route($this->routeName('warung.index'))->with('warning', 'Mitra dengan nomor HP itu tidak ditemukan.');
        }

        $targetToko = $targetZasha->jastipToko;
        if ($targetToko === null) {
            return redirect()->route($this->routeName('warung.index'))->with('warning', 'Mitra itu belum punya toko jastip.');
        }
        if ($targetToko->id === $toko->id) {
            return redirect()->route($this->routeName('warung.index'))->with('warning', 'Tidak bisa mengundang toko sendiri.');
        }

        $existingRole = $warung->tokos()->where('jastip_toko.id', $targetToko->id)->first()?->pivot->role;
        if ($existingRole === 'owner') {
            return redirect()->route($this->routeName('warung.index'))->with('warning', 'Mitra itu sudah menjadi owner warung ini.');
        }

        $warung->tokos()->syncWithoutDetaching([$targetToko->id => ['role' => 'kontributor']]);

        return redirect()->route($this->routeName('warung.index'))
            ->with('success', 'Berhasil mengundang "'.$targetToko->nama_toko.'" jadi kontributor warung "'.$warung->nama.'".');
    }

    /* =========================================================================
     | POST /mitra/warung/{id}/transfer-owner — owner pindahkan kepemilikan
     | ke salah satu kontributor existing.
     | =======================================================================*/
    public function transferOwner(Request $request, int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $warung = $toko->warungs()->where('jastip_warung.id', $id)->first();
        if ($warung === null) {
            return redirect()->route($this->routeName('warung.index'))->with('warning', 'Warung tidak ditemukan.');
        }
        if ($warung->pivot->role !== 'owner') {
            return redirect()->route($this->routeName('warung.index'))
                ->with('warning', 'Hanya owner warung yang boleh memindahkan kepemilikan.');
        }

        $validated = $request->validate([
            'toko_id' => ['required', 'integer'],
        ]);

        $targetTokoId = (int) $validated['toko_id'];
        $targetPivot  = $warung->tokos()->where('jastip_toko.id', $targetTokoId)->first();

        if ($targetPivot === null || $targetPivot->pivot->role !== 'kontributor') {
            return redirect()->route($this->routeName('warung.index'))
                ->with('warning', 'Target harus kontributor warung ini dulu (undang dulu sebelum transfer).');
        }

        DB::transaction(function () use ($warung, $toko, $targetTokoId) {
            $warung->tokos()->updateExistingPivot($toko->id, ['role' => 'kontributor']);
            $warung->tokos()->updateExistingPivot($targetTokoId, ['role' => 'owner']);
        });

        return redirect()->route($this->routeName('warung.index'))
            ->with('success', 'Kepemilikan warung "'.$warung->nama.'" berhasil dipindahkan.');
    }

    /* =========================================================================
     | POST /mitra/warung — simpan warung baru
     | =======================================================================*/
    public function store(Request $request, ProdukImageService $imageService)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        if ($toko->warungs()->count() >= self::MAX_WARUNG) {
            return redirect()->route($this->routeName('warung.index'))
                ->with('warning', 'Maksimal '.self::MAX_WARUNG.' warung. Hapus yang tidak terpakai dulu.');
        }

        $validated = $this->validated($request);

        $fotoPath = $request->hasFile('foto')
            ? $imageService->store($request->file('foto'), null, 'jastip/warung')
            : null;
        $sampulPath = $request->hasFile('sampul')
            ? $imageService->store($request->file('sampul'), null, 'jastip/warung')
            : null;

        // belongsToMany::create() otomatis attach pivot juga, tapi ditulis
        // eksplisit di sini biar konsisten dengan WarungApiController::store()
        // (tidak diam-diam bergantung pada perilaku implisit Eloquent).
        $warung = \App\Models\JastipWarung::create([
            'nama'      => $validated['nama'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'foto'      => $fotoPath,
            'sampul'    => $sampulPath,
            'alamat'    => $validated['alamat'] ?? null,
            'lat'       => $validated['lat'],
            'lng'       => $validated['lng'],
            'jam_buka'  => $validated['jam_buka'] ?? null,
            'jam_tutup' => $validated['jam_tutup'] ?? null,
            'is_aktif'  => $request->boolean('is_aktif', true),
        ]);
        // Pembuat warung otomatis jadi owner — konsisten dengan
        // WarungApiController::store().
        $toko->warungs()->attach($warung->id, ['role' => 'owner']);

        return redirect()->route($this->routeName('warung.index'))
            ->with('success', 'Warung berhasil ditambahkan.');
    }

    /* =========================================================================
     | GET /mitra/warung/{id}/edit — form edit warung
     | =======================================================================*/
    public function edit(int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $warung = $toko->warungs()->wherePivotIn('role', self::ROLE_BOLEH_EDIT)->findOrFail($id);

        return view('mitra.warung.edit', compact('toko', 'warung'), [
            'prefix' => $this->domainPrefix(),
            'layout' => $this->layoutName(),
        ]);
    }

    /* =========================================================================
     | PUT /mitra/warung/{id} — simpan perubahan warung
     | =======================================================================*/
    public function update(Request $request, int $id, ProdukImageService $imageService)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $warung = $toko->warungs()->wherePivotIn('role', self::ROLE_BOLEH_EDIT)->findOrFail($id);

        $validated = $this->validated($request);

        // Upload baru overwrite (hapus file lama) — kosongkan input file di
        // form berarti "biarkan foto/sampul lama apa adanya", bukan hapus.
        $fotoPath = $request->hasFile('foto')
            ? $imageService->store($request->file('foto'), $warung->foto, 'jastip/warung')
            : $warung->foto;
        $sampulPath = $request->hasFile('sampul')
            ? $imageService->store($request->file('sampul'), $warung->sampul, 'jastip/warung')
            : $warung->sampul;

        $warung->update([
            'nama'      => $validated['nama'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'foto'      => $fotoPath,
            'sampul'    => $sampulPath,
            'alamat'    => $validated['alamat'] ?? null,
            'lat'       => $validated['lat'],
            'lng'       => $validated['lng'],
            'jam_buka'  => $validated['jam_buka'] ?? null,
            'jam_tutup' => $validated['jam_tutup'] ?? null,
            'is_aktif'  => $request->boolean('is_aktif'),
        ]);

        return redirect()->route($this->routeName('warung.index'))
            ->with('success', 'Warung berhasil diperbarui.');
    }

    /* =========================================================================
     | DELETE /mitra/warung/{id} — hapus warung
     | =======================================================================*/
    public function destroy(int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        // Keluar dari warung boleh untuk SEMUA role (owner/kontributor/
        // anggota) — beda dari edit()/update() yang cuma boleh role
        // boleh-edit. Sama pola dengan WarungApiController::destroy().
        $warung = $toko->warungs()->findOrFail($id);

        $myRole   = $warung->pivot->role;
        $sisaLain = $warung->tokos()->where('jastip_toko.id', '!=', $toko->id)->count();

        if ($myRole === 'owner' && $sisaLain > 0) {
            return redirect()->route($this->routeName('warung.index'))
                ->with('warning', 'Anda owner warung ini dan masih ada mitra lain di dalamnya — pindahkan kepemilikan dulu sebelum keluar (tombol ikon orang+ di baris warung).');
        }

        // Warung shared antar toko — lepas (detach) dulu, baru soft-delete
        // datanya kalau toko ini anggota terakhir. Sama pola dengan
        // WarungApiController::destroy().
        $toko->warungs()->detach($warung->id);
        if ($warung->tokos()->count() === 0) {
            $warung->delete();
        }

        return redirect()->route($this->routeName('warung.index'))
            ->with('success', 'Warung berhasil dihapus.');
    }

    /**
     * Validasi identik App\Http\Controllers\Api\Mitra\WarungApiController::validateBody().
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'nama'      => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'foto'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'sampul'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'alamat'    => ['nullable', 'string', 'max:500'],
            'lat'       => ['required', 'numeric', 'between:-90,90'],
            'lng'       => ['required', 'numeric', 'between:-180,180'],
            'jam_buka'  => ['nullable', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'date_format:H:i'],
            'is_aktif'  => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama warung wajib diisi.',
            'lat.required'  => 'Lokasi warung wajib diisi — pilih di peta dulu.',
            'lng.required'  => 'Lokasi warung wajib diisi — pilih di peta dulu.',
            'foto.image'    => 'Foto profil harus berupa gambar.',
            'foto.mimes'    => 'Format foto profil: JPG, PNG, atau WebP.',
            'foto.max'      => 'Ukuran foto profil maksimal 10 MB.',
            'sampul.image'  => 'Foto sampul harus berupa gambar.',
            'sampul.mimes'  => 'Format foto sampul: JPG, PNG, atau WebP.',
            'sampul.max'    => 'Ukuran foto sampul maksimal 10 MB.',
        ]);
    }
}
