@extends('layouts.pelanggan')

@section('title', 'Dashboard — Zasha.online')
@section('description', 'Posting kebutuhanmu, atur sendiri harganya. Zasha lokal yang siap bantu.')

@section('pelanggan-content')

<section class="min-h-screen pt-24 pb-12 bg-slate-50">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- =================================================================
      HERO CARD — gradient navy, greeting + alamat default + stats
    ================================================================= --}}
    <div class="relative bg-gradient-to-br from-navy-700 via-navy-800 to-navy-900 rounded-3xl shadow-sm overflow-hidden p-5 sm:p-6 mb-4">
      <div class="absolute inset-0 opacity-[0.07]" aria-hidden="true"
           style="background-image: radial-gradient(circle, #fff 1px, transparent 1px); background-size: 18px 18px;"></div>
      <div class="blob bg-gold-400 -top-16 -right-16 w-48 h-48" aria-hidden="true"></div>

      <div class="relative z-10">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-gold-400 to-gold-600 flex items-center justify-center text-white font-extrabold shadow-lg shadow-gold-500/30">
            {{ strtoupper(substr($pelanggan->nama, 0, 1)) }}
          </div>
          <div>
            <p class="text-white/70 text-xs">Halo,</p>
            <h1 class="text-xl sm:text-2xl font-extrabold text-white leading-tight">
              {{ $pelanggan->nama }} <span class="inline-block">👋</span>
            </h1>
          </div>
        </div>

        <p class="text-base sm:text-lg text-white/90 mt-1">
          Butuh apa hari ini? <span class="text-gold-400 font-bold">Zasha aja.</span>
        </p>

        @if ($alamatDefault)
          <div class="inline-flex items-center gap-2 mt-4 px-3 py-1.5 rounded-full bg-white/10 backdrop-blur border border-white/15">
            <svg class="w-4 h-4 text-gold-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.244-4.243a8 8 0 1111.314 0z"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span class="text-white/90 text-xs font-medium">
              <span class="font-bold text-gold-400">{{ $alamatDefault->label }}</span>
              <span class="text-white/50 mx-1">·</span>
              {{ Str::limit($alamatDefault->alamat, 36) }}
            </span>
          </div>
        @else
          <a href="{{ route('pelanggan.alamat.index') }}"
             class="inline-flex items-center gap-2 mt-4 px-3 py-1.5 rounded-full bg-white/10 backdrop-blur border border-white/15 hover:bg-white/15 transition">
            <span class="text-gold-400">📍</span>
            <span class="text-white/85 text-xs font-medium">Tambah alamat default →</span>
          </a>
        @endif

        <div class="grid grid-cols-3 gap-2 mt-4">
          <div class="px-2 py-2 rounded-xl bg-white/10 backdrop-blur border border-white/15 text-center">
            <p class="text-gold-400 font-extrabold text-sm">{{ $stats['zasha_aktif'] }}+</p>
            <p class="text-white/70 text-[10px] uppercase tracking-wider mt-0.5">Zasha</p>
          </div>
          <div class="px-2 py-2 rounded-xl bg-white/10 backdrop-blur border border-white/15 text-center">
            <p class="text-gold-400 font-extrabold text-sm">{{ $stats['kategori'] }}</p>
            <p class="text-white/70 text-[10px] uppercase tracking-wider mt-0.5">Kategori</p>
          </div>
          <div class="px-2 py-2 rounded-xl bg-white/10 backdrop-blur border border-white/15 text-center">
            <p class="text-gold-400 font-extrabold text-sm">★ {{ $stats['rating_avg'] }}</p>
            <p class="text-white/70 text-[10px] uppercase tracking-wider mt-0.5">Rating</p>
          </div>
        </div>
      </div>
    </div>

    {{-- =================================================================
      FLASH + RATING WARNING
    ================================================================= --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-3 rounded-r-lg mb-4 text-sm">
        ✓ {{ session('success') }}
      </div>
    @endif
    @if (session('error'))
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-3 rounded-r-lg mb-4 text-sm">
        ⚠ {{ session('error') }}
      </div>
    @endif

    @if ($orderSelesaiBelumDirating)
      <div class="bg-gradient-to-r from-red-500 to-amber-500 rounded-2xl shadow-sm p-4 mb-4 text-white">
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-xl flex-shrink-0">⚠️</div>
          <div class="flex-1 min-w-0">
            <p class="font-bold leading-tight">Belum rating order selesai</p>
            <p class="text-sm text-red-50 mt-0.5">
              Order kepada {{ $orderSelesaiBelumDirating->zasha?->nama ?? 'zasha' }} belum kamu kasih bintang. Wajib rating sebelum posting baru.
            </p>
          </div>
          <a href="{{ route('order.show', ['uuid' => $orderSelesaiBelumDirating->uuid]) }}"
             class="inline-flex items-center bg-white text-red-700 font-bold px-3 py-1.5 rounded-full text-xs shadow whitespace-nowrap">
            Rating →
          </a>
        </div>
      </div>
    @endif

    {{-- =================================================================
      CTA POST ORDER
    ================================================================= --}}
    @if (! $canPostNewOrder)
      <div class="bg-white rounded-3xl shadow-sm border border-amber-200 p-5 mb-4">
        <div class="flex items-start gap-3">
          <div class="w-12 h-12 rounded-2xl bg-amber-50 flex items-center justify-center text-2xl flex-shrink-0">⚠️</div>
          <div>
            <p class="font-bold text-amber-900">Selesaikan rating dulu</p>
            <p class="text-sm text-amber-800 mt-0.5">Ada order selesai yang belum kamu kasih bintang. Wajib rating sebelum posting order baru.</p>
          </div>
        </div>
      </div>
    @else
      <a href="{{ route('order.create') }}"
         class="group block bg-white rounded-3xl shadow-sm border border-slate-100 hover:border-navy-200 hover:shadow-md p-5 mb-4 transition">
        <div class="flex items-center gap-4">
          <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-gold-50 to-gold-100 flex items-center justify-center group-hover:scale-105 transition flex-shrink-0">
            <span class="text-3xl">✨</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs text-gold-600 font-bold uppercase tracking-wider">Buat Order Baru</p>
            <p class="text-lg font-extrabold text-navy-800 leading-tight mt-0.5">Mau pesan apa hari ini?</p>
          </div>
          <svg class="w-6 h-6 text-navy-400 group-hover:text-gold-500 group-hover:translate-x-1 transition flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
          </svg>
        </div>
      </a>
    @endif

    {{-- =================================================================
      ORDER AKTIF
    ================================================================= --}}
    @if ($activeOrders->isNotEmpty())
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-bold text-navy-800 uppercase tracking-wider">Order Aktif</h2>
        <a href="{{ route('order.saya') }}" class="text-xs font-semibold text-navy-600 hover:text-gold-600 transition">
          Lihat semua →
        </a>
      </div>
      <div class="space-y-2 mb-4">
        @foreach ($activeOrders as $order)
          <x-pelanggan.order-card :order="$order"/>
        @endforeach
      </div>
    @endif

    {{-- =================================================================
      KATEGORI GRID
    ================================================================= --}}
    <div class="mb-3">
      <h2 class="text-sm font-bold text-navy-800 uppercase tracking-wider">Kategori Populer</h2>
      <p class="text-xs text-slate-500 mt-0.5">Pilih kategori atau tulis kebutuhan sendiri.</p>
    </div>
    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 mb-4">
      @foreach ($kategoris as $kat)
        <a href="{{ route('order.create', ['kategori_id' => $kat->id]) }}"
           class="group bg-white rounded-2xl shadow-sm border border-slate-100 p-3 sm:p-4 text-center hover:border-navy-200 hover:shadow-md transition">
          <div class="w-10 h-10 sm:w-12 sm:h-12 mx-auto mb-2 rounded-2xl bg-navy-50 flex items-center justify-center group-hover:bg-navy-100 group-hover:scale-110 transition">
            <x-cat-icon :icon="$kat->icon" class="w-5 h-5 sm:w-6 sm:h-6 text-navy-700"/>
          </div>
          <p class="text-xs font-bold text-navy-800 leading-tight line-clamp-2">{{ $kat->nama }}</p>
        </a>
      @endforeach
    </div>

    {{-- =================================================================
      JADI ZASHA CTA
    ================================================================= --}}
    <div class="relative bg-gradient-to-r from-navy-700 to-navy-800 rounded-3xl shadow-sm overflow-hidden p-5 sm:p-6 text-center">
      <div class="blob bg-gold-400 -top-12 -right-12 w-32 h-32" aria-hidden="true"></div>
      <div class="relative z-10">
        <p class="text-gold-400 text-xs font-bold uppercase tracking-wider mb-1">Cari Penghasilan?</p>
        <h3 class="text-xl sm:text-2xl font-extrabold text-white mb-2">Jadi Zasha aja</h3>
        <p class="text-white/80 text-sm mb-4">
          Bantu tetangga, dapat penghasilan. Daftar mudah, mulai sekarang.
        </p>
        <a href="{{ route('jadi-zasha') }}"
           class="inline-block bg-gold-500 hover:bg-gold-600 text-white font-bold px-6 py-3 rounded-xl transition shadow-lg shadow-gold-500/30">
          Daftar Sebagai Zasha →
        </a>
      </div>
    </div>

  </div>
</section>

@endsection
