<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\NotifikasiZasha;
use Illuminate\Support\Facades\Auth;

/**
 * Notifikasi mitra — list, mark as read, mark all as read.
 *
 * Mirror dari Pelanggan\NotifikasiController. Limit 50 terakhir di list
 * (pagination bisa ditambahkan kalau perlu). Persist di-handle oleh
 * listener event NotifikasiBaruZasha di AppServiceProvider.
 */
class NotifikasiController extends Controller
{
    public function index()
    {
        $zasha = Auth::guard('zasha')->user();

        $notifikasis = NotifikasiZasha::query()
            ->where('zasha_id', $zasha->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return view('mitra.notifikasi', compact('notifikasis'));
    }

    public function markRead(string $id)
    {
        $zasha = Auth::guard('zasha')->user();

        $notif = NotifikasiZasha::query()
            ->where('id', $id)
            ->where('zasha_id', $zasha->id)
            ->firstOrFail();

        $notif->markAsRead();

        if ($notif->url) {
            return redirect($notif->url);
        }

        return back();
    }

    public function markAllRead()
    {
        $zasha = Auth::guard('zasha')->user();

        NotifikasiZasha::query()
            ->where('zasha_id', $zasha->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca');
    }
}
