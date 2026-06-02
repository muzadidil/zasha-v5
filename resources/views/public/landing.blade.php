@extends('layouts.public')

@section('title', 'Zasha.online — Butuh apa aja, Zasha aja')
@section('description', 'Platform agregator jasa lokal di Jember. Posting kebutuhanmu, atur sendiri harganya.')

@section('content')

{{-- FLASH MESSAGES --}}
@if (session('success'))
  <div id="flash-success" class="fixed top-20 left-1/2 -translate-x-1/2 z-40 max-w-md w-full px-4">
    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg shadow-lg flex items-start gap-3">
      <span class="text-xl">✓</span>
      <div class="flex-1 text-sm font-medium">{{ session('success') }}</div>
      <button onclick="document.getElementById('flash-success').remove()" class="text-emerald-600 hover:text-emerald-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>
  </div>
  <script>setTimeout(() => document.getElementById('flash-success')?.remove(), 5000);</script>
@endif

@if (session('error'))
  <div id="flash-error" class="fixed top-20 left-1/2 -translate-x-1/2 z-40 max-w-md w-full px-4">
    <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg shadow-lg flex items-start gap-3">
      <span class="text-xl">⚠</span>
      <div class="flex-1 text-sm font-medium">{{ session('error') }}</div>
      <button onclick="document.getElementById('flash-error').remove()" class="text-red-600 hover:text-red-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>
  </div>
  <script>setTimeout(() => document.getElementById('flash-error')?.remove(), 5000);</script>
@endif

