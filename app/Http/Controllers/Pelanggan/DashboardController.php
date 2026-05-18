<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\Rating;
use App\Models\Zasha;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Dashboard pelanggan — landing page setelah login.
 *
 * Tampilkan:
 *  - Order aktif (status pending atau diambil)
 *  - Grid kategori cepat untuk posting order
 *  - Banner peringatan kalau ada order selesai yang belum di-rating
 *  - Alamat default pelanggan (kalau ada) di hero
 *  - Stats publik (Zasha aktif, jumlah kategori, rating rata-rata) — cached 10 menit
 */
class DashboardController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $activeOrders = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->whereIn('status', ['pending', 'diambil'])
            ->with(['kategoriRef:id,nama,icon', 'zasha:id,nama,hp,rating_avg'])
            ->latest()
            ->limit(5)
            ->get();

        $kategoris = Kategori::query()
            ->where('is_active', true)
            ->orderBy('urutan')
            ->get();

        $canPostNewOrder = $this->orderService->canPostNewOrder($pelanggan);

        $orderSelesaiBelumDirating = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->where('status', 'selesai')
            ->whereDoesntHave('ratings', function ($q) use ($pelanggan) {
                $q->where('from_type', Rating::FROM_PELANGGAN)
                    ->where('from_id', $pelanggan->id);
            })
            ->with('zasha:id,nama')
            ->first();

        $alamatDefault = $pelanggan->alamatDefault;

        $stats = Cache::remember('dashboard.stats', 600, fn () => [
            'zasha_aktif' => Zasha::where('status', 'active')->count(),
            'kategori'    => Kategori::where('is_active', true)->count(),
            'rating_avg'  => round((float) (Rating::avg('bintang') ?? 4.9), 1),
        ]);

        return view('pelanggan.dashboard', compact(
            'pelanggan',
            'activeOrders',
            'kategoris',
            'canPostNewOrder',
            'orderSelesaiBelumDirating',
            'alamatDefault',
            'stats',
        ));
    }
}
