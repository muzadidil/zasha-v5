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
      <div class="home-banner home-banner--gold home-banner-mini">
        <span class="home-banner-mini__icon">🏪</span>
        <div>
          <h3>Toko Lokal</h3>
          <p>Mitra jastip terpercaya di sekitarmu</p>
        </div>
      </div>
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
       KATEGORI — panel putih, grid ikon bulat
       =================================================================== --}}
  <section class="home-panel">
    <div class="home-panel__header">
      <h2 class="home-panel__title">Kategori</h2>
    </div>

    @if (($kategorisJastip ?? collect())->isNotEmpty())
      <div class="home-kategori-grid">
        @foreach ($kategorisJastip as $kategori)
          <div class="home-kategori-item">
            <div class="home-kategori-icon">
              @php
                // Sebagian nama icon di produk_kategoris bukan heroicon
                // valid (mis. "heroicon-o-cake" tidak ada di set resmi)
                // -> <x-dynamic-component> throw exception kalau dipaksa
                // render (bikin 500). Render lewat Blade::render() dalam
                // try/catch: nama tidak valid jatuh aman ke emoji.
                // PENTING: halaman ini vanilla CSS tanpa Tailwind — ukuran
                // svg dikontrol dari home.css (.home-kategori-icon svg),
                // bukan class w-6 h-6.
                $iconName = $kategori->icon;
                $iconHtml = null;
                if ($iconName && str_starts_with($iconName, 'heroicon')) {
                    try {
                        $iconHtml = \Illuminate\Support\Facades\Blade::render(
                            '<x-dynamic-component :component="$name" />',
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
                <span class="home-kategori-emoji">{{ $iconName }}</span>
              @else
                <span class="home-kategori-emoji">🛍️</span>
              @endif
            </div>
            <span class="home-kategori-label">{{ $kategori->nama }}</span>
          </div>
        @endforeach
      </div>
    @else
      <p class="home-empty">Belum ada kategori jastip.</p>
    @endif
  </section>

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
          <a href="#download" class="home-produk-card">
            <div class="home-produk-card__imgwrap">
              @if ($produk->foto)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($produk->foto) }}" alt="{{ $produk->nama }}" loading="lazy">
              @else
                <div class="home-img-placeholder">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
                </div>
              @endif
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
       TOKO AKTIF — panel putih, avatar bulat scroll horizontal
       =================================================================== --}}
  <section class="home-panel">
    <div class="home-panel__header">
      <h2 class="home-panel__title">Toko Aktif</h2>
      <a href="#download" class="home-panel__link">Lihat semua ›</a>
    </div>

    @if (($tokoAktif ?? collect())->isNotEmpty())
      <div class="home-scroll-row home-scroll-row--toko">
        @foreach ($tokoAktif as $toko)
          <a href="#download" class="home-toko-card">
            @if ($toko->foto)
              <img src="{{ \Illuminate\Support\Facades\Storage::url($toko->foto) }}" alt="{{ $toko->nama_toko }}" class="home-toko-avatar" loading="lazy">
            @else
              <div class="home-toko-avatar home-toko-avatar--placeholder">{{ mb_strtoupper(mb_substr($toko->nama_toko, 0, 1)) }}</div>
            @endif
            <p class="home-toko-card__nama">{{ $toko->nama_toko }}</p>
            @if ($toko->zasha)
              <p class="home-toko-card__rating">★ {{ number_format((float) $toko->zasha->rating_avg, 1) }}</p>
            @endif
          </a>
        @endforeach
      </div>
    @else
      <p class="home-empty">Belum ada toko aktif.</p>
    @endif
  </section>

  {{-- ===================================================================
       REKOMENDASI — grid 2 kolom mobile / 5 kolom desktop
       =================================================================== --}}
  <section class="home-panel home-panel--flat">
    <div class="home-panel__header">
      <h2 class="home-panel__title">Rekomendasi Untukmu</h2>
    </div>

    @if (($produkTerbaru ?? collect())->isNotEmpty())
      <div class="home-rekomendasi-grid">
        @foreach ($produkTerbaru as $produk)
          <a href="#download" class="home-rekomendasi-card">
            <div class="home-rekomendasi-card__imgwrap">
              @if ($produk->foto)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($produk->foto) }}" alt="{{ $produk->nama }}" loading="lazy">
              @else
                <div class="home-img-placeholder">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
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

</body>
</html>
