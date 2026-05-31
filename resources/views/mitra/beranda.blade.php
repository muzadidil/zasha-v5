@extends('layouts.mitra')

@section('title', 'Beranda Mitra — Zasha.online')
@section('description', 'Beranda mitra Zasha.online — download aplikasi & buka board order.')

@section('content')

<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- =================================================================
      HEADER — sapaan + status + alamat operasional (read-only) + Ubah
    ================================================================= --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-5 sm:p-6 mb-5">
      <div class="flex items-center gap-3 mb-4">
        <div class="w-12 h-12 rounded-2xl bg-emerald-700 flex items-center justify-center text-white font-extrabold shadow-lg shadow-emerald-700/20 overflow-hidden flex-shrink-0">
          @if ($zasha->avatar_url)
            <img src="{{ $zasha->avatar_url }}" alt="{{ $zasha->nama }}" class="w-full h-full object-cover" loading="lazy">
          @else
            {{ $zasha->initial }}
          @endif
        </div>
        <div class="min-w-0">
          <p class="text-slate-500 text-xs">Halo,</p>
          <h1 class="text-xl sm:text-2xl font-extrabold text-navy-800 leading-tight truncate">
            {{ $zasha->nama }} <span class="inline-block">👋</span>
          </h1>
        </div>
      </div>

      {{-- Status mitra --}}
      <div class="mb-4">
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
      </div>

      {{-- Alamat operasional — TAMPIL read-only + link kecil "Ubah" ke Profil --}}
      <div class="flex items-start justify-between gap-3 pt-4 border-t border-slate-100">
        @if ($alamatDefault)
          <div class="inline-flex items-start gap-2 min-w-0">
            <x-zicon name="map-pin" class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <span class="text-slate-700 text-xs font-medium min-w-0">
              <span class="font-bold text-emerald-700">{{ $alamatDefault->label }}</span>
              <span class="block text-slate-500 mt-0.5">{{ \Illuminate\Support\Str::limit($alamatDefault->alamat, 60) }}</span>
            </span>
          </div>
        @else
          <div class="inline-flex items-center gap-2">
            <span class="text-emerald-600">📍</span>
            <span class="text-slate-500 text-xs font-medium">Belum ada lokasi operasional</span>
          </div>
        @endif

        <a href="{{ route('mitra.profile') }}"
           class="flex-shrink-0 inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:text-emerald-800 transition px-2.5 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100">
          <x-zicon name="pencil" class="w-3.5 h-3.5" stroke="2"/>
          Ubah
        </a>
      </div>
    </div>

    {{-- =================================================================
      TOMBOL AKSI UTAMA — Buka Board (hanya kalau mitra aktif)
    ================================================================= --}}
    @if ($zasha->isActive())
      <a href="{{ route('mitra.board') }}"
         class="group block bg-gradient-to-br from-emerald-600 to-emerald-700 text-white rounded-3xl p-5 mb-5 shadow-lg shadow-emerald-600/20 hover:shadow-xl hover:shadow-emerald-600/30 transition relative overflow-hidden">
        <div class="absolute -top-4 -right-4 w-24 h-24 bg-white/10 rounded-full" aria-hidden="true"></div>
        <div class="relative flex items-center gap-4">
          <div class="w-14 h-14 rounded-2xl bg-white/20 flex items-center justify-center group-hover:scale-105 transition flex-shrink-0">
            <x-zicon name="clipboard-list" class="w-7 h-7 text-white"/>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs text-emerald-50 font-bold uppercase tracking-wider">Cari Order</p>
            <p class="text-lg font-extrabold leading-tight mt-0.5">Buka Board Order</p>
          </div>
          <x-zicon name="arrow-right" class="w-6 h-6 text-white/80 group-hover:translate-x-1 transition flex-shrink-0" stroke="2.5"/>
        </div>
      </a>
    @else
      <div class="bg-amber-50 border border-amber-200 rounded-3xl p-5 mb-5">
        <div class="flex items-start gap-3">
          <div class="w-12 h-12 rounded-2xl bg-white flex items-center justify-center flex-shrink-0 shadow-sm">
            <x-zicon name="clock" class="w-7 h-7 text-amber-600"/>
          </div>
          <div class="min-w-0">
            <p class="font-bold text-amber-900">Board belum bisa diakses</p>
            <p class="text-sm text-amber-800 mt-0.5">
              Tunggu verifikasi admin dulu. Sambil menunggu, download aplikasinya ya.
            </p>
          </div>
        </div>
      </div>
    @endif

    {{-- =================================================================
      DOWNLOAD APLIKASI (komponen bersama, app_type=mitra)
    ================================================================= --}}
    <x-download-aplikasi type="mitra" accent="emerald" />

  </div>
</section>

@endsection
