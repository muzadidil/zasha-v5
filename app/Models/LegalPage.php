<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Halaman legal (TOS, Privacy Policy, FAQ, Tentang, Hubungi Kami) — konten
 * markdown dikelola admin via Filament, dibaca app pelanggan & mitra lewat
 * GET /v1/legal/{slug} (public, tanpa auth).
 *
 * Slug baku yang dipakai app: tos-pelanggan, tos-mitra, privacy-pelanggan,
 * privacy-mitra, faq-pelanggan, faq-mitra, tentang, hubungi-kami-pelanggan,
 * hubungi-kami-mitra. Slug lain boleh ditambah bebas lewat Filament kalau
 * perlu halaman baru — app baca by slug apa adanya.
 */
class LegalPage extends Model
{
    protected $fillable = [
        'slug', 'judul', 'konten',
    ];
}
