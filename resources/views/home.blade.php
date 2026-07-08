<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Zasha.online — Etalase Jastip</title>
<meta name="description" content="Jastip Zasha — belanja titip, diantar cepat. Lihat produk dan toko jastip lokal Jember, pesan lewat aplikasi Zasha.">
<meta name="robots" content="index, follow">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/home.css') }}">
</head>
<body class="home-page">

{{-- =====================================================================
     NAVBAR — logo + search bar dummy (non-fungsi, read-only etalase)
     ===================================================================== --}}
<header class="home-navbar">
  <a href="{{ url('/') }}" class="home-navbar__logo">
    <img src="{{ asset('images/logo.png') }}" alt="Zasha">
    ZASHA
  </a>
  <div class="home-navbar__search">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
    <input type="text" placeholder="Cari produk atau toko..." disabled aria-label="Cari (tersedia di aplikasi)">
  </div>
</header>

{{-- =====================================================================
     BANNER — 1 utama navy + 2 mini (gold, putih)
     ===================================================================== --}}
<div class="home-banners">
  <div class="home-banner home-banner--main">
    <h1>Jastip Zasha</h1>
    <p>Belanja titip, diantar cepat. Pilih produk, pesan lewat aplikasi.</p>
  </div>
  <div class="home-banner home-banner--gold home-banner-mini">
    <h3>Toko Lokal</h3>
    <p>Mitra jastip terpercaya di sekitarmu</p>
  </div>
  <div class="home-banner home-banner--white home-banner-mini">
    <h3>Pesan Mudah</h3>
    <p>Lewat aplikasi Zasha, cukup sekali tap</p>
  </div>
</div>

{{-- =====================================================================
     KATEGORI — grid 5 kolom, ikon bulat
     ===================================================================== --}}
<section class="home-section">
  <div class="home-section__header">
    <p class="home-section__title">Kategori</p>
  </div>

  @if (($kategorisJastip ?? collect())->isNotEmpty())
    <div class="home-kategori-grid">
      @foreach ($kategorisJastip as $kategori)
        <div class="home-kategori-item">
          <div class="home-kategori-icon">
            @php
              // Sebagian nama icon di produk_kategoris ternyata bukan
              // heroicon valid (mis. "heroicon-o-cake" tidak ada di set
              // Heroicons resmi) -> <x-dynamic-component> throw exception
              // kalau dipaksa render (bikin 500 di seluruh halaman).
              // Render ke string dulu lewat Blade::render() di dalam
              // try/catch -- apapun bentuk exception-nya (component tidak
              // ketemu, view tidak ketemu, dst) tertangkap di sini dan
              // fallback ke emoji, tidak pernah bocor jadi 500.
              $iconName = $kategori->icon;
              $iconHtml = null;
              if ($iconName && str_starts_with($iconName, 'heroicon')) {
                  try {
                      $iconHtml = \Illuminate\Support\Facades\Blade::render(
                          '<x-dynamic-component :component="$name" class="w-6 h-6" />',
                          ['name' => $iconName]
                      );
                  } catch (\Throwable $e) {
                      $iconHtml = null;
                  }
              }
            @endphp
            @if ($iconHtml)
              {!! $iconHtml !!}
            @elseif ($iconName && ! str_starts_with($iconName, 'heroicon'))
              <span class="text-xl leading-none select-none">{{ $iconName }}</span>
            @else
              <span class="text-xl leading-none select-none">🛍️</span>
            @endif
          </div>
          <span>{{ $kategori->nama }}</span>
        </div>
      @endforeach
    </div>
  @else
    <p class="home-empty">Belum ada kategori jastip.</p>
  @endif
</section>

{{-- =====================================================================
     TERLARIS — scroll horizontal, harga + bar jumlah terjual
     ===================================================================== --}}
