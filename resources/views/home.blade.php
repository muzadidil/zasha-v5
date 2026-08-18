<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Zasha.online — Order Jasa Apa Aja, Ojek, Jastip & Kuli di Jember</title>
<meta name="description" content="Zasha: platform order jasa apa aja di Jember — ojek, jastip belanja, kuli, tukang, dan lainnya. Tentukan budget sendiri, dikerjakan cepat. Ada juga etalase produk jastip siap pesan!">
<meta name="robots" content="index, follow">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
{{-- Bobot 500 dibuang: home.css cuma memakai 400 (default body), 600, 700,
     800. Tiap bobot = 1 unduhan file font terpisah, jadi meminta bobot yang
     tidak dipakai murni beban. --}}
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
{{-- Cache-buster otomatis dari mtime file (lihat DOKUMENTASI_ZASHA.md § 3:
     "CSS pakai ?v=X biar tidak nyangkut cache"). Sebelumnya tanpa versi sama
     sekali, sehingga perubahan CSS tidak pernah sampai ke browser yang sudah
     pernah membuka situs. Pakai mtime, bukan angka manual, supaya tidak ada
     lagi langkah yang bisa lupa dinaikkan. --}}
@php
    $homeCssPath = public_path('css/home.css');
    $homeCssVer  = is_file($homeCssPath) ? filemtime($homeCssPath) : null;
@endphp
<link rel="stylesheet" href="{{ asset('css/home.css') }}{{ $homeCssVer ? '?v=' . $homeCssVer : '' }}">
</head>
<body class="home-page">

{{-- =====================================================================
     NAVBAR — logo + search bar dummy (non-fungsi, read-only etalase)
     ===================================================================== --}}
<header id="top" class="home-navbar">
  <div class="home-navbar__inner">
    <a href="{{ url('/') }}" class="home-navbar__logo">
      <img src="{{ asset('images/logo.png') }}" alt="Zasha">
    </a>
    <div class="home-navbar__search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
      <input type="text" placeholder="Cari produk atau toko di aplikasi Zasha..." disabled aria-label="Cari (tersedia di aplikasi)">
    </div>
    <a href="#download" class="home-navbar__cta">Download App</a>
  </div>
</header>

