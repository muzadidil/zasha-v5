@extends('layouts.pelanggan')

@section('title', 'Order Terkirim — Zasha.online')
@section('description', 'Order kamu sudah masuk ke board Zasha. Tunggu Zasha mengambil orderan.')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): single
     confirmation message, focused layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-emerald-50/60 via-white to-gold-50/40 flex items-center">
  <div class="max-w-xl mx-auto px-4 sm:px-6 w-full">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10 text-center">

      {{-- Icon --}}
      <div class="w-20 h-20 mx-auto bg-emerald-100 rounded-2xl flex items-center justify-center mb-5">
        <span class="text-5xl">🎉</span>
      </div>

      <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Order Terkirim!</h1>
      <p class="text-slate-600 mb-6">Order kamu sudah masuk ke board Zasha. Pantau di riwayat order.</p>

      {{-- Order Summary --}}
      <div class="bg-slate-50 rounded-2xl p-5 mb-6 text-left space-y-3">
        <div class="flex justify-between items-start">
          <span class="text-xs text-slate-500 font-semibold uppercase tracking-wide">UUID</span>
          <code class="text-xs text-navy-700 font-mono bg-white px-2 py-1 rounded">{{ Str::limit($order->uuid, 12) }}</code>
        </div>
        <div class="flex justify-between items-start">
          <span class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Kategori</span>
          <span class="text-sm font-semibold text-navy-800">{{ $order->kategori }}</span>
        </div>
        <div class="flex justify-between items-start">
          <span class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Budget</span>
          <span class="text-sm font-bold text-emerald-700">Rp {{ number_format($order->budget, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between items-start">
          <span class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Komisi Platform</span>
          <span class="text-sm font-medium text-slate-600">Rp {{ number_format($order->komisi, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between items-start">
          <span class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Batas Waktu</span>
          <span class="text-sm font-medium text-navy-800">{{ $order->timeout_at->translatedFormat('d M Y H:i') }}</span>
        </div>
        @if ($order->tier_required === '2')
          <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3 rounded-r-lg text-xs mt-2">
            <strong>⚠️ Tier 2 Required.</strong>
            Order kamu butuh verifikasi dokumen. Tim admin akan kontak kamu lewat WhatsApp untuk upload KTP+SIM+SKCK+foto rumah.
          </div>
        @endif
        @if ($order->moderation_status === 'review')
          <div class="bg-orange-50 border-l-4 border-orange-500 text-orange-900 p-3 rounded-r-lg text-xs mt-2">
            <strong>🔍 Sedang Direview.</strong>
            Order kamu masuk antrian review admin karena kategori sensitif. Akan diproses dalam 1-2 jam.
          </div>
        @endif
      </div>

      {{-- Actions --}}
      <div class="space-y-3">
        <a href="{{ route('order.saya') }}"
           class="block w-full bg-navy-700 text-white font-bold py-3 rounded-xl hover:bg-navy-800 transition shadow-md">
          Lihat Riwayat Order
        </a>
        <a href="{{ route('landing') }}" class="block w-full text-navy-700 font-semibold py-2 hover:text-gold-600 transition">
          Kembali ke Beranda
        </a>
      </div>

      <p class="mt-6 text-xs text-slate-400">
        Kamu akan dapat notifikasi WhatsApp saat Zasha ambil order kamu.
      </p>
    </div>

  </div>
</section>

@endsection
