@extends('layouts.pelanggan')

@section('title', 'Order — Zasha.online')

@section('pelanggan-content')

<section class="min-h-screen pt-24 pb-12 bg-slate-50">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- Back link --}}
    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-700 mb-4">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
      Kembali ke Dashboard
    </a>

    {{-- Flash --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-3 rounded-r-lg mb-4 text-sm">✓ {{ session('success') }}</div>
    @endif
    @if (session('error'))
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-3 rounded-r-lg mb-4 text-sm">⚠ {{ session('error') }}</div>
    @endif

    <div x-data="orderStatus({
            uuid: @js($order->uuid),
            initialStatus: @js($order->status),
            initialZasha: @js($order->zasha ? [
                'nama' => $order->zasha->nama,
                'hp' => $order->zasha->hp,
                'rating_avg' => (float) $order->zasha->rating_avg,
                'total_order' => (int) $order->zasha->total_order,
            ] : null),
         })"
         x-init="init()"
         class="space-y-4">

      {{-- Status card --}}
      <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-5">
        <div class="flex items-center justify-between mb-3">
          <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Status Order</span>
          <code class="text-xs text-slate-400 font-mono">{{ Str::limit($order->uuid, 8, '…') }}</code>
        </div>

        <div class="flex items-center gap-3">
          <span class="text-3xl" x-text="statusIcon"></span>
          <div>
            <p class="text-lg font-extrabold text-navy-800" x-text="statusLabel"></p>
            <p class="text-xs text-slate-500" x-text="statusSubtext"></p>
          </div>
        </div>

        {{-- Card zasha (muncul saat status diambil / selesai) --}}
        <template x-if="zasha && (status === 'diambil' || status === 'selesai')">
          <div class="mt-4 pt-4 border-t border-slate-100">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Zasha yang ambil</p>
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-full bg-emerald-100 flex items-center justify-center text-xl font-bold text-emerald-700"
                   x-text="zasha.nama.charAt(0).toUpperCase()"></div>
              <div class="flex-1">
                <p class="font-bold text-navy-800" x-text="zasha.nama"></p>
                <p class="text-xs text-slate-500">
                  ⭐ <span x-text="zasha.rating_avg.toFixed(1)"></span>
                  · <span x-text="zasha.total_order"></span> order
                </p>
              </div>
              <template x-if="status === 'diambil'">
                <a :href="'https://wa.me/62' + zasha.hp.replace(/^0/, '')"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 bg-emerald-600 text-white font-semibold px-4 py-2 rounded-full text-sm shadow hover:bg-emerald-700 transition">
                  💬 WA
                </a>
              </template>
            </div>
          </div>
        </template>
      </div>

      {{-- Radar + countdown (status pending = mencari zasha) --}}
      @if ($order->status === 'pending')
        <div x-data="orderRadar({{ $order->timeout_at->timestamp }})"
             class="bg-gradient-to-br from-navy-800 to-navy-950 rounded-2xl p-8 text-center text-white relative overflow-hidden">

          {{-- 3 pulse rings --}}
          <div class="relative w-48 h-48 mx-auto mb-6">
            <div class="absolute inset-0 rounded-full border-2 border-gold-500/30 animate-radar-pulse"></div>
            <div class="absolute inset-0 rounded-full border-2 border-gold-500/40 animate-radar-pulse" style="animation-delay:1s"></div>
            <div class="absolute inset-0 rounded-full border-2 border-gold-500/50 animate-radar-pulse" style="animation-delay:2s"></div>

            {{-- Sweep line --}}
            <div class="absolute inset-0 animate-radar-sweep">
              <div class="absolute top-1/2 left-1/2 w-1/2 h-px origin-left"
                   style="background:linear-gradient(90deg,rgba(201,162,39,.8),transparent)"></div>
            </div>

            {{-- Center dot --}}
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-4 h-4 rounded-full bg-gold-500 shadow-[0_0_20px_rgba(201,162,39,.8)]"></div>
          </div>

          <p class="text-sm text-gold-300 font-semibold tracking-widest uppercase mb-2">Mencari Zasha...</p>
          <div class="text-5xl font-extrabold text-gold-400 tracking-tight mb-2" x-text="formattedTime"></div>
          <p class="text-xs text-white/60">Batas waktu pencarian</p>

          @if ($canCancel)
            <form action="{{ route('order.cancel', ['uuid' => $order->uuid]) }}" method="POST"
                  class="mt-6"
                  onsubmit="return confirm('Yakin batalkan order ini?');">
              @csrf
              <button type="submit"
                      class="px-6 py-2 rounded-xl border border-white/20 text-white/80 text-sm font-semibold hover:bg-white/10 transition">
                Batalkan Order
              </button>
            </form>
          @endif
        </div>
      @endif

      {{-- Detail order --}}
      <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-5">
        <h2 class="text-sm font-bold text-navy-800 uppercase tracking-wider mb-3">Detail Order</h2>
        <div class="space-y-3 text-sm">
          <div>
            <p class="text-xs text-slate-500 mb-0.5">Kategori</p>
            <p class="font-semibold text-navy-800">
              {{ $order->kategoriRef->icon ?? '📦' }} {{ $order->kategori }}
            </p>
          </div>
          <div>
            <p class="text-xs text-slate-500 mb-0.5">Deskripsi</p>
            <p class="text-navy-800 leading-relaxed">{{ $order->deskripsi }}</p>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <p class="text-xs text-slate-500 mb-0.5">Budget</p>
              <p class="font-bold text-emerald-700">Rp {{ number_format($order->budget, 0, ',', '.') }}</p>
            </div>
            <div>
              <p class="text-xs text-slate-500 mb-0.5">Metode Bayar</p>
              <p class="font-semibold text-navy-800">{{ strtoupper(str_replace('_', ' ', $order->metode_bayar)) }}</p>
            </div>
          </div>
          <div>
            <p class="text-xs text-slate-500 mb-0.5">Alamat</p>
            <p class="text-navy-800 leading-relaxed">{{ $order->alamat }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500 mb-0.5">Batas Waktu</p>
            <p class="font-semibold text-navy-800">{{ $order->timeout_at->translatedFormat('d M Y H:i') }}</p>
          </div>
        </div>
      </div>

      {{-- Rating form (only when selesai + belum dirating) --}}
      @if ($canRate)
        <div class="bg-gradient-to-br from-amber-50 to-amber-100 rounded-3xl shadow-sm border border-amber-200 p-5"
             x-data="{ bintang: 0, hover: 0 }">
          <h2 class="text-sm font-bold text-amber-900 uppercase tracking-wider mb-2 flex items-center gap-2">
            <span class="inline-block w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
            Rating Zasha
          </h2>
          <p class="text-xs text-amber-800 mb-3">Wajib rating sebelum bisa posting order baru.</p>

          <form action="{{ route('order.rate', ['uuid' => $order->uuid]) }}" method="POST">
            @csrf
            <div class="flex items-center gap-1 mb-3">
              @for ($i = 1; $i <= 5; $i++)
                <button type="button" @click="bintang = {{ $i }}" @mouseover="hover = {{ $i }}" @mouseleave="hover = 0"
                        class="text-3xl transition-transform hover:scale-110">
                  <span :class="(hover || bintang) >= {{ $i }} ? 'text-gold-500' : 'text-slate-200'">★</span>
                </button>
              @endfor
              <span class="text-sm text-slate-600 ml-3" x-text="bintang ? bintang + '/5' : 'Pilih bintang'"></span>
            </div>
            <input type="hidden" name="bintang" :value="bintang">

            <textarea name="komentar" rows="2" maxlength="500"
                      placeholder="Komentar (opsional)"
                      class="w-full px-3 py-2 rounded-lg border border-amber-200 focus:border-amber-500 focus:ring-2 focus:ring-amber-100 outline-none transition text-sm resize-none bg-white"></textarea>

            <button type="submit"
                    :disabled="bintang === 0"
                    :class="bintang === 0
                      ? 'mt-3 w-full bg-slate-300 text-white font-bold py-2.5 rounded-lg cursor-not-allowed text-sm'
                      : 'mt-3 w-full bg-amber-600 text-white font-bold py-2.5 rounded-lg hover:bg-amber-700 transition text-sm'">
              <span x-text="bintang === 0 ? 'Pilih bintang dulu' : 'Kirim Rating'">Pilih bintang dulu</span>
            </button>
          </form>
        </div>
      @endif

      {{-- Existing rating display --}}
      @if ($myRating)
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-5">
          <h2 class="text-sm font-bold text-navy-800 uppercase tracking-wider mb-2">Rating Kamu</h2>
          <div class="flex items-center gap-1 mb-1">
            @for ($i = 1; $i <= 5; $i++)
              <span class="text-xl {{ $i <= $myRating->bintang ? 'text-gold-500' : 'text-slate-200' }}">★</span>
            @endfor
            <span class="text-sm text-slate-600 ml-2">{{ $myRating->bintang }}/5</span>
          </div>
          @if ($myRating->komentar)
            <p class="text-sm text-slate-700 italic">"{{ $myRating->komentar }}"</p>
          @endif
        </div>
      @endif

    </div>
  </div>
</section>

<script>
  function orderStatus(config) {
    return {
      uuid: config.uuid,
      status: config.initialStatus,
      zasha: config.initialZasha,
      pollInterval: null,

      init() {
        // Subscribe Pusher channel kalau Echo tersedia. Kalau tidak, langsung fallback polling.
        if (window.Echo && typeof window.Echo.private === 'function') {
          try {
            window.Echo.private('order.' + this.uuid)
              .listen('.OrderStatusChanged', (e) => this.applyUpdate(e));
          } catch (err) {
            console.warn('[Echo] subscribe failed, fallback polling.', err);
          }
        }

        // Polling fallback tiap 10 detik (juga jadi backup kalau websocket drop)
        this.pollInterval = setInterval(() => this.pollStatus(), 10000);
      },

      async pollStatus() {
        try {
          const r = await fetch(`/order/${this.uuid}/status`, { headers: { 'Accept': 'application/json' } });
          if (!r.ok) return;
          const j = await r.json();
          this.applyUpdate(j);
        } catch (e) {
          // Diam saja kalau gagal — coba lagi 10s berikut
        }
      },

      applyUpdate(payload) {
        const prev = this.status;
        if (payload.status && payload.status !== this.status) {
          this.status = payload.status;
        }
        if (payload.zasha) {
          this.zasha = payload.zasha;
        }
        // Reload page kalau transition ke selesai/cancelled supaya UI lengkap muncul (rating form, dll)
        if (prev !== this.status && (this.status === 'selesai' || this.status === 'cancelled')) {
          clearInterval(this.pollInterval);
          window.location.reload();
        }
      },

      get statusIcon() {
        return {
          pending:   '🔍',
          diambil:   '🤝',
          selesai:   '✓',
          expired:   '⌛',
          cancelled: '✗',
        }[this.status] || '❓';
      },

      get statusLabel() {
        return {
          pending:   'Mencari Zasha',
          diambil:   'Diambil Zasha',
          selesai:   'Order Selesai',
          expired:   'Order Kadaluarsa',
          cancelled: 'Order Dibatalkan',
        }[this.status] || this.status;
      },

      get statusSubtext() {
        return {
          pending:   'Zasha terdekat sedang lihat order kamu',
          diambil:   'Zasha akan hubungi kamu lewat WhatsApp',
          selesai:   'Jangan lupa rating zashanya',
          expired:   'Order kepass batas waktu, post ulang ya',
          cancelled: 'Order dibatalkan',
        }[this.status] || '';
      },
    };
  }
</script>

<script>
  function orderRadar(timeoutTimestamp) {
    return {
      secondsLeft: 0,
      interval: null,

      init() {
        this.tick();
        this.interval = setInterval(() => this.tick(), 1000);
      },

      tick() {
        const now = Math.floor(Date.now() / 1000);
        this.secondsLeft = Math.max(0, timeoutTimestamp - now);
        if (this.secondsLeft === 0) {
          clearInterval(this.interval);
          setTimeout(() => location.reload(), 1500);
        }
      },

      get formattedTime() {
        const s = this.secondsLeft;
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const sec = s % 60;
        const pad = n => String(n).padStart(2, '0');
        return h > 0
          ? `${pad(h)}:${pad(m)}:${pad(sec)}`
          : `${pad(m)}:${pad(sec)}`;
      },
    };
  }
</script>

<style>
  @keyframes radar-pulse {
    0%   { transform: scale(0.3); opacity: 1; }
    100% { transform: scale(1.3); opacity: 0; }
  }
  .animate-radar-pulse {
    animation: radar-pulse 3s ease-out infinite;
  }

  @keyframes radar-sweep {
    from { transform: rotate(0deg); }
    to   { transform: rotate(360deg); }
  }
  .animate-radar-sweep {
    animation: radar-sweep 8s linear infinite;
  }
</style>

@endsection