<main class="home-main">

  {{-- ===================================================================
       BANNER — 1 utama navy + 2 mini (gold, putih)
       =================================================================== --}}
  <div class="home-banners">
    <div class="home-banner home-banner--main">
      <span class="home-banner__badge">✦ Jastip Lokal Jember</span>
      <h1>Jastip Zasha</h1>
      <p>Belanja titip, diantar cepat.<br>Pilih produk favoritmu, pesan lewat aplikasi.</p>
      <a href="#download" class="home-banner__btn">Mulai Belanja</a>
    </div>
    <div class="home-banner-side">
      {{-- Diganti dari banner statis "Toko Lokal" (tidak berguna, cuma
           teks) jadi tautan navigasi nyata ke section Kategori & Produk —
           laporan user 18 Agustus 2026. --}}
      <a href="#produk" class="home-banner home-banner--gold home-banner-mini">
        <span class="home-banner-mini__icon">🗂️</span>
        <div>
          <h3>Jelajah Kategori</h3>
          <p>{{ ($kategorisJastip ?? collect())->count() }}+ kategori produk siap pesan</p>
        </div>
      </a>
      <div class="home-banner home-banner--white home-banner-mini">
        <span class="home-banner-mini__icon">⚡</span>
        <div>
          <h3>Pesan Mudah</h3>
          <p>Lewat aplikasi Zasha, cukup sekali tap</p>
        </div>
      </div>
    </div>
  </div>

  {{-- ===================================================================
       TERLARIS — panel putih, scroll horizontal
       =================================================================== --}}
  <section class="home-panel">
    <div class="home-panel__header">
      <h2 class="home-panel__title home-panel__title--fire">Terlaris</h2>
      <a href="#download" class="home-panel__link">Lihat semua ›</a>
    </div>

    @if (($produkTerlaris ?? collect())->isNotEmpty())
      @php $maxTerjual = max(1, $produkTerlaris->max('terjual')); @endphp
      <div class="home-scroll-row">
        @foreach ($produkTerlaris as $produk)
          <a href="#download" class="home-produk-card js-produk"
             data-nama="{{ $produk->nama }}"
             data-harga="Rp{{ number_format((float) $produk->harga, 0, ',', '.') }}"
             data-foto="{{ $produk->foto ? \Illuminate\Support\Facades\Storage::url($produk->foto) : '' }}"
             data-deskripsi="{{ $produk->deskripsi }}"
             data-toko="{{ $produk->warung?->nama ?? $produk->toko?->nama_toko }}"
             data-rating="{{ $produk->toko?->zasha ? number_format((float) $produk->toko->zasha->rating_avg, 1) : '' }}"
             data-terjual="{{ number_format($produk->terjual, 0, ',', '.') }} terjual"
             data-spesifikasi='@json($produk->produkMaster?->spesifikasis?->map(fn ($s) => ["label" => $s->field?->label, "nilai" => $s->nilai])->filter(fn ($s) => $s["label"])->values() ?? [])'>
            <div class="home-produk-card__imgwrap">
              @if ($produk->foto)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($produk->foto) }}" alt="{{ $produk->nama }}" loading="lazy">
              @else
                <div class="home-img-placeholder">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
                </div>
              @endif
              @if ($produk->mudah_pecah || $produk->makhluk_hidup)
                <div class="home-produk-card__sifat">
                  @if ($produk->mudah_pecah)<span title="Mudah Pecah">⚠️</span>@endif
                  @if ($produk->makhluk_hidup)<span title="Makhluk Hidup">🌱</span>@endif
                </div>
              @endif
              <span class="home-produk-card__badge-terlaris">🔥 Terlaris</span>
            </div>
            <div class="home-produk-card__body">
              <p class="home-produk-card__nama">{{ $produk->nama }}</p>
              <p class="home-produk-card__harga">Rp{{ number_format((float) $produk->harga, 0, ',', '.') }}</p>
              <div class="home-produk-card__terjual-bar">
                <div class="home-produk-card__terjual-fill" style="width: {{ min(100, max(8, round(($produk->terjual / $maxTerjual) * 100))) }}%"></div>
              </div>
              <p class="home-produk-card__terjual-label">{{ number_format($produk->terjual, 0, ',', '.') }} terjual</p>
            </div>
          </a>
        @endforeach
      </div>
    @else
      <p class="home-empty">Belum ada produk terlaris.</p>
    @endif
  </section>

  {{-- ===================================================================
       WARUNG AKTIF — panel putih, avatar bulat scroll horizontal.
       WARUNG (lokasi fisik), BUKAN toko/reseller — paritas case-6 app
       pelanggan: kalau 2+ mitra gabung jualan di 1 warung fisik yang sama,
       tetap SATU kartu di sini (bukan duplikat per-mitra).
       =================================================================== --}}
  <section id="toko" class="home-panel">
    <div class="home-panel__header">
      <h2 class="home-panel__title">Warung Aktif</h2>
      <a href="#download" class="home-panel__link">Lihat semua ›</a>
    </div>

    @if (($warungAktif ?? collect())->isNotEmpty())
      <div class="home-scroll-row home-scroll-row--toko">
        @foreach ($warungAktif as $warung)
          {{-- Sebelumnya href="#download" polos — klik terasa "tidak
               merespon" (cuma lompat anchor, tanpa info apa pun). Sekarang
               buka modal info warung dulu (laporan user 18 Agustus 2026),
               sama pola dengan .js-produk. href tetap ada sbg fallback no-JS. --}}
          <a href="#download" class="home-toko-card js-warung"
             data-nama="{{ $warung->nama }}"
             data-foto="{{ $warung->fotoUrl ?? '' }}"
             data-buka="{{ $warung->sedangBuka ? '1' : '' }}">
            @if ($warung->fotoUrl)
              <img src="{{ $warung->fotoUrl }}" alt="{{ $warung->nama }}" class="home-toko-avatar" loading="lazy">
            @else
              <div class="home-toko-avatar home-toko-avatar--placeholder">{{ mb_strtoupper(mb_substr($warung->nama, 0, 1)) }}</div>
            @endif
            <p class="home-toko-card__nama">{{ $warung->nama }}</p>
            @unless ($warung->sedangBuka)
              <p class="home-toko-card__tutup">Tutup</p>
            @endunless
          </a>
        @endforeach
      </div>
    @else
      <p class="home-empty">Belum ada warung aktif.</p>
    @endif
  </section>

  {{-- ===================================================================
       REKOMENDASI — filter chip kategori + grid produk
       Chip = link ?kategori={slug}#produk (server-side filter, no JS).
       Bentuk pill kecil horizontal-scroll supaya tetap muat walau
       kategorinya nanti puluhan.
       =================================================================== --}}
  <section id="produk" class="home-panel home-panel--flat">
    <div class="home-panel__header">
      <h2 class="home-panel__title">Rekomendasi Untukmu</h2>
    </div>

    {{-- Kategori bertingkat (root → anak), paritas drill-down beranda
         mobile (case-5 sub-tugas 5.2). Pilih root → baris kedua muncul
         berisi anak kategori root itu SAJA (tidak campur kategori lain). --}}
    @if (($kategorisJastip ?? collect())->isNotEmpty())
      <div class="home-chip-row">
        <a href="{{ url('/') }}#produk"
           class="home-chip {{ empty($kategoriAktif) ? 'home-chip--active' : '' }}">Semua</a>
        @foreach ($kategorisJastip as $kategori)
          <a href="{{ url('/') }}?kategori={{ $kategori->slug }}#produk"
             class="home-chip {{ ($kategoriAktif?->id === $kategori->id) ? 'home-chip--active' : '' }}">
            {{ $kategori->nama }}
          </a>
        @endforeach
      </div>
    @endif

    @if ($kategoriAktif && ($anakKategoris ?? collect())->isNotEmpty())
      <div class="home-chip-row home-chip-row--sub">
        <a href="{{ url('/') }}?kategori={{ $kategoriAktif->slug }}#produk"
           class="home-chip home-chip--sub {{ empty($kategoriAnakAktif) ? 'home-chip--active' : '' }}">Semua {{ $kategoriAktif->nama }}</a>
        @foreach ($anakKategoris as $anak)
          <a href="{{ url('/') }}?kategori={{ $kategoriAktif->slug }}&sub={{ $anak->slug }}#produk"
             class="home-chip home-chip--sub {{ ($kategoriAnakAktif?->id === $anak->id) ? 'home-chip--active' : '' }}">
            {{ $anak->nama }}
          </a>
        @endforeach
      </div>
    @endif

    {{-- Baris Brand/Merek — terfilter ke kategori aktif (root/anak), sama
         seperti beranda mobile case-5 sub-tugas 5.4. Sengaja kosong/
         disembunyikan saat "Semua" aktif (lihat HomeViewServiceProvider
         ::mereks()). --}}
    @if (($mereks ?? collect())->isNotEmpty())
      <div class="home-chip-row home-chip-row--merek">
        @foreach ($mereks as $merek)
          <span class="home-merek-pill">
            @if ($merek->logo_url)
              <img src="{{ $merek->logo_url }}" alt="{{ $merek->nama }}" loading="lazy">
            @else
              <span class="home-merek-pill__inisial">{{ mb_substr($merek->nama, 0, 1) }}</span>
            @endif
            {{ $merek->nama }}
          </span>
        @endforeach
      </div>
    @endif

    @if (($produkTerbaru ?? collect())->isNotEmpty())
      <div class="home-rekomendasi-grid">
        @foreach ($produkTerbaru as $produk)
          <a href="#download" class="home-rekomendasi-card js-produk"
             data-nama="{{ $produk->nama }}"
             data-harga="Rp{{ number_format((float) $produk->harga, 0, ',', '.') }}"
             data-foto="{{ $produk->foto ? \Illuminate\Support\Facades\Storage::url($produk->foto) : '' }}"
             data-deskripsi="{{ $produk->deskripsi }}"
             data-toko="{{ $produk->warung?->nama ?? $produk->toko?->nama_toko }}"
             data-rating="{{ $produk->toko?->zasha ? number_format((float) $produk->toko->zasha->rating_avg, 1) : '' }}"
             data-terjual="{{ number_format($produk->terjual, 0, ',', '.') }} terjual"
             data-spesifikasi='@json($produk->produkMaster?->spesifikasis?->map(fn ($s) => ["label" => $s->field?->label, "nilai" => $s->nilai])->filter(fn ($s) => $s["label"])->values() ?? [])'>
            <div class="home-rekomendasi-card__imgwrap">
              @if ($produk->foto)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($produk->foto) }}" alt="{{ $produk->nama }}" loading="lazy">
              @else
                <div class="home-img-placeholder">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
                </div>
              @endif
              @if ($produk->mudah_pecah || $produk->makhluk_hidup)
                <div class="home-produk-card__sifat">
                  @if ($produk->mudah_pecah)<span title="Mudah Pecah">⚠️</span>@endif
                  @if ($produk->makhluk_hidup)<span title="Makhluk Hidup">🌱</span>@endif
                </div>
              @endif
            </div>
            <div class="home-rekomendasi-card__body">
              <p class="home-rekomendasi-card__nama">{{ $produk->nama }}</p>
              <p class="home-rekomendasi-card__harga">Rp{{ number_format((float) $produk->harga, 0, ',', '.') }}</p>
              <div class="home-rekomendasi-card__meta">
                @if ($produk->toko?->zasha)
                  <span class="home-rekomendasi-card__rating">★ {{ number_format((float) $produk->toko->zasha->rating_avg, 1) }}</span>
                @endif
                <span class="home-rekomendasi-card__toko">{{ $produk->warung?->nama ?? $produk->toko?->nama_toko }}</span>
              </div>
            </div>
          </a>
        @endforeach
      </div>
    @else
      <p class="home-empty">
        @if ($kategoriAnakAktif ?? null)
          Belum ada produk di kategori <strong>{{ $kategoriAnakAktif->nama }}</strong>.
          <a href="{{ url('/') }}#produk" class="home-empty__link">Lihat semua produk</a>
        @elseif ($kategoriAktif ?? null)
          Belum ada produk di kategori <strong>{{ $kategoriAktif->nama }}</strong>.
          <a href="{{ url('/') }}#produk" class="home-empty__link">Lihat semua produk</a>
        @else
          Belum ada produk untuk ditampilkan.
        @endif
      </p>
    @endif
  </section>

