<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\JastipToko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * WarungController — kelola warung (sub-toko fisik) via web, sisi mitra.
 *
 * Guard: zasha (session). Pola sama persis ProdukController (Case 05).
 * Validasi identik App\Http\Controllers\Api\Mitra\WarungApiController::
 * validateBody() — JANGAN diubah tanpa update keduanya sekaligus.
 *
 * Warung Master (16 Agustus 2026): data warung SHARED antar toko via pivot
 * jastip_toko_warung — lihat solution_and_problem/sub/2.1-warung-master-backend.md.
 * Alur search/gabung/undang (endpoint API) belum ada versi web — controller
 * ini masih cuma CRUD dasar (create selalu bikin baris warung baru sebagai
 * owner), BUKAN scope sub-tugas 2.1 untuk ditambah di sini (fokus API dulu).
 *
 * Permission ala GitHub (owner/kontributor/anggota, lihat docblock
 * WarungApiController) BERLAKU JUGA di sini — `edit`/`update`/`destroy`
 * cuma boleh diakses toko dengan role boleh-edit (owner/kontributor).
 */
class WarungController extends Controller
{
    private const MAX_WARUNG = \App\Http\Controllers\Api\Mitra\WarungApiController::MAX_WARUNG;

    /** Role yang boleh edit data warung — samakan persis dengan WarungApiController::ROLE_BOLEH_EDIT. */
    private const ROLE_BOLEH_EDIT = ['owner', 'kontributor'];

    /**
     * Resolve toko milik mitra login dan cek izin. Warung adalah sub-fitur
     * produk, jadi pakai gate `boleh_kelola_produk` yang sama.
     */
    private function resolveTokoOrRedirect(): JastipToko|\Illuminate\Http\RedirectResponse
    {
        $zasha = Auth::guard('zasha')->user();

        $toko = JastipToko::where('zasha_id', $zasha->id)->first();

        if (! $toko) {
            return redirect()->route('mitra.warung.index')
                ->with('info', 'Anda belum punya toko. Hubungi admin untuk mendapatkan toko.');
        }

        if (! $toko->boleh_kelola_produk) {
            return redirect()->route('mitra.warung.index')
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
        if ($toko && $toko->boleh_kelola_produk) {
            $warungs = $toko->warungs()->orderBy('nama')->get();
        }

        return view('mitra.warung.index', compact('toko', 'warungs'), ['max' => self::MAX_WARUNG]);
    }

    /* =========================================================================
     | GET /mitra/warung/tambah — form tambah warung
     | =======================================================================*/
    public function create()
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        return view('mitra.warung.create', compact('toko'));
    }

    /* =========================================================================
     | POST /mitra/warung — simpan warung baru
     | =======================================================================*/
    public function store(Request $request)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        if ($toko->warungs()->count() >= self::MAX_WARUNG) {
            return redirect()->route('mitra.warung.index')
                ->with('warning', 'Maksimal '.self::MAX_WARUNG.' warung. Hapus yang tidak terpakai dulu.');
        }

        $validated = $this->validated($request);

        // belongsToMany::create() otomatis attach pivot juga, tapi ditulis
        // eksplisit di sini biar konsisten dengan WarungApiController::store()
        // (tidak diam-diam bergantung pada perilaku implisit Eloquent).
        $warung = \App\Models\JastipWarung::create([
            'nama'      => $validated['nama'],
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

        return redirect()->route('mitra.warung.index')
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

        return view('mitra.warung.edit', compact('toko', 'warung'));
    }

    /* =========================================================================
     | PUT /mitra/warung/{id} — simpan perubahan warung
     | =======================================================================*/
    public function update(Request $request, int $id)
    {
        $toko = $this->resolveTokoOrRedirect();
        if ($toko instanceof \Illuminate\Http\RedirectResponse) {
            return $toko;
        }

        $warung = $toko->warungs()->wherePivotIn('role', self::ROLE_BOLEH_EDIT)->findOrFail($id);

        $validated = $this->validated($request);

        $warung->update([
            'nama'      => $validated['nama'],
            'alamat'    => $validated['alamat'] ?? null,
            'lat'       => $validated['lat'],
            'lng'       => $validated['lng'],
            'jam_buka'  => $validated['jam_buka'] ?? null,
            'jam_tutup' => $validated['jam_tutup'] ?? null,
            'is_aktif'  => $request->boolean('is_aktif'),
        ]);

        return redirect()->route('mitra.warung.index')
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
            return redirect()->route('mitra.warung.index')
                ->with('warning', 'Anda owner warung ini dan masih ada mitra lain di dalamnya — pindahkan kepemilikan dulu sebelum keluar. (Belum ada UI transfer owner di web, gunakan app.)');
        }

        // Warung shared antar toko — lepas (detach) dulu, baru soft-delete
        // datanya kalau toko ini anggota terakhir. Sama pola dengan
        // WarungApiController::destroy().
        $toko->warungs()->detach($warung->id);
        if ($warung->tokos()->count() === 0) {
            $warung->delete();
        }

        return redirect()->route('mitra.warung.index')
            ->with('success', 'Warung berhasil dihapus.');
    }

    /**
     * Validasi identik App\Http\Controllers\Api\Mitra\WarungApiController::validateBody().
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'nama'      => ['required', 'string', 'max:150'],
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
        ]);
    }
}