{{-- HERO --}}
<section class="relative pt-24 pb-12 sm:pt-32 sm:pb-20 overflow-hidden bg-gradient-to-br from-gold-50 via-slate-50 to-navy-50">
  <div class="blob bg-navy-300" style="width: 500px; height: 500px; top: -100px; right: -150px;"></div>
  <div class="blob bg-gold-200" style="width: 400px; height: 400px; bottom: -100px; left: -100px;"></div>

  {{-- Worker silhouette background — 8 figures (ojek, kurir, tukang, helper,
       painter) + wave bawah. Warna ikut brand: navy-700 (#1f2f65) + gold-500
       (#c9a227). Tinggi: 11rem mobile → 14rem desktop, posisi absolute bottom
       supaya jadi visual transition ke section TRUST BAR di bawah. --}}
  <div class="absolute inset-x-0 bottom-0 pointer-events-none z-0 opacity-50" aria-hidden="true">
    <svg viewBox="0 0 1440 200" preserveAspectRatio="xMidYMax slice" class="w-full h-44 sm:h-52 lg:h-56" xmlns="http://www.w3.org/2000/svg">
      {{-- Ojek 1 (kiri) --}}
      <g transform="translate(20, 60)">
        <circle cx="35" cy="25" r="14" fill="#1f2f65" fill-opacity="0.12"/>
        <path d="M 25 38 L 25 60 L 18 90 L 32 90 L 38 65 L 40 65 L 46 90 L 60 90 L 53 60 L 53 38 Z" fill="#1f2f65" fill-opacity="0.12"/>
        <ellipse cx="30" cy="100" rx="22" ry="5" fill="#1f2f65" fill-opacity="0.12"/>
        <ellipse cx="55" cy="100" rx="6" ry="5" fill="#1f2f65" fill-opacity="0.12"/>
        <circle cx="22" cy="115" r="12" fill="none" stroke="#1f2f65" stroke-opacity="0.18" stroke-width="3"/>
        <circle cx="62" cy="115" r="12" fill="none" stroke="#1f2f65" stroke-opacity="0.18" stroke-width="3"/>
      </g>

      {{-- Kurir bawa box (gold accent) --}}
      <g transform="translate(200, 55)">
        <circle cx="25" cy="20" r="13" fill="#1f2f65" fill-opacity="0.14"/>
        <path d="M 15 33 L 15 80 L 35 80 L 35 33 Z" fill="#1f2f65" fill-opacity="0.14"/>
        <rect x="0" y="40" width="22" height="22" rx="2" fill="#c9a227" fill-opacity="0.4"/>
        <line x1="11" y1="40" x2="11" y2="62" stroke="#c9a227" stroke-opacity="0.6" stroke-width="2"/>
        <line x1="0" y1="51" x2="22" y2="51" stroke="#c9a227" stroke-opacity="0.6" stroke-width="2"/>
        <path d="M 15 80 L 13 115 L 18 115 L 22 85 Z" fill="#1f2f65" fill-opacity="0.14"/>
        <path d="M 30 85 L 30 115 L 35 115 L 35 80 Z" fill="#1f2f65" fill-opacity="0.14"/>
      </g>

      {{-- Tukang dengan helm gold + kunci --}}
      <g transform="translate(390, 45)">
        <path d="M 18 18 Q 18 8 30 8 Q 42 8 42 18 L 44 22 L 16 22 Z" fill="#c9a227" fill-opacity="0.45"/>
        <circle cx="30" cy="28" r="10" fill="#1f2f65" fill-opacity="0.14"/>
        <path d="M 20 40 L 20 85 L 40 85 L 40 40 Z" fill="#1f2f65" fill-opacity="0.14"/>
        <rect x="18" y="60" width="24" height="4" fill="#1f2f65" fill-opacity="0.2"/>
        <g transform="translate(-8, 50) rotate(-30)">
          <rect x="0" y="0" width="22" height="4" rx="1" fill="#1f2f65" fill-opacity="0.18"/>
          <circle cx="22" cy="2" r="4" fill="none" stroke="#1f2f65" stroke-opacity="0.18" stroke-width="2"/>
        </g>
        <path d="M 20 85 L 18 120 L 25 120 L 28 90 Z" fill="#1f2f65" fill-opacity="0.14"/>
        <path d="M 32 90 L 35 120 L 42 120 L 40 85 Z" fill="#1f2f65" fill-opacity="0.14"/>
      </g>

      {{-- Helper dengan tas gold --}}
      <g transform="translate(580, 55)">
        <circle cx="25" cy="18" r="12" fill="#1f2f65" fill-opacity="0.13"/>
        <path d="M 14 30 L 14 78 L 36 78 L 36 30 Z" fill="#1f2f65" fill-opacity="0.13"/>
        <path d="M 14 32 Q 5 50 8 70" fill="none" stroke="#c9a227" stroke-opacity="0.5" stroke-width="2.5"/>
        <ellipse cx="6" cy="72" rx="9" ry="11" fill="#c9a227" fill-opacity="0.4"/>
        <path d="M 14 78 L 12 115 L 19 115 L 22 80 Z" fill="#1f2f65" fill-opacity="0.13"/>
        <path d="M 28 80 L 31 115 L 38 115 L 36 78 Z" fill="#1f2f65" fill-opacity="0.13"/>
      </g>

      {{-- Ojek 2 dengan box --}}
      <g transform="translate(770, 60)">
        <circle cx="35" cy="25" r="14" fill="#1f2f65" fill-opacity="0.12"/>
        <path d="M 25 38 L 25 60 L 18 90 L 32 90 L 38 65 L 40 65 L 46 90 L 60 90 L 53 60 L 53 38 Z" fill="#1f2f65" fill-opacity="0.12"/>
        <ellipse cx="30" cy="100" rx="22" ry="5" fill="#1f2f65" fill-opacity="0.12"/>
        <ellipse cx="55" cy="100" rx="6" ry="5" fill="#1f2f65" fill-opacity="0.12"/>
        <circle cx="22" cy="115" r="12" fill="none" stroke="#1f2f65" stroke-opacity="0.18" stroke-width="3"/>
        <circle cx="62" cy="115" r="12" fill="none" stroke="#1f2f65" stroke-opacity="0.18" stroke-width="3"/>
        <rect x="20" y="60" width="20" height="22" rx="2" fill="#c9a227" fill-opacity="0.45"/>
      </g>

      {{-- Painter dengan ember gold --}}
      <g transform="translate(960, 50)">
        <path d="M 18 18 L 18 12 L 38 12 L 38 18 L 42 18 L 42 22 L 14 22 Z" fill="#c9a227" fill-opacity="0.45"/>
        <circle cx="28" cy="28" r="10" fill="#1f2f65" fill-opacity="0.13"/>
        <path d="M 18 40 L 18 82 L 38 82 L 38 40 Z" fill="#1f2f65" fill-opacity="0.13"/>
        <g transform="translate(40, 55)">
          <path d="M 0 0 L 18 0 L 16 18 L 2 18 Z" fill="#c9a227" fill-opacity="0.4"/>
          <path d="M 2 -2 Q 9 -8 16 -2" fill="none" stroke="#c9a227" stroke-opacity="0.6" stroke-width="2"/>
        </g>
        <path d="M 18 82 L 16 115 L 22 115 L 26 85 Z" fill="#1f2f65" fill-opacity="0.13"/>
        <path d="M 30 85 L 34 115 L 40 115 L 38 82 Z" fill="#1f2f65" fill-opacity="0.13"/>
      </g>

      {{-- Kurir 2 --}}
      <g transform="translate(1150, 55)">
        <circle cx="25" cy="20" r="13" fill="#1f2f65" fill-opacity="0.14"/>
        <path d="M 15 33 L 15 80 L 35 80 L 35 33 Z" fill="#1f2f65" fill-opacity="0.14"/>
        <rect x="2" y="42" width="22" height="22" rx="2" fill="#c9a227" fill-opacity="0.4"/>
        <line x1="13" y1="42" x2="13" y2="64" stroke="#c9a227" stroke-opacity="0.6" stroke-width="2"/>
        <line x1="2" y1="53" x2="24" y2="53" stroke="#c9a227" stroke-opacity="0.6" stroke-width="2"/>
        <path d="M 15 80 L 13 115 L 18 115 L 22 85 Z" fill="#1f2f65" fill-opacity="0.14"/>
        <path d="M 30 85 L 30 115 L 35 115 L 35 80 Z" fill="#1f2f65" fill-opacity="0.14"/>
      </g>

      {{-- Tukang kanan edge --}}
      <g transform="translate(1330, 60)">
        <path d="M 18 18 Q 18 8 30 8 Q 42 8 42 18 L 44 22 L 16 22 Z" fill="#c9a227" fill-opacity="0.45"/>
        <circle cx="30" cy="28" r="10" fill="#1f2f65" fill-opacity="0.13"/>
        <path d="M 20 40 L 20 80 L 40 80 L 40 40 Z" fill="#1f2f65" fill-opacity="0.13"/>
        <path d="M 20 80 L 18 115 L 25 115 L 28 85 Z" fill="#1f2f65" fill-opacity="0.13"/>
        <path d="M 32 85 L 35 115 L 42 115 L 40 80 Z" fill="#1f2f65" fill-opacity="0.13"/>
      </g>

      {{-- Wave bawah --}}
      <path d="M0,150 C240,180 480,130 720,150 C960,170 1200,130 1440,150 L1440,200 L0,200 Z" fill="#c9a227" fill-opacity="0.08"/>
      <path d="M0,170 C240,195 480,155 720,170 C960,185 1200,155 1440,170 L1440,200 L0,200 Z" fill="#1f2f65" fill-opacity="0.05"/>
    </svg>
  </div>

  <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 z-10">
    <div class="grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">
      <div class="text-center lg:text-left">
        <div class="inline-flex items-center gap-2 bg-navy-50 text-navy-700 px-3 py-1.5 rounded-full text-xs font-semibold mb-5">
          <span class="w-2 h-2 bg-gold-500 rounded-full"></span>
          Untuk warga Jember & sekitarnya
        </div>
        @auth('pelanggan')
          <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-navy-800 mb-5">
            Halo, <span class="gradient-text">{{ Str::limit(auth('pelanggan')->user()->nama, 20) }}</span> 👋
          </h1>
          <p class="text-base sm:text-lg text-slate-600 mb-8 max-w-xl mx-auto lg:mx-0 leading-relaxed">
            Butuh sesuatu hari ini? Posting order kamu, biar Zasha lokal yang bantu. Mudah dan cepat.
          </p>
        @else
          <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-navy-800 mb-5">
            Butuh <span id="typer-hero">apa aja</span>,<br/><span class="gradient-text">Zasha aja</span>
          </h1>
          <p class="text-base sm:text-lg text-slate-600 mb-8 max-w-xl mx-auto lg:mx-0 leading-relaxed">
            Posting kebutuhanmu, atur sendiri harganya. Zasha yang sanggup akan langsung jawab. Cepat, mudah, lokal.
          </p>
        @endauth

        <div class="flex flex-col sm:flex-row gap-3 justify-center lg:justify-start">
          <a href="{{ auth('pelanggan')->check() ? route('order.create') : route('register') }}" class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-semibold px-7 py-4 rounded-full hover:bg-navy-800 transition shadow-lg shadow-navy-700/30 text-base">
            Posting Order Sekarang
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
          </a>
          <a href="#cara-kerja" class="inline-flex items-center justify-center gap-2 bg-white text-navy-700 font-semibold px-7 py-4 rounded-full border-2 border-navy-200 hover:border-gold-400 hover:text-gold-700 transition text-base">Lihat Cara Kerja</a>
        </div>
        <div class="mt-10 flex items-center justify-center lg:justify-start gap-6 text-sm">
          <div class="flex items-center gap-2">
            <div class="flex -space-x-2">
              <div class="w-8 h-8 rounded-full bg-navy-400 border-2 border-white"></div>
              <div class="w-8 h-8 rounded-full bg-gold-500 border-2 border-white"></div>
              <div class="w-8 h-8 rounded-full bg-navy-700 border-2 border-white"></div>
              <div class="w-8 h-8 rounded-full bg-slate-200 border-2 border-white flex items-center justify-center text-xs font-bold text-slate-700">99+</div>
            </div>
            <span class="text-slate-600 font-medium">Sudah dipakai</span>
          </div>
          <div class="flex items-center gap-1 text-gold-500"><span>⭐⭐⭐⭐⭐</span><span class="text-slate-700 font-semibold ml-1">4.9</span></div>
        </div>
      </div>

      <div class="relative">
        <div class="relative mx-auto max-w-xs sm:max-w-sm">
          <div class="bg-navy-900 rounded-[2.5rem] p-3 shadow-2xl shadow-navy-700/20">
            <div class="bg-white rounded-[2rem] overflow-hidden">
              <div class="bg-gradient-to-br from-navy-50 to-gold-50 px-5 pt-6 pb-4">
                <div class="flex items-center justify-between mb-4">
                  <div><p class="text-xs text-slate-500">Halo,</p><p class="font-bold text-navy-800">Pak Budi 👋</p></div>
                  <div class="w-10 h-10 rounded-full bg-navy-200 flex items-center justify-center font-bold text-navy-700">B</div>
                </div>
                <button class="w-full bg-navy-700 text-white py-3 rounded-xl font-semibold shadow-md text-sm">+ Posting Order Baru</button>
              </div>
              <div class="px-5 py-4 space-y-3">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Order Aktif</p>
                <div class="border border-slate-100 rounded-xl p-3 bg-white">
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-xs bg-gold-50 text-gold-700 px-2 py-0.5 rounded-full font-semibold">Mencari Zasha</span>
                    <span class="text-xs text-slate-400">5 mnt lalu</span>
                  </div>
                  <p class="text-sm font-semibold text-slate-900 mb-1">Beli surya 12 + nasi padang</p>
                  <p class="text-xs text-slate-500">Budget: Rp 50.000</p>
                </div>
                <div class="border border-slate-100 rounded-xl p-3 bg-white">
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-xs bg-navy-50 text-navy-700 px-2 py-0.5 rounded-full font-semibold">✓ Diambil Pak Joko</span>
                    <span class="text-xs text-slate-400">10 mnt lalu</span>
                  </div>
                  <p class="text-sm font-semibold text-slate-900 mb-1">Servis AC bocor</p>
                  <p class="text-xs text-slate-500">Budget: Rp 250.000</p>
                </div>
              </div>
            </div>
          </div>
          <div class="absolute -top-4 -right-4 bg-white rounded-2xl p-3 shadow-xl border border-slate-100 hidden sm:block">
            <div class="flex items-center gap-2">
              <div class="w-10 h-10 bg-navy-100 rounded-full flex items-center justify-center text-2xl">🎉</div>
              <div><p class="text-xs font-bold text-slate-900">Order Diambil!</p><p class="text-xs text-slate-500">Dalam 2 menit</p></div>
            </div>
          </div>
          <div class="absolute -bottom-4 -left-4 bg-white rounded-2xl p-3 shadow-xl border border-slate-100 hidden sm:block">
            <div class="flex items-center gap-2">
              <div class="w-10 h-10 bg-gold-100 rounded-full flex items-center justify-center text-2xl">💰</div>
              <div><p class="text-xs font-bold text-slate-900">Komisi 5%</p><p class="text-xs text-slate-500">Lebih hemat</p></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- TRUST BAR --}}
