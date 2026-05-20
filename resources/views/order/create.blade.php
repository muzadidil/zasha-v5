@extends('layouts.pelanggan')

@section('title', 'Posting Order — Zasha.online')
@section('description', 'Posting kebutuhan kamu, atur sendiri budget-nya. Zasha lokal yang siap bantu.')

@section('content')

{{--
  Form Posting Order v4 — 4 step ringkas (samakan dengan Flutter mobile).

  Step:
    1. Kategori & Detail   — dropdown kategori + judul + deskripsi opsional (tombol "+")
    2. Budget              — slider Rp 10rb-1jt + icon rincian + icon metode bayar (logika last-wins)
    3. Batas Waktu         — slider 5m-4h + chips
    4. Alamat Tujuan       — default tersimpan (kiri) + GPS pulse (kanan)

  State Alpine (orderForm):
    kategoriId, title, deskripsi, showDeskripsi, budget, rincian[], showRincian,
    metodeBayar, metodeBayarDetail, showMetodeBayar, timeoutSeconds, showChips,
    alamatAddress/Lat/Lng, selectedSavedId, useGps, gpsLoading, blacklistHit, canSubmit
--}}

<section class="min-h-screen pb-12 bg-gradient-to-br from-navy-50/60 via-white to-gold-50/40">

  {{-- ============================================================
       HERO HEADER — navy gradient
       ============================================================ --}}
  <div class="relative bg-gradient-to-br from-navy-800 via-navy-700 to-navy-900 text-white pt-24 pb-12 px-4 sm:px-6 lg:px-8 overflow-hidden">
    <div class="absolute -top-10 -right-10 w-72 h-72 bg-gold-500/10 rounded-full blur-3xl"></div>
    <div class="absolute bottom-0 left-0 w-96 h-96 bg-navy-400/10 rounded-full blur-3xl"></div>
    <div class="relative max-w-3xl mx-auto text-center">
      <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 text-xs font-semibold uppercase tracking-wider mb-4">
        <span class="w-2 h-2 rounded-full bg-gold-400 animate-pulse"></span>
        Posting Order Baru
      </div>
      <h1 class="text-3xl sm:text-4xl md:text-5xl font-extrabold leading-tight mb-3">
        Apa yang kamu <span class="text-gold-400">butuhkan</span> hari ini?
      </h1>
      <p class="text-navy-100 text-base max-w-xl mx-auto leading-relaxed">
        Tulis kebutuhanmu, atur budget — Zasha lokal akan kontak via WhatsApp.
      </p>
    </div>
  </div>

  <div class="max-w-2xl mx-auto px-4 sm:px-6 -mt-8 relative z-10">

    {{-- Flash error --}}
    @if (session('error'))
      @php
        $errMsg        = (string) session('error');
        $isModerasiErr = str_contains($errMsg, 'kata terlarang') || str_contains($errMsg, 'ditolak');
      @endphp
      @if ($isModerasiErr)
        <div class="bg-orange-50 border-l-4 border-orange-500 rounded-r-lg mb-5 p-4 flex items-start gap-3 text-sm">
          <svg class="w-5 h-5 text-orange-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
          <div>
            <p class="font-bold text-orange-900">Order Belum Bisa Diposting</p>
            <p class="text-orange-800 mt-0.5">{{ $errMsg }}</p>
          </div>
        </div>
      @else
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">{{ $errMsg }}</div>
      @endif
    @endif

    @if ($errors->any())
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
        <p class="font-bold mb-1">Periksa kembali isianmu:</p>
        <ul class="list-disc list-inside space-y-0.5">
          @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ route('order.store') }}" method="POST"
          x-data="orderForm()"
          @submit="prepareSubmit"
          class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10 space-y-7">
      @csrf

      {{-- ═══════════════════════════════════════════════════════
           STEP 1 — Kategori & Detail (gabung)
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">1</span>
            Kategori &amp; Detail <span class="text-red-500">*</span>
          </span>
        </label>

        {{-- Kategori dropdown --}}
        <div class="relative mb-3">
          <select name="kategori_id" x-model="kategoriId" required
                  class="appearance-none w-full pl-12 pr-10 py-3.5 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none bg-white text-sm font-medium">
            <option value="">— Pilih kategori jasa —</option>
            @foreach ($kategoris as $k)
              <option value="{{ $k->id }}"
                      data-icon="{{ $k->icon ?? '' }}"
                      {{ old('kategori_id', $selectedKategoriId ?? '') == $k->id ? 'selected' : '' }}>
                {{ $k->nama }}{{ $k->is_sensitif ? ' (verifikasi tier 2)' : '' }}
              </option>
            @endforeach
          </select>
          <div class="absolute left-3 top-1/2 -translate-y-1/2 w-7 h-7 rounded-md bg-gradient-to-br from-navy-100 to-gold-50 flex items-center justify-center pointer-events-none overflow-hidden">
            <span x-text="kategoriEmoji" class="text-base leading-none"></span>
          </div>
          <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </div>

        {{-- Judul + tombol "+" deskripsi --}}
        <div class="flex items-stretch gap-2">
          <input type="text" name="title" x-model="title" maxlength="100" required minlength="4"
                 placeholder="Judul singkat (cth: Beli rokok + nasi padang)"
                 value="{{ old('title') }}"
                 :class="blacklistHit
                   ? 'flex-1 px-4 py-3 rounded-xl border-2 border-orange-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-100 transition outline-none text-sm font-semibold'
                   : 'flex-1 px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none text-sm font-semibold'">
          <button type="button" @click="showDeskripsi = !showDeskripsi"
                  :class="showDeskripsi
                    ? 'shrink-0 w-12 rounded-xl bg-navy-700 text-white flex items-center justify-center transition shadow'
                    : 'shrink-0 w-12 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 flex items-center justify-center transition'"
                  :aria-label="showDeskripsi ? 'Sembunyikan deskripsi' : 'Tambah deskripsi'">
            <svg x-show="!showDeskripsi" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
            <svg x-show="showDeskripsi" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M20 12H4"/></svg>
          </button>
        </div>

        {{-- Deskripsi (opsional, di balik tombol "+") --}}
        <div x-show="showDeskripsi" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="mt-2">
          <textarea name="deskripsi" x-model="deskripsi" rows="3" maxlength="1000"
                    placeholder="Detail tambahan: ukuran, warna, merk, patokan, dll. (opsional)"
                    :class="blacklistHit
                      ? 'w-full px-4 py-3 rounded-xl border-2 border-orange-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-100 transition outline-none resize-none text-sm'
                      : 'w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none resize-none text-sm'">{{ old('deskripsi') }}</textarea>
          <div class="flex justify-between mt-1.5 text-xs text-slate-500">
            <span>Deskripsi opsional, bantu Zasha paham order.</span>
            <span x-text="deskripsi.length + '/1000'"></span>
          </div>
        </div>

        {{-- Blacklist warning --}}
        <div x-show="blacklistHit" x-cloak class="mt-2 bg-orange-50 border border-orange-200 rounded-lg p-3 text-xs flex items-start gap-2">
          <span class="text-orange-600 flex-shrink-0">⚠️</span>
          <div>
            <p class="font-semibold text-orange-900">Kata berisiko terdeteksi: "<span x-text="blacklistHit"></span>"</p>
            <p class="text-orange-800 mt-0.5">Coba revisi pakai kata yang lebih netral.</p>
          </div>
        </div>
        <p x-show="!blacklistHit && !showDeskripsi" class="mt-1.5 text-xs text-slate-500">Judul minimal 4 karakter. Klik <strong>+</strong> untuk tambah deskripsi.</p>
      </div>

      {{-- ═══════════════════════════════════════════════════════
           STEP 2 — Budget
           Slider + icon rincian + icon metode bayar.
           Logika: nilai terakhir diisi MENANG (slider/total rincian).
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">2</span>
            Budget <span class="text-red-500">*</span>
          </span>
        </label>

        {{-- Card budget display --}}
        <div class="bg-gradient-to-br from-navy-700 to-navy-900 rounded-2xl p-5 text-white mb-3 shadow-lg shadow-navy-700/30">
          <div class="flex items-start justify-between gap-3">
            <div class="flex-1 min-w-0">
              <p class="text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Budget kamu</p>
              <p class="text-3xl sm:text-4xl font-extrabold">Rp <span x-text="formattedBudget">0</span></p>
              <p class="text-xs mt-1.5 opacity-75">
                Komisi platform 5%: Rp <span x-text="formattedKomisi">0</span>
                <span class="opacity-60">(dibayar zasha)</span>
              </p>
            </div>
            <div class="flex flex-col gap-2 shrink-0">
              {{-- Icon "+" untuk Rincian --}}
              <button type="button" @click="showRincian = true"
                      class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/20 flex items-center justify-center transition"
                      aria-label="Rincian item">
                <svg x-show="rincian.length === 0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                <span x-show="rincian.length > 0" x-cloak class="text-xs font-bold" x-text="rincian.length"></span>
              </button>
              {{-- Icon bank untuk Metode Bayar --}}
              <button type="button" @click="showMetodeBayar = true"
                      class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 backdrop-blur-sm border border-white/20 flex items-center justify-center transition"
                      aria-label="Metode bayar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>
              </button>
            </div>
          </div>
        </div>

        {{-- Slider --}}
        <input type="range" min="10000" max="1000000" step="5000"
               x-model.number="budget"
               @input="budgetSource = 'slider'"
               class="w-full h-2 rounded-full appearance-none cursor-pointer slider-budget mb-1">
        <div class="flex justify-between text-xs text-slate-500 mb-2">
          <span>Rp 10rb</span><span>Rp 1jt</span>
        </div>

        {{-- Label metode bayar di bawah slider --}}
        <p class="text-xs text-slate-600">
          <span class="font-semibold">Bayar via:</span>
          <span x-text="metodeBayarLabel" class="text-navy-700 font-semibold">Tunai</span>
        </p>

        <input type="hidden" name="budget" :value="budget">
        <input type="hidden" name="metode_bayar" :value="metodeBayar">
        <input type="hidden" name="metode_bayar_detail" :value="metodeBayarDetail">

        <div x-show="needsTier2" x-cloak class="mt-3 bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3 rounded-r-lg text-xs">
          <strong>⚠️ Order ini butuh akun Tier 2.</strong> Budget di atas batas standar — perlu verifikasi dokumen sebelum order diproses.
        </div>
      </div>

      {{-- ═══════════════════════════════════════════════════════
           STEP 3 — Batas Waktu
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <div class="flex items-center justify-between mb-2">
          <label class="block text-sm font-bold text-navy-800">
            <span class="inline-flex items-center gap-2">
              <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">3</span>
              Batas Waktu <span class="text-red-500">*</span>
            </span>
          </label>
          <button type="button" @click="showChips = !showChips"
                  class="text-xs text-slate-500 hover:text-navy-700 inline-flex items-center gap-1 transition">
            <span x-text="showChips ? 'Sembunyikan preset' : 'Tampilkan preset'"></span>
            <svg class="w-3.5 h-3.5 transition" :class="showChips ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </button>
        </div>

        <div class="bg-slate-50 rounded-2xl p-4 border-2 border-slate-100">
          <div class="flex items-baseline justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase">Kedaluwarsa dalam:</span>
            <span class="text-2xl font-extrabold text-navy-800" x-text="formattedDuration">15 menit</span>
          </div>
          <input type="range" min="300" max="14400" step="300"
                 x-model.number="timeoutSeconds"
                 class="w-full h-2 rounded-full appearance-none cursor-pointer slider-timeout mb-2">
          <div class="flex justify-between text-xs text-slate-500 mb-3"><span>5 menit</span><span>4 jam</span></div>
          <div x-show="showChips" x-cloak class="grid grid-cols-5 gap-2">
            <template x-for="p in timeoutPresets" :key="p.value">
              <button type="button" @click="timeoutSeconds = p.value"
                      :class="timeoutSeconds === p.value
                        ? 'border-2 border-emerald-500 bg-emerald-50 text-emerald-900 font-bold'
                        : 'border-2 border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                      class="py-2 rounded-lg transition text-xs" x-text="p.label"></button>
            </template>
          </div>
        </div>

        <input type="hidden" name="timeout_type" :value="timeoutType">
        <input type="hidden" name="timeout_seconds" :value="timeoutSeconds">
      </div>

      {{-- ═══════════════════════════════════════════════════════
           STEP 4 — Alamat Tujuan
           Default: alamat tersimpan (kiri). GPS realtime (kanan, pulse).
           ═══════════════════════════════════════════════════════ --}}
      @php
        $defaultAlamat = $alamats->firstWhere('is_default', true) ?? $alamats->first();
        $otherAlamats  = $defaultAlamat
            ? $alamats->where('id', '!=', $defaultAlamat->id)->values()
            : collect();
      @endphp

      <div x-data="{ dropdownOpen: false }">
        <div class="flex items-center justify-between mb-2">
          <p class="text-sm font-bold text-navy-800 inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">4</span>
            Alamat Tujuan <span class="text-red-500">*</span>
          </p>
          <a href="{{ route('pelanggan.alamat.index') }}"
             class="text-xs font-semibold text-navy-700 hover:text-navy-900 inline-flex items-center gap-1 transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
            Kelola Alamat
          </a>
        </div>

        <div class="grid grid-cols-2 gap-3">
          {{-- KIRI — Alamat Tersimpan (default)
               Klik area utama = pilih default. Chevron = toggle dropdown (kalau ada alamat lain).
               Highlight pakai selectedSavedId (bukan alamatFilled) supaya akurat. --}}
          @if ($defaultAlamat)
            <div class="relative">
              {{-- Card body: klik = pilih default --}}
              <button type="button"
                      @click="selectSavedAlamat({{ (int) $defaultAlamat->id }}, @js($defaultAlamat->label), @js($defaultAlamat->alamat), @js((float) $defaultAlamat->lokasi_lat), @js((float) $defaultAlamat->lokasi_lng))"
                      :class="!useGps && selectedSavedId === {{ (int) $defaultAlamat->id }}
                          ? 'bg-gold-50 border-gold-400 ring-2 ring-gold-200'
                          : 'bg-white border-slate-200 hover:border-navy-300'"
                      class="w-full h-full p-3 rounded-2xl border-2 transition text-left flex flex-col">
                <div class="flex items-center justify-between mb-1.5">
                  <span class="w-8 h-8 rounded-lg bg-navy-50 flex items-center justify-center">
                    <svg class="w-4 h-4 text-navy-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                  </span>
                  <svg x-show="!useGps && selectedSavedId === {{ (int) $defaultAlamat->id }}" x-cloak class="w-4 h-4 text-gold-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Alamat Tersimpan</p>
                <p class="font-semibold text-navy-800 text-sm truncate"
                   x-text="!useGps && alamatLabel ? alamatLabel : @js($defaultAlamat->label)">{{ $defaultAlamat->label }}</p>
                <p class="text-xs text-slate-500 truncate"
                   x-text="!useGps && alamatAddress ? alamatAddress : @js($defaultAlamat->alamat)">{{ $defaultAlamat->alamat }}</p>
              </button>

              {{-- Chevron picker: muncul hanya kalau ada alamat lain --}}
              @if ($otherAlamats->isNotEmpty())
                <button type="button"
                        @click.stop="dropdownOpen = !dropdownOpen"
                        :aria-expanded="dropdownOpen.toString()"
                        class="absolute top-2 right-2 w-7 h-7 rounded-lg bg-white border border-slate-200 hover:border-navy-400 hover:bg-navy-50 flex items-center justify-center transition shadow-sm"
                        aria-label="Pilih alamat lain">
                  <svg class="w-4 h-4 text-slate-500 transition" :class="dropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div x-show="dropdownOpen"
                     x-cloak
                     x-transition
                     @click.outside="dropdownOpen = false"
                     class="absolute z-20 mt-2 w-full bg-white border-2 border-slate-200 rounded-2xl shadow-xl overflow-hidden">
                  <button type="button"
                          @click="selectSavedAlamat({{ (int) $defaultAlamat->id }}, @js($defaultAlamat->label), @js($defaultAlamat->alamat), @js((float) $defaultAlamat->lokasi_lat), @js((float) $defaultAlamat->lokasi_lng)); dropdownOpen = false"
                          class="w-full flex items-center gap-3 p-3 hover:bg-navy-50 text-left border-b border-slate-100 transition">
                    <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <div class="flex-1 min-w-0">
                      <p class="font-semibold text-navy-800 text-sm">{{ $defaultAlamat->label }} <span class="text-[10px] font-bold uppercase text-navy-500">(default)</span></p>
                      <p class="text-xs text-slate-500 truncate">{{ $defaultAlamat->alamat }}</p>
                    </div>
                  </button>
                  @foreach ($otherAlamats as $al)
                    <button type="button"
                            @click="selectSavedAlamat({{ $al->id }}, @js($al->label), @js($al->alamat), @js((float) $al->lokasi_lat), @js((float) $al->lokasi_lng)); dropdownOpen = false"
                            class="w-full flex items-center gap-3 p-3 hover:bg-navy-50 text-left border-b border-slate-100 last:border-b-0 transition">
                      <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                      <div class="flex-1 min-w-0">
                        <p class="font-semibold text-navy-800 text-sm">{{ $al->label }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $al->alamat }}</p>
                      </div>
                    </button>
                  @endforeach
                </div>
              @endif
            </div>
          @else
            <div class="p-3 rounded-2xl border-2 border-dashed border-slate-200 text-xs text-slate-500 text-center flex items-center justify-center">
              Belum ada alamat tersimpan. <a href="{{ route('pelanggan.alamat.index') }}" class="text-navy-700 underline ml-1">Tambah</a>
            </div>
          @endif

          {{-- KANAN — Lokasi Saat Ini (pulse) --}}
          <button type="button"
                  @click="getCurrentLocation()"
                  :disabled="gpsLoading"
                  :class="useGps && alamatFilled
                      ? 'bg-gold-50 border-gold-400 ring-2 ring-gold-200'
                      : 'bg-white border-slate-200 hover:border-navy-300'"
                  class="relative p-3 rounded-2xl border-2 transition text-left flex flex-col disabled:opacity-60 disabled:cursor-wait">
            <div class="flex items-center justify-between mb-1.5">
              <span class="relative w-8 h-8 rounded-lg bg-navy-50 flex items-center justify-center">
                <span x-show="!gpsLoading && !(useGps && alamatFilled)" class="absolute inset-0 rounded-lg bg-navy-300/40 animate-ping"></span>
                <svg x-show="!gpsLoading" class="relative w-4 h-4 text-navy-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <svg x-show="gpsLoading" x-cloak class="relative animate-spin w-4 h-4 text-navy-700" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/><path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
              </span>
              <svg x-show="useGps && alamatFilled" x-cloak class="w-4 h-4 text-gold-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Lokasi Saat Ini</p>
            <p class="font-semibold text-navy-800 text-sm truncate" x-text="useGps && alamatLabel ? alamatLabel : (gpsLoading ? 'Mengambil…' : 'GPS')">GPS</p>
            <p class="text-xs text-slate-500 truncate" x-text="useGps && alamatAddress ? alamatAddress : 'Otomatis dari GPS'">Otomatis dari GPS</p>
          </button>
        </div>

        {{-- Hidden inputs --}}
        <input type="hidden" name="alamat"     :value="alamatAddress">
        <input type="hidden" name="lokasi_lat" :value="alamatLat">
        <input type="hidden" name="lokasi_lng" :value="alamatLng">

        {{-- GPS error inline (kalau permission denied / timeout) --}}
        <div x-show="gpsError" x-cloak class="mt-2 bg-orange-50 border border-orange-200 rounded-lg p-2.5 text-xs flex items-start gap-2">
          <span class="text-orange-600 flex-shrink-0">⚠️</span>
          <p class="text-orange-800" x-text="gpsError"></p>
        </div>

        {{-- Alamat terpilih tapi tanpa koordinat (alamat lama imported tanpa lat/lng) --}}
        <div x-show="alamatSelected && !alamatHasCoords" x-cloak
             class="mt-2 bg-amber-50 border border-amber-200 rounded-lg p-2.5 text-xs flex items-start gap-2">
          <span class="text-amber-600 flex-shrink-0">📍</span>
          <div class="text-amber-900">
            <p class="font-semibold">Alamat belum punya koordinat peta.</p>
            <p>Pakai <strong>Lokasi Saat Ini</strong> di kanan, atau buka
              <a href="{{ route('pelanggan.alamat.index') }}" class="underline font-semibold">Kelola Alamat</a>
              untuk update titik peta-nya.
            </p>
          </div>
        </div>

        <p class="mt-3 text-xs text-slate-500">Alamat hanya terlihat Zasha setelah order diambil.</p>
      </div>

      {{-- ═══════════════════════════════════════════════════════
           SUBMIT
           ═══════════════════════════════════════════════════════ --}}
      <div class="pt-2 space-y-3">
        <button type="submit"
                :disabled="!canSubmit"
                :class="!canSubmit
                  ? 'w-full bg-slate-300 text-slate-500 font-bold py-4 rounded-xl cursor-not-allowed flex items-center justify-center gap-2'
                  : 'w-full bg-gradient-to-r from-navy-700 to-navy-900 text-white font-bold py-4 rounded-xl hover:shadow-xl hover:shadow-navy-700/40 transition shadow-lg flex items-center justify-center gap-2'">
          <span x-show="blacklistHit">Revisi deskripsi dulu</span>
          <span x-show="!blacklistHit && !canSubmit">Lengkapi form dulu</span>
          <span x-show="canSubmit">Posting Sekarang</span>
          <svg x-show="canSubmit" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </button>
        <p class="text-center text-xs text-slate-500">
          Dengan posting kamu setuju
          <a href="{{ route('terms') }}" class="text-navy-700 underline hover:text-gold-600">Syarat &amp; Ketentuan</a>.
        </p>
      </div>

      {{-- ═══════════════════════════════════════════════════════
           MODAL — Rincian Item
           ═══════════════════════════════════════════════════════ --}}
      <div x-show="showRincian" x-cloak
           x-transition.opacity
           @keydown.escape.window="showRincian = false"
           class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4">

        <div @click.outside="showRincian = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             class="bg-white w-full sm:max-w-2xl rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[90vh] flex flex-col">

          <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
            <div>
              <h3 class="font-extrabold text-navy-800 text-lg">Rincian Item</h3>
              <p class="text-xs text-slate-500">Breakdown item (boleh lebih dari satu)</p>
            </div>
            <button type="button" @click="showRincian = false"
                    class="w-9 h-9 rounded-lg hover:bg-slate-100 flex items-center justify-center transition">
              <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>

          <div class="px-5 py-4 overflow-y-auto flex-1">
            <table class="w-full text-sm">
              <thead>
                <tr class="text-xs text-slate-500 uppercase border-b border-slate-200">
                  <th class="text-left pb-2 w-8">No</th>
                  <th class="text-left pb-2">Nama Item</th>
                  <th class="text-center pb-2 w-16">Qty</th>
                  <th class="text-right pb-2 w-32">Harga</th>
                  <th class="w-10"></th>
                </tr>
              </thead>
              <tbody>
                <template x-for="(row, idx) in rincian" :key="idx">
                  <tr class="border-b border-slate-100">
                    <td class="py-2 text-slate-400" x-text="idx+1"></td>
                    <td class="py-2 pr-2">
                      <input type="text" x-model="row.keterangan" placeholder="Cth: Rokok Surya 12"
                             class="w-full px-2 py-1.5 rounded-lg border border-slate-200 focus:border-navy-500 outline-none text-sm">
                    </td>
                    <td class="py-2 pr-2">
                      <input type="number" min="1" step="1" x-model.number="row.qty"
                             @input="recalcRow(idx)"
                             class="w-full px-2 py-1.5 rounded-lg border border-slate-200 focus:border-navy-500 outline-none text-sm text-center">
                    </td>
                    <td class="py-2 pr-2">
                      <input type="text" inputmode="numeric"
                             :value="row.hargaFormatted"
                             @input="onHargaInput($event, idx)"
                             placeholder="0"
                             class="w-full px-2 py-1.5 rounded-lg border border-slate-200 focus:border-navy-500 outline-none text-sm text-right font-semibold">
                    </td>
                    <td class="py-2 text-center">
                      <button type="button" @click="rincian.splice(idx, 1)"
                              class="w-7 h-7 rounded-lg hover:bg-red-50 text-slate-400 hover:text-red-500 inline-flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                      </button>
                    </td>
                  </tr>
                </template>
                <tr x-show="rincian.length === 0">
                  <td colspan="5" class="py-8 text-center text-sm text-slate-400">
                    Klik <strong>+ Tambah Item</strong> di bawah.
                  </td>
                </tr>
              </tbody>
              <tfoot x-show="rincian.length > 0">
                <tr class="font-bold text-navy-800">
                  <td colspan="3" class="pt-3 text-right pr-2">Total:</td>
                  <td class="pt-3 text-right">Rp <span x-text="rincianTotal.toLocaleString('id-ID')"></span></td>
                  <td></td>
                </tr>
              </tfoot>
            </table>

            <button type="button" @click="addRincianRow()"
                    class="mt-3 w-full px-4 py-2.5 rounded-xl border-2 border-dashed border-navy-300 text-navy-700 hover:bg-navy-50 hover:border-navy-500 transition text-sm font-semibold flex items-center justify-center gap-2">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
              Tambah Item
            </button>
          </div>

          <div class="px-5 py-4 border-t border-slate-100 flex gap-3 flex-shrink-0 bg-slate-50/50 rounded-b-3xl">
            <button type="button" @click="showRincian = false"
                    class="flex-1 px-4 py-3 rounded-xl border-2 border-slate-200 text-slate-600 hover:bg-slate-50 transition text-sm font-bold">
              Tutup
            </button>
            <button type="button" @click="useTotalAsBudget()"
                    :disabled="rincianTotal < 10000"
                    :class="rincianTotal < 10000
                      ? 'flex-1 px-4 py-3 rounded-xl bg-slate-200 text-slate-400 cursor-not-allowed text-sm font-bold'
                      : 'flex-1 px-4 py-3 rounded-xl bg-gradient-to-r from-gold-500 to-gold-600 text-white hover:shadow-lg transition text-sm font-bold'">
              Pakai Total (Rp <span x-text="rincianTotal.toLocaleString('id-ID')"></span>)
            </button>
          </div>
        </div>
      </div>

      {{-- Hidden input rincian — di luar modal supaya selalu ter-submit. --}}
      <input type="hidden" name="rincian" :value="rincianJson">

      {{-- ═══════════════════════════════════════════════════════
           MODAL — Metode Bayar
           ═══════════════════════════════════════════════════════ --}}
      <div x-show="showMetodeBayar" x-cloak
           x-transition.opacity
           @keydown.escape.window="showMetodeBayar = false"
           class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4">

        <div @click.outside="showMetodeBayar = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[90vh] flex flex-col">

          <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
            <div>
              <h3 class="font-extrabold text-navy-800 text-lg">Metode Bayar</h3>
              <p class="text-xs text-slate-500">Info untuk Zasha — bayar di luar app.</p>
            </div>
            <button type="button" @click="showMetodeBayar = false"
                    class="w-9 h-9 rounded-lg hover:bg-slate-100 flex items-center justify-center transition">
              <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>

          <div class="px-5 py-4 overflow-y-auto flex-1 space-y-4">

            {{-- Tunai --}}
            <div>
              <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Tunai</p>
              <button type="button" @click="setMetodeBayar('cash', '')"
                      :class="metodeBayar === 'cash'
                        ? 'w-full p-3 rounded-xl border-2 border-emerald-500 bg-emerald-50 text-left transition'
                        : 'w-full p-3 rounded-xl border-2 border-slate-200 hover:border-slate-300 text-left transition'">
                <p class="font-semibold text-navy-800 text-sm">Cash / Tunai</p>
                <p class="text-xs text-slate-500">Bayar langsung saat ketemu Zasha</p>
              </button>
            </div>

            {{-- Bank --}}
            <div>
              <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Transfer Bank</p>
              <div class="grid grid-cols-2 gap-2">
                <template x-for="bank in bankOptions" :key="bank.value">
                  <button type="button" @click="setMetodeBayar(bank.value, '')"
                          :class="metodeBayar === bank.value
                            ? 'p-3 rounded-xl border-2 border-emerald-500 bg-emerald-50 text-left transition'
                            : 'p-3 rounded-xl border-2 border-slate-200 hover:border-slate-300 text-left transition'">
                    <p class="font-semibold text-navy-800 text-sm" x-text="bank.label"></p>
                  </button>
                </template>
              </div>
            </div>

            {{-- E-money --}}
            <div>
              <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">E-Money</p>
              <div class="grid grid-cols-2 gap-2">
                <template x-for="em in emoneyOptions" :key="em.value">
                  <button type="button" @click="setMetodeBayar(em.value, '')"
                          :class="metodeBayar === em.value
                            ? 'p-3 rounded-xl border-2 border-emerald-500 bg-emerald-50 text-left transition'
                            : 'p-3 rounded-xl border-2 border-slate-200 hover:border-slate-300 text-left transition'">
                    <p class="font-semibold text-navy-800 text-sm" x-text="em.label"></p>
                  </button>
                </template>
              </div>
            </div>

            {{-- Detail (nomor rekening / nomor e-money) --}}
            <div x-show="metodeBayar !== 'cash'" x-cloak>
              <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                Nomor / Detail <span class="text-slate-400 font-normal normal-case">(opsional, untuk Zasha)</span>
              </label>
              <input type="text" x-model="metodeBayarDetail" maxlength="200"
                     placeholder="Cth: 1234567890 a.n. Nama"
                     class="w-full px-3 py-2.5 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none text-sm">
            </div>
          </div>

          <div class="px-5 py-4 border-t border-slate-100 flex-shrink-0 bg-slate-50/50 rounded-b-3xl">
            <button type="button" @click="showMetodeBayar = false"
                    class="w-full px-4 py-3 rounded-xl bg-gradient-to-r from-navy-700 to-navy-900 text-white hover:shadow-lg transition text-sm font-bold">
              Simpan
            </button>
          </div>
        </div>
      </div>

    </form>
  </div>
</section>

{{-- ============================================================
     ALPINE COMPONENT
     ============================================================ --}}
<script>
  function orderForm() {
    const BLACKLIST = ['open bo','teman tidur','teman ngobrol','teman curhat','teman jalan',
                       'esek-esek','narkoba','sabu','ganja','jaga bayi','baby sitter',
                       'senjata','pistol','airsoft'];

    const TIMEOUT_PRESETS = [{value:900,label:'15m'},{value:1800,label:'30m'},
                              {value:3600,label:'1j'},{value:7200,label:'2j'},{value:14400,label:'4j'}];

    const BANK_OPTIONS = [
      {value:'transfer_bri',      label:'BRI'},
      {value:'transfer_bca',      label:'BCA'},
      {value:'transfer_bni',      label:'BNI'},
      {value:'transfer_mandiri',  label:'Mandiri'},
    ];
    const EMONEY_OPTIONS = [
      {value:'dana',      label:'DANA'},
      {value:'shopeepay', label:'ShopeePay'},
      {value:'ovo',       label:'OVO'},
      {value:'gopay',     label:'GoPay'},
    ];

    const METODE_LABELS = {
      cash:'Tunai', transfer_bri:'BRI', transfer_bca:'BCA', transfer_bni:'BNI',
      transfer_mandiri:'Mandiri', dana:'DANA', shopeepay:'ShopeePay', ovo:'OVO',
      gopay:'GoPay', linkaja:'LinkAja',
    };

    const ICON_FALLBACK = '📋';

    return {
      // ── STATE ──
      kategoriId:        @js((string) old('kategori_id', $selectedKategoriId ?? '')),
      kategoriEmoji:     ICON_FALLBACK,
      title:             @js(old('title', '')),
      deskripsi:         @js(old('deskripsi', '')),
      showDeskripsi:     @js((bool) old('deskripsi')),
      budget:            {{ (int) old('budget', 25000) }},
      budgetSource:      'slider',  // 'slider' | 'rincian' — last-wins tracking
      timeoutSeconds:    900,
      showChips:         true,
      rincian:           [],
      showRincian:       false,
      metodeBayar:       @js(old('metode_bayar', 'cash')),
      metodeBayarDetail: @js(old('metode_bayar_detail', '')),
      showMetodeBayar:   false,
      timeoutPresets:    TIMEOUT_PRESETS,
      bankOptions:       BANK_OPTIONS,
      emoneyOptions:     EMONEY_OPTIONS,

      // ── ALAMAT STATE ──
      alamatAddress:   '',
      alamatLat:       '',
      alamatLng:       '',
      alamatLabel:     '',
      selectedSavedId: null,
      useGps:          false,
      gpsLoading:      false,
      gpsError:        '',

      // ── INIT ──
      init() {
        this.syncKategoriEmoji();
        this.$watch('kategoriId', () => this.syncKategoriEmoji());
        this.$nextTick(() => this.refreshSliderFills());
        this.$watch('budget',         () => this.refreshSliderFills());
        this.$watch('timeoutSeconds', () => this.refreshSliderFills());

        // Pre-select default alamat (atau alamat pertama). Re-submit dengan
        // validation error: prioritaskan old() values.
        @php $defaultForInit = $alamats->firstWhere('is_default', true) ?? $alamats->first(); @endphp
        const oldAlamat = @js(old('alamat'));
        const oldLat    = @js(old('lokasi_lat'));
        const oldLng    = @js(old('lokasi_lng'));
        if (oldAlamat && oldLat && oldLng) {
          this.alamatAddress = oldAlamat;
          this.alamatLat     = oldLat;
          this.alamatLng     = oldLng;
          this.alamatLabel   = 'Alamat sebelumnya';
        }
        @if ($defaultForInit)
          else {
            this.selectSavedAlamat(
              {{ (int) $defaultForInit->id }},
              @js($defaultForInit->label),
              @js($defaultForInit->alamat),
              @js((float) $defaultForInit->lokasi_lat),
              @js((float) $defaultForInit->lokasi_lng),
            );
          }
        @endif
      },

      // ── ALAMAT ACTIONS ──
      // alamatFilled = alamat terpilih + koordinat valid (numeric, bukan 0).
      // Alamat tersimpan lama bisa punya lat/lng null → blokir submit + tampil
      // banner agar user update alamat di "Kelola Alamat" atau pakai GPS.
      get alamatSelected() {
        return !!(this.alamatAddress && this.alamatAddress.length >= 5);
      },
      get alamatHasCoords() {
        const lat = parseFloat(this.alamatLat);
        const lng = parseFloat(this.alamatLng);
        return Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0;
      },
      get alamatFilled() {
        return this.alamatSelected && this.alamatHasCoords;
      },

      selectSavedAlamat(id, label, address, lat, lng) {
        this.selectedSavedId = id;
        this.useGps          = false;
        this.gpsError        = '';
        this.alamatAddress   = address || '';
        this.alamatLat       = lat || '';
        this.alamatLng       = lng || '';
        this.alamatLabel     = label || '';
      },

      async getCurrentLocation() {
        this.gpsError = '';
        if (!navigator.geolocation) {
          this.gpsError = 'Browser ini tidak mendukung GPS. Pilih alamat tersimpan.';
          return;
        }

        this.gpsLoading = true;
        try {
          const position = await new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, {
              enableHighAccuracy: true,
              timeout: 10000,
              maximumAge: 0,
            });
          });

          const lat = position.coords.latitude;
          const lng = position.coords.longitude;

          let address = '';
          try {
            const res = await fetch(`/api/places/reverse?lat=${lat}&lng=${lng}`, {
              headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
              credentials: 'same-origin',
            });
            if (res.ok) {
              const data = await res.json();
              address = data.address || '';
            }
          } catch (e) {
            console.warn('Reverse geocode failed:', e);
          }

          if (!address) {
            address = `Lokasi GPS (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
          }

          this.useGps          = true;
          this.selectedSavedId = null;
          this.alamatAddress   = address;
          this.alamatLat       = lat;
          this.alamatLng       = lng;
          this.alamatLabel     = 'Lokasi saat ini';
        } catch (e) {
          console.error('GPS error', e);
          // PositionError codes: 1=PERMISSION_DENIED, 2=POSITION_UNAVAILABLE, 3=TIMEOUT
          this.gpsError = e?.code === 1
            ? 'Izinkan akses lokasi di pengaturan browser, lalu klik lagi tombol Lokasi Saat Ini.'
            : e?.code === 3
              ? 'Timeout ambil lokasi GPS. Pastikan GPS aktif & sinyal cukup, lalu coba lagi.'
              : 'Gagal mengambil lokasi GPS. Coba pilih alamat tersimpan.';
        } finally {
          this.gpsLoading = false;
        }
      },

      syncKategoriEmoji() {
        const sel = document.querySelector('select[name="kategori_id"]');
        if (!sel) return;
        const opt  = sel.options[sel.selectedIndex];
        const icon = opt?.dataset?.icon || '';
        this.kategoriEmoji = icon.startsWith('heroicon') ? '📋' : (icon || ICON_FALLBACK);
      },

      refreshSliderFills() {
        document.querySelectorAll('input[type="range"]').forEach(el => {
          const pct = ((el.value - el.min) / (el.max - el.min)) * 100;
          el.style.setProperty('--val', pct + '%');
        });
      },

      // ── METODE BAYAR ──
      setMetodeBayar(value, detail) {
        this.metodeBayar = value;
        if (detail !== undefined) this.metodeBayarDetail = detail;
      },

      get metodeBayarLabel() {
        return METODE_LABELS[this.metodeBayar] || 'Tunai';
      },

      // ── COMPUTED ──
      get komisi()          { return Math.round(this.budget * 0.05); },
      get formattedBudget() { return new Intl.NumberFormat('id-ID').format(this.budget); },
      get formattedKomisi() { return new Intl.NumberFormat('id-ID').format(this.komisi); },
      get needsTier2()      { return this.budget > 250000; },

      get blacklistHit() {
        const h = (this.title + ' ' + this.deskripsi).toLowerCase();
        if (h.length < 3) return null;
        return BLACKLIST.find(kw => h.includes(kw)) || null;
      },

      get timeoutType()      { return this.timeoutSeconds <= 3600 ? 'singkat' : 'panjang'; },
      get formattedDuration() {
        const s = this.timeoutSeconds;
        if (s < 60)    return s + ' detik';
        if (s < 3600)  return Math.round(s/60) + ' menit';
        if (s < 86400) return (s/3600).toFixed(s%3600===0 ? 0 : 1) + ' jam';
        return Math.round(s/86400) + ' hari';
      },

      get rincianTotal() {
        return this.rincian.reduce((s,r) => s + (Number(r.nominal)||0), 0);
      },
      get rincianJson() {
        const clean = this.rincian
          .filter(r => r.keterangan.trim() !== '' && Number(r.nominal) > 0)
          .map(r => ({keterangan: r.keterangan.trim(), nominal: Number(r.nominal)}));
        return clean.length ? JSON.stringify(clean) : '';
      },

      get canSubmit() {
        if (this.blacklistHit)            return false;
        if (!this.kategoriId)             return false;
        if (this.title.trim().length < 4) return false;
        if (!this.alamatFilled)           return false;
        if (this.budget < 10000)          return false;
        return true;
      },

      // ── RINCIAN ACTIONS ──
      addRincianRow() {
        this.rincian.push({keterangan:'', qty:1, harga:0, hargaFormatted:'', nominal:0});
      },

      recalcRow(idx) {
        const row = this.rincian[idx];
        const qty = Math.max(1, Number(row.qty) || 1);
        row.qty = qty;
        row.nominal = qty * (Number(row.harga) || 0);
        this.autoApplyRincianToBudget();
      },

      onHargaInput(ev, idx) {
        const raw = ev.target.value.replace(/\D+/g, '');
        const num = raw === '' ? 0 : parseInt(raw, 10);
        const row = this.rincian[idx];
        row.harga          = num;
        row.hargaFormatted = num === 0 ? '' : new Intl.NumberFormat('id-ID').format(num);
        ev.target.value    = row.hargaFormatted;
        row.qty = Math.max(1, Number(row.qty) || 1);
        row.nominal = row.qty * num;
        this.autoApplyRincianToBudget();
      },

      // Last-wins: kalau user edit rincian dan totalnya valid, langsung
      // override budget. Geser slider akan override balik (lihat @input slider).
      autoApplyRincianToBudget() {
        const t = this.rincianTotal;
        if (t >= 10000 && t <= 1000000) {
          this.budget = t;
          this.budgetSource = 'rincian';
        }
      },

      useTotalAsBudget() {
        const t = this.rincianTotal;
        if (t < 10000) return;
        this.budget = Math.min(1000000, Math.max(10000, t));
        this.budgetSource = 'rincian';
        this.showRincian = false;
      },

      prepareSubmit(ev) {
        if (!this.canSubmit) { ev.preventDefault(); return false; }
      },
    };
  }
</script>

<script>
  document.addEventListener('input', e => {
    if (e.target.type === 'range') {
      const pct = ((e.target.value - e.target.min) / (e.target.max - e.target.min)) * 100;
      e.target.style.setProperty('--val', pct + '%');
    }
  });
</script>

<style>
  [x-cloak] { display: none !important; }
  input[type="range"].slider-budget {
    background: linear-gradient(to right, #c9a227 0%, #c9a227 var(--val,0%), #e2e8f0 var(--val,0%), #e2e8f0 100%);
  }
  input[type="range"].slider-budget::-webkit-slider-thumb {
    -webkit-appearance: none; appearance: none;
    width: 24px; height: 24px; border-radius: 50%;
    background: white; border: 3px solid #c9a227;
    cursor: pointer; box-shadow: 0 2px 6px rgba(0,0,0,.15);
  }
  input[type="range"].slider-budget::-moz-range-thumb {
    width: 24px; height: 24px; border-radius: 50%;
    background: white; border: 3px solid #c9a227; cursor: pointer;
  }
  input[type="range"].slider-timeout {
    background: linear-gradient(to right, #10b981 0%, #10b981 var(--val,0%), #e2e8f0 var(--val,0%), #e2e8f0 100%);
  }
  input[type="range"].slider-timeout::-webkit-slider-thumb {
    -webkit-appearance: none; appearance: none;
    width: 22px; height: 22px; border-radius: 50%;
    background: white; border: 3px solid #10b981;
    cursor: pointer; box-shadow: 0 2px 6px rgba(0,0,0,.15);
  }
  input[type="range"].slider-timeout::-moz-range-thumb {
    width: 22px; height: 22px; border-radius: 50%;
    background: white; border: 3px solid #10b981; cursor: pointer;
  }
</style>

@endsection
