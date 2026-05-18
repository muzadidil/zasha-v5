<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\PelangganAlamat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * AlamatController — CRUD alamat tersimpan pelanggan.
 *
 * Service Pattern lite: logic bisnis sederhana (set-default) ada di sini
 * karena tidak melibatkan transaksi finansial / event broadcasting.
 * Kalau berkembang (sync ke logistik, verifikasi alamat, dll) — pindah ke
 * PelangganAlamatService.
 */
class AlamatController extends Controller
{
    private const MAX_ALAMAT = 5;

    /**
     * Daftar alamat tersimpan pelanggan.
     */
    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $alamats   = $pelanggan->alamats()->get();

        return view('pelanggan.alamat.index', [
            'pelanggan' => $pelanggan,
            'alamats'   => $alamats,
        ]);
    }

    /**
     * Simpan alamat baru.
     *
     * Batas max 5 alamat per pelanggan (anti-abuse).
     */
    public function store(Request $request): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        if ($pelanggan->alamats()->count() >= self::MAX_ALAMAT) {
            return back()->with('error', 'Maksimal ' . self::MAX_ALAMAT . ' alamat tersimpan. Hapus yang tidak terpakai dulu.');
        }

        $data = $request->validate([
            'label'      => ['required', 'string', 'max:50'],
            'alamat'     => ['required', 'string', 'min:5', 'max:500'],
            'lokasi_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $isDefault = (bool) ($data['is_default'] ?? false);

        // Kalau ini yang pertama, auto-set default.
        if ($pelanggan->alamats()->count() === 0) {
            $isDefault = true;
        }

        if ($isDefault) {
            // Unset default lama (atomic — lebih aman tanpa unique constraint)
            $pelanggan->alamats()->where('is_default', true)->update(['is_default' => false]);
        }

        PelangganAlamat::create([
            'pelanggan_id' => $pelanggan->id,
            'label'        => $data['label'],
            'alamat'       => $data['alamat'],
            'lokasi_lat'   => $data['lokasi_lat'] ?? null,
            'lokasi_lng'   => $data['lokasi_lng'] ?? null,
            'is_default'   => $isDefault,
        ]);

        return back()->with('success', 'Alamat "' . $data['label'] . '" berhasil disimpan.');
    }

    /**
     * Update alamat.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $alamat    = $this->findOwned($pelanggan, $id);

        $data = $request->validate([
            'label'      => ['required', 'string', 'max:50'],
            'alamat'     => ['required', 'string', 'min:5', 'max:500'],
            'lokasi_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $isDefault = (bool) ($data['is_default'] ?? false);

        if ($isDefault && ! $alamat->is_default) {
            $pelanggan->alamats()->where('is_default', true)->update(['is_default' => false]);
        }

        $alamat->update([
            'label'      => $data['label'],
            'alamat'     => $data['alamat'],
            'lokasi_lat' => $data['lokasi_lat'] ?? null,
            'lokasi_lng' => $data['lokasi_lng'] ?? null,
            'is_default' => $isDefault,
        ]);

        return back()->with('success', 'Alamat berhasil diperbarui.');
    }

    /**
     * Hapus alamat.
     *
     * Kalau alamat yang dihapus adalah default, auto-upgrade alamat lain
     * (yang paling lama disimpan) jadi default baru.
     */
    public function destroy(int $id): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $alamat    = $this->findOwned($pelanggan, $id);

        $wasDefault = $alamat->is_default;
        $alamat->delete();

        if ($wasDefault) {
            // Promote alamat tertua sebagai default baru
            $pelanggan->alamats()->orderBy('created_at')->first()?->update(['is_default' => true]);
        }

        return back()->with('success', 'Alamat berhasil dihapus.');
    }

    /**
     * Set alamat tertentu sebagai default.
     */
    public function setDefault(int $id): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $alamat    = $this->findOwned($pelanggan, $id);

        // Atomic unset lama → set baru
        $pelanggan->alamats()->where('is_default', true)->update(['is_default' => false]);
        $alamat->update(['is_default' => true]);

        return back()->with('success', '"' . $alamat->label . '" dijadikan alamat default.');
    }

    /**
     * Pastikan alamat milik pelanggan yang sedang login.
     * Abort 403 kalau bukan miliknya.
     */
    private function findOwned($pelanggan, int $id): PelangganAlamat
    {
        $alamat = PelangganAlamat::where('id', $id)
            ->where('pelanggan_id', $pelanggan->id)
            ->firstOrFail();

        return $alamat;
    }
}