<section class="py-10 sm:py-12 bg-gradient-to-r from-navy-800 via-navy-700 to-navy-800 relative overflow-hidden">
  <div class="absolute inset-0 opacity-10">
    <div class="absolute top-0 right-1/4 w-72 h-72 bg-gold-400 rounded-full blur-3xl"></div>
    <div class="absolute bottom-0 left-1/4 w-72 h-72 bg-navy-300 rounded-full blur-3xl"></div>
  </div>
  <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 sm:gap-8">
      <div class="text-center sm:text-left flex flex-col sm:flex-row items-center sm:items-start gap-3">
        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gold-500/20 border border-gold-400/30 flex items-center justify-center flex-shrink-0">
          <svg class="w-6 h-6 sm:w-7 sm:h-7 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-2xl sm:text-3xl font-extrabold text-gold-400 leading-none">5%</p>
          <p class="text-xs sm:text-sm text-navy-100 mt-1.5 font-medium">Komisi termurah<br class="hidden sm:block"/><span class="text-navy-300 text-xs">di kelasnya</span></p>
        </div>
      </div>
      <div class="text-center sm:text-left flex flex-col sm:flex-row items-center sm:items-start gap-3">
        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center flex-shrink-0">
          <svg class="w-6 h-6 sm:w-7 sm:h-7 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <div>
          <p class="text-2xl sm:text-3xl font-extrabold text-emerald-400 leading-none">Lokal</p>
          <p class="text-xs sm:text-sm text-navy-100 mt-1.5 font-medium">Zasha sekitar<br class="hidden sm:block"/><span class="text-navy-300 text-xs">tetangga sendiri</span></p>
        </div>
      </div>
      <div class="text-center sm:text-left flex flex-col sm:flex-row items-center sm:items-start gap-3">
        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-sky-500/20 border border-sky-400/30 flex items-center justify-center flex-shrink-0">
          <svg class="w-6 h-6 sm:w-7 sm:h-7 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </div>
        <div>
          <p class="text-2xl sm:text-3xl font-extrabold text-sky-400 leading-none">Multi</p>
          <p class="text-xs sm:text-sm text-navy-100 mt-1.5 font-medium">Kategori jasa<br class="hidden sm:block"/><span class="text-navy-300 text-xs">bebas pilih</span></p>
        </div>
      </div>
      <div class="text-center sm:text-left flex flex-col sm:flex-row items-center sm:items-start gap-3">
        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gold-500/20 border border-gold-400/30 flex items-center justify-center flex-shrink-0">
          <svg class="w-6 h-6 sm:w-7 sm:h-7 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-2xl sm:text-3xl font-extrabold text-gold-400 leading-none">24/7</p>
          <p class="text-xs sm:text-sm text-navy-100 mt-1.5 font-medium">Posting kapanpun<br class="hidden sm:block"/><span class="text-navy-300 text-xs">no jam kantor</span></p>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- UNTUK ZASHA (BONUS + REFERRAL) --}}
