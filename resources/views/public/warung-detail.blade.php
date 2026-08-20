<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $warung->nama }} — Zasha.online</title>
<meta name="description" content="Belanja di {{ $warung->nama }} lewat Zasha — pilih produk favoritmu, pesan lewat aplikasi.">
<meta name="robots" content="index, follow">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
@php
    $homeCssPath = public_path('css/home.css');
    $homeCssVer  = is_file($homeCssPath) ? filemtime($homeCssPath) : null;
@endphp
<link rel="stylesheet" href="{{ asset('css/home.css') }}{{ $homeCssVer ? '?v=' . $homeCssVer : '' }}">
</head>
<body class="home-page">

{{-- =====================================================================
     NAVBAR — sama persis home.blade.php, tombol kembali menggantikan
     search bar (halaman ini fokus 1 warung, bukan pencarian global).
     ===================================================================== --}}
<header id="top" class="home-navbar">
  <div class="home-navbar__inner">
    <a href="{{ url('/') }}" class="home-navbar__back" aria-label="Kembali ke beranda">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
    </a>
    <a href="{{ url('/') }}" class="home-navbar__logo">
      <img src="{{ asset('images/logo.png') }}" alt="Zasha">
    </a>
    <a href="#download" class="home-navbar__cta">Download App</a>
  </div>
</header>

<main class="home-main">

  {{-- ===================================================================
       SAMPUL — header besar background (case-17), tampil HANYA kalau
       warung sudah upload. Kosong = tidak ada section ini sama sekali
       (bukan placeholder kosong).
       =================================================================== --}}
  @if ($sampulUrl)
    <section class="home-warung-sampul" style="background-image: url('{{ $sampulUrl }}');"></section>
  @endif

  {{-- ===================================================================
       HEADER WARUNG — foto/nama/status, paritas _WarungHeroHeader di
       zasha_mobile DetailWarungScreen.
       =================================================================== --}}
  <section class="home-warung-header">
    <div class="home-warung-header__avatar">
      @if ($fotoUrl)
        <img src="{{ $fotoUrl }}" alt="{{ $warung->nama }}" loading="lazy">
      @else
        <div class="home-toko-avatar home-toko-avatar--placeholder home-toko-avatar--modal">{{ mb_strtoupper(mb_substr($warung->nama, 0, 1)) }}</div>
      @endif
    </div>
    <div>
      <h1 class="home-warung-header__nama">{{ $warung->nama }}</h1>
      @if ($warung->sedangBuka())
        <p class="home-modal__warung-status home-modal__warung-status--buka">● Buka sekarang</p>
      @else
        <p class="home-modal__warung-status home-modal__warung-status--tutup">● Tutup</p>
      @endif
    </div>
  </section>

  @if ($warung->deskripsi)
    <section class="home-panel home-panel--flat home-warung-deskripsi">
      <p>{{ $warung->deskripsi }}</p>
    </section>
  @endif

  {{-- ===================================================================
       SEARCH — cari produk DALAM warung ini saja (paritas
       JastipWarungSearchBar mobile), server-rendered GET biasa.
       =================================================================== --}}
  <section class="home-panel home-panel--flat">
    <form method="GET" action="{{ url('/warung/' . $warung->id) }}" class="home-navbar__search home-warung-search">
      @if ($kategoriAktif)
        <input type="hidden" name="kategori" value="{{ $kategoriAktif->id }}">
      @endif
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
      <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari produk di warung ini..." aria-label="Cari produk di warung ini">
    </form>
  </section>

  {{-- ===================================================================
       KATEGORI — HANYA kategori yang benar-benar dimiliki produk warung
       ini (WarungPublicController), bukan daftar kategori global.
       =================================================================== --}}
  @if ($kategoris->isNotEmpty())
    <section class="home-panel home-panel--flat">
      <div class="home-chip-row">
        <a href="{{ url('/warung/' . $warung->id) }}{{ ($q ?? '') !== '' ? '?q=' . urlencode($q) : '' }}"
           class="home-chip {{ empty($kategoriAktif) ? 'home-chip--active' : '' }}">Semua</a>
        @foreach ($kategoris as $kategori)
          <a href="{{ url('/warung/' . $warung->id) }}?kategori={{ $kategori->id }}{{ ($q ?? '') !== '' ? '&q=' . urlencode($q) : '' }}"
             class="home-chip {{ ($kategoriAktif?->id === $kategori->id) ? 'home-chip--active' : '' }}">
            {{ $kategori->nama }}
          </a>
        @endforeach
      </div>
    </section>
  @endif

  {{-- ===================================================================
       MEREK — reuse class .home-chip-row--merek/.home-merek-pill dari
       beranda (HomeViewServiceProvider::mereks()), scoped ke warung ini.
       =================================================================== --}}
  @if (($mereks ?? collect())->isNotEmpty())
    <section class="home-panel home-panel--flat home-panel--merek">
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
    </section>
  @endif

  {{-- ===================================================================
       GRID PRODUK — reuse styling .home-rekomendasi-card dari beranda.
       =================================================================== --}}
  <section id="produk" class="home-panel home-panel--flat">
    <div class="home-panel__header">
      <h2 class="home-panel__title">
        @if (($q ?? '') !== '')
          Hasil pencarian "{{ $q }}"
        @else
          {{ $kategoriAktif ? $kategoriAktif->nama : 'Semua Produk' }}
        @endif
      </h2>
    </div>

    @if ($produks->isNotEmpty())
      <div class="home-rekomendasi-grid">
        @foreach ($produks as $produk)
          <a href="#download" class="home-rekomendasi-card js-produk"
             data-id="{{ $produk->id }}"
             data-nama="{{ $produk->nama }}"
             data-harga="Rp{{ number_format((float) $produk->harga, 0, ',', '.') }}"
             data-foto="{{ $produk->foto ? \Illuminate\Support\Facades\Storage::url($produk->foto) : '' }}"
             data-deskripsi="{{ $produk->deskripsi }}"
             data-toko="{{ $warung->nama }}"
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
              </div>
            </div>
          </a>
        @endforeach
      </div>
    @else
      <p class="home-empty">
        @if (($q ?? '') !== '')
          Tidak ada produk yang cocok dengan pencarian <strong>"{{ $q }}"</strong> di warung ini.
        @elseif ($kategoriAktif)
          Belum ada produk di kategori <strong>{{ $kategoriAktif->nama }}</strong> untuk warung ini.
        @else
          Belum ada produk tersedia di warung ini.
        @endif
        <a href="{{ url('/warung/' . $warung->id) }}" class="home-empty__link">Lihat semua produk warung ini</a>
      </p>
    @endif
  </section>

</main>

{{-- =====================================================================
     CTA — sama persis home.blade.php, transaksi TETAP lempar ke aplikasi.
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

@include('public.partials.produk-modal')

</body>
</html>