</main>

{{-- =====================================================================
     CTA — ajakan download aplikasi (satu-satunya aksi nyata di sini)
     ===================================================================== --}}
<section id="download" class="home-cta">
  <div class="home-cta__inner">
    <h2>Pesan lewat aplikasi Zasha</h2>
    <p>Semua transaksi jastip dilakukan lewat aplikasi. Download sekarang, gratis.</p>
    <a href="https://zasha.online/downloads/pelanggan.apk" class="home-cta__btn">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
      Download Aplikasi
    </a>
    <p class="home-cta__note">File .APK untuk Android · Aktifkan "Instal dari sumber tidak dikenal" saat memasang.</p>
  </div>
</section>

<footer class="home-footer">
  <p>© {{ date('Y') }} Zasha.online — Jastip lokal Jember</p>
</footer>

{{-- =====================================================================
     BOTTOM NAV — hanya di HP (disembunyikan >=900px lewat CSS).
     Ini pemicu rasa "aplikasi" paling kuat: jempol tidak perlu naik ke
     atas layar untuk berpindah bagian.

     Murni anchor ke section yang sudah ada — TANPA JS, tanpa state.
     Highlight section aktif sengaja tidak dibuat: butuh scroll-spy JS,
     sementara halaman ini seluruhnya server-rendered tanpa framework.
     ===================================================================== --}}