<section id="untuk-zasha" class="py-16 sm:py-24 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10 sm:mb-12">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Untuk Calon Zasha</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Penghasilan tambahan, fleksibel</h2>
      <p class="text-base text-slate-600 max-w-2xl mx-auto">Daftar jadi Zasha, dapat bonus dan komisi referral.</p>
    </div>
    <div class="grid md:grid-cols-2 gap-5 lg:gap-6 mb-10">
      <div class="relative bg-gradient-to-br from-navy-700 to-navy-900 rounded-3xl p-7 sm:p-9 overflow-hidden card-hover">
        <div class="blob bg-gold-400" style="width: 200px; height: 200px; top: -40px; right: -40px; opacity: 0.2;"></div>
        <div class="relative z-10">
          <div class="inline-flex items-center gap-2 bg-gold-500/20 text-gold-300 px-3 py-1.5 rounded-full text-xs font-bold mb-4"><span>🎁</span><span>WELCOME BONUS</span></div>
          <h3 class="text-2xl sm:text-3xl font-extrabold text-white mb-3">Gratis Saldo<br><span class="text-gold-400">Rp 25.000</span></h3>
          <p class="text-sm text-navy-100 leading-relaxed mb-5">Setiap Zasha baru yang berhasil verifikasi KTP otomatis dapat saldo komisi Rp 25.000. Cukup untuk ambil 5–10 order pertama tanpa topup!</p>
          <div class="flex items-center gap-2 text-xs text-navy-200"><span class="w-1.5 h-1.5 bg-gold-400 rounded-full"></span><span>Berlaku 30 hari setelah aktivasi</span></div>
        </div>
      </div>
      <div class="relative bg-gradient-to-br from-gold-500 to-gold-700 rounded-3xl p-7 sm:p-9 overflow-hidden card-hover">
        <div class="blob bg-navy-700" style="width: 200px; height: 200px; bottom: -40px; left: -40px; opacity: 0.15;"></div>
        <div class="relative z-10">
          <div class="inline-flex items-center gap-2 bg-navy-900/20 text-navy-900 px-3 py-1.5 rounded-full text-xs font-bold mb-4"><span>🔗</span><span>PROGRAM REFERRAL</span></div>
          <h3 class="text-2xl sm:text-3xl font-extrabold text-white mb-3">Dapatkan<br><span class="text-navy-900">Komisi Tambahan</span></h3>
          <p class="text-sm text-gold-50 leading-relaxed mb-5">Punya jaringan luas? Bagikan kode referral kamu. Setiap transaksi dari Zasha yang kamu rekrut, kamu dapat komisi otomatis!</p>
          <div class="flex items-center gap-2 text-xs text-gold-100"><span class="w-1.5 h-1.5 bg-white rounded-full"></span><span>Fitur segera hadir untuk Zasha aktif</span></div>
        </div>
      </div>
    </div>
    <div class="text-center">
      <a href="{{ route('mitra.register') }}" class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-bold px-8 py-4 rounded-full hover:bg-navy-800 transition shadow-lg shadow-navy-700/30 text-base">
        Daftar Jadi Zasha Sekarang
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
      </a>
      <p class="text-xs text-slate-500 mt-3">Verifikasi KTP & selfie · 1×24 jam approval</p>
    </div>
  </div>
