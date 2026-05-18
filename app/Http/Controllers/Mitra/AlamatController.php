<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\ZashaAlamat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AlamatController — CRUD alamat tersimpan zasha (mitra).
 *
 * Mirror dari Pelanggan\AlamatController dengan guard `zasha` + model
 * ZashaAlamat. Behavior, validation, dan max-alamat dibatasi sama persis
 * supaya parity dengan side pelanggan.
 *
 * Service Pattern lite: logic sederhana langsung di controller.
 */
class AlamatController extends Controller
{
    private const MAX_ALAMAT = 5;

    public function index()
    {
        $zasha   = Auth::guard('zasha')->user();
        $alamats = $zasha->alamats()->get();

        return view('mitra.alamat.index', [
            'zasha'   => $zasha,
            'alamats' => $alamats,
        ]);
    }

    /**
     * Simpan alamat baru. Max 5 per zasha (anti-abuse).
     */
    public function store(Request $request): RedirectResponse
    {
        $zasha = Auth::guard('zasha')->user();

        if ($zasha->alamats()->count() >= self::MAX_ALAMAT) {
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
        if ($zasha->alamats()->count() === 0) {
            $isDefault = true;
        }

        if ($isDefault) {
            $zasha->alamats()->where('is_default', true)->update(['is_default' => false]);
        }

        ZashaAlamat::create([
            'zasha_id'   => $zasha->id,
            'label'      => $data['label'],
            'alamat'     => $data['alamat'],
            'lokasi_lat' => $data['lokasi_lat'] ?? null,
            'lokasi_lng' => $data['lokasi_lng'] ?? null,
            'is_default' => $isDefault,
        ]);

        return back()->with('success', 'Alamat "' . $data['label'] . '" berhasil disimpan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $zasha  = Auth::guard('zasha')->user();
        $alamat = $this->findOwned($zasha, $id);

        $data = $request->validate([
            'label'      => ['required', 'string', 'max:50'],
            'alamat'     => ['required', 'string', 'min:5', 'max:500'],
            'lokasi_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $isDefault = (bool) ($data['is_default'] ?? false);

        if ($isDefault && ! $alamat->is_default) {
            $zasha->alamats()->where('is_default', true)->update(['is_default' => false]);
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
     * Hapus alamat. Kalau yang dihapus default, auto-promote alamat tertua.
     */
    public function destroy(int $id): RedirectResponse
    {
        $zasha  = Auth::guard('zasha')->user();
        $alamat = $this->findOwned($zasha, $id);

        $wasDefault = $alamat->is_default;
        $alamat->delete();

        if ($wasDefault) {
            $zasha->alamats()->orderBy('created_at')->first()?->update(['is_default' => true]);
        }

        return back()->with('success', 'Alamat berhasil dihapus.');
    }

    public function setDefault(int $id): RedirectResponse
    {
        $zasha  = Auth::guard('zasha')->user();
        $alamat = $this->findOwned($zasha, $id);

        $zasha->alamats()->where('is_default', true)->update(['is_default' => false]);
        $alamat->update(['is_default' => true]);

        return back()->with('success', '"' . $alamat->label . '" dijadikan alamat default.');
    }

    /**
     * Pastikan alamat milik zasha yang sedang login. Abort 404 kalau bukan
     * (404 bukan 403 untuk hindari ID enumeration disclosure).
     */
    private function findOwned($zasha, int $id): ZashaAlamat
    {
        return ZashaAlamat::where('id', $id)
            ->where('zasha_id', $zasha->id)
            ->firstOrFail();
    }
}
