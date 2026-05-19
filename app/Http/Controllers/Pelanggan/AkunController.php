<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Halaman akun pelanggan — info profil + statistik ringkas + upload avatar.
 *
 * Avatar processing didelegasikan ke AvatarService (resize 256x256 + WebP).
 */
class AkunController extends Controller
{
    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $stats = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        return view('pelanggan.akun', [
            'pelanggan'    => $pelanggan,
            'totalOrders'  => array_sum($stats),
            'totalSelesai' => $stats['selesai'] ?? 0,
            'totalAktif'   => ($stats['pending'] ?? 0) + ($stats['diambil'] ?? 0),
        ]);
    }

    /**
     * Upload foto profil baru. Max 5MB, MIME jpg/jpeg/png/webp.
     */
    public function uploadAvatar(Request $request, AvatarService $avatarService): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'avatar.required' => 'Pilih foto dulu.',
            'avatar.image'    => 'File harus berupa gambar.',
            'avatar.mimes'    => 'Format harus JPG, PNG, atau WebP.',
            'avatar.max'      => 'Ukuran maksimal 5 MB.',
        ]);

        $pelanggan = Auth::guard('pelanggan')->user();

        try {
            $path = $avatarService->store($request->file('avatar'), $pelanggan->avatar);
            $pelanggan->update(['avatar' => $path]);
        } catch (\Throwable $e) {
            Log::error('[AvatarUpload] failed', [
                'pelanggan_id' => $pelanggan->id,
                'error'        => $e->getMessage(),
            ]);
            return back()->withErrors(['avatar' => 'Gagal memproses foto. Coba lagi atau pakai foto lain.']);
        }

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil — kembali ke tampilan inisial.
     */
    public function deleteAvatar(AvatarService $avatarService): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        if ($pelanggan->avatar !== null) {
            $avatarService->delete($pelanggan->avatar);
            $pelanggan->update(['avatar' => null]);
        }

        return back()->with('success', 'Foto profil dihapus.');
    }
}