</section>

{{-- CARA KERJA --}}
<section id="cara-kerja" class="py-16 sm:py-24 bg-slate-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12 sm:mb-16">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Cara Kerja</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Cuma 3 langkah aja</h2>
      <p class="text-base text-slate-600 max-w-2xl mx-auto">Tidak ribet. Posting, tunggu yang sanggup, selesai.</p>
    </div>
    <div class="grid md:grid-cols-3 gap-6 lg:gap-8">
      <div class="card-hover bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 text-center">
        <div class="w-16 h-16 bg-navy-50 rounded-2xl flex items-center justify-center mx-auto mb-5"><span class="text-3xl">📝</span></div>
        <div class="inline-block bg-navy-100 text-navy-700 text-xs font-bold px-3 py-1 rounded-full mb-3">LANGKAH 1</div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">Posting Order</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Tulis apa yang kamu butuhkan dan budget yang siap kamu bayar. Bebas: beli, antar, jasa apapun.</p>
      </div>
      <div class="card-hover bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 text-center">
        <div class="w-16 h-16 bg-gold-50 rounded-2xl flex items-center justify-center mx-auto mb-5"><span class="text-3xl">🤝</span></div>
        <div class="inline-block bg-gold-100 text-gold-700 text-xs font-bold px-3 py-1 rounded-full mb-3">LANGKAH 2</div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">Zasha Ambil</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Zasha yang sanggup langsung ambil ordermu. Kalian saling kontak via WhatsApp untuk koordinasi.</p>
      </div>
      <div class="card-hover bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 text-center">
        <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto mb-5"><span class="text-3xl">✅</span></div>
        <div class="inline-block bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-full mb-3">LANGKAH 3</div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">Selesai & Rating</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Bayar langsung ke Zasha. Setelah selesai, kasih rating supaya komunitas tetap terjaga.</p>
      </div>
    </div>
  </div>
</section>

