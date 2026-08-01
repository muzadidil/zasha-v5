@extends('layouts.mitra')

@section('title', 'Board Order — Mitra Zasha.online')
@section('description', 'Daftar order tersedia untuk Mitra Zasha.')

@section('content')

{{-- INTENTIONALLY wider than standard (max-w-2xl di /akun): board mitra
     ada untuk scan banyak order sekaligus, butuh space horizontal. --}}
<section class="min-h-screen pb-12">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500 mb-4">
      <a href="{{ route('mitra.beranda') }}" class="hover:text-navy-700 transition">Dashboard</a>
      <span>/</span>
      <span class="text-navy-700 font-semibold">Board Order</span>
    </nav>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 mb-6 flex-wrap">
      <div>
        <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Mitra Zasha</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">Board Order Tersedia</h1>
        <p class="text-sm text-slate-600 mt-1">
          {{ $orders->total() }} order siap diambil
        </p>
      </div>

      {{-- Saldo card (info, tanpa gating board) --}}
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 min-w-[180px]">
        <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Saldo Kamu</p>
        <p class="text-xl font-extrabold text-emerald-700 mt-1">
          Rp {{ number_format($saldo, 0, ',', '.') }}
        </p>
        <p class="text-xs text-slate-500 mt-0.5">Dipakai saat ambil order (komisi 5%).</p>
      </div>
    </div>

    {{-- Flash --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">✓</span>
        <div>{{ session('success') }}</div>
      </div>
    @endif
    @if (session('error'))
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">⚠</span>
        <div>{{ session('error') }}</div>
      </div>
    @endif

    {{-- Filter kategori --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-3 mb-6 overflow-x-auto">
      <div class="flex gap-1 min-w-max">
        <a href="{{ route('mitra.board') }}"
           class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition
                  {{ !$kategoriId ? 'bg-emerald-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50' }}">
          Semua Kategori
        </a>
        @foreach ($kategoris as $k)
          <a href="{{ route('mitra.board', ['kategori' => $k->id]) }}"
             class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition inline-flex items-center gap-1.5
                    {{ $kategoriId === $k->id ? 'bg-emerald-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-cat-icon :icon="$k->icon ?? null" :image="$k->icon_image_url ?? null" class="w-4 h-4"/>
            {{ $k->nama }}
          </a>
        @endforeach
      </div>
    </div>

    {{-- Order list --}}
    @php
      $orderList = $orders;
    @endphp

    @if ((is_iterable($orderList) && (method_exists($orderList, 'isEmpty') ? $orderList->isEmpty() : count($orderList) === 0)))
      <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-10 text-center">
        <div class="w-20 h-20 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <svg class="w-10 h-10 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
        </div>
        <h2 class="text-lg font-bold text-navy-800 mb-2">
          @if ($kategoriId)
            Belum ada order di kategori ini
          @else
            Belum ada order tersedia
          @endif
        </h2>
        <p class="text-sm text-slate-600 max-w-md mx-auto">
          Pantau halaman ini berkala. Order baru bisa masuk kapan saja.
        </p>
        @if ($kategoriId)
          <a href="{{ route('mitra.board') }}" class="inline-block mt-4 text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition">
            ← Lihat semua kategori
          </a>
        @endif
      </div>
    @else
      <div class="space-y-3">
        @foreach ($orderList as $order)
          @php
            // Lokasi area saja (tidak tampil alamat detail)
            $areaSnippet = $order->alamat ? \Illuminate\Support\Str::limit($order->alamat, 50, '...') : 'Belum di-set';
          @endphp

          <a href="{{ route('mitra.board.show', ['uuid' => $order->uuid]) }}"
             class="block bg-white rounded-2xl shadow-sm border border-slate-100 hover:border-emerald-300 hover:shadow-md transition p-5">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">

              {{-- Icon kategori --}}
              <div class="flex-shrink-0">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center flex-shrink-0">
                  <x-cat-icon :icon="$order->kategoriRef->icon ?? null" :image="$order->kategoriRef->icon_image_url ?? null" class="w-6 h-6 text-emerald-700"/>
                </div>
              </div>

              {{-- Konten --}}
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-3 mb-2 flex-wrap">
                  <div class="min-w-0">
                    <p class="text-xs text-emerald-700 font-bold uppercase tracking-wide">{{ $order->kategori }}</p>
                    <h3 class="font-bold text-navy-800 text-sm sm:text-base line-clamp-2 mt-0.5">{{ $order->deskripsi }}</h3>
                  </div>
                  <div class="text-right flex-shrink-0">
                    <p class="text-xs text-slate-500">Budget</p>
                    <p class="text-base font-extrabold text-emerald-700">Rp {{ number_format($order->budget, 0, ',', '.') }}</p>
                  </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3 text-xs">
                  <div>
                    <p class="text-slate-500">Komisi 5%</p>
                    <p class="font-semibold text-navy-800">Rp {{ number_format($order->komisi, 0, ',', '.') }}</p>
                  </div>
                  <div>
                    <p class="text-slate-500">Bayar</p>
                    <p class="font-semibold text-navy-800 uppercase text-[10px]">{{ str_replace('_', ' ', $order->metode_bayar) }}</p>
                  </div>
                  <div>
                    <p class="text-slate-500">Posted</p>
                    <p class="font-semibold text-navy-800">{{ $order->created_at->diffForHumans() }}</p>
                  </div>
                  <div>
                    <p class="text-slate-500">Timeout</p>
                    <p class="font-semibold {{ $order->timeout_at->diffInMinutes(now()) < 15 ? 'text-red-600' : 'text-navy-800' }}">
                      {{ $order->timeout_at->diffForHumans() }}
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap text-xs">
                  <span class="inline-flex items-center gap-1 text-slate-600">
                    📍 {{ $areaSnippet }}
                  </span>
                </div>
              </div>
            </div>
          </a>
        @endforeach
      </div>

      {{-- Pagination --}}
      @if ($orders->hasPages())
        <div class="mt-6">
          {{ $orders->links() }}
        </div>
      @endif
    @endif

    {{-- Footer info --}}
    <div class="mt-8 text-center text-xs text-slate-500 leading-relaxed">
      <p>💡 Komisi dipotong dari saldo saat kamu klik "Ambil" — anti ngawur. Order yang sudah diambil tidak bisa di-cancel.</p>
    </div>
  </div>
</section>

@endsection
