@extends('layouts.mitra')

@section('title', 'Notifikasi — Zasha Mitra')
@section('description', 'Notifikasi dan update untuk mitra Zasha.')

@section('content')

<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 mb-6 flex-wrap">
      <div>
        <h1 class="text-2xl font-extrabold text-navy-800">Notifikasi</h1>
        <p class="text-sm text-slate-600 mt-0.5">Hal yang butuh perhatian kamu.</p>
      </div>

      @if ($notifikasis->where('read_at', null)->count() > 0)
        <form method="POST" action="{{ route('mitra.notifikasi.markAllRead') }}">
          @csrf
          <button type="submit"
                  class="text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition inline-flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            Tandai semua dibaca
          </button>
        </form>
      @endif
    </div>

    {{-- Flash success --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-6 text-sm">
        {{ session('success') }}
      </div>
    @endif

    {{-- Daftar notifikasi --}}
    @if ($notifikasis->isEmpty())
      <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-10 text-center">
        <div class="w-16 h-16 mx-auto bg-slate-100 rounded-2xl flex items-center justify-center mb-4">
          <span class="text-3xl">🔔</span>
        </div>
        <p class="font-bold text-navy-800 mb-1">Belum ada notifikasi</p>
        <p class="text-sm text-slate-500">Kami akan kasih tahu kalau ada update order, rating, atau topup kamu.</p>
      </div>
    @else
      <div class="space-y-2">
        @foreach ($notifikasis as $notif)
          @php
            $isUnread = $notif->isUnread();
            $typeIcon = match($notif->type) {
                'order'  => '🤝',
                'topup'  => '💰',
                'rating' => '⭐',
                'promo'  => '🏷️',
                'system' => 'ℹ️',
                default  => '🔔',
            };
          @endphp

          <form method="POST" action="{{ route('mitra.notifikasi.read', $notif->id) }}">
            @csrf
            <button type="submit"
                    class="w-full text-left bg-white border rounded-2xl p-4 hover:border-emerald-300 transition
                           {{ $isUnread ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-100' }}">
              <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center text-xl flex-shrink-0
                            {{ $isUnread ? 'bg-emerald-100' : 'bg-slate-100' }}">
                  {{ $typeIcon }}
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center gap-2 mb-0.5">
                    <p class="font-bold text-navy-800 text-sm truncate">{{ $notif->title }}</p>
                    @if ($isUnread)
                      <span class="w-2 h-2 bg-red-500 rounded-full flex-shrink-0"></span>
                    @endif
                  </div>
                  <p class="text-sm text-slate-600 line-clamp-2">{{ $notif->body }}</p>
                  <p class="text-xs text-slate-400 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                </div>
                <svg class="w-4 h-4 text-slate-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
              </div>
            </button>
          </form>
        @endforeach
      </div>

      <div class="mt-6 text-center text-xs text-slate-400">
        Menampilkan {{ $notifikasis->count() }} notifikasi terakhir
      </div>
    @endif

    <div class="mt-8 text-center">
      <a href="{{ route('mitra.dashboard') }}" class="text-sm text-slate-500 hover:text-emerald-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Dashboard
      </a>
    </div>

  </div>
</section>

@endsection
