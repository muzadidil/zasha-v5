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

        <div x-data="shareProduk({
                link: {{ Js::from($deepLink) }},
                text: {{ Js::from($produk->nama . ' — Rp ' . number_format($harga, 0, ',', '.') . '. Pesan via Zasha!') }}
            })" class="relative mb-3">
          <button type="button" @click="open = !open"
                  class="flex items-center justify-center gap-1.5 w-full text-center text-sm text-navy-600 font-semibold hover:text-gold-600 py-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z"/></svg>
            Bagikan Ulang
          </button>
          <div x-show="open" @click.outside="open = false"
               class="absolute left-1/2 -translate-x-1/2 z-20 mt-1 w-52 bg-white rounded-lg shadow-lg ring-1 ring-slate-200 py-1 text-sm">
            <button type="button" @click="copyLink()" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
              <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/></svg>
              Salin Link
            </button>
            <a :href="waLink" target="_blank" rel="noopener" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
              <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
              Bagikan ke WhatsApp
            </a>
          </div>
          <div x-show="toast" x-transition
               class="absolute left-1/2 -translate-x-1/2 z-30 -bottom-9 whitespace-nowrap bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-lg">
            Link disalin
          </div>
        </div>

        <p class="text-center text-sm text-slate-500 mb-2">Belum punya aplikasinya?</p>
        <div class="flex items-center justify-center gap-4">
          <a href="https://play.google.com/store/apps/details?id=online.zasha.zasha_mobile"
             class="text-sm text-navy-600 font-semibold hover:text-gold-600">
            Download di Play Store
          </a>
          <span class="text-slate-300">|</span>
          <a href="https://zasha.online/downloads/pelanggan.apk"
             class="text-sm text-navy-600 font-semibold hover:text-gold-600">
            Download Langsung (APK)
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

@push('scripts')
<script>
    function shareProduk({ link, text }) {
        return {
            open: false,
            toast: false,
            waLink: `https://wa.me/?text=${encodeURIComponent(text + '\n' + link)}`,
            copyLink() {
                navigator.clipboard.writeText(link).then(() => {
                    this.open = false;
                    this.toast = true;
                    setTimeout(() => this.toast = false, 2000);
                });
            },
        };
    }
</script>
@endpush
@endsection
