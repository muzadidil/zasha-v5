<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

/**
 * Beranda pelanggan — landing setelah login (gerbang download aplikasi).
 *
 * Surface ringan: sapaan + alamat default (read-only) + kartu download
 * aplikasi + tombol "Pesan Sekarang". Dashboard lama (route('dashboard'))
 * tetap ada & tidak diubah.
 */
class BerandaController extends Controller
{
    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        return view('pelanggan.beranda', [
            'pelanggan'     => $pelanggan,
            'alamatDefault' => $pelanggan->alamatDefault,
        ]);
    }
}