<section class="home-section">
  <div class="home-section__header">
    <p class="home-section__title">Terlaris</p>
    <a href="#download" class="home-section__link">Lihat semua</a>
  </div>

  @if (($produkTerlaris ?? collect())->isNotEmpty())
    @php $maxTerjual = max(1, $produkTerlaris->max('terjual')); @endphp
    <div class="home-scroll-row">
      @foreach ($produkTerlaris as $produk)
        <a href="#download" class="home-produk-card">
          @if ($produk->foto)
            <img src="{{ \Illuminate\Support\Facades\Storage::url($produk->foto) }}" alt="{{ $produk->nama }}" class="home-produk-card__img" loading="lazy">
          @else
            <div class="home-produk-card__img"></div>
          @endif
          <div class="home-produk-card__body">
            <p class="home-produk-card__nama">{{ $produk->nama }}</p>
            <p class="home-produk-card__harga">Rp {{ number_format((float) $produk->harga, 0, ',', '.') }}</p>
            <div class="home-produk-card__terjual-bar">
              <div class="home-produk-card__terjual-fill" style="width: {{ min(100, round(($produk->terjual / $maxTerjual) * 100)) }}%"></div>
            </div>
            <p class="home-produk-card__terjual-label">{{ $produk->terjual }} terjual</p>
          </div>
        </a>
      @endforeach
    </div>
  @else
    <p class="home-empty">Belum ada produk terlaris.</p>
  @endif
</section>

{{-- =====================================================================
     TOKO AKTIF — avatar bulat scroll horizontal + rating
     ===================================================================== --}}
<section class="home-section">
  <div class="home-section__header">
    <p class="home-section__title">Toko Aktif</p>
    <a href="#download" class="home-section__link">Lihat semua</a>
  </div>

  @if (($tokoAktif ?? collect())->isNotEmpty())
    <div class="home-scroll-row">
      @foreach ($tokoAktif as $toko)
        <a href="#download" class="home-toko-card">
          @if ($toko->foto)
            <img src="{{ \Illuminate\Support\Facades\Storage::url($toko->foto) }}" alt="{{ $toko->nama_toko }}" class="home-toko-avatar" loading="lazy">
          @else
            <div class="home-toko-avatar home-toko-avatar--placeholder">{{ mb_strtoupper(mb_substr($toko->nama_toko, 0, 1)) }}</div>
          @endif
          <p class="home-toko-card__nama">{{ $toko->nama_toko }}</p>
          @if ($toko->zasha)
            <p class="home-toko-card__rating">⭐ {{ number_format((float) $toko->zasha->rating_avg, 1) }}</p>
          @endif
        </a>
      @endforeach
    </div>
  @else
    <p class="home-empty">Belum ada toko aktif.</p>
  @endif
</section>

{{-- =====================================================================
     REKOMENDASI — grid 2 kolom mobile / 4-5 kolom desktop
     ===================================================================== --}}
<section class="home-section">
  <div class="home-section__header">
    <p class="home-section__title">Rekomendasi untukmu</p>
  </div>

  @if (($produkTerbaru ?? collect())->isNotEmpty())
    <div class="home-rekomendasi-grid">
      @foreach ($produkTerbaru as $produk)
        <a href="#download" class="home-rekomendasi-card">
          @if ($produk->foto)
            <img src="{{ \Illuminate\Support\Facades\Storage::url($produk->foto) }}" alt="{{ $produk->nama }}" class="home-rekomendasi-card__img" loading="lazy">
          @else
            <div class="home-rekomendasi-card__img"></div>
          @endif
          <div class="home-rekomendasi-card__body">
            <p class="home-rekomendasi-card__nama">{{ $produk->nama }}</p>
            <p class="home-rekomendasi-card__harga">Rp {{ number_format((float) $produk->harga, 0, ',', '.') }}</p>
            <div class="home-rekomendasi-card__meta">
              @if ($produk->toko?->zasha)
                <span class="home-rekomendasi-card__rating">⭐ {{ number_format((float) $produk->toko->zasha->rating_avg, 1) }}</span>
              @endif
              <span class="home-rekomendasi-card__toko">{{ $produk->toko?->nama_toko }}</span>
            </div>
          </div>
        </a>
      @endforeach
    </div>
  @else
    <p class="home-empty">Belum ada produk untuk ditampilkan.</p>
  @endif
</section>

{{-- =====================================================================
     CTA — ajakan download aplikasi (satu-satunya aksi nyata di halaman ini)
     ===================================================================== --}}
<section id="download" class="home-cta">
  <h2>Pesan lewat aplikasi Zasha</h2>
  <p>Semua transaksi jastip dilakukan lewat aplikasi. Download sekarang, gratis.</p>
  <a href="#download" class="home-cta__btn">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
    Download Aplikasi
  </a>
</section>

</body>
</html>
