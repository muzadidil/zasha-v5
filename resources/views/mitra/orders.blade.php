@extends('layouts.mitra')

@section('title', 'Riwayat Order — Mitra Zasha.online')
@section('description', 'Daftar order yang sudah kamu ambil di Zasha.')

@section('content')

{{-- Container width: standardized to /akun (max-w-2xl mx-auto px-4 sm:px-6, pt-24 pb-12). --}}
<section class="min-h-screen pb-12">
  <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500 mb-4">
      <a href="{{ route('mitra.beranda') }}" class="hover:text-navy-700 transition">Dashboard</a>
      <span>/</span>
      <span class="text-navy-700 font-semibold">Riwayat Order</span>
    </nav>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 mb-6 flex-wrap">
      <div>
        <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Mitra Zasha</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">Riwayat Order</h1>
        <p class="text-sm text-slate-600 mt-1">{{ $totalOrders }} order yang sudah kamu ambil</p>
      </div>
      <a href="{{ route('mitra.board') }}"
         class="inline-flex items-center gap-2 bg-emerald-600 text-white font-semibold px-5 py-2.5 rounded-full hover:bg-emerald-700 transition shadow-md text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
        Cari Order Baru
      </a>
    </div>

    {{-- Stats ringkas --}}
    @if ($totalOrders > 0)
      <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Total Diambil</p>
          <p class="text-2xl font-extrabold text-navy-800">{{ $totalOrders }}</p>
          <p class="text-xs text-slate-500 mt-1">Order lifetime</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Order Selesai</p>
          <p class="text-2xl font-extrabold text-emerald-700">{{ $statusCounts['selesai'] ?? 0 }}</p>
          <p class="text-xs text-slate-500 mt-1">Sudah komplit</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Total Komisi Dibayar</p>
          <p class="text-2xl font-extrabold text-amber-700">Rp {{ number_format($totalKomisi, 0, ',', '.') }}</p>
          <p class="text-xs text-slate-500 mt-1">5% dari budget order</p>
        </div>
      </div>
    @endif

    {{-- Flash --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">✓</span>
        <div>{{ session('success') }}</div>
      </div>
    @endif

    {{-- Status Tabs --}}
    @php
      // PHP array key `null` auto-cast jadi string '' — dulu dipakai langsung
      // sebagai key ('' !== null saat di-iterate foreach), bikin $key === null
      // selalu false dan tab "Semua" salah baca $statusCounts[''] (selalu 0).
      // Pakai sentinel string 'all' supaya perbandingan konsisten.
      $tabs = [
        'all'        => ['label' => 'Semua',     'color' => 'navy',    'status' => null],
        'diambil'    => ['label' => 'Aktif',     'color' => 'sky',     'status' => 'diambil'],
        'selesai'    => ['label' => 'Selesai',   'color' => 'emerald', 'status' => 'selesai'],
        'cancelled'  => ['label' => 'Dibatalkan','color' => 'red',     'status' => 'cancelled'],
      ];
    @endphp
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-2 mb-6 overflow-x-auto">
      <div class="flex gap-1 min-w-max">
        @foreach ($tabs as $key => $tab)
          @php
            $count = $tab['status'] === null ? $totalOrders : ($statusCounts[$tab['status']] ?? 0);
            $active = $currentStatus === $tab['status'];
          @endphp
          <a href="{{ $tab['status'] === null ? route('mitra.orders') : route('mitra.orders', ['status' => $tab['status']]) }}"
             class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition
                    {{ $active ? 'bg-emerald-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50' }}">
            {{ $tab['label'] }}
            <span class="text-xs px-2 py-0.5 rounded-full
                         {{ $active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
              {{ $count }}
            </span>
          </a>
        @endforeach
      </div>
    </div>

    {{-- Order List --}}
    @if ($orders->isEmpty())
      <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-10 text-center">
        <div class="w-20 h-20 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <svg class="w-10 h-10 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
          </svg>
        </div>
        <h2 class="text-lg font-bold text-navy-800 mb-2">
          @if ($currentStatus)
            Belum ada order dengan status {{ $tabs[$currentStatus]['label'] ?? '' }}
          @else
            Belum ada order yang kamu ambil
          @endif
        </h2>
        <p class="text-sm text-slate-600 mb-6 max-w-md mx-auto">
          Cek board order untuk lihat yang tersedia. Ambil order yang sesuai dengan skill kamu.
        </p>
        <a href="{{ route('mitra.board') }}"
           class="inline-flex items-center gap-2 bg-emerald-600 text-white font-semibold px-6 py-3 rounded-full hover:bg-emerald-700 transition shadow-md">
          Buka Board Order
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
      </div>
    @else
      <div class="space-y-3">
        @foreach ($orders as $order)
          @php
            $statusConfig = [
              'diambil'   => ['bg' => 'bg-sky-50',     'text' => 'text-sky-800',     'border' => 'border-sky-200',     'label' => '🤝 Aktif',         'pulse' => true],
              'selesai'   => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-800', 'border' => 'border-emerald-200', 'label' => '✓ Selesai',        'pulse' => false],
              'cancelled' => ['bg' => 'bg-red-50',     'text' => 'text-red-800',     'border' => 'border-red-200',     'label' => '✗ Dibatalkan',     'pulse' => false],
            ][$order->status] ?? ['bg' => 'bg-slate-50', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'label' => $order->status, 'pulse' => false];

            $waLink = null;
            if ($order->pelanggan?->hp && $order->isDiambil()) {
              $hp = preg_replace('/\D/', '', $order->pelanggan->hp);
              if (str_starts_with($hp, '0')) $hp = '62' . substr($hp, 1);
              $waLink = "https://wa.me/{$hp}";
            }
          @endphp

          <div class="bg-white rounded-2xl shadow-sm border border-slate-100 hover:border-emerald-200 hover:shadow-md transition p-5">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">

              {{-- Icon --}}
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
                  <span class="inline-flex items-center gap-1.5 {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }} px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusConfig['border'] }} flex-shrink-0">
                    @if ($statusConfig['pulse'])
                      <span class="w-1.5 h-1.5 bg-sky-500 rounded-full animate-pulse"></span>
                    @endif
                    {{ $statusConfig['label'] }}
                  </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3 text-xs">
                  <div>
                    <p class="text-slate-500">Budget</p>
                    <p class="font-bold text-emerald-700 text-sm">Rp {{ number_format($order->budget, 0, ',', '.') }}</p>
                  </div>
                  <div>
                    <p class="text-slate-500">Komisi 5%</p>
                    <p class="font-semibold text-amber-700">Rp {{ number_format($order->komisi, 0, ',', '.') }}</p>
                  </div>
                  <div>
                    <p class="text-slate-500">Pelanggan</p>
                    <p class="font-semibold text-navy-800 truncate">{{ $order->pelanggan?->nama ?? '—' }}</p>
                  </div>
                  <div>
                    <p class="text-slate-500">Diambil</p>
                    <p class="font-semibold text-navy-800">{{ $order->matched_at?->diffForHumans() ?? '—' }}</p>
                  </div>
                </div>

                {{-- Actions --}}
                <div class="flex gap-2 flex-wrap items-center">
                  <a href="{{ route('mitra.board.show', ['uuid' => $order->uuid]) }}"
                     class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 transition inline-flex items-center gap-1">
                    Lihat Detail
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                  </a>
                  @if ($waLink)
                    <span class="text-slate-300">·</span>
                    <a href="{{ $waLink }}" target="_blank" rel="noopener"
                       class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 transition inline-flex items-center gap-1">
                      💬 Chat Pelanggan
                    </a>
                  @endif
                  @if ($order->isSelesai())
                    <span class="text-slate-300">·</span>
                    <span class="text-xs text-slate-500">Selesai {{ $order->updated_at->diffForHumans() }}</span>
                  @endif
                </div>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      @if ($orders->hasPages())
        <div class="mt-6">
          {{ $orders->links() }}
        </div>
      @endif
    @endif

    <div class="mt-8 text-center">
      <a href="{{ route('mitra.beranda') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Dashboard
      </a>
    </div>
  </div>
</section>

@endsection
