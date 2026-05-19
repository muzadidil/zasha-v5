<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotifikasiController extends Controller
{
    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $notifikasis = Notifikasi::where('pelanggan_id', $pelanggan->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return view('pelanggan.notifikasi', compact('notifikasis'));
    }

    public function markRead(string $id)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $notif = Notifikasi::where('id', $id)
            ->where('pelanggan_id', $pelanggan->id)
            ->firstOrFail();

        $notif->markAsRead();

        if ($notif->url) {
            return redirect($notif->url);
        }

        return back();
    }

    public function markAllRead()
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        Notifikasi::where('pelanggan_id', $pelanggan->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca');
    }
}
