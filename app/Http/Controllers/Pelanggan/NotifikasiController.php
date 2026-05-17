<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Rating;
use Illuminate\Support\Facades\Auth;

/**
 * Notifikasi pelanggan — sementara cuma surface order yang butuh action
 * (rating belum diisi). Channel notif lain (push, email) menyusul.
 */
class NotifikasiController extends Controller
{
    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $pendingRatings = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->where('status', 'selesai')
            ->whereDoesntHave('ratings', function ($q) use ($pelanggan) {
                $q->where('from_type', Rating::FROM_PELANGGAN)
                    ->where('from_id', $pelanggan->id);
            })
            ->with('zasha:id,nama')
            ->latest()
            ->get();

        $recentMatched = Order::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->where('status', 'diambil')
            ->with('zasha:id,nama,hp,rating_avg')
            ->latest('matched_at')
            ->limit(5)
            ->get();

        return view('pelanggan.notifikasi', compact('pendingRatings', 'recentMatched'));
    }
}
