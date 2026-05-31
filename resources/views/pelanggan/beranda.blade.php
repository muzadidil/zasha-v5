@extends('layouts.pelanggan')

@section('title', 'Beranda — Zasha.online')
@section('description', 'Beranda pelanggan Zasha.online — download aplikasi & pesan kebutuhanmu.')

@section('content')

<section class="min-h-screen pt-24 pb-12 bg-slate-50">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- =================================================================
      HERO — sapaan + alamat default (read-only) + link Ubah ke Akun
    ================================================================= --}}
    <div class="relative bg-gradient-to-br from-navy-700 via-navy-800 to-navy-900 rounded-3xl shadow-sm overflow-hidden p-5 sm:p-6 mb-4">
      <div class="absolute inset-0 opacity-[0.07]" aria-hidden="true"
           style="background-image: radial-gradient(circle, #fff 1px, transparent 1px); background-size: 18px 18px;"></div>
      <div class="blob bg-gold-400 -top-16 -right-16 w-48 h-48" aria-hidden="true"></div>

      <div class="relative z-10">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-gold-400 to-gold-600 flex items-center justify-center text-white font-extrabold shadow-lg shadow-gold-500/30 overflow-hidden">
            @if ($pelanggan->avatar_url)
              <img src="{{ $pelanggan->avatar_url }}" alt="{{ $pelanggan->nama }}" class="w-full h-full object-cover" loading="lazy">
            @else
              {{ strtoupper(substr($pelanggan->nama, 0, 1)) }}
            @endif
          </div>
          <div>
            <p class="text-white/70 text-xs">Halo,</p>
            <h1 class="text-xl sm:text-2xl font-extrabold text-white leading-tight">
              {{ $pelanggan->nama }} <span class="inline-block">👋</span>
            </h1>
          </div>
        </div>

        {{-- Alamat default — TAMPIL read-only + link kecil "Ubah" ke Akun --}}
        <div class="mt-4 flex items-start justify-between gap-3">
          @if ($alamatDefault)
            <div class="inline-flex items-start gap-2 px-3 py-2 rounded-2xl bg-white/10 backdrop-blur border border-white/15 min-w-0">
              <x-zicon name="map-pin" class="w-4 h-4 text-gold-400 flex-shrink-0 mt-0.5" stroke="2"/>
              <span class="text-white/90 text-xs font-medium min-w-0">
                <span class="font-bold text-gold-400">{{ $alamatDefault->label }}</span>
                <span class="block text-white/70 mt-0.5">{{ \Illuminate\Support\Str::limit($alamatDefault->alamat, 60) }}</span>
              </span>
            </div>
          @else
            <div class="inline-flex items-center gap-2 px-3 py-2 rounded-2xl bg-white/10 backdrop-blur border border-white/15">
              <span class="text-gold-400">📍</span>
              <span class="text-white/85 text-xs font-medium">Belum ada alamat default</span>
            </div>
          @endif

          <a href="{{ route('akun') }}"
             class="flex-shrink-0 inline-flex items-center gap-1 text-xs font-bold text-gold-300 hover:text-gold-200 transition px-2.5 py-1.5 rounded-full bg-white/10 hover:bg-white/15">
            <x-zicon name="pencil" class="w-3.5 h-3.5" stroke="2"/>
            Ubah
          </a>
        </div>
      </div>
    </div>

    {{-- =================================================================
      TOMBOL AKSI UTAMA — Pesan Sekarang
    ================================================================= --}}
    <a href="{{ route('order.create') }}"
       class="group block bg-white rounded-3xl shadow-sm border border-slate-100 hover:border-navy-200 hover:shadow-md p-5 mb-5 transition">
      <div class="flex items-center gap-4">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-gold-50 to-gold-100 flex items-center justify-center group-hover:scale-105 transition flex-shrink-0">
          <x-zicon name="sparkles" class="w-7 h-7 text-gold-600"/>
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-xs text-gold-600 font-bold uppercase tracking-wider">Mulai Order</p>
          <p class="text-lg font-extrabold text-navy-800 leading-tight mt-0.5">Pesan Sekarang</p>
        </div>
        <x-zicon name="chevron-right" class="w-6 h-6 text-navy-400 group-hover:text-gold-500 group-hover:translate-x-1 transition flex-shrink-0" stroke="2.5"/>
      </div>
    </a>

    {{-- =================================================================
      DOWNLOAD APLIKASI (komponen bersama, app_type=pelanggan)
    ================================================================= --}}
    <x-download-aplikasi type="pelanggan" accent="navy" />

  </div>
</section>

@endsection
