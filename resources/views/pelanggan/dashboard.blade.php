@extends('layouts.pelanggan')

@section('title', 'Dashboard — Zasha.online')
@section('description', 'Posting kebutuhanmu, atur sendiri harganya. Zasha lokal yang siap bantu.')

@section('pelanggan-content')

<section class="min-h-screen pt-24 bg-gradient-to-br from-navy-50/60 via-white to-gold-50/40">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

    {{-- Greeting --}}
    <div class="mb-6">
      <p class="text-xs font-bold text-gold-600 uppercase tracking-wider mb-1">Halo,</p>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">{{ $pelanggan->nama }} 👋</h1>
      <p class="text-sm text-slate-600 mt-1">Butuh apa hari ini? Zasha siap bantu.</p>
    </div>

    {{-- Flash messages --}}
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

    {{-- Banner: rating menggantung --}}
    @if ($orderSelesaiBelumDirating)
      <div class="bg-gradient-to-r from-red-500 to-amber-500 rounded-2xl p-4 mb-5 text-white shadow-lg shadow-red-500/30">
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-xl flex-shrink-0">⚠️</div>
          <div class="flex-1">
            <p class="font-bold leading-tight">Belum rating order selesai</p>
            <p class="text-sm text-red-50 mt-0.5">
              Order kepada {{ $orderSelesaiBelumDirating->zasha?->nama ?? 'zasha' }} belum kamu kasih bintang. Wajib rating sebelum posting baru.
            </p>
          </div>
          <a href="{{ route('order.show', ['uuid' => $orderSelesaiBelumDirating->uuid]) }}"
             class="inline-flex items-center bg-white text-red-700 font-bold px-3 py-1.5 rounded-full text-xs shadow whitespace-nowrap">
            Rating
          </a>
        </div>
      </div>
    @endif

    {{-- Order aktif --}}
    @if ($activeOrders->isNotEmpty())
      <div class="mb-6">
        <h2 class="text-sm font-bold text-navy-800 uppercase tracking-wider mb-3">Order Aktif</h2>
        <div class="space-y-2">
          @foreach ($activeOrders as $order)
            @php
              $isPending = $order->isPending();
            @endphp
            <a href="{{ route('order.show', ['uuid' => $order->uuid]) }}"
               class="block bg-white rounded-2xl shadow-sm border border-slate-100 hover:border-navy-200 hover:shadow-md transition p-4">
              <div class="flex items-start gap-3">
                <div class="w-12 h-12 rounded-xl bg-navy-50 flex items-center justify-center flex-shrink-0">
                  <x-cat-icon :icon="$order->kategoriRef->icon ?? null" class="w-6 h-6 text-navy-700"/>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center gap-2 mb-1 flex-wrap">
                    <span class="text-xs text-slate-500">{{ $order->kategori }}</span>
                    @if ($isPending)
                      <span class="inline-flex items-center gap-1 bg-gold-50 text-gold-800 px-2 py-0.5 rounded-full text-[10px] font-semibold border border-gold-200">
                        <span class="w-1.5 h-1.5 bg-gold-500 rounded-full animate-pulse"></span>
                        Mencari Zasha
                      </span>
                    @else
                      <span class="inline-flex items-center gap-1 bg-sky-50 text-sky-800 px-2 py-0.5 rounded-full text-[10px] font-semibold border border-sky-200">
                        🤝 Diambil {{ $order->zasha?->nama ?? '' }}
                      </span>
                    @endif
                  </div>
                  <p class="text-sm font-semibold text-navy-800 line-clamp-1">{{ $order->deskripsi }}</p>
                  <div class="flex items-center gap-3 mt-1 text-xs text-slate-500">
                    <span>Rp {{ number_format($order->budget, 0, ',', '.') }}</span>
                    <span>·</span>
                    <span>{{ $order->created_at->diffForHumans() }}</span>
                  </div>
                </div>
                <svg class="w-5 h-5 text-slate-300 flex-shrink-0 mt-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
              </div>
            </a>
          @endforeach
        </div>
      </div>
    @endif

    {{-- CTA Posting --}}
    <div class="bg-white rounded-3xl shadow-md border border-slate-100 p-5 mb-6">
      @if (! $canPostNewOrder)
        <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3 rounded-r-lg text-xs">
          ⚠️ Selesaikan rating order sebelumnya dulu sebelum posting order baru.
        </div>
      @else
        <h2 class="text-lg font-bold text-navy-800 mb-1">Posting Order Baru</h2>
        <p class="text-sm text-slate-600 mb-4">Pilih kategori atau langsung tulis kebutuhanmu.</p>

        {{-- Kategori grid --}}
        <div class="grid grid-cols-4 gap-3 mb-4">
          @foreach ($kategoris as $k)
            <a href="{{ route('order.create', ['kategori_id' => $k->id]) }}"
               class="flex flex-col items-center justify-center gap-1 p-3 rounded-2xl border border-slate-100 hover:border-navy-200 hover:bg-navy-50 transition text-center">
              <x-cat-icon :icon="$k->icon ?? null" class="w-7 h-7 text-navy-700"/>
              <span class="text-[11px] font-semibold text-navy-800 leading-tight line-clamp-2">{{ $k->nama }}</span>
            </a>
          @endforeach
        </div>

        <a href="{{ route('order.create') }}"
           class="block w-full bg-navy-700 text-white font-bold py-3 rounded-xl hover:bg-navy-800 transition shadow-md text-center">
          + Posting Order Custom
        </a>
      @endif
    </div>

    {{-- Quick links --}}
    <div class="grid grid-cols-2 gap-3 mb-6">
      <a href="{{ route('order.saya') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 hover:border-navy-200 transition">
        <div class="text-2xl mb-1">📋</div>
        <p class="font-bold text-navy-800 text-sm">Riwayat Order</p>
        <p class="text-xs text-slate-500 mt-0.5">Semua order kamu</p>
      </a>
      <a href="{{ route('jadi-zasha') }}" class="bg-gradient-to-br from-emerald-50 to-emerald-100 rounded-2xl shadow-sm border border-emerald-200 p-4 hover:shadow-md transition">
        <div class="text-2xl mb-1">💼</div>
        <p class="font-bold text-emerald-900 text-sm">Jadi Zasha</p>
        <p class="text-xs text-emerald-700 mt-0.5">Daftar jadi penyedia jasa</p>
      </a>
    </div>

  </div>
</section>

@endsection