<nav class="home-tabbar" aria-label="Navigasi cepat">
  <a href="#top" class="home-tabbar__item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h14V10"/></svg>
    <span>Etalase</span>
  </a>
  <a href="#produk" class="home-tabbar__item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16v4H4zM4 12h7v8H4zM15 12h5v8h-5z"/></svg>
    <span>Produk</span>
  </a>
  <a href="#toko" class="home-tabbar__item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 9h16l-1 11H5L4 9zM4 9l1.5-5h13L20 9M9 13h6"/></svg>
    <span>Toko</span>
  </a>
  <a href="#download" class="home-tabbar__item home-tabbar__item--cta">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
    <span>Aplikasi</span>
  </a>
</nav>

{{-- =====================================================================
     MODAL RINCIAN PRODUK — diisi via JS dari data-* kartu yang diklik.
     Tombol "Beli Sekarang" -> ganti tampilan modal jadi pesan ajakan
     download (transaksi hanya lewat aplikasi).
     No-JS fallback: kartu tetap <a href="#download">.
     ===================================================================== --}}
<div id="produk-modal" class="home-modal" hidden>
  <div class="home-modal__backdrop" data-modal-close></div>
  <div class="home-modal__box" role="dialog" aria-modal="true" aria-labelledby="pm-nama">

    <button type="button" class="home-modal__close" data-modal-close aria-label="Tutup">✕</button>

    {{-- State 1: rincian produk --}}
    <div id="pm-detail">
      <div class="home-modal__imgwrap">
        <img id="pm-foto" src="" alt="" hidden>
        <div id="pm-foto-placeholder" class="home-img-placeholder" hidden>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
        </div>
      </div>
      <div class="home-modal__body">
        <p id="pm-harga" class="home-modal__harga"></p>
        <h3 id="pm-nama" class="home-modal__nama"></h3>
        <div class="home-modal__meta">
          <span id="pm-rating" class="home-modal__rating"></span>
          <span id="pm-terjual"></span>
          <span id="pm-toko" class="home-modal__toko"></span>
        </div>
        <p id="pm-deskripsi" class="home-modal__deskripsi"></p>
        {{-- Spesifikasi (case-11) — key-value, cuma tampil kalau produk
             punya data spek dari Produk Master terkait. --}}
        <div id="pm-spesifikasi" class="home-modal__spesifikasi" hidden>
          <p class="home-modal__spesifikasi-title">Spesifikasi</p>
          <dl id="pm-spesifikasi-list"></dl>
        </div>
        <button type="button" id="pm-beli" class="home-modal__beli">Beli Sekarang</button>
      </div>
    </div>

    {{-- State 2: ajakan download (muncul setelah klik Beli) --}}
    <div id="pm-download" class="home-modal__download" hidden>
      <div class="home-modal__download-icon">📱</div>
      <h3>Transaksi hanya bisa dilakukan di aplikasi</h3>
      <p>Silakan download aplikasi Zasha terlebih dahulu untuk melanjutkan pembelian.</p>
      <a href="https://zasha.online/downloads/pelanggan.apk" class="home-cta__btn">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Download Aplikasi
      </a>
      <button type="button" class="home-modal__back" data-modal-close>Nanti saja</button>
    </div>

  </div>