{{-- KATEGORI --}}
<section id="kategori" class="py-16 sm:py-24">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Kategori Populer</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Apa aja bisa</h2>
      <p class="text-base text-slate-600 max-w-2xl mx-auto">Dari titip beli sampai servis AC, semua Zasha lokal siap bantu.</p>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
      {{-- Jastip Beli --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-navy-50 to-navy-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-navy-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Jastip Beli</p>
        <p class="text-xs text-slate-500 mt-0.5">Beli + antar</p>
      </div>
      {{-- Antar Makanan --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-gold-50 to-gold-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-gold-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11l1.553-.776A5 5 0 016.382 9.94L12 8l5.618 1.94a5 5 0 001.829.284L21 11M3 11v10a1 1 0 001 1h16a1 1 0 001-1V11M3 11l9-7 9 7"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Antar Makanan</p>
        <p class="text-xs text-slate-500 mt-0.5">Warung & resto</p>
      </div>
      {{-- Ojek Motor --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-emerald-50 to-emerald-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="6" cy="17" r="3" stroke-linecap="round"/><circle cx="18" cy="17" r="3" stroke-linecap="round"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 17h4l3-7M16 10h3M13 10l-1-4h-2"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Ojek Motor</p>
        <p class="text-xs text-slate-500 mt-0.5">Antar penumpang</p>
      </div>
      {{-- Pindahan --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-sky-50 to-sky-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-sky-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Pindahan</p>
        <p class="text-xs text-slate-500 mt-0.5">Angkut barang</p>
      </div>
      {{-- Tukang --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-amber-50 to-amber-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879M12 12L9.121 9.121m0 5.758a3 3 0 10-4.243 4.243 3 3 0 004.243-4.243zm0-5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243z"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Tukang</p>
        <p class="text-xs text-slate-500 mt-0.5">Bangunan & renov</p>
      </div>
      {{-- Bersih Rumah --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-teal-50 to-teal-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-teal-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Bersih Rumah</p>
        <p class="text-xs text-slate-500 mt-0.5">Cleaning service</p>
      </div>
      {{-- Jasa Koder --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-indigo-50 to-indigo-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-indigo-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Jasa Koder</p>
        <p class="text-xs text-slate-500 mt-0.5">Web & app</p>
      </div>
      {{-- Desain --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-pink-50 to-pink-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-pink-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Desain</p>
        <p class="text-xs text-slate-500 mt-0.5">Logo & grafis</p>
      </div>
      {{-- Servis Elektronik --}}
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-violet-50 to-violet-100 flex items-center justify-center">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-violet-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <p class="text-sm font-semibold text-navy-800">Servis Elektronik</p>
        <p class="text-xs text-slate-500 mt-0.5">HP, AC, kulkas</p>
      </div>
      {{-- Lihat Semua --}}
      <a href="{{ auth('pelanggan')->check() ? route('order.create') : route('register') }}" class="card-hover bg-gradient-to-br from-navy-700 to-navy-900 rounded-2xl p-4 sm:p-5 text-center cursor-pointer block">
        <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3 rounded-2xl bg-white/10 flex items-center justify-center border border-white/20">
          <svg class="w-7 h-7 sm:w-8 sm:h-8 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
        </div>
        <p class="text-sm font-semibold text-white">Lihat Semua</p>
        <p class="text-xs text-gold-300 mt-0.5">10+ kategori</p>
      </a>
    </div>
  </div>
</section>

{{-- ABOUT RINGKAS --}}
<section class="py-16 sm:py-24 bg-slate-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid md:grid-cols-2 gap-10 lg:gap-16 items-center">
      <div>
        <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Tentang Kami</p>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-5">Platform agregator jasa lokal Jember</h2>
        <p class="text-base text-slate-600 mb-4 leading-relaxed"><strong class="text-navy-700">Zasha.online</strong> adalah platform agregator yang mempertemukan pelanggan dengan Zasha (penyedia jasa) di Jember dan sekitarnya.</p>
        <p class="text-base text-slate-600 mb-6 leading-relaxed">Misi kami: memudahkan warga Jember untuk dapat bantuan apapun — dari titip beli, ojek, sampai jasa profesional — dengan harga yang kamu tentukan sendiri.</p>
        <a href="{{ route('about') }}" class="inline-flex items-center gap-2 text-navy-700 font-semibold hover:text-gold-600 transition">
          Selengkapnya tentang kami
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
      </div>
      <div class="bg-gradient-to-br from-navy-50 to-gold-50 rounded-3xl p-8 border border-slate-100">
        <div class="space-y-4">
          <div class="flex items-start gap-3"><div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-xl flex-shrink-0">📍</div><div><p class="font-semibold text-navy-800 text-sm">Lokasi</p><p class="text-sm text-slate-600">Bangsalsari, Jember, Jawa Timur</p></div></div>
          <div class="flex items-start gap-3"><div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-xl flex-shrink-0">💼</div><div><p class="font-semibold text-navy-800 text-sm">Bentuk Usaha</p><p class="text-sm text-slate-600">Perorangan / UMKM</p></div></div>
          <div class="flex items-start gap-3"><div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-xl flex-shrink-0">📅</div><div><p class="font-semibold text-navy-800 text-sm">Berdiri</p><p class="text-sm text-slate-600">2026</p></div></div>
          <div class="flex items-start gap-3"><div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-xl flex-shrink-0">👤</div><div><p class="font-semibold text-navy-800 text-sm">Pemilik</p><p class="text-sm text-slate-600">Muzadidil Fuad</p></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- KENAPA --}}
<section class="py-16 sm:py-24">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Kenapa Zasha.online?</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Beda dari yang lain</h2>
    </div>
    <div class="grid md:grid-cols-2 gap-6 lg:gap-8">
      <div class="flex gap-4 p-6 bg-white border border-slate-100 rounded-2xl card-hover">
        <div class="w-12 h-12 bg-navy-50 rounded-xl flex items-center justify-center flex-shrink-0"><span class="text-2xl">💰</span></div>
        <div><h3 class="text-lg font-bold text-navy-800 mb-1">Kamu yang tentukan harga</h3><p class="text-sm text-slate-600">Bukan sistem yang patok harga. Tulis budget yang masuk akal, Zasha yang setuju yang ambil.</p></div>
      </div>
      <div class="flex gap-4 p-6 bg-white border border-slate-100 rounded-2xl card-hover">
        <div class="w-12 h-12 bg-gold-50 rounded-xl flex items-center justify-center flex-shrink-0"><span class="text-2xl">🏘️</span></div>
        <div><h3 class="text-lg font-bold text-navy-800 mb-1">Zasha lokal Jember</h3><p class="text-sm text-slate-600">Bukan driver asing. Komunitas lokal yang saling kenal, lebih dipercaya, lebih cepat.</p></div>
      </div>
      <div class="flex gap-4 p-6 bg-white border border-slate-100 rounded-2xl card-hover">
        <div class="w-12 h-12 bg-emerald-50 rounded-xl flex items-center justify-center flex-shrink-0"><span class="text-2xl">🛡️</span></div>
        <div><h3 class="text-lg font-bold text-navy-800 mb-1">Zasha terverifikasi KTP</h3><p class="text-sm text-slate-600">Semua Zasha wajib verifikasi KTP + selfie. Identitas jelas, tidak anonim.</p></div>
      </div>
      <div class="flex gap-4 p-6 bg-white border border-slate-100 rounded-2xl card-hover">
        <div class="w-12 h-12 bg-pink-50 rounded-xl flex items-center justify-center flex-shrink-0"><span class="text-2xl">⭐</span></div>
        <div><h3 class="text-lg font-bold text-navy-800 mb-1">Rating dua arah</h3><p class="text-sm text-slate-600">Pelanggan rate Zasha, Zasha rate pelanggan. Saling menghargai, komunitas terjaga.</p></div>
      </div>
    </div>
  </div>
</section>

{{-- TESTIMONI --}}
<section class="py-16 sm:py-24 bg-slate-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Testimoni</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Kata mereka tentang Zasha.online</h2>
    </div>
    <div class="grid md:grid-cols-3 gap-6">
      {{-- Testimoni 1: Pelanggan perempuan --}}
      <div class="bg-white rounded-2xl p-6 border border-slate-100 card-hover relative">
        <svg class="absolute top-4 right-4 w-8 h-8 text-navy-100" fill="currentColor" viewBox="0 0 32 32"><path d="M9.352 4C4.456 7.456 1 13.12 1 19.36c0 5.088 3.072 8.064 6.624 8.064 3.36 0 5.856-2.688 5.856-5.856 0-3.168-2.208-5.472-5.088-5.472-.576 0-1.344.096-1.536.192.48-3.264 3.552-7.104 6.624-9.024L9.352 4zm16.512 0c-4.8 3.456-8.256 9.12-8.256 15.36 0 5.088 3.072 8.064 6.624 8.064 3.264 0 5.856-2.688 5.856-5.856 0-3.168-2.304-5.472-5.184-5.472-.576 0-1.248.096-1.44.192.48-3.264 3.456-7.104 6.528-9.024L25.864 4z"/></svg>
        <div class="flex gap-1 mb-3 text-gold-500 text-sm">
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
        </div>
        <p class="text-sm text-slate-700 leading-relaxed mb-5 relative">"Praktis banget. Biasanya saya ribet titip-titip ke teman buat beli bahan jualan. Sekarang tinggal posting di Zasha, dalam 10 menit sudah ada yang ambil."</p>
        <div class="flex items-center gap-3 pt-4 border-t border-slate-100">
          <img src="https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=120&h=120&fit=crop&crop=faces&auto=format&q=80"
               alt="Bu Ani"
               loading="lazy"
               class="w-12 h-12 rounded-full object-cover border-2 border-white shadow-sm"
               onerror="this.outerHTML='<div class=&quot;w-12 h-12 rounded-full bg-navy-200 flex items-center justify-center font-bold text-navy-700&quot;>A</div>'"/>
          <div>
            <p class="font-semibold text-sm text-navy-800">Bu Ani</p>
            <p class="text-xs text-slate-500">Pelanggan · Bangsalsari, Jember</p>
          </div>
        </div>
      </div>
      {{-- Testimoni 2: Zasha (laki-laki) --}}
      <div class="bg-white rounded-2xl p-6 border border-slate-100 card-hover relative">
        <svg class="absolute top-4 right-4 w-8 h-8 text-gold-100" fill="currentColor" viewBox="0 0 32 32"><path d="M9.352 4C4.456 7.456 1 13.12 1 19.36c0 5.088 3.072 8.064 6.624 8.064 3.36 0 5.856-2.688 5.856-5.856 0-3.168-2.208-5.472-5.088-5.472-.576 0-1.344.096-1.536.192.48-3.264 3.552-7.104 6.624-9.024L9.352 4zm16.512 0c-4.8 3.456-8.256 9.12-8.256 15.36 0 5.088 3.072 8.064 6.624 8.064 3.264 0 5.856-2.688 5.856-5.856 0-3.168-2.304-5.472-5.184-5.472-.576 0-1.248.096-1.44.192.48-3.264 3.456-7.104 6.528-9.024L25.864 4z"/></svg>
        <div class="flex gap-1 mb-3 text-gold-500 text-sm">
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
        </div>
        <p class="text-sm text-slate-700 leading-relaxed mb-5">"Komisi cuma 5%, jauh lebih ringan dari aplikasi sebelah yang biasa potong 20%-an. Income saya bersih, jam kerja juga fleksibel — bisa sambil jaga toko."</p>
        <div class="flex items-center gap-3 pt-4 border-t border-slate-100">
          <img src="https://images.unsplash.com/photo-1542178243-bc20204b769f?w=120&h=120&fit=crop&crop=faces&auto=format&q=80"
               alt="Pak Joko"
               loading="lazy"
               class="w-12 h-12 rounded-full object-cover border-2 border-white shadow-sm"
               onerror="this.outerHTML='<div class=&quot;w-12 h-12 rounded-full bg-gold-200 flex items-center justify-center font-bold text-gold-700&quot;>J</div>'"/>
          <div>
            <p class="font-semibold text-sm text-navy-800">Pak Joko</p>
            <p class="text-xs text-slate-500">Zasha · Jember kota</p>
          </div>
        </div>
      </div>
      {{-- Testimoni 3: Pelanggan laki-laki --}}
      <div class="bg-white rounded-2xl p-6 border border-slate-100 card-hover relative">
        <svg class="absolute top-4 right-4 w-8 h-8 text-emerald-100" fill="currentColor" viewBox="0 0 32 32"><path d="M9.352 4C4.456 7.456 1 13.12 1 19.36c0 5.088 3.072 8.064 6.624 8.064 3.36 0 5.856-2.688 5.856-5.856 0-3.168-2.208-5.472-5.088-5.472-.576 0-1.344.096-1.536.192.48-3.264 3.552-7.104 6.624-9.024L9.352 4zm16.512 0c-4.8 3.456-8.256 9.12-8.256 15.36 0 5.088 3.072 8.064 6.624 8.064 3.264 0 5.856-2.688 5.856-5.856 0-3.168-2.304-5.472-5.184-5.472-.576 0-1.248.096-1.44.192.48-3.264 3.456-7.104 6.528-9.024L25.864 4z"/></svg>
        <div class="flex gap-1 mb-3 text-gold-500 text-sm">
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
          <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.958a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.922-.755 1.688-1.54 1.118L10.49 15.69a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.839-.196-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L1.96 9.497c-.784-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.286-3.958z"/></svg>
        </div>
        <p class="text-sm text-slate-700 leading-relaxed mb-5">"Suka karena tidak ribet pakai aplikasi besar yang bikin dompet bocor. Cukup posting, tunggu Zasha tetangga sendiri yang ambil. Lokal, kenal, terpercaya."</p>
        <div class="flex items-center gap-3 pt-4 border-t border-slate-100">
          <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=120&h=120&fit=crop&crop=faces&auto=format&q=80"
               alt="Pak Budi"
               loading="lazy"
               class="w-12 h-12 rounded-full object-cover border-2 border-white shadow-sm"
               onerror="this.outerHTML='<div class=&quot;w-12 h-12 rounded-full bg-emerald-200 flex items-center justify-center font-bold text-emerald-700&quot;>B</div>'"/>
          <div>
            <p class="font-semibold text-sm text-navy-800">Pak Budi</p>
            <p class="text-xs text-slate-500">Pelanggan · Karangsono</p>
          </div>
        </div>
      </div>
    </div>
    <p class="text-center text-xs text-slate-400 mt-8 italic">* Foto adalah ilustrasi. Testimoni dari beta tester Zasha.online.</p>
  </div>
</section>

{{-- DOWNLOAD APP --}}
<section id="download" class="py-16 sm:py-24 scroll-mt-20">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-gradient-to-br from-navy-700 to-navy-900 rounded-3xl p-8 sm:p-12 lg:p-16 text-center relative overflow-hidden">
      <div class="blob bg-gold-500" style="width: 300px; height: 300px; top: -50px; right: -50px; opacity: 0.25;"></div>
      <div class="blob bg-navy-300" style="width: 250px; height: 250px; bottom: -50px; left: -50px; opacity: 0.2;"></div>
      <div class="relative z-10">
        <div class="inline-flex items-center gap-2 bg-gold-500/20 text-gold-300 px-3 py-1.5 rounded-full text-xs font-bold mb-5">
          <span>📱</span><span>APLIKASI ANDROID</span>
        </div>
        <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white mb-4">Pasang Aplikasi Zasha</h2>
        <p class="text-base sm:text-lg text-navy-100 mb-8 max-w-xl mx-auto">Posting order lebih cepat langsung dari HP. Unduh aplikasi Android Zasha sekarang — gratis.</p>
        <a href="https://zasha.online/downloads/pelanggan.apk"
           class="inline-flex items-center justify-center gap-3 bg-gold-500 text-navy-900 font-bold px-8 py-4 rounded-full hover:bg-gold-400 transition shadow-lg shadow-gold-500/30 text-base sm:text-lg">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
          Download Aplikasi Zasha
        </a>
        <p class="text-xs text-navy-200 mt-4">File .APK untuk Android · Aktifkan "Instal dari sumber tidak dikenal" saat memasang.</p>
      </div>
    </div>
  </div>
</section>

{{-- CTA --}}
@guest('pelanggan')
<section class="py-16 sm:py-24">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-gradient-to-br from-navy-700 to-navy-900 rounded-3xl p-8 sm:p-12 lg:p-16 text-center relative overflow-hidden">
      <div class="blob bg-gold-500" style="width: 300px; height: 300px; top: -50px; right: -50px; opacity: 0.25;"></div>
      <div class="blob bg-navy-300" style="width: 250px; height: 250px; bottom: -50px; left: -50px; opacity: 0.2;"></div>
      <div class="relative z-10">
        <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white mb-4">Siap mulai?</h2>
        <p class="text-base sm:text-lg text-navy-100 mb-8 max-w-xl mx-auto">Gabung sekarang, posting order pertama dalam 1 menit.</p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
          <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 bg-gold-500 text-navy-900 font-bold px-7 py-4 rounded-full hover:bg-gold-400 transition shadow-lg text-base">Daftar Gratis</a>
          <a href="{{ route('mitra.register') }}" class="inline-flex items-center justify-center gap-2 bg-transparent text-white font-bold px-7 py-4 rounded-full border-2 border-white/30 hover:bg-white/10 transition text-base">Daftar Jadi Zasha</a>
        </div>
      </div>
    </div>
  </div>
</section>
@endguest

{{-- Hero typer effect — rotate kategori populer di kata "apa aja".
     Cuma jalan untuk guest (saat heading "Butuh apa aja..." di-render).
     Auto no-op kalau #typer-hero tidak ada di DOM (mis. user sudah login). --}}
@push('scripts')
<style>
  #typer-hero::after {
    content: '|';
    display: inline-block;
    color: #c9a227; /* gold-500 — match brand */
    margin-left: 2px;
    animation: zasha-blink 0.8s infinite;
    font-weight: 400;
  }
  @keyframes zasha-blink {
    0%, 50%  { opacity: 1; }
    51%, 100% { opacity: 0; }
  }
</style>
<script>
(function () {
  const el = document.getElementById('typer-hero');
  if (! el) return;

  const words = [
    'apa aja',
    'makanan',
    'belanja',
    'antar barang',
    'tukang',
    'cuci motor',
    'jasa bersih',
    'jastip',
  ];

  let wordIdx = 0;
  let charIdx = words[0].length; // mulai full "apa aja"
  let deleting = true;           // langsung delete dulu setelah delay

  function tick() {
    const word = words[wordIdx];
    if (! deleting) {
      charIdx++;
      el.textContent = word.slice(0, charIdx);
      if (charIdx === word.length) {
        deleting = true;
        setTimeout(tick, 2000); // pause lebih lama saat full
        return;
      }
      setTimeout(tick, 90);
    } else {
      charIdx--;
      el.textContent = word.slice(0, charIdx);
      if (charIdx === 0) {
        deleting = false;
        wordIdx = (wordIdx + 1) % words.length;
        setTimeout(tick, 250);
        return;
      }
      setTimeout(tick, 40);
    }
  }

  // Delay 2 detik sebelum mulai — user baca "Butuh apa aja, Zasha aja" dulu.
  setTimeout(tick, 2000);
})();
</script>
@endpush

@endsection