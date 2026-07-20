<?php

namespace App\Http\Controllers;

use App\Models\LegalPage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Render halaman legal (TOS, Privacy, FAQ, Tentang, Hubungi Kami) untuk web
 * pelanggan & mitra — konten diambil langsung dari tabel legal_pages (sama
 * persis dengan yang dibaca app via GET /v1/legal/{slug}), markdown
 * di-render ke HTML lewat Str::markdown() (league/commonmark).
 *
 * Slug & layout dibedakan lewat Route::defaults() di routes/web.php, bukan
 * lewat parameter URI — satu controller + satu view dipakai untuk kedua sisi.
 */
class LegalPageController extends Controller
{
    public function show(string $slug, string $layout = 'public'): View
    {
        $page = LegalPage::query()->where('slug', $slug)->firstOrFail();

        return view('public.legal', [
            'judul'     => $page->judul,
            'html'      => Str::markdown($page->konten, [
                'html_input'    => 'strip',
                'allow_unsafe_links' => false,
            ]),
            'updatedAt' => $page->updated_at,
            'layout'    => $layout,
        ]);
    }
}