</div>

{{-- =====================================================================
     MODAL INFO WARUNG — diisi via JS dari data-* kartu warung yang
     diklik. Sebelumnya kartu warung langsung href="#download" tanpa info
     apa pun (terasa "tidak merespon", laporan user 18 Agustus 2026).
     ===================================================================== --}}
<div id="warung-modal" class="home-modal" hidden>
  <div class="home-modal__backdrop" data-modal-close></div>
  <div class="home-modal__box home-modal__box--warung" role="dialog" aria-modal="true" aria-labelledby="wm-nama">
    <button type="button" class="home-modal__close" data-modal-close aria-label="Tutup">✕</button>

    <div class="home-modal__imgwrap home-modal__imgwrap--warung">
      <img id="wm-foto" src="" alt="" hidden>
      <div id="wm-foto-placeholder" class="home-toko-avatar home-toko-avatar--placeholder home-toko-avatar--modal" hidden></div>
    </div>
    <div class="home-modal__body">
      <h3 id="wm-nama" class="home-modal__nama"></h3>
      <p id="wm-status" class="home-modal__warung-status"></p>
      <p class="home-modal__deskripsi">Lihat semua produk dari warung ini dan pesan langsung lewat aplikasi Zasha.</p>
      <a href="https://zasha.online/downloads/pelanggan.apk" class="home-modal__beli home-modal__beli--link">
        Buka di Aplikasi
      </a>
    </div>
  </div>
</div>

