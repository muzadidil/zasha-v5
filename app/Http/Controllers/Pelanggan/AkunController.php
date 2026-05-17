<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman akun pelanggan — info profil + statistik ringkas.
 *
 * Read-only untuk MVP. Edit profil & ubah password menyusul.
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
}
