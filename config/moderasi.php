<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Moderasi Konten — Zasha v5
|--------------------------------------------------------------------------
| Dipakai oleh OrderService::createOrder untuk lapis 1 auto-filter
| (lihat MASTER SPEC § 10 — Moderasi Konten).
|
| Lapis 1 — Auto-filter keyword (file ini)
| Lapis 2 — Admin review queue (Filament)
| Lapis 3 — Tombol Laporkan per order
*/

return [
    /*
     | Kalau deskripsi order mengandung salah satu keyword ini (case-insensitive,
     | whole-word match), order otomatis di-block (moderation_status = blocked)
     | dan posting dibatalkan.
     */
    'blacklist_keywords' => [
        // Prostitusi / sosial sensitif
        'teman tidur', 'open bo', 'esek esek', 'esek-esek', 'psk', 'tante girang',

        // Sosial sensitif (sesuai larangan domain MASTER SPEC § 15)
        'teman ngobrol', 'teman curhat', 'temani saya', 'teman jalan', 'teman makan',

        // Anak / lansia (skip untuk MVP — tidak ada kategori homecare)
        'baby sitter', 'jaga anak', 'jaga bayi', 'jaga lansia', 'perawat lansia',

        // Ilegal
        'narkoba', 'sabu', 'ganja', 'ekstasi', 'senjata', 'airsoft', 'pistol',
    ],

    /*
     | Kategori "borderline" yang BOLEH tapi auto-tag is_kategori_sensitif=true.
     | Bukan untuk block, melainkan untuk:
     |  - menaikkan tier_required pelanggan (jadi 2)
     |  - masuk ke board admin review (moderation_status = review)
     */
    'kategori_sensitif' => [
        'pijat', 'massage', 'spa',
    ],

    /*
     | Batas budget yang mempengaruhi tier:
     |  - Order fisik > limit_fisik → wajib Tier 2
     |  - Order WFH/digital > limit_wfh → wajib Tier 2
     */
    'tier_threshold' => [
        'limit_fisik' => 250_000,
        'limit_wfh'   => 5_000_000,
    ],

    /*
     | Jam malam = jam ≥ 22:00 atau ≤ 06:00.
     | Order yang dipost pada jam ini auto-tag is_malam=true (naik ke Tier 2).
     */
    'jam_malam' => [
        'mulai'  => 22, // jam (24-hour)
        'sampai' => 6,
    ],
];
