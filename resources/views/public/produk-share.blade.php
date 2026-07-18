@extends('layouts.public')

@section('title', $produk->nama . ' — Zasha.online')
@section('description', \Illuminate\Support\Str::limit($produk->deskripsi ?: ($produk->nama . ' tersedia di ' . ($produk->toko->nama_toko ?? 'Zasha')), 150))

@push('head')
<meta property="og:type" content="product">
<meta property="og:site_name" content="Zasha.online">
<meta property="og:title" content="{{ $produk->nama }}">
<meta property="og:description" content="{{ \Illuminate\Support\Str::limit($produk->deskripsi ?: ('Pesan ' . $produk->nama . ' via Zasha'), 150) }}">
@if ($fotoUrl)
<meta property="og:image" content="{{ $fotoUrl }}">
@endif
<meta property="og:url" content="{{ $deepLink }}">
<meta name="twitter:card" content="summary_large_image">
@endpush

@section('content')
<section class="pt-24 pb-16 sm:pt-32 sm:pb-20 bg-gradient-to-br from-navy-50 to-gold-50 min-h-[70vh] flex items-center">
  <div class="max-w-md mx-auto px-4 sm:px-6 w-full">
    <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-lg">
      @if ($fotoUrl)
      <img src="{{ $fotoUrl }}" alt="{{ $produk->nama }}" class="w-full h-56 object-cover">
      @endif
      <div class="p-6">
        <p class="text-xs font-bold text-gold-600 uppercase tracking-wider mb-1">{{ $produk->toko->nama_toko ?? 'Zasha' }}</p>
        <h1 class="text-xl font-extrabold text-navy-800 mb-2">{{ $produk->nama }}</h1>
        <p class="text-2xl font-bold text-navy-700 mb-6">Rp {{ number_format($harga, 0, ',', '.') }}</p>

        @if ($isAndroid)
        {{-- intent:// scheme: kalau app terinstall tapi App Links belum
             ke-verifikasi otomatis (assetlinks.json), tetap paksa buka app.
             Gagal (app belum ada) → browser_fallback_url ke Play Store. --}}
        <a href="intent://{{ request()->getHost() }}/jastip/produk/{{ $produk->id }}#Intent;scheme=https;package=online.zasha.zasha_mobile;S.browser_fallback_url={{ urlencode('https://play.google.com/store/apps/details?id=online.zasha.zasha_mobile') }};end"
           class="block w-full text-center bg-navy-700 hover:bg-navy-800 text-white font-bold py-3.5 rounded-xl transition mb-3">
          Buka di Aplikasi Zasha
        </a>
        @endif
        <p class="text-center text-sm text-slate-500 mb-2">Belum punya aplikasinya?</p>
        <div class="flex items-center justify-center gap-4">
          <a href="https://play.google.com/store/apps/details?id=online.zasha.zasha_mobile"
             class="text-sm text-navy-600 font-semibold hover:text-gold-600">
            Download di Play Store
          </a>
          <span class="text-slate-300">|</span>
          <a href="https://zasha.online/downloads/zasha-pelanggan.apk"
             class="text-sm text-navy-600 font-semibold hover:text-gold-600">
            Download Langsung (APK)
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
