@extends('layouts.public')

@section('title', 'Posting Order — Zasha.online')
@section('description', 'Posting kebutuhan kamu, atur sendiri budget-nya. Zasha lokal yang siap bantu.')

@section('content')

{{--
  Form Posting Order v2 — rebuild sesuai prototype React JSX.
  Stack: Tailwind utility + Alpine.js single-component (orderForm).

  Brand palette:
    - Navy primary  : #1f2f65 (tailwind navy-700/800)
    - Gold accent   : #c9a227 (tailwind gold-600)

  State client-side (Alpine):
    kategoriId, title, deskripsi, alamat, budget, rincian[],
    timeoutType, timeoutSeconds, showRincianModal, blacklistHit

  Submit guard: tombol disabled kalau form belum lengkap ATAU ada blacklist hit.
--}}

@php
    // Pre-fill nilai dari old() saat redirect-back atau dari profil pelanggan.
    $alamatDefault = old('alamat', $pelanggan->alamat_default ?? '');
@endphp

<section class="min-h-screen pb-12 bg-gradient-to-br from-navy-50/60 via-white to-gold-50/40">

  {{-- ============================================================
       1) HERO HEADER — navy gradient
       ============================================================ --}}
  <div class="relative bg-gradient-to-br from-navy-800 via-navy-700 to-navy-900 text-white pt-24 pb-12 px-4 sm:px-6 lg:px-8 overflow-hidden">
    {{-- Decorative blobs --}}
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
       2) FORM CONTENT
       ============================================================ --}}
  <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">

    {{-- Flash error --}}
    @if (session('error'))
      @php
        $errMsg = (string) session('error');
        $isModerasiError = str_contains($errMsg, 'kata terlarang') || str_contains($errMsg, 'ditolak');
      @endphp
      @if ($isModerasiError)
        <div class="bg-orange-50 border-l-4 border-orange-500 rounded-r-lg mb-5 overflow-hidden">
          <div class="p-4 flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-orange-100 flex items-center justify-center flex-shrink-0">
              <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div class="flex-1 text-sm">
              <p class="font-bold text-orange-900 mb-1">Order Belum Bisa Diposting</p>
              <p class="text-orange-800 leading-relaxed">{{ $errMsg }}</p>
            </div>
          </div>
        </div>
      @else
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
          {{ $errMsg }}
        </div>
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

      {{-- ===================================================
           SECTION 1 — Kategori dengan icon
           =================================================== --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">1</span>
            Kategori
            <span class="text-red-500">*</span>
          </span>
        </label>
        <div class="relative">
          <select name="kategori_id" x-model="kategoriId" required
                  class="appearance-none w-full pl-12 pr-10 py-3.5 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none bg-white text-sm font-medium">
            <option value="">— Pilih kategori jasa —</option>
            @foreach ($kategoris as $k)
              <option value="{{ $k->id }}"
                      data-icon="{{ $k->icon }}"
                      data-sensitif="{{ $k->is_sensitif ? '1' : '0' }}"
                      {{ old('kategori_id') == $k->id ? 'selected' : '' }}>
                {{ $k->nama }}{{ $k->is_sensitif ? ' (verifikasi tier 2)' : '' }}
              </option>
            @endforeach
          </select>
          {{-- Icon prefix --}}
          <div class="absolute left-3 top-1/2 -translate-y-1/2 w-7 h-7 rounded-md bg-gradient-to-br from-navy-100 to-gold-50 flex items-center justify-center text-base pointer-events-none">
            <span x-text="kategoriIcon || '📋'"></span>
          </div>
          {{-- Chevron --}}
          <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </div>
        <p class="mt-1.5 text-xs text-slate-500">Pilih sesuai jenis jasa yang kamu butuhkan.</p>
      </div>

      {{-- ===================================================
           SECTION 2 — Title + Description gabung
           =================================================== --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">2</span>
            Detail Order
            <span class="text-red-500">*</span>
          </span>
        </label>

        {{-- Title --}}
        <input type="text" name="title" x-model="title" maxlength="100" required minlength="4"
               placeholder="Judul singkat (cth: Beli rokok + nasi padang)"
               value="{{ old('title') }}"
               :class="blacklistHit
                 ? 'w-full px-4 py-3 rounded-t-xl border-2 border-orange-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-100 transition outline-none text-sm font-semibold'
                 : 'w-full px-4 py-3 rounded-t-xl border-2 border-slate-200 border-b-slate-100 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none text-sm font-semibold'">

        {{-- Description --}}
        <textarea name="deskripsi" x-model="deskripsi" rows="3" required minlength="5" maxlength="1000"
                  placeholder="Detail lengkap: ukuran, warna, merk, patokan, dll."
                  :class="blacklistHit
                    ? 'w-full px-4 py-3 rounded-b-xl border-2 border-t-0 border-orange-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-100 transition outline-none resize-none text-sm'
                    : 'w-full px-4 py-3 rounded-b-xl border-2 border-t-0 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none resize-none text-sm'">{{ old('deskripsi') }}</textarea>

        {{-- Blacklist warning --}}
        <div x-show="blacklistHit" x-cloak class="mt-2 bg-orange-50 border border-orange-200 rounded-lg p-3 text-xs">
          <div class="flex items-start gap-2">
            <span class="text-orange-600 text-base flex-shrink-0">⚠️</span>
            <div class="flex-1">
              <p class="font-semibold text-orange-900">Kata berisiko terdeteksi: "<span x-text="blacklistHit"></span>"</p>
              <p class="text-orange-800 mt-0.5">Coba revisi pakai kata yang lebih netral.</p>
            </div>
          </div>
        </div>

        <div x-show="!blacklistHit" class="flex justify-between mt-1.5 text-xs text-slate-500">
          <span>Judul min 4, deskripsi min 5 karakter.</span>
          <span x-text="deskripsi.length + '/1000'"></span>
        </div>
      </div>

      {{-- ===================================================
           SECTION 3 — Alamat (autocomplete + default)
           =================================================== --}}
      @php $gmapsKey = \App\Models\Setting::get('google_maps.api_key'); @endphp
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">3</span>
            Alamat Tujuan
            <span class="text-red-500">*</span>
          </span>
        </label>

        @if ($gmapsKey)
          <input id="alamat-autocomplete" type="text"
                 placeholder="Ketik nama jalan / desa / patokan…"
                 value="{{ $alamatDefault }}"
                 autocomplete="off"
                 class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none text-sm">
          <textarea name="alamat" id="alamat-detail" x-model="alamat" rows="2" required minlength="5" maxlength="500"
                    placeholder="Patokan tambahan (cth: Rumah cat hijau, dekat masjid)"
                    class="w-full mt-2 px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none resize-none text-sm">{{ $alamatDefault }}</textarea>
          <input type="hidden" name="lokasi_lat" id="lokasi_lat" value="{{ old('lokasi_lat') }}">
          <input type="hidden" name="lokasi_lng" id="lokasi_lng" value="{{ old('lokasi_lng') }}">
          <p class="mt-1.5 text-xs">
            <span id="lokasi-status" class="text-amber-600">📍 Pilih dari saran agar lokasi presisi.</span>
          </p>
        @else
          <textarea name="alamat" x-model="alamat" rows="3" required minlength="5" maxlength="500"
                    placeholder="Jl. Mawar no 12, Krajan, Bangsalsari, Jember"
                    class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none resize-none text-sm">{{ $alamatDefault }}</textarea>
          <p class="mt-1.5 text-xs text-slate-500">Patokan + nama kecamatan/desa.</p>
        @endif

        @if (! empty($pelanggan->alamat_default))
          <button type="button" @click="useAlamatDefault(@js($pelanggan->alamat_default))"
                  class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-navy-700 hover:text-navy-900 transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Pakai alamat default
          </button>
        @endif
      </div>

      {{-- ===================================================
           SECTION 4 — Magic Budget Slider + Tier Preset Chips
           =================================================== --}}
      <div>
        <div class="flex items-center justify-between mb-2">
          <label class="text-sm font-bold text-navy-800">
            <span class="inline-flex items-center gap-2">
              <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">4</span>
              Budget
              <span class="text-red-500">*</span>
            </span>
          </label>
          {{-- Rincian button --}}
          <button type="button" @click="openRincianModal()"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gold-50 border border-gold-200 text-gold-700 hover:bg-gold-100 transition text-xs font-bold">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <span x-text="rincian.length > 0 ? `Rincian (${rincian.length})` : 'Rincian'"></span>
          </button>
        </div>

        {{-- Display besar --}}
        <div class="bg-gradient-to-br from-navy-700 to-navy-900 rounded-2xl p-5 text-white mb-3 shadow-lg shadow-navy-700/30">
          <p class="text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Budget kamu</p>
          <p class="text-3xl sm:text-4xl font-extrabold">
            Rp <span x-text="formattedBudget">0</span>
          </p>
          <p class="text-xs mt-1.5 opacity-75">
            Komisi platform 5%: Rp <span x-text="formattedKomisi">0</span>
            <span class="opacity-60">(dibayar zasha)</span>
          </p>
        </div>

        {{-- Slider --}}
        <input type="range" min="10000" max="1000000" step="5000"
               x-model.number="budget"
               class="w-full h-2 rounded-full appearance-none cursor-pointer slider-budget mb-3">

        <div class="flex justify-between text-xs text-slate-500 mb-3">
          <span>Rp 10rb</span>
          <span>Rp 1jt</span>
        </div>

        {{-- Tier preset chips --}}
        <div class="grid grid-cols-4 gap-2">
          <template x-for="preset in budgetPresets" :key="preset.value">
            <button type="button" @click="budget = preset.value"
                    :class="budget === preset.value
                      ? 'border-2 border-gold-500 bg-gold-50 text-gold-900 font-bold'
                      : 'border-2 border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                    class="px-2 py-2 rounded-lg transition text-xs">
              <span x-text="preset.label"></span>
            </button>
          </template>
        </div>

        <input type="hidden" name="budget" :value="budget">

        {{-- Tier 2 warning --}}
        <div x-show="needsTier2" x-cloak class="mt-3 bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3 rounded-r-lg text-xs">
          <strong>⚠️ Order ini butuh akun Tier 2.</strong>
          Karena budget di atas batas standar, kamu perlu upload dokumen verifikasi sebelum order diproses.
        </div>
      </div>

      {{-- ===================================================
           SECTION 5 — Timeout slider + preset chips
           =================================================== --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          <span class="inline-flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-navy-100 text-navy-700 flex items-center justify-center text-sm font-bold">5</span>
            Batas Waktu
            <span class="text-red-500">*</span>
          </span>
        </label>

        <div class="bg-slate-50 rounded-2xl p-4 border-2 border-slate-100">
          <div class="flex items-baseline justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase">Order kedaluwarsa dalam:</span>
            <span class="text-2xl font-extrabold text-navy-800" x-text="formattedDuration">15 menit</span>
          </div>

          {{-- Slider 5m – 4h (300s – 14400s), step 5m (300s) --}}
          <input type="range" min="300" max="14400" step="300"
                 x-model.number="timeoutSeconds"
                 class="w-full h-2 rounded-full appearance-none cursor-pointer slider-timeout mb-2">

          <div class="flex justify-between text-xs text-slate-500 mb-3">
            <span>5 menit</span>
            <span>4 jam</span>
          </div>

          {{-- Preset chips --}}
          <div class="grid grid-cols-5 gap-2">
            <template x-for="preset in timeoutPresets" :key="preset.value">
              <button type="button" @click="timeoutSeconds = preset.value"
                      :class="timeoutSeconds === preset.value
                        ? 'border-2 border-emerald-500 bg-emerald-50 text-emerald-900 font-bold'
                        : 'border-2 border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                      class="px-1.5 py-2 rounded-lg transition text-xs">
                <span x-text="preset.label"></span>
              </button>
            </template>
          </div>
        </div>

        {{-- Hidden inputs --}}
        <input type="hidden" name="timeout_type" :value="timeoutType">
        <input type="hidden" name="timeout_at" :value="timeoutAt">
      </div>

      {{-- ===================================================
           SUBMIT
           =================================================== --}}
      <div class="pt-2 space-y-3">
        <button type="submit"
                :disabled="!canSubmit"
                :class="!canSubmit
                  ? 'w-full bg-slate-300 text-slate-500 font-bold py-4 rounded-xl cursor-not-allowed flex items-center justify-center gap-2'
                  : 'w-full bg-gradient-to-r from-navy-700 to-navy-900 text-white font-bold py-4 rounded-xl hover:shadow-xl hover:shadow-navy-700/40 transition shadow-lg shadow-navy-700/20 flex items-center justify-center gap-2'">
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

      {{-- Hidden rincian payload (JSON) --}}
      <input type="hidden" name="rincian" :value="rincianJson">

      {{-- ===================================================
           MODAL — Rincian
           =================================================== --}}
      <div x-show="showRincianModal" x-cloak
           x-transition.opacity
           @keydown.escape.window="closeRincianModal()"
           class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4">

        <div @click.outside="closeRincianModal()"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             class="bg-white w-full sm:max-w-2xl rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[90vh] flex flex-col">

          {{-- Header --}}
          <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
            <div>
              <h3 class="font-extrabold text-navy-800 text-lg">Rincian Order</h3>
              <p class="text-xs text-slate-500">Breakdown item + nominal</p>
            </div>
            <button type="button" @click="closeRincianModal()"
                    class="w-9 h-9 rounded-lg hover:bg-slate-100 flex items-center justify-center transition">
              <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>

          {{-- Body — table rincian --}}
          <div class="px-5 py-4 overflow-y-auto flex-1">
            <div class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead>
                  <tr class="text-xs text-slate-500 uppercase border-b border-slate-200">
                    <th class="text-left pb-2 w-10">No</th>
                    <th class="text-left pb-2">Keterangan</th>
                    <th class="text-right pb-2 w-32">Nominal</th>
                    <th class="text-center pb-2 w-12">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <template x-for="(row, idx) in rincian" :key="idx">
                    <tr class="border-b border-slate-100">
                      <td class="py-2 text-slate-500" x-text="idx + 1"></td>
                      <td class="py-2 pr-2">
                        <input type="text" x-model="row.keterangan"
                               placeholder="Cth: Rokok Surya 12"
                               class="w-full px-2 py-1.5 rounded-lg border border-slate-200 focus:border-navy-600 focus:ring-1 focus:ring-navy-100 transition outline-none text-sm">
                      </td>
                      <td class="py-2 pr-2">
                        <input type="text" inputmode="numeric"
                               :value="row.nominalFormatted"
                               @input="onNominalInput($event, idx)"
                               placeholder="0"
                               class="w-full px-2 py-1.5 rounded-lg border border-slate-200 focus:border-navy-600 focus:ring-1 focus:ring-navy-100 transition outline-none text-sm text-right font-semibold">
                      </td>
                      <td class="py-2 text-center">
                        <button type="button" @click="removeRincian(idx)"
                                class="w-7 h-7 rounded-lg hover:bg-red-50 text-slate-400 hover:text-red-600 inline-flex items-center justify-center transition">
                          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M1 7h22M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/></svg>
                        </button>
                      </td>
                    </tr>
                  </template>

                  {{-- Empty state --}}
                  <tr x-show="rincian.length === 0">
                    <td colspan="4" class="py-8 text-center text-sm text-slate-400">
                      Belum ada rincian. Klik <span class="font-semibold">+ Tambah Item</span> di bawah.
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
            </div>

            <button type="button" @click="addRincian()"
                    class="mt-3 w-full px-4 py-2.5 rounded-xl border-2 border-dashed border-navy-300 text-navy-700 hover:bg-navy-50 hover:border-navy-500 transition text-sm font-semibold inline-flex items-center justify-center gap-2">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
              Tambah Item
            </button>
          </div>

          {{-- Footer --}}
          <div class="px-5 py-4 border-t border-slate-100 flex items-center gap-3 flex-shrink-0 bg-slate-50/50 rounded-b-3xl">
            <button type="button" @click="closeRincianModal()"
                    class="flex-1 px-4 py-3 rounded-xl border-2 border-slate-200 text-slate-600 hover:bg-slate-50 transition text-sm font-bold">
              Tutup
            </button>
            <button type="button" @click="useTotalAsBudget()"
                    :disabled="rincianTotal < 10000"
                    :class="rincianTotal < 10000
                      ? 'flex-1 px-4 py-3 rounded-xl bg-slate-200 text-slate-400 cursor-not-allowed text-sm font-bold'
                      : 'flex-1 px-4 py-3 rounded-xl bg-gradient-to-r from-gold-500 to-gold-600 text-white hover:shadow-lg transition text-sm font-bold'">
              Pakai Total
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
    // Blacklist client-side (subset — server-side tetap authoritative)
    const BLACKLIST = ['open bo', 'teman tidur', 'teman ngobrol', 'teman curhat', 'teman jalan',
                       'esek-esek', 'narkoba', 'sabu', 'ganja', 'jaga bayi', 'baby sitter',
                       'senjata', 'pistol', 'airsoft'];

    // Budget tier presets (Rp)
    const BUDGET_PRESETS = [
      { value: 25000,  label: 'Rp 25rb' },
      { value: 100000, label: 'Rp 100rb' },
      { value: 250000, label: 'Rp 250rb' },
      { value: 500000, label: 'Rp 500rb' },
    ];

    // Timeout presets (seconds)
    const TIMEOUT_PRESETS = [
      { value: 900,   label: '15m' },
      { value: 1800,  label: '30m' },
      { value: 3600,  label: '1j' },
      { value: 7200,  label: '2j' },
      { value: 14400, label: '4j' },
    ];

    return {
      // ===== STATE =====
      kategoriId: @js(old('kategori_id', '')),
      kategoriIcon: '',
      title: @js(old('title', '')),
      deskripsi: @js(old('deskripsi', '')),
      alamat: @js(old('alamat', $pelanggan->alamat_default ?? '')),
      budget: {{ (int) old('budget', 25000) }},
      timeoutSeconds: 900, // default 15 menit
      rincian: [],
      showRincianModal: false,

      budgetPresets: BUDGET_PRESETS,
      timeoutPresets: TIMEOUT_PRESETS,

      // ===== INIT =====
      init() {
        // Sync icon kategori awal
        this.syncKategoriIcon();
        this.$watch('kategoriId', () => this.syncKategoriIcon());

        // Update CSS var --val tiap slider berubah agar fill berwarna
        this.$nextTick(() => this.refreshSliderFills());
        this.$watch('budget', () => this.refreshSliderFills());
        this.$watch('timeoutSeconds', () => this.refreshSliderFills());
      },

      syncKategoriIcon() {
        const sel = document.querySelector('select[name="kategori_id"]');
        if (!sel) return;
        const opt = sel.options[sel.selectedIndex];
        this.kategoriIcon = opt?.dataset?.icon || '📋';
      },

      refreshSliderFills() {
        document.querySelectorAll('input[type="range"]').forEach(el => {
          const pct = ((el.value - el.min) / (el.max - el.min)) * 100;
          el.style.setProperty('--val', pct + '%');
        });
      },

      // ===== COMPUTED =====
      get komisi() { return Math.round(this.budget * 0.05); },
      get formattedBudget() { return new Intl.NumberFormat('id-ID').format(this.budget); },
      get formattedKomisi() { return new Intl.NumberFormat('id-ID').format(this.komisi); },

      get needsTier2() {
        // Form baru selalu fisik (default), threshold fisik = 250rb
        return this.budget > 250000;
      },

      get blacklistHit() {
        const haystack = (this.title + ' ' + this.deskripsi).toLowerCase();
        if (haystack.length < 3) return null;
        for (const kw of BLACKLIST) {
          if (haystack.includes(kw)) return kw;
        }
        return null;
      },

      // Timeout: pilih type otomatis berdasarkan durasi
      // - <= 3600 detik → singkat
      // - > 3600 → panjang
      get timeoutType() {
        return this.timeoutSeconds <= 3600 ? 'singkat' : 'panjang';
      },

      get formattedDuration() {
        const s = this.timeoutSeconds;
        if (s < 60) return s + ' detik';
        if (s < 3600) return Math.round(s / 60) + ' menit';
        if (s < 86400) return (s / 3600).toFixed(s % 3600 === 0 ? 0 : 1) + ' jam';
        return Math.round(s / 86400) + ' hari';
      },

      get timeoutAt() {
        const d = new Date(Date.now() + this.timeoutSeconds * 1000);
        const pad = n => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
      },

      get rincianTotal() {
        return this.rincian.reduce((sum, r) => sum + (Number(r.nominal) || 0), 0);
      },

      get formattedRincianTotal() {
        return new Intl.NumberFormat('id-ID').format(this.rincianTotal);
      },

      get rincianJson() {
        // Only include valid rows (keterangan + nominal > 0)
        const clean = this.rincian
          .filter(r => r.keterangan.trim() !== '' && Number(r.nominal) > 0)
          .map(r => ({ keterangan: r.keterangan.trim(), nominal: Number(r.nominal) }));
        return clean.length > 0 ? JSON.stringify(clean) : '';
      },

      get canSubmit() {
        if (this.blacklistHit) return false;
        if (!this.kategoriId) return false;
        if (this.title.trim().length < 4) return false;
        if (this.deskripsi.trim().length < 5) return false;
        if (this.alamat.trim().length < 5) return false;
        if (this.budget < 10000) return false;
        return true;
      },

      // ===== ACTIONS =====
      useAlamatDefault(addr) {
        this.alamat = addr;
        const detail = document.getElementById('alamat-detail');
        if (detail) detail.value = addr;
        const ac = document.getElementById('alamat-autocomplete');
        if (ac) ac.value = addr;
      },

      openRincianModal() {
        this.showRincianModal = true;
        // Auto-add first row kalau masih kosong
        if (this.rincian.length === 0) this.addRincian();
      },
      closeRincianModal() {
        this.showRincianModal = false;
      },

      addRincian() {
        this.rincian.push({
          keterangan: '',
          nominal: 0,
          nominalFormatted: '',
        });
      },
      removeRincian(idx) {
        this.rincian.splice(idx, 1);
      },

      onNominalInput(ev, idx) {
        // Strip non-digit, parse, reformat dengan thousand separator
        const raw = ev.target.value.replace(/\D+/g, '');
        const num = raw === '' ? 0 : parseInt(raw, 10);
        this.rincian[idx].nominal = num;
        this.rincian[idx].nominalFormatted = num === 0 ? '' : new Intl.NumberFormat('id-ID').format(num);
        ev.target.value = this.rincian[idx].nominalFormatted;
      },

      useTotalAsBudget() {
        const total = this.rincianTotal;
        if (total < 10000) return;
        // Clamp ke range slider
        this.budget = Math.min(1000000, Math.max(10000, total));
        this.closeRincianModal();
      },

      prepareSubmit(ev) {
        // Last-line defense — kalau Alpine guard bypass somehow.
        if (!this.canSubmit) {
          ev.preventDefault();
          return false;
        }
      },
    };
  }
</script>

{{-- Alpine.js sudah di-load di layouts/public.blade.php — tidak perlu di-include lagi --}}

@if ($gmapsKey)
  <script>
    function initZashaAutocomplete() {
      const input = document.getElementById('alamat-autocomplete');
      const detail = document.getElementById('alamat-detail');
      const latEl = document.getElementById('lokasi_lat');
      const lngEl = document.getElementById('lokasi_lng');
      const status = document.getElementById('lokasi-status');
      if (!input) return;

      const ac = new google.maps.places.Autocomplete(input, {
        componentRestrictions: { country: 'id' },
        fields: ['formatted_address', 'geometry'],
      });

      ac.addListener('place_changed', () => {
        const place = ac.getPlace();
        if (!place.geometry || !place.geometry.location) {
          status.textContent = '⚠️ Lokasi tidak ditemukan, coba ketik ulang.';
          status.className = 'text-red-600 text-xs';
          return;
        }
        const lat = place.geometry.location.lat();
        const lng = place.geometry.location.lng();
        latEl.value = lat.toFixed(7);
        lngEl.value = lng.toFixed(7);
        if (!detail.value || detail.value.length < 5) {
          detail.value = place.formatted_address || input.value;
          // Trigger Alpine update via input event
          detail.dispatchEvent(new Event('input'));
        }
        status.textContent = '✅ Lokasi terkunci: ' + (place.formatted_address || input.value);
        status.className = 'text-emerald-600 text-xs';
      });
    }
  </script>
  <script async defer
          src="https://maps.googleapis.com/maps/api/js?key={{ urlencode($gmapsKey) }}&libraries=places&callback=initZashaAutocomplete&loading=async"></script>
@endif

<style>
  [x-cloak] { display: none !important; }

  /* Slider Budget — gold accent */
  input[type="range"].slider-budget {
    background: linear-gradient(to right, #c9a227 0%, #c9a227 var(--val, 0%), #e2e8f0 var(--val, 0%), #e2e8f0 100%);
  }
  input[type="range"].slider-budget::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: white;
    border: 3px solid #c9a227;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  }
  input[type="range"].slider-budget::-moz-range-thumb {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: white;
    border: 3px solid #c9a227;
    cursor: pointer;
  }

  /* Slider Timeout — emerald */
  input[type="range"].slider-timeout {
    background: linear-gradient(to right, #10b981 0%, #10b981 var(--val, 0%), #e2e8f0 var(--val, 0%), #e2e8f0 100%);
  }
  input[type="range"].slider-timeout::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: white;
    border: 3px solid #10b981;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  }
  input[type="range"].slider-timeout::-moz-range-thumb {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: white;
    border: 3px solid #10b981;
    cursor: pointer;
  }
</style>

<script>
  // Initial slider fill — Alpine init() juga panggil refreshSliderFills(),
  // tapi handler global ini cover edge case kalau Alpine belum mount.
  document.addEventListener('input', e => {
    if (e.target.type === 'range') {
      const pct = ((e.target.value - e.target.min) / (e.target.max - e.target.min)) * 100;
      e.target.style.setProperty('--val', pct + '%');
    }
  });
</script>

@endsection
