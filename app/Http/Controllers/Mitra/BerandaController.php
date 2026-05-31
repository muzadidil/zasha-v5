<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

/**
 * Beranda mitra — landing setelah login (gerbang download aplikasi).
 *
 * Surface ringan: sapaan + status + alamat operasional (read-only) + kartu
 * download aplikasi + tombol ke Board (kalau mitra sudah aktif). Dashboard
 * lama (route('mitra.dashboard')) tetap ada & tidak diubah.
 */
class BerandaController extends Controller
{
    public function index()
    {
        $zasha = Auth::guard('zasha')->user();

        return view('mitra.beranda', [
            'zasha'         => $zasha,
            'alamatDefault' => $zasha->alamatDefault,
        ]);
    }
}
