<?php

namespace App\Http\Controllers\Pelanggan;

use App\Exceptions\AlamatException;
use App\Http\Controllers\Controller;
use App\Services\PelangganAlamatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * AlamatController — CRUD alamat tersimpan pelanggan (web Blade).
 *
 * Service Pattern STRICT: logic bisnis (max 5, auto-default, atomic toggle,
 * promote-on-destroy) di PelangganAlamatService — controller cuma resolve
 * owned-by + validate input + flash message.
 *
 * Counterpart API (Flutter): App\Http\Controllers\Api\Pelanggan\AlamatApiController.
 * Keduanya panggil PelangganAlamatService → behavior identik lintas medium.
 */
class AlamatController extends Controller
{
    public function __construct(protected PelangganAlamatService $service)
    {
    }

    /**
     * Daftar alamat tersimpan pelanggan.
     */
    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $alamats   = $this->service->list($pelanggan);

        return view('pelanggan.alamat.index', [
            'pelanggan' => $pelanggan,
            'alamats'   => $alamats,
        ]);
    }

    /**
     * Simpan alamat baru. Service handle max-5 + auto-default rule.
     */
    public function store(Request $request): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $data = $request->validate([
            'label'      => ['required', 'string', 'max:50'],
            'alamat'     => ['required', 'string', 'min:5', 'max:500'],
            'lokasi_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        try {
            $this->service->create($pelanggan, $data);
        } catch (AlamatException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Alamat "' . $data['label'] . '" berhasil disimpan.');
    }

    /**
     * Update alamat. Owned-by check di service via loadOwned.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $alamat    = $this->service->loadOwned($pelanggan, $id);

        $data = $request->validate([
            'label'      => ['required', 'string', 'max:50'],
            'alamat'     => ['required', 'string', 'min:5', 'max:500'],
            'lokasi_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $this->service->update($alamat, $data);

        return back()->with('success', 'Alamat berhasil diperbarui.');
    }

    /**
     * Hapus alamat. Service auto-promote alamat tertua kalau yg dihapus default.
     */
    public function destroy(int $id): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $alamat    = $this->service->loadOwned($pelanggan, $id);

        $this->service->destroy($alamat);

        return back()->with('success', 'Alamat berhasil dihapus.');
    }

    /**
     * Set alamat tertentu sebagai default. Atomic unset lama + set baru.
     */
    public function setDefault(int $id): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $alamat    = $this->service->loadOwned($pelanggan, $id);

        $this->service->setDefault($alamat);

        return back()->with('success', '"' . $alamat->label . '" dijadikan alamat default.');
    }
}
