@extends('layouts.public')

@section('title', 'Posting Order — Zasha.online')
@section('description', 'Posting kebutuhan kamu, atur sendiri budget-nya. Zasha lokal yang siap bantu.')

@section('content')

{{--
  Form Posting Order v3 — reorder + rincian card terpisah + alamat dropdown.

  Urutan section (FINAL LOCK):
    1. Kategori   — dropdown + icon dinamis
    2. Detail     — title (singkat) + deskripsi (panjang)
    3. Budget     — magic slider 10rb-1jt + tier preset chips
    4. Rincian    — card prominent opsional (nota kasir)
    5. Batas Waktu — timeout slider 5m-4h + preset chips
    6. Alamat     — radio pilih dari alamat tersimpan

  State Alpine (orderForm):
    kategoriId, title, deskripsi, alamatId, budget, rincian[],
    timeoutSeconds, showRincianModal, blacklistHit, canSubmit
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

  {{-- ============================================================
       FORM CONTENT
       ============================================================ --}}
  <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">

    {{-- Flash error --}}
    @if (session('error'))
      @php
        $errMsg       = (string) session('error');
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
           SECTION 1 — Kategori
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">1</span>
            Kategori <span class="text-red-500">*</span>
          </span>
        </label>
        <div class="relative">
          <select name="kategori_id" x-model="kategoriId" required
                  class="appearance-none w-full pl-12 pr-10 py-3.5 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none bg-white text-sm font-medium">
            <option value="">— Pilih kategori jasa —</option>
            @foreach ($kategoris as $k)
              <option value="{{ $k->id }}"
                      data-icon="{{ $k->icon ?? '' }}"
                      {{ old('kategori_id') == $k->id ? 'selected' : '' }}>
                {{ $k->nama }}{{ $k->is_sensitif ? ' (verifikasi tier 2)' : '' }}
              </option>
            @endforeach
          </select>
          {{-- Icon prefix —rendered via Alpine (emoji) or fallback --}}
          <div class="absolute left-3 top-1/2 -translate-y-1/2 w-7 h-7 rounded-md bg-gradient-to-br from-navy-100 to-gold-50 flex items-center justify-center pointer-events-none overflow-hidden">
            <span x-text="kategoriEmoji" class="text-base leading-none"></span>
          </div>
          <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </div>
        <p class="mt-1.5 text-xs text-slate-500">Pilih sesuai jenis jasa yang kamu butuhkan.</p>
      </div>

      {{-- ═══════════════════════════════════════════════════════
           SECTION 2 — Detail Order (title + deskripsi)
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">2</span>
            Detail Order <span class="text-red-500">*</span>
          </span>
        </label>

        <input type="text" name="title" x-model="title" maxlength="100" required minlength="4"
               placeholder="Judul singkat (cth: Beli rokok + nasi padang)"
               value="{{ old('title') }}"
               :class="blacklistHit
                 ? 'w-full px-4 py-3 rounded-t-xl border-2 border-orange-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-100 transition outline-none text-sm font-semibold'
                 : 'w-full px-4 py-3 rounded-t-xl border-2 border-slate-200 border-b-slate-100 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none text-sm font-semibold'">

        <textarea name="deskripsi" x-model="deskripsi" rows="3" required minlength="5" maxlength="1000"
                  placeholder="Detail lengkap: ukuran, warna, merk, patokan, dll."
                  :class="blacklistHit
                    ? 'w-full px-4 py-3 rounded-b-xl border-2 border-t-0 border-orange-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-100 transition outline-none resize-none text-sm'
                    : 'w-full px-4 py-3 rounded-b-xl border-2 border-t-0 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none resize-none text-sm'">{{ old('deskripsi') }}</textarea>

        <div x-show="blacklistHit" x-cloak class="mt-2 bg-orange-50 border border-orange-200 rounded-lg p-3 text-xs flex items-start gap-2">
          <span class="text-orange-600 flex-shrink-0">⚠️</span>
          <div>
            <p class="font-semibold text-orange-900">Kata berisiko terdeteksi: "<span x-text="blacklistHit"></span>"</p>
            <p class="text-orange-800 mt-0.5">Coba revisi pakai kata yang lebih netral.</p>
          </div>
        </div>
        <div x-show="!blacklistHit" class="flex justify-between mt-1.5 text-xs text-slate-500">
          <span>Judul min 4 karakter, deskripsi min 5.</span>
          <span x-text="deskripsi.length + '/1000'"></span>
        </div>
      </div>

      {{-- ═══════════════════════════════════════════════════════
           SECTION 3 — Budget slider
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">3</span>
            Budget <span class="text-red-500">*</span>
          </span>
        </label>

        {{-- Display --}}
        <div class="bg-gradient-to-br from-navy-700 to-navy-900 rounded-2xl p-5 text-white mb-3 shadow-lg shadow-navy-700/30">
          <p class="text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Budget kamu</p>
          <p class="text-3xl sm:text-4xl font-extrabold">Rp <span x-text="formattedBudget">0</span></p>
          <p class="text-xs mt-1.5 opacity-75">
            Komisi platform 5%: Rp <span x-text="formattedKomisi">0</span>
            <span class="opacity-60">(dibayar zasha)</span>
          </p>
        </div>

        <input type="range" min="10000" max="1000000" step="5000"
               x-model.number="budget"
               class="w-full h-2 rounded-full appearance-none cursor-pointer slider-budget mb-3">
        <div class="flex justify-between text-xs text-slate-500 mb-3">
          <span>Rp 10rb</span><span>Rp 1jt</span>
        </div>

        {{-- Tier preset chips --}}
        <div class="grid grid-cols-4 gap-2">
          <template x-for="p in budgetPresets" :key="p.value">
            <button type="button" @click="budget = p.value"
                    :class="budget === p.value
                      ? 'border-2 border-gold-500 bg-gold-50 text-gold-900 font-bold'
                      : 'border-2 border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                    class="py-2 rounded-lg transition text-xs" x-text="p.label"></button>
          </template>
        </div>

        <input type="hidden" name="budget" :value="budget">

        <div x-show="needsTier2" x-cloak class="mt-3 bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3 rounded-r-lg text-xs">
          <strong>⚠️ Order ini butuh akun Tier 2.</strong> Budget di atas batas standar — perlu verifikasi dokumen sebelum order diproses.
        </div>
      </div>

      {{-- ═══════════════════════════════════════════════════════
           SECTION 4 — Rincian (card prominent, opsional)
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">4</span>
            Rincian Item
            <span class="text-xs font-normal text-slate-400">(opsional)</span>
          </span>
        </label>

        <button type="button" @click="openRincianModal()"
                class="w-full rounded-2xl border-2 transition p-5 text-left group"
                :class="rincian.length > 0
                  ? 'border-gold-400 bg-gold-50 hover:border-gold-500'
                  : 'border-dashed border-slate-300 bg-slate-50 hover:border-gold-400 hover:bg-gold-50/50'">
          <div class="flex items-center gap-4">
            {{-- Icon --}}
            <div class="w-12 h-12 rounded-xl flex-shrink-0 flex items-center justify-center shadow-sm"
                 :class="rincian.length > 0 ? 'bg-gradient-to-br from-gold-400 to-gold-600' : 'bg-gradient-to-br from-slate-200 to-slate-300 group-hover:from-gold-300 group-hover:to-gold-500'">
              <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            </div>
            {{-- Label --}}
            <div class="flex-1 min-w-0">
              <p class="font-bold text-sm"
                 :class="rincian.length > 0 ? 'text-gold-900' : 'text-slate-700 group-hover:text-gold-800'">
                RINCIAN ITEM
              </p>
              <p class="text-xs mt-0.5"
                 :class="rincian.length > 0 ? 'text-gold-700' : 'text-slate-500'">
                <span x-show="rincian.length === 0">Detail belanja seperti nota kasir — opsional, tapi membantu Zasha</span>
                <span x-show="rincian.length > 0"
                      x-text="rincian.length + ' item · Rp ' + formattedRincianTotal"></span>
              </p>
            </div>
            {{-- Chevron --}}
            <svg class="w-5 h-5 flex-shrink-0 transition"
                 :class="rincian.length > 0 ? 'text-gold-600' : 'text-slate-400 group-hover:text-gold-500'"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
          </div>
        </button>

        <input type="hidden" name="rincian" :value="rincianJson">
      </div>

      {{-- ═══════════════════════════════════════════════════════
           SECTION 5 — Batas Waktu
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">5</span>
            Batas Waktu <span class="text-red-500">*</span>
          </span>
        </label>

        <div class="bg-slate-50 rounded-2xl p-4 border-2 border-slate-100">
          <div class="flex items-baseline justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase">Kedaluwarsa dalam:</span>
            <span class="text-2xl font-extrabold text-navy-800" x-text="formattedDuration">15 menit</span>
          </div>
          <input type="range" min="300" max="14400" step="300"
                 x-model.number="timeoutSeconds"
                 class="w-full h-2 rounded-full appearance-none cursor-pointer slider-timeout mb-2">
          <div class="flex justify-between text-xs text-slate-500 mb-3"><span>5 menit</span><span>4 jam</span></div>
          <div class="grid grid-cols-5 gap-2">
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
        <input type="hidden" name="timeout_at" :value="timeoutAt">
      </div>

      {{-- ═══════════════════════════════════════════════════════
           SECTION 6 — Alamat (dropdown dari tersimpan)
           ═══════════════════════════════════════════════════════ --}}
      <div>
        <div class="flex items-center justify-between mb-2">
          <label class="text-sm font-bold text-navy-800">
            <span class="inline-flex items-center gap-2">
              <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">6</span>
              Alamat Tujuan <span class="text-red-500">*</span>
            </span>
          </label>
          <a href="{{ route('pelanggan.alamat.index') }}"
             class="text-xs font-semibold text-navy-700 hover:text-navy-900 inline-flex items-center gap-1 transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
            Kelola Alamat
          </a>
        </div>

        <div class="space-y-2">
          @foreach ($alamats as $al)
            <label class="flex items-start gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition
                          {{ old('alamat_id', $al->is_default ? $al->id : '') == $al->id
                             ? 'border-navy-500 bg-navy-50'
                             : 'border-slate-200 hover:border-navy-300' }}">
              <input type="radio" name="alamat_id" value="{{ $al->id }}" required
                     x-model="alamatId"
                     {{ old('alamat_id', $al->is_default ? $al->id : '') == $al->id ? 'checked' : '' }}
                     class="mt-0.5 w-4 h-4 text-navy-600 border-slate-300 focus:ring-navy-200">
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                  <span class="text-sm font-bold text-navy-800">{{ $al->label }}</span>
                  @if ($al->is_default)
                    <span class="px-1.5 py-0.5 rounded-full bg-navy-100 text-navy-600 text-[10px] font-bold uppercase">Default</span>
                  @endif
                </div>
                <p class="text-xs text-slate-600 mt-0.5 leading-snug">{{ $al->alamat }}</p>
              </div>
            </label>
          @endforeach
        </div>

        <p class="mt-2 text-xs text-slate-500">
          Alamat hanya terlihat Zasha setelah order diambil.
          <a href="{{ route('pelanggan.alamat.index') }}" class="text-navy-700 underline">Tambah atau ubah alamat</a>.
        </p>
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
          <span x-show="canSubmit">Posting Order Sekarang</span>
          <svg x-show="canSubmit" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </button>
        <p class="text-center text-xs text-slate-500">
          Dengan posting kamu setuju
          <a href="{{ route('terms') }}" class="text-navy-700 underline hover:text-gold-600">Syarat &amp; Ketentuan</a>.
        </p>
      </div>

      {{-- ═══════════════════════════════════════════════════════
           MODAL — Rincian
           ═══════════════════════════════════════════════════════ --}}
      <div x-show="showRincianModal" x-cloak
           x-transition.opacity
           @keydown.escape.window="closeRincianModal()"
           class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4">

        <div @click.outside="closeRincianModal()"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             class="bg-white w-full sm:max-w-2xl rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[90vh] flex flex-col">

          <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
            <div>
              <h3 class="font-extrabold text-navy-800 text-lg">Rincian Order</h3>
              <p class="text-xs text-slate-500">Breakdown item + nominal (seperti nota kasir)</p>
            </div>
            <button type="button" @click="closeRincianModal()"
                    class="w-9 h-9 rounded-lg hover:bg-slate-100 flex items-center justify-center transition">
              <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>

          <div class="px-5 py-4 overflow-y-auto flex-1">
            <table class="w-full text-sm">
              <thead>
                <tr class="text-xs text-slate-500 uppercase border-b border-slate-200">
                  <th class="text-left pb-2 w-8">No</th>
                  <th class="text-left pb-2">Keterangan</th>
                  <th class="text-right pb-2 w-32">Nominal</th>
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
                      <input type="text" inputmode="numeric"
                             :value="row.nominalFormatted"
                             @input="onNominalInput($event, idx)"
                             placeholder="0"
                             class="w-full px-2 py-1.5 rounded-lg border border-slate-200 focus:border-navy-500 outline-none text-sm text-right font-semibold">
                    </td>
                    <td class="py-2 text-center">
                      <button type="button" @click="removeRincian(idx)"
                              class="w-7 h-7 rounded-lg hover:bg-red-50 text-slate-400 hover:text-red-500 inline-flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                      </button>
                    </td>
                  </tr>
                </template>
                <tr x-show="rincian.length === 0">
                  <td colspan="4" class="py-8 text-center text-sm text-slate-400">
                    Klik <strong>+ Tambah Item</strong> di bawah.
                  </td>
                </tr>
              </tbody>
              <tfoot x-show="rincian.length > 0">
                <tr class="font-bold text-navy-800">
                  <td colspan="2" class="pt-3 text-right pr-2">Total:</td>
                  <td class="pt-3 text-right">Rp <span x-text="formattedRincianTotal"></span></td>
                  <td></td>
                </tr>
              </tfoot>
            </table>

            <button type="button" @click="addRincian()"
                    class="mt-3 w-full px-4 py-2.5 rounded-xl border-2 border-dashed border-navy-300 text-navy-700 hover:bg-navy-50 hover:border-navy-500 transition text-sm font-semibold flex items-center justify-center gap-2">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
              Tambah Item
            </button>
          </div>

          <div class="px-5 py-4 border-t border-slate-100 flex gap-3 flex-shrink-0 bg-slate-50/50 rounded-b-3xl">
            <button type="button" @click="closeRincianModal()"
                    class="flex-1 px-4 py-3 rounded-xl border-2 border-slate-200 text-slate-600 hover:bg-slate-50 transition text-sm font-bold">
              Tutup
            </button>
            <button type="button" @click="useTotalAsBudget()"
                    :disabled="rincianTotal < 10000"
                    :class="rincianTotal < 10000
                      ? 'flex-1 px-4 py-3 rounded-xl bg-slate-200 text-slate-400 cursor-not-allowed text-sm font-bold'
                      : 'flex-1 px-4 py-3 rounded-xl bg-gradient-to-r from-gold-500 to-gold-600 text-white hover:shadow-lg transition text-sm font-bold'">
              Pakai Total sebagai Budget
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

    const BUDGET_PRESETS  = [{value:25000,label:'Rp 25rb'},{value:100000,label:'Rp 100rb'},
                              {value:250000,label:'Rp 250rb'},{value:500000,label:'Rp 500rb'}];
    const TIMEOUT_PRESETS = [{value:900,label:'15m'},{value:1800,label:'30m'},
                              {value:3600,label:'1j'},{value:7200,label:'2j'},{value:14400,label:'4j'}];

    // Emoji fallback untuk heroicon (client-side tidak bisa render Blade icons)
    const ICON_FALLBACK = '📋';

    return {
      // ── STATE ──
      kategoriId:      @js(old('kategori_id', '')),
      kategoriEmoji:   ICON_FALLBACK,
      title:           @js(old('title', '')),
      deskripsi:       @js(old('deskripsi', '')),
      alamatId:        @js(old('alamat_id', '')),
      budget:          {{ (int) old('budget', 25000) }},
      timeoutSeconds:  900,
      rincian:         [],
      showRincianModal: false,
      budgetPresets:   BUDGET_PRESETS,
      timeoutPresets:  TIMEOUT_PRESETS,

      // ── INIT ──
      init() {
        this.syncKategoriEmoji();
        this.$watch('kategoriId', () => this.syncKategoriEmoji());
        this.$nextTick(() => this.refreshSliderFills());
        this.$watch('budget',         () => this.refreshSliderFills());
        this.$watch('timeoutSeconds', () => this.refreshSliderFills());
      },

      syncKategoriEmoji() {
        const sel = document.querySelector('select[name="kategori_id"]');
        if (!sel) return;
        const opt  = sel.options[sel.selectedIndex];
        const icon = opt?.dataset?.icon || '';
        // Heroicons cannot render as text — show generic emoji instead.
        // The actual SVG icon is rendered server-side via <x-cat-icon> (kategori list pages).
        this.kategoriEmoji = icon.startsWith('heroicon') ? '📋' : (icon || ICON_FALLBACK);
      },

      refreshSliderFills() {
        document.querySelectorAll('input[type="range"]').forEach(el => {
          const pct = ((el.value - el.min) / (el.max - el.min)) * 100;
          el.style.setProperty('--val', pct + '%');
        });
      },

      // ── COMPUTED ──
      get komisi()             { return Math.round(this.budget * 0.05); },
      get formattedBudget()    { return new Intl.NumberFormat('id-ID').format(this.budget); },
      get formattedKomisi()    { return new Intl.NumberFormat('id-ID').format(this.komisi); },
      get needsTier2()         { return this.budget > 250000; },

      get blacklistHit() {
        const h = (this.title + ' ' + this.deskripsi).toLowerCase();
        if (h.length < 3) return null;
        return BLACKLIST.find(kw => h.includes(kw)) || null;
      },

      get timeoutType()        { return this.timeoutSeconds <= 3600 ? 'singkat' : 'panjang'; },
      get formattedDuration() {
        const s = this.timeoutSeconds;
        if (s < 60)    return s + ' detik';
        if (s < 3600)  return Math.round(s/60) + ' menit';
        if (s < 86400) return (s/3600).toFixed(s%3600===0 ? 0 : 1) + ' jam';
        return Math.round(s/86400) + ' hari';
      },
      get timeoutAt() {
        const d = new Date(Date.now() + this.timeoutSeconds * 1000);
        const p = n => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth()+1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
      },

      get rincianTotal()       { return this.rincian.reduce((s,r) => s + (Number(r.nominal)||0), 0); },
      get formattedRincianTotal() { return new Intl.NumberFormat('id-ID').format(this.rincianTotal); },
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
        if (this.deskripsi.trim().length < 5) return false;
        if (!this.alamatId)               return false;
        if (this.budget < 10000)          return false;
        return true;
      },

      // ── RINCIAN MODAL ──
      openRincianModal() {
        if (this.rincian.length === 0) this.addRincian();
        this.showRincianModal = true;
      },
      closeRincianModal() { this.showRincianModal = false; },
      addRincian()        { this.rincian.push({keterangan:'', nominal:0, nominalFormatted:''}); },
      removeRincian(idx)  { this.rincian.splice(idx, 1); },
      onNominalInput(ev, idx) {
        const raw = ev.target.value.replace(/\D+/g, '');
        const num = raw === '' ? 0 : parseInt(raw, 10);
        this.rincian[idx].nominal         = num;
        this.rincian[idx].nominalFormatted = num === 0 ? '' : new Intl.NumberFormat('id-ID').format(num);
        ev.target.value = this.rincian[idx].nominalFormatted;
      },
      useTotalAsBudget() {
        const t = this.rincianTotal;
        if (t < 10000) return;
        this.budget = Math.min(1000000, Math.max(10000, t));
        this.closeRincianModal();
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
