<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\JastipWarung;
use App\Models\Merek;
use App\Models\ProdukKategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Halaman publik 1 warung (paritas DetailWarungScreen di zasha_mobile,
 * lihat solution_and_problem/case-12-web-etalase-paritas-mobile.md
 * bagian "Lanjutan — halaman penuh /warung/{id}", 18 Agustus 2026).
 *
 * Laporan user: klik warung di beranda seharusnya buka halaman lengkap
 * (produk + filter kategori warung itu), BUKAN modal info ringkas —
 * transaksi TETAP lempar ke aplikasi (read-only funnel, sama filosofi
 * seperti seluruh etalase web).
 */
class WarungPublicController extends Controller
{
    public function show(int $id, Request $request): View
    {
        $warung = JastipWarung::query()
            ->where('id', $id)
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->with(['tokos' => fn ($q) => $q->wherePivot('role', 'owner')])
            ->firstOrFail();

        // Kategori HANYA yang benar-benar dimiliki produk warung ini
        // (bukan daftar kategori global) — mirror
        // JastipApiController::kategoriListWarung() sisi mobile.
        $kategoris = ProdukKategori::query()
            ->whereHas('produks', fn ($q) => $q
                ->where('warung_id', $warung->id)
                ->where('is_tersedia', true)
                ->whereNull('deleted_at'))
            ->ordered()
            ->get();

        // Kategori dari query string cuma valid kalau memang salah satu
        // kategori warung ini (cegah filter ke kategori tak berhubungan).
        $kategoriId = $request->integer('kategori') ?: null;
        $kategoriAktif = $kategoriId ? $kategoris->firstWhere('id', $kategoriId) : null;

        // Search nama produk DALAM warung ini saja (paritas
        // JastipWarungSearchBar mobile), TIDAK search global — konvensi
        // ?q= sama seperti endpoint lain di JastipApiController.
        $q = trim((string) $request->input('q'));

        $produks = $warung->produks()
            ->tersedia()
            ->when($kategoriAktif, fn ($q2) => $q2->where('produk_kategori_id', $kategoriAktif->id))
            ->when($q !== '', fn ($q2) => $q2->where('nama', 'like', '%' . $q . '%'))
            ->with([
                'toko:id,zasha_id,nama_toko,foto',
                'toko.zasha:id,rating_avg',
                'produkMaster.spesifikasis.field:id,label',
                'produkMaster.media',
            ])
            ->latest('created_at')
            ->get();

        // Merek yang benar-benar punya produk tersedia di warung ini
        // (mirror JastipApiController::merekListWarung()).
        $mereks = Merek::approved()
            ->whereHas(
                'produkMasters',
                fn ($q2) => $q2->whereHas(
                    'produks',
                    fn ($q3) => $q3->where('warung_id', $warung->id)->where('is_tersedia', true)->whereNull('deleted_at')
                )
            )
            ->ordered()
            ->get();

        $owner = $warung->tokos->first();
        $fotoPath = $warung->foto ?: $owner?->foto;

        return view('public.warung-detail', [
            'warung'        => $warung,
            'fotoUrl'       => $fotoPath ? Storage::url($fotoPath) : null,
            // Sampul (case-17) — TIDAK fallback ke toko, kosong apa adanya.
            'sampulUrl'     => $warung->sampul ? Storage::url($warung->sampul) : null,
            'produks'       => $produks,
            'kategoris'     => $kategoris,
            'kategoriAktif' => $kategoriAktif,
            'mereks'        => $mereks,
            'q'             => $q,
        ]);
    }
}
