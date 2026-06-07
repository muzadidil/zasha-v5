@extends('layouts.mitra')

@section('title', 'Dashboard Mitra — Zasha.online')
@section('description', 'Dashboard mitra Zasha — board order, saldo komisi, rating.')

@section('content')

{{-- Container width: standardized to /akun (max-w-2xl mx-auto px-4 sm:px-6, pt-24 pb-12). --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- Flash messages --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <x-zicon name="check-circle" class="w-5 h-5 flex-shrink-0 mt-0.5"/>
        <div>{{ session('success') }}</div>
      </div>
    @endif

    {{-- Header --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 sm:p-8 mb-6">
      <div class="flex items-start justify-between gap-4 flex-wrap">
        <div>
          <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Dashboard Mitra</p>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">Halo, {{ $zasha->nama }} 👋</h1>
          <p class="text-sm text-slate-600 mt-1">
            @if ($zasha->isPending())
              <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 px-2.5 py-1 rounded-full text-xs font-semibold border border-amber-200">
                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                Menunggu verifikasi admin
              </span>
            @elseif ($zasha->isActive())
              <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 px-2.5 py-1 rounded-full text-xs font-semibold border border-emerald-200">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
                Aktif · Bisa ambil order
              </span>
            @endif
          </p>
        </div>
        <div class="flex items-center gap-1">
          <a href="{{ route('mitra.profile') }}" class="text-sm font-semibold text-slate-600 hover:text-emerald-700 transition px-3 py-2 rounded-lg hover:bg-emerald-50 inline-flex items-center gap-1">
            <x-zicon name="user" class="w-4 h-4" stroke="2"/>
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
          <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center flex-shrink-0">
            <x-zicon name="exclamation-triangle" class="w-7 h-7 text-white"/>
          </div>
          <div class="flex-1 min-w-[200px]">
            <p class="font-bold text-lg leading-tight">{{ $pendingRatings->count() }} order belum kamu rating</p>
            <p class="text-sm text-red-50 mt-1">
              Wajib rating sebelum bisa ambil order baru. Klik untuk lihat order yang perlu di-rating.
            </p>
          </div>
          <a href="{{ route('mitra.orders', ['status' => 'selesai']) }}"
             class="inline-flex items-center justify-center gap-2 bg-white text-red-700 font-bold px-5 py-2.5 rounded-full hover:bg-red-50 transition shadow-md text-sm whitespace-nowrap">
            Rating Sekarang
            <x-zicon name="arrow-right" class="w-4 h-4" stroke="2"/>
          </a>
        </div>
      </div>
    @endif

    {{-- Pending state: belum diverifikasi admin --}}
    @if ($zasha->isPending())
      <div class="bg-gradient-to-br from-amber-50 to-orange-50 border-2 border-amber-200 rounded-3xl p-6 sm:p-10 text-center mb-6">
        <div class="w-20 h-20 bg-white rounded-2xl flex items-center justify-center mx-auto mb-5 shadow-md">
          <x-zicon name="clock" class="w-10 h-10 text-amber-600"/>
        </div>
        <h2 class="text-xl sm:text-2xl font-extrabold text-navy-800 mb-2">Dokumen Sedang Direview Admin</h2>
        <p class="text-sm text-slate-700 mb-5 max-w-md mx-auto leading-relaxed">
          Pendaftaran kamu sudah kami terima. Admin Zasha akan verifikasi KTP & selfie kamu
          <strong>maksimal 1x24 jam</strong>. Notifikasi akan dikirim via WhatsApp saat verifikasi selesai.
        </p>
        <div class="bg-white rounded-2xl p-5 max-w-md mx-auto text-left space-y-3 mb-5">
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-6 h-6 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-navy-800">Data dasar tersimpan</p>
              <p class="text-xs text-slate-500">Nama, HP, NIK</p>
            </div>
          </div>
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-6 h-6 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-navy-800">Nomor WhatsApp terverifikasi</p>
              <p class="text-xs text-slate-500">{{ $zasha->hp_verified_at?->translatedFormat('d M Y, H:i') }}</p>
            </div>
          </div>
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-6 h-6 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-navy-800">Dokumen KTP + Selfie tersimpan</p>
              <p class="text-xs text-slate-500">Menunggu review admin</p>
            </div>
          </div>
          <div class="flex items-start gap-3 opacity-50">
            <x-zicon name="clock" class="w-6 h-6 text-slate-400 flex-shrink-0 mt-0.5"/>
            <div>
              <p class="text-sm font-semibold text-slate-600">Welcome bonus Rp 25.000</p>
              <p class="text-xs text-slate-500">Aktif setelah disetujui admin</p>
            </div>
          </div>
        </div>
        <a href="https://wa.me/6282232458226?text=Halo%20admin%2C%20saya%20mau%20tanya%20status%20verifikasi%20mitra%20saya" target="_blank"
           class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition">
          <x-zicon name="chat-bubble" class="w-5 h-5"/>
          Tanya status ke admin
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
          <p class="text-2xl font-extrabold text-gold-600">⭐ {{ number_format((float) $zasha->rating_avg, 1) }}</p>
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
              <x-zicon name="clipboard-list" class="w-6 h-6 text-white"/>
            </div>
            <h3 class="text-lg font-extrabold mb-1">Lihat Board Order</h3>
            <p class="text-sm text-emerald-50 leading-relaxed mb-3">Order tersedia siap diambil. FCFS — siapa cepat dia dapat.</p>
            <span class="inline-flex items-center gap-1 text-sm font-semibold group-hover:gap-2 transition-all">
              Buka Board
              <x-zicon name="arrow-right" class="w-4 h-4" stroke="2"/>
            </span>
          </div>
        </a>

        {{-- Riwayat Order --}}
        <a href="{{ route('mitra.orders') }}"
           class="group bg-white border-2 border-slate-100 hover:border-navy-300 rounded-2xl p-6 transition relative overflow-hidden">
          <div class="w-12 h-12 bg-navy-50 rounded-2xl flex items-center justify-center mb-3">
            <x-zicon name="clipboard-check" class="w-6 h-6 text-navy-700"/>
          </div>
          <h3 class="text-lg font-extrabold text-navy-800 mb-1">Riwayat Order</h3>
          <p class="text-sm text-slate-600 leading-relaxed mb-3">Order yang sudah kamu ambil — aktif, selesai, dibatalkan.</p>
          <span class="inline-flex items-center gap-1 text-sm font-semibold text-navy-700 group-hover:gap-2 transition-all">
            Lihat Riwayat
            <x-zicon name="arrow-right" class="w-4 h-4" stroke="2"/>
          </span>
        </a>

        {{-- Topup Saldo --}}
        <a href="{{ route('mitra.topup') }}"
           class="group bg-white border-2 border-slate-100 hover:border-amber-300 rounded-2xl p-6 transition relative overflow-hidden">
          <div class="w-12 h-12 bg-amber-50 rounded-2xl flex items-center justify-center mb-3">
            <x-zicon name="currency-dollar" class="w-6 h-6 text-amber-700"/>
          </div>
          <h3 class="text-lg font-extrabold text-navy-800 mb-1">Topup Saldo</h3>
          <p class="text-sm text-slate-600 leading-relaxed mb-3">Topup via QRIS Tokopay. Minimal Rp 10.000.</p>
          <span class="inline-flex items-center gap-1 text-sm font-semibold text-amber-700 group-hover:gap-2 transition-all">
            Topup Sekarang
            <x-zicon name="arrow-right" class="w-4 h-4" stroke="2"/>
          </span>
        </a>

        {{-- Produk Saya — hanya muncul kalau toko ada & boleh_kelola_produk = true --}}
        @if ($zasha->jastipToko?->boleh_kelola_produk)
        <a href="{{ route('mitra.produk.index') }}"
           class="group bg-white border-2 border-slate-100 hover:border-emerald-300 rounded-2xl p-6 transition relative overflow-hidden">
          <div class="w-12 h-12 bg-emerald-50 rounded-2xl flex items-center justify-center mb-3">
            <x-zicon name="shopping-bag" class="w-6 h-6 text-emerald-700"/>
          </div>
          <h3 class="text-lg font-extrabold text-navy-800 mb-1">Produk Saya</h3>
          <p class="text-sm text-slate-600 leading-relaxed mb-3">Kelola produk toko jastip kamu — tambah, edit, hapus.</p>
          <span class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700 group-hover:gap-2 transition-all">
            Kelola Produk
            <x-zicon name="arrow-right" class="w-4 h-4" stroke="2"/>
          </span>
        </a>
        @endif
      </div>

    @endif

  </div>
</section>

@endsection
