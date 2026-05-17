@extends('layouts.pelanggan')

@section('title', 'Notifikasi — Zasha.online')

@section('pelanggan-content')

<section class="min-h-screen pt-24 pb-12 bg-slate-50">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    <h1 class="text-2xl font-extrabold text-navy-800 mb-1">Notifikasi</h1>
    <p class="text-sm text-slate-600 mb-6">Hal yang butuh perhatian kamu.</p>

    {{-- Rating menggantung --}}
    @if ($pendingRatings->isNotEmpty())
      <div class="mb-4">
        <h2 class="text-sm font-bold text-amber-900 uppercase tracking-wider mb-2 flex items-center gap-2">
          <span class="inline-block w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
          Belum Rating ({{ $pendingRatings->count() }})
        </h2>
        <div class="space-y-2">
          @foreach ($pendingRatings as $order)
            <a href="{{ route('order.show', ['uuid' => $order->uuid]) }}"
               class="block bg-amber-50 border border-amber-200 rounded-2xl p-4 hover:bg-amber-100 transition">
              <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-200 flex items-center justify-center text-xl flex-shrink-0">⭐</div>
                <div class="flex-1 min-w-0">
                  <p class="text-sm font-bold text-amber-900">Rating untuk {{ $order->zasha?->nama ?? 'zasha' }}</p>
                  <p class="text-xs text-amber-800 line-clamp-1">{{ $order->deskripsi }}</p>
                  <p class="text-[11px] text-amber-700 mt-1">{{ $order->updated_at->diffForHumans() }}</p>
                </div>
                <svg class="w-4 h-4 text-amber-700 mt-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
              </div>
            </a>
          @endforeach
        </div>
      </div>
    @endif

    {{-- Order baru diambil --}}
    @if ($recentMatched->isNotEmpty())
      <div class="mb-4">
        <h2 class="text-sm font-bold text-sky-900 uppercase tracking-wider mb-2">🤝 Order Diambil</h2>
        <div class="space-y-2">
          @foreach ($recentMatched as $order)
            <a href="{{ route('order.show', ['uuid' => $order->uuid]) }}"
               class="block bg-sky-50 border border-sky-200 rounded-2xl p-4 hover:bg-sky-100 transition">
              <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-sky-200 flex items-center justify-center text-xl flex-shrink-0">🤝</div>
                <div class="flex-1 min-w-0">
                  <p class="text-sm font-bold text-sky-900">{{ $order->zasha?->nama ?? 'Zasha' }} mengambil order</p>
                  <p class="text-xs text-sky-800 line-clamp-1">{{ $order->deskripsi }}</p>
                  <p class="text-[11px] text-sky-700 mt-1">{{ $order->matched_at?->diffForHumans() ?? '' }}</p>
                </div>
                <svg class="w-4 h-4 text-sky-700 mt-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
              </div>
            </a>
          @endforeach
        </div>
      </div>
    @endif

    {{-- Empty state --}}
    @if ($pendingRatings->isEmpty() && $recentMatched->isEmpty())
      <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-10 text-center">
        <div class="w-16 h-16 mx-auto bg-slate-100 rounded-2xl flex items-center justify-center mb-4">
          <span class="text-3xl">🔔</span>
        </div>
        <p class="font-bold text-navy-800 mb-1">Belum ada notifikasi</p>
        <p class="text-sm text-slate-500">Kami akan kasih tahu kalau ada update order kamu.</p>
      </div>
    @endif

  </div>
</section>

@endsection
