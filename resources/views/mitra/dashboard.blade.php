@extends('layouts.mitra')

@section('title', 'Dashboard Mitra â€” Zasha.online')
@section('description', 'Dashboard mitra Zasha â€” board order, saldo komisi, rating.')

@section('content')

{{-- Container width: standardized to /akun (max-w-2xl mx-auto px-4 sm:px-6, pt-24 pb-12). --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- Flash messages --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">âœ“</span>
        <div>{{ session('success') }}</div>
      </div>
    @endif

    {{-- Header --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 sm:p-8 mb-6">
      <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
          <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Dashboard Mitra</p>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">Halo, {{ $zasha->nama }} ðŸ‘‹</h1>
          <p class="text-sm text-slate-600 mt-1">
            @if ($zasha->isPending())
              <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 px-2.5 py-1 rounded-full text-xs font-semibold border border-amber-200">
                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                Menunggu verifikasi admin
              </span>
            @elseif ($zasha->isActive())
              <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 px-2.5 py-1 rounded-full text-xs font-semibold border border-emerald-200">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
                Aktif Â· Bisa ambil order
              </span>
            @endif
          </p>
        </div>
        <div class="flex items-center gap-1">
          <a href="{{ route('mitra.profile') }}" class="text-sm font-semibold text-slate-600 hover:text-emerald-700 transition px-3 py-2 rounded-lg hover:bg-emerald-50 inline-flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            Profil
          </a>
          <form action="{{ route('mitra.logout') }}" method="POST">
            @csrf
            <button type="submit" class="text-sm font-semibold text-slate-600 hover:text-red-600 transition px-3 py-2 rounded-lg hover:bg-red-50">
              Keluar
            </button>
          </form>
        </div>
      </div>
    </div>

    {{-- Pending rating banner (kedip merah) --}}
    @if ($pendingRatings->isNotEmpty())
      <div class="bg-gradient-to-r from-red-500 to-amber-500 rounded-2xl p-5 mb-6 text-white shadow-lg shadow-red-500/30 animate-pulse">
        <div class="flex items-start gap-3 flex-wrap">
          <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl flex-shrink-0">âš ï¸</div>
          <div class="flex-1 min-w-[200px]">
            <p class="font-bold text-lg leading-tight">{{ $pendingRatings->count() }} order belum kamu rating</p>
            <p class="text-sm text-red-50 mt-1">
              Wajib rating sebelum bisa ambil order baru. Klik untuk lihat order yang perlu di-rating.
            </p>
          </div>
          <a href="{{ route('mitra.orders', ['status' => 'selesai']) }}"
             class="inline-flex items-center justify-center gap-2 bg-white text-red-700 font-bold px-5 py-2.5 rounded-full hover:bg-red-50 transition shadow-md text-sm whitespace-nowrap">
            Rating Sekarang
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
          </a>
        </div>
      </div>
    @endif

    {{-- Pending state: belum diverifikasi admin --}}
    @if ($zasha->isPending())
      <div class="bg-gradient-to-br from-amber-50 to-orange-50 border-2 border-amber-200 rounded-3xl p-6 sm:p-10 text-center mb-6">
        <div class="w-20 h-20 bg-white rounded-2xl flex items-center justify-center mx-auto mb-5 shadow-md">
          <svg class="w-10 h-10 text-amber-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <h2 class="text-xl sm:text-2xl font-extrabold text-navy-800 mb-2">Dokumen Sedang Direview Admin</h2>
        <p class="text-sm text-slate-700 mb-5 max-w-md mx-auto leading-relaxed">
          Pendaftaran kamu sudah kami terima. Admin Zasha akan verifikasi KTP & selfie kamu
          <strong>maksimal 1x24 jam</strong>. Notifikasi akan dikirim via WhatsApp saat verifikasi selesai.
        </p>
        <div class="bg-white rounded-2xl p-5 max-w-md mx-auto text-left space-y-3 mb-5">
          <div class="flex items-start gap-3">
            <span class="text-emerald-600 text-xl">âœ“</span>
            <div>
              <p class="text-sm font-semibold text-navy-800">Data dasar tersimpan</p>
              <p class="text-xs text-slate-500">Nama, HP, NIK</p>
            </div>
          </div>
          <div class="flex items-start gap-3">
            <span class="text-emerald-600 text-xl">âœ“</span>
            <div>
              <p class="text-sm font-semibold text-navy-800">Nomor WhatsApp terverifikasi</p>
              <p class="text-xs text-slate-500">{{ $zasha->hp_verified_at?->translatedFormat('d M Y, H:i') }}</p>
            </div>
          </div>
          <div class="flex items-start gap-3">
            <span class="text-emerald-600 text-xl">âœ“</span>
            <div>
              <p class="text-sm font-semibold text-navy-800">Dokumen KTP + Selfie tersimpan</p>
              <p class="text-xs text-slate-500">Menunggu review admin</p>
            </div>
          </div>
          <div class="flex items-start gap-3 opacity-50">
            <span class="text-slate-400 text-xl">â—‹</span>
            <div>
              <p class="text-sm font-semibold text-slate-600">Welcome bonus Rp 25.000</p>
              <p class="text-xs text-slate-500">Aktif setelah disetujui admin</p>
            </div>
          </div>
        </div>
        <a href="https://wa.me/6282232458226?text=Halo%20admin%2C%20saya%20mau%20tanya%20status%20verifikasi%20mitra%20saya" target="_blank"
           class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition">
          ðŸ’¬ Tanya status ke admin
        </a>
      </div>
    @endif

    {{-- Active state placeholder --}}
    @if ($zasha->isActive())
      <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Saldo Komisi</p>
          <p class="text-2xl font-extrabold text-emerald-700">Rp {{ number_format($zasha->balanceFloat ?? 0, 0, ',', '.') }}</p>
          <p class="text-xs text-slate-500 mt-1">Untuk bayar komisi 5%</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Total Order</p>
          <p class="text-2xl font-extrabold text-navy-800">{{ $zasha->total_order }}</p>
          <p class="text-xs text-slate-500 mt-1">Order selesai</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Rating</p>
          <p class="text-2xl font-extrabold text-gold-600">â­ {{ number_format((float) $zasha->rating_avg, 1) }}</p>
          <p class="text-xs text-slate-500 mt-1">Dari pelanggan</p>
        </div>
      </div>

      {{-- Action grid --}}
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        {{-- Board Order CTA --}}
        <a href="{{ route('mitra.board') }}"
           class="group bg-gradient-to-br from-emerald-600 to-emerald-700 text-white rounded-2xl p-6 shadow-lg shadow-emerald-600/20 hover:shadow-xl hover:shadow-emerald-600/30 transition relative overflow-hidden">
          <div class="absolute -top-4 -right-4 w-24 h-24 bg-white/10 rounded-full"></div>
          <div class="relative">
            <div class="w-12 h-12 bg-white/20 rounded-2xl flex items-center justify-center mb-3">
              <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <h3 class="text-lg font-extrabold mb-1">Lihat Board Order</h3>
            <p class="text-sm text-emerald-50 leading-relaxed mb-3">Order tersedia siap diambil. FCFS â€” siapa cepat dia dapat.</p>
            <span class="inline-flex items-center gap-1 text-sm font-semibold group-hover:gap-2 transition-all">
              Buka Board
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </span>
          </div>
        </a>

        {{-- Riwayat Order --}}
        <a href="{{ route('mitra.orders') }}"
           class="group bg-white border-2 border-slate-100 hover:border-navy-300 rounded-2xl p-6 transition relative overflow-hidden">
          <div class="w-12 h-12 bg-navy-50 rounded-2xl flex items-center justify-center mb-3">
            <svg class="w-6 h-6 text-navy-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m0 5l-3 3-1.5-1.5"/></svg>
          </div>
          <h3 class="text-lg font-extrabold text-navy-800 mb-1">Riwayat Order</h3>
          <p class="text-sm text-slate-600 leading-relaxed mb-3">Order yang sudah kamu ambil â€” aktif, selesai, dibatalkan.</p>
          <span class="inline-flex items-center gap-1 text-sm font-semibold text-navy-700 group-hover:gap-2 transition-all">
            Lihat Riwayat
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
          </span>
        </a>

        {{-- Topup Saldo --}}
        <a href="{{ route('mitra.topup') }}"
           class="group bg-white border-2 border-slate-100 hover:border-amber-300 rounded-2xl p-6 transition relative overflow-hidden">
          <div class="w-12 h-12 bg-amber-50 rounded-2xl flex items-center justify-center mb-3">
            <svg class="w-6 h-6 text-amber-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </div>
          <h3 class="text-lg font-extrabold text-navy-800 mb-1">Topup Saldo</h3>
          <p class="text-sm text-slate-600 leading-relaxed mb-3">Topup via QRIS Tokopay. Minimal Rp 10.000.</p>
          <span class="inline-flex items-center gap-1 text-sm font-semibold text-amber-700 group-hover:gap-2 transition-all">
            Topup Sekarang
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
          </span>
        </a>
      </div>

    @endif

  </div>
</section>

@endsection
