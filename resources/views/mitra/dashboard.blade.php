@extends('layouts.mitra')

@section('title', 'Dashboard Mitra — Zasha.online')
@section('description', 'Dashboard mitra Zasha — board order, saldo komisi, rating.')

@section('content')

{{-- Filament-style page shell: gray-50 bg, max width, breadcrumb-less header bar. --}}
<section class="min-h-screen pb-12">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    {{-- Flash messages --}}
    @if (session('success'))
      <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl mb-6 text-sm flex items-start gap-3">
        <x-zicon name="check-circle" class="w-5 h-5 flex-shrink-0 mt-0.5"/>
        <div>{{ session('success') }}</div>
      </div>
    @endif

    {{-- Page header --}}
    <div class="flex items-start justify-between gap-4 flex-wrap mb-6">
      <div>
        <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Dashboard Mitra</p>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Halo, {{ $zasha->nama }} 👋</h1>
        <div class="mt-2">
          @if ($zasha->isPending())
            <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 px-2.5 py-1 rounded-lg text-xs font-semibold border border-amber-200">
              <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
              Menunggu verifikasi admin
            </span>
          @elseif ($zasha->isActive())
            <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 px-2.5 py-1 rounded-lg text-xs font-semibold border border-emerald-200">
              <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
              Aktif · Kelola produk &amp; saldo di sini. Order lewat aplikasi.
            </span>
          @endif
        </div>
      </div>
    </div>


    {{-- Pending state: belum diverifikasi admin --}}
    @if ($zasha->isPending())
      <div class="bg-white border border-amber-200 rounded-xl p-6 sm:p-10 text-center mb-6 shadow-sm">
        <div class="w-16 h-16 bg-amber-50 rounded-xl flex items-center justify-center mx-auto mb-5">
          <x-zicon name="clock" class="w-8 h-8 text-amber-600"/>
        </div>
        <h2 class="text-lg sm:text-xl font-bold text-slate-900 mb-2">Dokumen Sedang Direview Admin</h2>
        <p class="text-sm text-slate-600 mb-5 max-w-md mx-auto leading-relaxed">
          Pendaftaran kamu sudah kami terima. Admin Zasha akan verifikasi KTP & selfie kamu
          <strong>maksimal 1x24 jam</strong>. Notifikasi akan dikirim via WhatsApp saat verifikasi selesai.
        </p>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 max-w-md mx-auto text-left space-y-3 mb-5">
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-slate-800">Data dasar tersimpan</p>
              <p class="text-xs text-slate-500">Nama, HP, NIK</p>
            </div>
          </div>
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-slate-800">Nomor WhatsApp terverifikasi</p>
              <p class="text-xs text-slate-500">{{ $zasha->hp_verified_at?->translatedFormat('d M Y, H:i') }}</p>
            </div>
          </div>
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-slate-800">Dokumen KTP + Selfie tersimpan</p>
              <p class="text-xs text-slate-500">Menunggu review admin</p>
            </div>
          </div>
          <div class="flex items-start gap-3 opacity-50">
            <x-zicon name="clock" class="w-5 h-5 text-slate-400 flex-shrink-0 mt-0.5"/>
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

    {{-- Active state: stat widgets ala Filament (ring tipis, flat shadow, icon badge) --}}
    @if ($zasha->isActive())
      <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Saldo Komisi</p>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center">
              <x-zicon name="wallet" class="w-4 h-4 text-emerald-700"/>
            </div>
          </div>
          <p class="text-2xl font-bold text-emerald-700">Rp {{ number_format($zasha->balanceFloat ?? 0, 0, ',', '.') }}</p>
          <p class="text-xs text-slate-500 mt-1">Untuk bayar komisi 5%</p>
        </div>
        <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Total Order</p>
            <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center">
              <x-zicon name="clipboard-check" class="w-4 h-4 text-slate-700"/>
            </div>
          </div>
          <p class="text-2xl font-bold text-slate-900">{{ $zasha->total_order }}</p>
          <p class="text-xs text-slate-500 mt-1">Order selesai</p>
        </div>
        <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Rating</p>
            <div class="w-8 h-8 rounded-lg bg-amber-50 flex items-center justify-center">
              <x-zicon name="star" class="w-4 h-4 text-amber-500"/>
            </div>
          </div>
          <p class="text-2xl font-bold text-slate-900">{{ number_format((float) $zasha->rating_avg, 1) }}</p>
          <p class="text-xs text-slate-500 mt-1">Dari pelanggan</p>
        </div>
      </div>

      {{-- Action grid --}}
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        {{-- Produk Saya — hanya muncul kalau toko ada & boleh_kelola_produk = true --}}
        @if ($zasha->jastipToko?->boleh_kelola_produk)
        <a href="{{ route('mitra.produk.index') }}"
           class="group bg-white rounded-xl p-6 ring-1 ring-slate-200 hover:ring-emerald-300 shadow-sm transition">
          <div class="w-11 h-11 bg-emerald-50 rounded-lg flex items-center justify-center mb-3">
            <x-zicon name="shopping-bag" class="w-5 h-5 text-emerald-700"/>
          </div>
          <h3 class="text-base font-bold text-slate-900 mb-1">Produk Saya</h3>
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