<script>
(function () {
  var modal       = document.getElementById('produk-modal');
  var detailPane  = document.getElementById('pm-detail');
  var downloadPane= document.getElementById('pm-download');
  var foto        = document.getElementById('pm-foto');
  var fotoPh      = document.getElementById('pm-foto-placeholder');

  function openModal(card) {
    var d = card.dataset;

    document.getElementById('pm-nama').textContent  = d.nama || '';
    document.getElementById('pm-harga').textContent = d.harga || '';
    document.getElementById('pm-toko').textContent  = d.toko || '';
    document.getElementById('pm-terjual').textContent = d.terjual || '';
    document.getElementById('pm-rating').textContent  = d.rating ? ('★ ' + d.rating) : '';
    document.getElementById('pm-deskripsi').textContent = d.deskripsi || 'Tidak ada deskripsi.';

    if (d.foto) {
      foto.src = d.foto;
      foto.alt = d.nama || '';
      foto.hidden = false;
      fotoPh.hidden = true;
    } else {
      foto.hidden = true;
      fotoPh.hidden = false;
    }

    // Spesifikasi (case-11) — parse JSON dari data-spesifikasi, render
    // sebagai daftar label:nilai. Kosong/gagal parse → section disembunyikan.
    var specWrap = document.getElementById('pm-spesifikasi');
    var specList = document.getElementById('pm-spesifikasi-list');
    specList.innerHTML = '';
    var specs = [];
    try { specs = JSON.parse(d.spesifikasi || '[]'); } catch (e) { specs = []; }
    if (specs.length) {
      specs.forEach(function (s) {
        var dt = document.createElement('dt');
        dt.textContent = s.label;
        var dd = document.createElement('dd');
        dd.textContent = s.nilai;
        specList.appendChild(dt);
        specList.appendChild(dd);
      });
      specWrap.hidden = false;
    } else {
      specWrap.hidden = true;
    }

    detailPane.hidden = false;
    downloadPane.hidden = true;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  function closeModal(el) {
    el.hidden = true;
    document.body.style.overflow = '';
  }

  document.querySelectorAll('.js-produk').forEach(function (card) {
    card.addEventListener('click', function (e) {
      e.preventDefault();
      openModal(card);
    });
  });

  document.getElementById('pm-beli').addEventListener('click', function () {
    detailPane.hidden = true;
    downloadPane.hidden = false;
  });

  // Modal info WARUNG — laporan user 18 Agustus 2026: kartu warung
  // sebelumnya cuma href="#download" polos, terasa "tidak merespon" saat
  // diklik. Sekarang tampilkan info singkat dulu (foto/nama/status buka).
  var warungModal    = document.getElementById('warung-modal');
  var warungFoto      = document.getElementById('wm-foto');
  var warungFotoPh    = document.getElementById('wm-foto-placeholder');

  function openWarungModal(card) {
    var d = card.dataset;
    document.getElementById('wm-nama').textContent = d.nama || '';

    var status = document.getElementById('wm-status');
    if (d.buka) {
      status.textContent = '● Buka sekarang';
      status.className = 'home-modal__warung-status home-modal__warung-status--buka';
    } else {
      status.textContent = '● Tutup';
      status.className = 'home-modal__warung-status home-modal__warung-status--tutup';
    }

    if (d.foto) {
      warungFoto.src = d.foto;
      warungFoto.alt = d.nama || '';
      warungFoto.hidden = false;
      warungFotoPh.hidden = true;
    } else {
      warungFotoPh.textContent = (d.nama || '?').charAt(0).toUpperCase();
      warungFoto.hidden = true;
      warungFotoPh.hidden = false;
    }

    warungModal.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  document.querySelectorAll('.js-warung').forEach(function (card) {
    card.addEventListener('click', function (e) {
      e.preventDefault();
      openWarungModal(card);
    });
  });

  // Tombol tutup/backdrop berlaku untuk KEDUA modal (produk & warung).
  document.querySelectorAll('.home-modal').forEach(function (m) {
    m.querySelectorAll('[data-modal-close]').forEach(function (el) {
      el.addEventListener('click', function () { closeModal(m); });
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (!modal.hidden) closeModal(modal);
    if (!warungModal.hidden) closeModal(warungModal);
  });
})();
</script>

</body>
</html>
