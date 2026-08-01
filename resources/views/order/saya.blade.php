@extends('layouts.pelanggan')

@section('title', 'Riwayat Order — Zasha.online')
@section('description', 'Daftar semua order yang pernah kamu post di Zasha.online.')

@section('content')

{{-- Container width: standardized to /akun (max-w-2xl mx-auto px-4 sm:px-6, pt-24 pb-12). --}}
<section class="min-h-screen pt-24 pb-12 bg-slate-50">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 mb-6 flex-wrap">
      <div>
        <p class="text-xs font-bold text-gold-600 uppercase tracking-wider mb-1">Akun Saya</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">Riwayat Order</h1>
        <p class="text-sm text-slate-600 mt-1">{{ $totalOrders }} order total</p>
      </div>
      <a href="{{ route('order.create') }}"
         class="inline-flex items-center gap-2 bg-navy-700 text-white font-semibold px-5 py-2.5 rounded-full hover:bg-navy-800 transition shadow-md text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
        Posting Order Baru
      </a>
    </div>

    {{-- Pending rating banner --}}
    @if ($pendingRatingsCount > 0)
      <div class="bg-gradient-to-r from-red-500 to-amber-500 rounded-2xl p-4 mb-6 text-white shadow-lg shadow-red-500/30 animate-pulse">
        <div class="flex items-start gap-3 flex-wrap">
          <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-xl flex-shrink-0">⚠️</div>
          <div class="flex-1 min-w-[200px]">
            <p class="font-bold leading-tight">{{ $pendingRatingsCount }} order selesai belum kamu rating</p>
            <p class="text-sm text-red-50 mt-0.5">Wajib rating sebelum bisa posting order baru. Scroll ke bawah untuk lihat.</p>
          </div>
          <a href="{{ route('order.saya', ['status' => 'selesai']) }}"
             class="inline-flex items-center justify-center gap-2 bg-white text-red-700 font-bold px-4 py-2 rounded-full hover:bg-red-50 transition shadow-md text-sm whitespace-nowrap">
            Lihat
          </a>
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
    @if (session('error'))
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">⚠</span>
        <div>{{ session('error') }}</div>
      </div>
    @endif

    {{-- Status Tabs --}}
    @php
      $tabs = [
        null        => ['label' => 'Semua',     'color' => 'navy'],
        'pending'   => ['label' => 'Mencari',   'color' => 'gold'],
        'diambil'   => ['label' => 'Diambil',   'color' => 'sky'],
        'selesai'   => ['label' => 'Selesai',   'color' => 'emerald'],
        'expired'   => ['label' => 'Kadaluarsa','color' => 'slate'],
        'cancelled' => ['label' => 'Dibatalkan','color' => 'red'],
      ];
    @endphp
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-2 mb-6 overflow-x-auto">
      <div class="flex gap-1 min-w-max">
        @foreach ($tabs as $key => $tab)
          @php
            $count = $key === null ? $totalOrders : ($statusCounts[$key] ?? 0);
            $active = $currentStatus === $key;
          @endphp
          <a href="{{ $key === null ? route('order.saya') : route('order.saya', ['status' => $key]) }}"
             class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition
                    {{ $active ? 'bg-navy-700 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50' }}">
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
            Tidak ada order dengan status {{ $tabs[$currentStatus]['label'] ?? '' }}
          @else
            Kamu belum punya order
          @endif
        </h2>
        <p class="text-sm text-slate-600 mb-6 max-w-md mx-auto">
          Posting order pertamamu sekarang. Tulis kebutuhanmu, tentukan budget, biar Zasha lokal yang bantu.
        </p>
        <a href="{{ route('order.create') }}"
           class="inline-flex items-center gap-2 bg-navy-700 text-white font-semibold px-6 py-3 rounded-full hover:bg-navy-800 transition shadow-md">
          Posting Order Pertama
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
      </div>
    @else
      <div class="space-y-3">
        @foreach ($orders as $order)
          @php
            // Status badge styling
            $statusConfig = [
              'pending'   => ['bg' => 'bg-gold-50',    'text' => 'text-gold-800',    'border' => 'border-gold-200',    'label' => '🔍 Mencari Zasha', 'pulse' => true],
              'diambil'   => ['bg' => 'bg-sky-50',     'text' => 'text-sky-800',     'border' => 'border-sky-200',     'label' => '🤝 Diambil',       'pulse' => false],
              'selesai'   => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-800', 'border' => 'border-emerald-200', 'label' => '✓ Selesai',        'pulse' => false],
              'expired'   => ['bg' => 'bg-slate-100',  'text' => 'text-slate-700',   'border' => 'border-slate-200',   'label' => '⌛ Kadaluarsa',    'pulse' => false],
              'cancelled' => ['bg' => 'bg-red-50',     'text' => 'text-red-800',     'border' => 'border-red-200',     'label' => '✗ Dibatalkan',     'pulse' => false],
            ][$order->status] ?? ['bg' => 'bg-slate-50', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'label' => $order->status, 'pulse' => false];
          @endphp

          <div class="bg-white rounded-2xl shadow-sm border border-slate-100 hover:border-navy-200 hover:shadow-md transition p-5">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">

              {{-- Icon kategori --}}
              <div class="flex-shrink-0">
                <div class="w-12 h-12 rounded-xl bg-navy-50 flex items-center justify-center flex-shrink-0">
                  <x-cat-icon :icon="$order->kategoriRef->icon ?? null" :image="$order->kategoriRef->icon_image_url ?? null" class="w-6 h-6 text-navy-700"/>
                </div>
              </div>

              {{-- Konten --}}
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-3 mb-2 flex-wrap">
                  <div class="min-w-0">
                    <p class="text-xs text-slate-500 mb-0.5">{{ $order->kategori }}</p>
                    <h3 class="font-bold text-navy-800 text-sm sm:text-base line-clamp-2">{{ $order->deskripsi }}</h3>
                  </div>
                  <span class="inline-flex items-center gap-1.5 {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }} px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusConfig['border'] }} flex-shrink-0">
                    @if ($statusConfig['pulse'])
                      <span class="w-1.5 h-1.5 bg-gold-500 rounded-full animate-pulse"></span>
                    @endif
                    {{ $statusConfig['label'] }}
                  </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-3 text-xs">
                  <div>
                    <p class="text-slate-500">Budget</p>
                    <p class="font-bold text-navy-800 text-sm">Rp {{ number_format($order->budget, 0, ',', '.') }}</p>
                  </div>
                  <div>
                    <p class="text-slate-500">Posted</p>
                    <p class="font-semibold text-navy-800 text-sm">{{ $order->created_at->diffForHumans() }}</p>
                  </div>
                  @if ($order->isDiambil() || $order->isSelesai())
                    <div>
                      <p class="text-slate-500">Diambil oleh</p>
                      <p class="font-semibold text-navy-800 text-sm">
                        {{ $order->zasha?->nama ?? '—' }}
                        @if ($order->zasha)
                          <span class="text-gold-600">⭐{{ number_format($order->zasha->rating_avg, 1) }}</span>
                        @endif
                      </p>
                    </div>
                  @elseif ($order->isPending())
                    <div>
                      <p class="text-slate-500">Batas waktu</p>
                      <p class="font-semibold text-navy-800 text-sm">{{ $order->timeout_at->diffForHumans() }}</p>
                    </div>
                  @endif
                </div>

                {{-- Actions --}}
                <div class="flex gap-2 flex-wrap">
                  <a href="{{ route('order.success', ['uuid' => $order->uuid]) }}"
                     class="text-xs font-semibold text-navy-700 hover:text-gold-600 transition inline-flex items-center gap-1">
                    Lihat Detail
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                  </a>
                  @if ($order->isSelesai() || $order->isExpired() || $order->isCancelled())
                    <span class="text-slate-300">·</span>
                    <a href="{{ route('order.create') }}"
                       class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 transition">
                      Order Lagi
                    </a>
                  @endif
                  @if ($order->isPending() && $order->timeout_at->isPast())
                    <span class="text-slate-300">·</span>
                    <span class="text-xs font-semibold text-red-600">Sudah lewat batas waktu</span>
                  @endif
                </div>
              </div>
            </div>

            {{-- Rating section untuk order selesai --}}
            @if ($order->isSelesai() && $order->zasha)
              @php
                $myRating = $order->ratings->first(fn ($r) => $r->from_type === 'pelanggan');
              @endphp

              @if ($myRating)
                {{-- Sudah pernah rating --}}
                <div class="mt-4 pt-4 border-t border-slate-100">
                  <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Rating kamu untuk {{ $order->zasha->nama }}</span>
                    <span class="text-xs text-emerald-600 font-semibold">✓ Sudah dikirim</span>
                  </div>
                  <div class="flex items-center gap-1">
                    @for ($i = 1; $i <= 5; $i++)
                      <span class="text-base {{ $i <= $myRating->bintang ? 'text-gold-500' : 'text-slate-200' }}">★</span>
                    @endfor
                    <span class="text-xs text-slate-600 ml-2">{{ $myRating->bintang }}/5</span>
                  </div>
                  @if ($myRating->komentar)
                    <p class="text-xs text-slate-600 italic mt-1">"{{ $myRating->komentar }}"</p>
                  @endif
                </div>
              @else
                {{-- Form rating belum diisi — collapsible --}}
                <div class="mt-4 pt-4 border-t border-amber-200 bg-amber-50/50 -mx-5 -mb-5 px-5 pb-5 rounded-b-2xl">
                  <details class="group" x-data="{ bintang: 0, hover: 0 }">
                    <summary class="cursor-pointer list-none flex items-center justify-between gap-3">
                      <div>
                        <p class="text-sm font-bold text-amber-900 flex items-center gap-2">
                          <span class="inline-block w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
                          Belum rating zasha {{ $order->zasha->nama }}
                        </p>
                        <p class="text-xs text-amber-800 mt-0.5">Wajib rating sebelum bisa posting order baru</p>
                      </div>
                      <svg class="w-5 h-5 text-amber-700 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </summary>

                    <form action="{{ route('order.rate', ['uuid' => $order->uuid]) }}" method="POST" class="mt-4">
                      @csrf
                      <div class="flex items-center gap-1 mb-3">
                        @for ($i = 1; $i <= 5; $i++)
                          <button type="button" @click="bintang = {{ $i }}" @mouseover="hover = {{ $i }}" @mouseleave="hover = 0"
                                  class="text-3xl transition-transform hover:scale-110">
                            <span :class="(hover || bintang) >= {{ $i }} ? 'text-gold-500' : 'text-slate-200'">★</span>
                          </button>
                        @endfor
                        <span class="text-sm text-slate-500 ml-3" x-text="bintang ? bintang + '/5' : 'Pilih bintang'"></span>
                      </div>
                      <input type="hidden" name="bintang" :value="bintang">

                      <textarea name="komentar" rows="2" maxlength="500"
                                placeholder="Komentar (opsional)"
                                class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-amber-500 focus:ring-2 focus:ring-amber-100 outline-none transition text-xs resize-none"></textarea>

                      <button type="submit"
                              :disabled="bintang === 0"
                              :class="bintang === 0
                                ? 'mt-3 w-full bg-slate-300 text-white font-bold py-2.5 rounded-lg cursor-not-allowed text-sm'
                                : 'mt-3 w-full bg-amber-600 text-white font-bold py-2.5 rounded-lg hover:bg-amber-700 transition text-sm'">
                        <span x-text="bintang === 0 ? 'Pilih bintang dulu' : 'Kirim Rating'">Pilih bintang dulu</span>
                      </button>
                    </form>
                  </details>
                </div>
              @endif
            @endif
          </div>
        @endforeach
      </div>

      {{-- Pagination --}}
      @if ($orders->hasPages())
        <div class="mt-6">
          {{ $orders->links() }}
        </div>
      @endif
    @endif

    {{-- Back to dashboard / landing --}}
    <div class="mt-8 text-center">
      <a href="{{ route('landing') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Beranda
      </a>
    </div>
  </div>
</section>

@endsection
