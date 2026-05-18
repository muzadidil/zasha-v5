@extends('layouts.public')

@section('title', 'Posting Order — Zasha.online')
@section('description', 'Posting kebutuhan kamu, atur sendiri budget-nya. Zasha lokal yang siap bantu.')

@section('content')

<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50/60 via-white to-gold-50/40">
  <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

    {{-- Header --}}
    <div class="text-center mb-8">
      <h1 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-2">Posting Order Baru</h1>
      <p class="text-slate-600">Tulis kebutuhan kamu, Zasha akan kontak kamu lewat WhatsApp.</p>
    </div>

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
          <div class="bg-orange-100/60 border-t border-orange-200 px-4 py-3 text-xs text-orange-900 leading-relaxed">
            <p class="font-semibold mb-1">💡 Tips menulis deskripsi yang aman:</p>
            <ul class="list-disc list-inside space-y-0.5">
              <li>Gunakan bahasa yang sopan dan jelas</li>
              <li>Sebutkan barang/jasa yang konkrit (bukan eufemisme)</li>
              <li>Hindari kata-kata yang mengarah ke layanan sensitif atau ilegal</li>
              <li>Kalau ragu, deskripsikan kebutuhanmu seperti ke saudara/teman</li>
            </ul>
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

    {{-- Form Card --}}
    <form action="{{ route('order.store') }}" method="POST" class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10 space-y-6"
          x-data="orderForm()">
      @csrf

      {{-- 1. Kategori --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          Kategori <span class="text-red-500">*</span>
        </label>
        <select name="kategori_id" required
                class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:border-navy-600 focus:ring-2 focus:ring-navy-200 transition outline-none">
          <option value="">— Pilih kategori —</option>
          @foreach ($kategoris as $k)
            <option value="{{ $k->id }}" {{ old('kategori_id') == $k->id ? 'selected' : '' }}>
              {{ $k->nama }}{{ $k->is_sensitif ? ' (verifikasi tier 2)' : '' }}
            </option>
          @endforeach
        </select>
        <p class="mt-1.5 text-xs text-slate-500">Pilih sesuai jenis jasa yang kamu butuhkan.</p>
      </div>

      {{-- 2. Deskripsi --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          Deskripsi Order <span class="text-red-500">*</span>
        </label>
        <textarea name="deskripsi" rows="4" required minlength="10" maxlength="1000"
                  x-model="deskripsi"
                  placeholder="Contoh: Beli rokok Surya 12 + nasi padang Pak Anton, kirim ke Jl. Veteran no 5"
                  :class="blacklistHit
                    ? 'w-full px-4 py-3 rounded-xl border border-orange-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition outline-none resize-none'
                    : 'w-full px-4 py-3 rounded-xl border border-slate-300 focus:border-navy-600 focus:ring-2 focus:ring-navy-200 transition outline-none resize-none'">{{ old('deskripsi') }}</textarea>

        <div x-show="blacklistHit" x-cloak class="mt-2 bg-orange-50 border border-orange-200 rounded-lg p-3 text-xs">
          <div class="flex items-start gap-2">
            <span class="text-orange-600 text-base flex-shrink-0">⚠️</span>
            <div class="flex-1">
              <p class="font-semibold text-orange-900">Kata yang berisiko ditolak terdeteksi: "<span x-text="blacklistHit"></span>"</p>
              <p class="text-orange-800 mt-0.5">Coba revisi pakai kata yang lebih netral. Order yang mengarah ke layanan sensitif/ilegal otomatis ditolak.</p>
            </div>
          </div>
        </div>

        <p x-show="!blacklistHit" class="mt-1.5 text-xs text-slate-500">Minimal 10 karakter, sejelas mungkin biar Zasha tahu yang kamu mau.</p>
      </div>

      {{-- 3. Budget + preview komisi --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          Budget (Rp) <span class="text-red-500">*</span>
        </label>
        <div class="relative">
          <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 font-semibold">Rp</span>
          <input type="number" name="budget" min="1000" max="50000000" step="1000" required
                 x-model.number="budget"
                 value="{{ old('budget') }}"
                 placeholder="50000"
                 class="w-full pl-12 pr-4 py-3 rounded-xl border border-slate-300 focus:border-navy-600 focus:ring-2 focus:ring-navy-200 transition outline-none font-semibold text-lg">
        </div>
        <p class="mt-1.5 text-xs text-slate-500">
          Range: Rp 1.000 — Rp 50.000.000.
          <span x-show="budget >= 1000" class="block mt-0.5 text-navy-700 font-medium">
            Komisi platform (5%): Rp <span x-text="formattedKomisi"></span>
            <span class="text-slate-400">(dibayar zasha, bukan kamu)</span>
          </span>
        </p>

        <div x-show="needsTier2" x-cloak class="mt-3 bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3 rounded-r-lg text-xs">
          <strong>⚠️ Order ini butuh akun Tier 2.</strong>
          Karena budget di atas batas standar, kamu perlu upload dokumen verifikasi
          (KTP + SIM + SKCK + foto rumah) sebelum order diproses.
        </div>
      </div>

      {{-- 4. Alamat --}}
      @php
        $gmapsKey = \App\Models\Setting::get('google_maps.api_key');
      @endphp
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          Alamat <span class="text-red-500">*</span>
        </label>

        @if ($gmapsKey)
          <input id="alamat-autocomplete" type="text"
                 placeholder="Ketik nama jalan / desa / patokan…"
                 value="{{ old('alamat') }}"
                 autocomplete="off"
                 class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:border-navy-600 focus:ring-2 focus:ring-navy-200 transition outline-none">
          <textarea name="alamat" id="alamat-detail" rows="2" required minlength="10" maxlength="500"
                    placeholder="Tambahkan patokan / detail tambahan (opsional)"
                    class="w-full mt-2 px-4 py-3 rounded-xl border border-slate-300 focus:border-navy-600 focus:ring-2 focus:ring-navy-200 transition outline-none resize-none">{{ old('alamat') }}</textarea>
          <input type="hidden" name="lokasi_lat" id="lokasi_lat" value="{{ old('lokasi_lat') }}">
          <input type="hidden" name="lokasi_lng" id="lokasi_lng" value="{{ old('lokasi_lng') }}">
          <p class="mt-1.5 text-xs text-slate-500">
            <span id="lokasi-status" class="text-amber-600">📍 Pilih dari saran agar lokasi presisi.</span>
          </p>
        @else
          <textarea name="alamat" rows="2" required minlength="10" maxlength="500"
                    placeholder="Jl. Mawar no 12, Krajan, Bangsalsari, Jember"
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:border-navy-600 focus:ring-2 focus:ring-navy-200 transition outline-none resize-none">{{ old('alamat') }}</textarea>
          <p class="mt-1.5 text-xs text-slate-500">Patokan + nama kecamatan/desa. Alamat tepat baru muncul ke Zasha setelah dia ambil order.</p>
        @endif
      </div>

      {{-- 5. Metode Bayar --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-2">
          Metode Pembayaran <span class="text-red-500">*</span>
        </label>
        <select name="metode_bayar" required
                class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:border-navy-600 focus:ring-2 focus:ring-navy-200 transition outline-none">
          <option value="">— Pilih metode bayar —</option>
          @foreach ($metodeOptions as $value => $label)
            <option value="{{ $value }}" {{ old('metode_bayar') == $value ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
        <p class="mt-1.5 text-xs text-slate-500">Info untuk Zasha. Pembayaran tetap langsung antara kamu dan Zasha.</p>
      </div>

      {{-- 6. Urgensi + Timeout Slider --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-3">
          Batas Waktu Order <span class="text-red-500">*</span>
        </label>

        {{-- Toggle Singkat / Panjang --}}
        <div class="grid grid-cols-2 gap-2 mb-4">
          <button type="button" @click="setType('singkat')"
                  :class="timeoutType === 'singkat'
                    ? 'border-2 border-emerald-500 bg-emerald-50 text-emerald-900 font-bold'
                    : 'border-2 border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                  class="px-4 py-3 rounded-xl transition text-sm">
            🟢 Singkat
            <span class="block text-xs font-normal opacity-75">30 detik – 1 jam</span>
          </button>
          <button type="button" @click="setType('panjang')"
                  :class="timeoutType === 'panjang'
                    ? 'border-2 border-blue-500 bg-blue-50 text-blue-900 font-bold'
                    : 'border-2 border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                  class="px-4 py-3 rounded-xl transition text-sm">
            🔵 Panjang
            <span class="block text-xs font-normal opacity-75">1 jam – 30 hari</span>
          </button>
        </div>

        {{-- Slider --}}
        <div class="bg-slate-50 rounded-xl p-4">
          <div class="flex items-baseline justify-between mb-3">
            <span class="text-xs font-semibold text-slate-500 uppercase">Order kedaluwarsa dalam:</span>
            <span class="text-2xl font-extrabold text-navy-800" x-text="formattedDuration"></span>
          </div>

          <input type="range" min="0" :max="maxIndex" step="1" x-model.number="sliderIndex"
                 :class="timeoutType === 'singkat' ? 'slider-singkat' : 'slider-panjang'"
                 class="w-full h-2 rounded-full appearance-none cursor-pointer">

          <div class="flex justify-between mt-2 text-xs text-slate-500">
            <span x-text="minLabel"></span>
            <span x-text="maxLabel"></span>
          </div>

          <p class="mt-3 text-xs text-slate-500">
            <span x-show="timeoutType === 'singkat'">⚡ Singkat = urgent. Zasha online akan langsung lihat.</span>
            <span x-show="timeoutType === 'panjang'">📅 Panjang = non-urgent. Cocok untuk order yang bisa nego waktu.</span>
          </p>
        </div>

        {{-- Hidden inputs untuk submit --}}
        <input type="hidden" name="timeout_type" :value="timeoutType">
        <input type="hidden" name="timeout_at" :value="timeoutAt">
      </div>

      {{-- 7. Tipe Order: Fisik vs Digital --}}
      <div>
        <label class="block text-sm font-bold text-navy-800 mb-3">Jenis Order</label>
        <div class="grid grid-cols-2 gap-3">
          <label class="relative cursor-pointer">
            <input type="radio" name="is_fisik" value="1" x-model="isFisik" class="sr-only peer"
                   {{ old('is_fisik', '1') == '1' ? 'checked' : '' }}>
            <div class="border-2 border-slate-200 peer-checked:border-navy-600 peer-checked:bg-navy-50 rounded-xl p-4 transition">
              <div class="text-2xl mb-1">📦</div>
              <div class="font-bold text-navy-800 text-sm">Fisik</div>
              <div class="text-xs text-slate-500">Antar barang / jasa di lokasi</div>
            </div>
          </label>
          <label class="relative cursor-pointer">
            <input type="radio" name="is_fisik" value="0" x-model="isFisik" class="sr-only peer"
                   {{ old('is_fisik') == '0' ? 'checked' : '' }}>
            <div class="border-2 border-slate-200 peer-checked:border-navy-600 peer-checked:bg-navy-50 rounded-xl p-4 transition">
              <div class="text-2xl mb-1">💻</div>
              <div class="font-bold text-navy-800 text-sm">Digital / WFH</div>
              <div class="text-xs text-slate-500">Bisa dikerjakan online (koder, desain, dll)</div>
            </div>
          </label>
        </div>
      </div>

      {{-- 8. Luar kota? --}}
      <div class="flex items-start gap-3 bg-slate-50 p-4 rounded-xl">
        <input type="checkbox" name="is_luar_kota" value="1" id="is_luar_kota"
               {{ old('is_luar_kota') ? 'checked' : '' }}
               class="mt-1 w-4 h-4 rounded border-slate-400 text-navy-600 focus:ring-2 focus:ring-navy-200">
        <label for="is_luar_kota" class="text-sm text-slate-700 cursor-pointer flex-1">
          <span class="font-semibold text-navy-800">Order ke luar kota (radius &gt; 10 km)</span>
          <span class="block text-xs text-slate-500 mt-0.5">Centang kalau alamat di luar Bangsalsari/Jember kota. Auto-naikkan ke verifikasi Tier 2.</span>
        </label>
      </div>

      {{-- Submit --}}
      <div class="pt-2 space-y-3">
        <button type="submit"
                :disabled="blacklistHit"
                :class="blacklistHit
                  ? 'w-full bg-slate-400 text-white font-bold py-3.5 rounded-xl cursor-not-allowed flex items-center justify-center gap-2'
                  : 'w-full bg-navy-700 text-white font-bold py-3.5 rounded-xl hover:bg-navy-800 transition shadow-lg shadow-navy-700/20 flex items-center justify-center gap-2'">
          <span x-text="blacklistHit ? 'Revisi deskripsi dulu' : 'Posting Order Sekarang'">Posting Order Sekarang</span>
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </button>
        <p class="text-center text-xs text-slate-500">
          Dengan posting kamu setuju
          <a href="{{ route('terms') }}" class="text-navy-700 underline hover:text-gold-600">Syarat &amp; Ketentuan</a>.
        </p>
      </div>
    </form>

    <script>
      // Alpine.js component for the order form
      function orderForm() {
        // Preset values (seconds) for non-linear slider
        const PRESETS_SINGKAT = [30, 60, 120, 300, 600, 900, 1800, 2700, 3600]; // 30s -> 1h
        const PRESETS_PANJANG = [3600, 7200, 10800, 21600, 43200, 86400, 172800, 259200, 432000, 604800, 1209600, 2592000]; // 1h -> 30d

        return {
          deskripsi: @js(old('deskripsi', '')),
          budget: {{ old('budget', 0) }},
          isFisik: {{ old('is_fisik', '1') == '0' ? 'false' : 'true' }},

          timeoutType: 'singkat',
          sliderIndex: 0,

          blacklistHints: ['open bo', 'teman tidur', 'teman ngobrol', 'teman curhat', 'teman jalan', 'esek-esek', 'narkoba', 'sabu', 'ganja', 'jaga bayi', 'baby sitter', 'senjata', 'pistol', 'airsoft'],

          get presets() {
            return this.timeoutType === 'singkat' ? PRESETS_SINGKAT : PRESETS_PANJANG;
          },
          get maxIndex() { return this.presets.length - 1; },
          get currentSeconds() { return this.presets[this.sliderIndex] || this.presets[0]; },
          get minLabel() { return this.formatDuration(this.presets[0]); },
          get maxLabel() { return this.formatDuration(this.presets[this.maxIndex]); },
          get formattedDuration() { return this.formatDuration(this.currentSeconds); },
          get timeoutAt() {
            const d = new Date(Date.now() + this.currentSeconds * 1000);
            // Format: YYYY-MM-DDTHH:MM:SS (datetime format Laravel-compatible)
            const pad = n => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
          },

          get komisi() { return Math.round(this.budget * 0.05); },
          get formattedKomisi() { return new Intl.NumberFormat('id-ID').format(this.komisi); },
          get formattedBudget() { return new Intl.NumberFormat('id-ID').format(this.budget); },
          get needsTier2() {
            if (this.isFisik && this.budget > 250000) return true;
            if (!this.isFisik && this.budget > 5000000) return true;
            return false;
          },
          get blacklistHit() {
            if (!this.deskripsi || this.deskripsi.length < 3) return null;
            const lower = this.deskripsi.toLowerCase();
            for (const kw of this.blacklistHints) {
              if (lower.includes(kw)) return kw;
            }
            return null;
          },

          setType(t) {
            this.timeoutType = t;
            // Reset slider ke index 0 saat ganti mode
            this.sliderIndex = 0;
          },

          formatDuration(seconds) {
            if (seconds < 60) return seconds + ' detik';
            if (seconds < 3600) {
              const m = Math.round(seconds / 60);
              return m + ' menit';
            }
            if (seconds < 86400) {
              const h = Math.round(seconds / 3600);
              return h + ' jam';
            }
            const d = Math.round(seconds / 86400);
            return d + ' hari';
          },
        };
      }
    </script>

    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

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
              status.className = 'text-red-600';
              return;
            }
            const lat = place.geometry.location.lat();
            const lng = place.geometry.location.lng();
            latEl.value = lat.toFixed(7);
            lngEl.value = lng.toFixed(7);
            if (!detail.value || detail.value.length < 10) {
              detail.value = place.formatted_address || input.value;
            }
            status.textContent = '✅ Lokasi terkunci: ' + (place.formatted_address || input.value);
            status.className = 'text-emerald-600';
          });
        }
      </script>
      <script async defer
              src="https://maps.googleapis.com/maps/api/js?key={{ urlencode($gmapsKey) }}&libraries=places&callback=initZashaAutocomplete&loading=async"></script>
    @endif

  </div>
</section>

<style>
  [x-cloak]{display:none!important}

  /* Custom slider styling */
  input[type="range"].slider-singkat {
    background: linear-gradient(to right, #10b981 0%, #10b981 var(--val, 0%), #e2e8f0 var(--val, 0%), #e2e8f0 100%);
  }
  input[type="range"].slider-panjang {
    background: linear-gradient(to right, #3b82f6 0%, #3b82f6 var(--val, 0%), #e2e8f0 var(--val, 0%), #e2e8f0 100%);
  }
  input[type="range"]::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: white;
    border: 3px solid currentColor;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  }
  input[type="range"].slider-singkat::-webkit-slider-thumb { border-color: #10b981; }
  input[type="range"].slider-panjang::-webkit-slider-thumb { border-color: #3b82f6; }
  input[type="range"]::-moz-range-thumb {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: white;
    border: 3px solid #10b981;
    cursor: pointer;
  }
</style>

<script>
  // Sync slider fill color (CSS var --val) berdasarkan posisi thumb
  document.addEventListener('input', e => {
    if (e.target.type === 'range') {
      const pct = ((e.target.value - e.target.min) / (e.target.max - e.target.min)) * 100;
      e.target.style.setProperty('--val', pct + '%');
    }
  });
</script>

@endsection