@extends('layouts.pelanggan')

@section('title', 'Order — Zasha.online')

@section('content')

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
        <div x-data="orderRadar('{{ $order->uuid }}', {{ $order->timeout_at->timestamp }}, '{{ $order->status }}')"
             class="rounded-3xl p-8 text-center text-white overflow-hidden relative"
             style="background:linear-gradient(135deg,#1f2f65 0%,#0f1729 100%);">

          <p class="text-[11px] font-medium tracking-[3px] uppercase mb-6" style="color:#d4af37;">
            Mencari Zasha...
          </p>

          {{-- ═══ RADAR CANVAS 260×260 ═══ --}}
          <div class="relative w-[260px] h-[260px] mx-auto mb-6">

            {{-- Background glow --}}
            <div class="absolute inset-0 rounded-full"
                 style="background:radial-gradient(circle,rgba(212,175,55,.08) 0%,transparent 70%);"></div>

            {{-- 4 grid rings --}}
            <div class="absolute inset-0 rounded-full"    style="border:1px solid rgba(212,175,55,.15);"></div>
            <div class="absolute rounded-full"            style="inset:32px; border:1px solid rgba(212,175,55,.12);"></div>
            <div class="absolute rounded-full"            style="inset:64px; border:1px solid rgba(212,175,55,.10);"></div>
            <div class="absolute rounded-full"            style="inset:96px; border:1px solid rgba(212,175,55,.08);"></div>

            {{-- Cross axis --}}
            <div class="absolute top-0 bottom-0 left-1/2 w-px -translate-x-1/2"
                 style="background:rgba(212,175,55,.08);"></div>
            <div class="absolute left-0 right-0 top-1/2 h-px -translate-y-1/2"
                 style="background:rgba(212,175,55,.08);"></div>

            {{-- 3 pulse rings --}}
            <div class="absolute inset-0 rounded-full radar-pulse" style="border:2px solid #d4af37;"></div>
            <div class="absolute inset-0 rounded-full radar-pulse" style="border:2px solid #d4af37; animation-delay:1s;"></div>
            <div class="absolute inset-0 rounded-full radar-pulse" style="border:2px solid #d4af37; animation-delay:2s;"></div>

            {{-- Sweep cone --}}
            <div class="absolute inset-0 rounded-full radar-sweep">
              <div class="absolute top-0 left-1/2 bottom-1/2 w-[130px]"
                   style="transform-origin:bottom left;
                          background:conic-gradient(from 0deg,transparent 0deg,rgba(212,175,55,.5) 60deg,rgba(212,175,55,.85) 90deg);
                          clip-path:polygon(0 100%,100% 100%,100% 0);"></div>
            </div>

            {{-- 4 scanned dots --}}
            <div class="absolute radar-dot" style="top:22%;left:68%;width:8px;height:8px;border-radius:50%;background:#d4af37;box-shadow:0 0 12px #d4af37;animation-delay:1.5s;"></div>
            <div class="absolute radar-dot" style="top:65%;left:35%;width:6px;height:6px;border-radius:50%;background:#d4af37;box-shadow:0 0 10px #d4af37;animation-delay:3.2s;"></div>
            <div class="absolute radar-dot" style="top:45%;left:78%;width:7px;height:7px;border-radius:50%;background:#d4af37;box-shadow:0 0 10px #d4af37;animation-delay:5s;"></div>
            <div class="absolute radar-dot" style="top:78%;left:60%;width:6px;height:6px;border-radius:50%;background:#d4af37;box-shadow:0 0 10px #d4af37;animation-delay:6.5s;"></div>

            {{-- Center dot + ping ring --}}
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-3.5 h-3.5 rounded-full z-10"
                 style="background:#d4af37;box-shadow:0 0 20px rgba(212,175,55,.8),0 0 40px rgba(212,175,55,.4);"></div>
            <div class="absolute top-1/2 left-1/2 w-3.5 h-3.5 rounded-full radar-center-pulse"
                 style="border:2px solid #d4af37;"></div>
          </div>

          {{-- Timer --}}
          <div class="font-extrabold tracking-tight leading-none mb-1.5 tabular-nums"
               style="font-size:56px;color:#d4af37;"
               x-text="formattedTime"></div>
          <p class="text-xs mb-0" style="color:rgba(255,255,255,.55);">Batas waktu pencarian</p>

          {{-- Online status pill --}}
          <div class="inline-flex items-center gap-1.5 mt-5 px-4 py-2 rounded-full" style="background:rgba(255,255,255,.05);">
            <div class="w-1.5 h-1.5 rounded-full bg-green-400 status-dot-pulse"></div>
            <span class="text-[11px] font-medium" style="color:rgba(255,255,255,.7);">Sedang mencari Zasha terdekat</span>
          </div>

          {{-- Cancel button --}}
          @if ($canCancel)
            <form action="{{ route('order.cancel', ['uuid' => $order->uuid]) }}" method="POST"
                  class="mt-5"
                  onsubmit="event.preventDefault(); window.confirmDialog('Yakin batalkan order ini? Tindakan ini tidak bisa dibatalkan.', { title: 'Batalkan Order', type: 'danger', confirmText: 'Ya, Batalkan', cancelText: 'Tidak' }).then(ok => ok && event.target.submit());">
              @csrf
              <button type="submit"
                      class="px-6 py-2.5 rounded-xl text-sm font-medium transition hover:bg-white/10"
                      style="background:transparent;border:1px solid rgba(255,255,255,.2);color:rgba(255,255,255,.7);">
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
            <p class="font-semibold text-navy-800 flex items-center gap-1.5">
              <x-cat-icon :icon="$order->kategoriRef->icon ?? null" :image="$order->kategoriRef->icon_image_url ?? null" class="w-4 h-4 text-navy-700 flex-shrink-0"/>
              {{ $order->kategori }}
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
        // Reload page kalau transition ke selesai/cancelled/expired supaya UI lengkap muncul (rating form, dll)
        if (prev !== this.status && (this.status === 'selesai' || this.status === 'cancelled' || this.status === 'expired')) {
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
  function orderRadar(orderUuid, timeoutTimestamp, currentStatus) {
    return {
      secondsLeft: 0,
      status: currentStatus,
      zashaName: null,
      timerInterval: null,
      pollInterval: null,

      init() {
        this.tick();
        this.timerInterval = setInterval(() => this.tick(), 1000);
        this.pollInterval  = setInterval(() => this.poll(), 10000);
      },

      tick() {
        const now = Math.floor(Date.now() / 1000);
        this.secondsLeft = Math.max(0, timeoutTimestamp - now);
        // Timer berhenti di 00:00 — poll() yang handle reload saat status berubah
      },

      async poll() {
        try {
          const res = await fetch(`/order/${orderUuid}/status`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          });
          if (!res.ok) return;
          const data = await res.json();
          if (data.status !== this.status) {
            this.status = data.status;
            this.zashaName = data.zasha?.nama ?? null;
            clearInterval(this.pollInterval);
            clearInterval(this.timerInterval);
            setTimeout(() => location.reload(), 800);
          }
        } catch (e) {
          // silent fail, retry next interval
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

@push('head')
<style>
  @keyframes radar-pulse-anim {
    0%   { transform: scale(0.3); opacity: 1; }
    100% { transform: scale(1.05); opacity: 0; }
  }
  .radar-pulse { animation: radar-pulse-anim 3s cubic-bezier(.4,0,.6,1) infinite; }

  @keyframes radar-sweep-anim {
    from { transform: rotate(0deg); }
    to   { transform: rotate(360deg); }
  }
  .radar-sweep { animation: radar-sweep-anim 4s linear infinite; }

  @keyframes radar-dot-anim {
    0%,100% { opacity: 0; }
    10%,20% { opacity: 1; }
  }
  .radar-dot { animation: radar-dot-anim 8s ease-out infinite; }

  @keyframes radar-center-pulse-anim {
    0%,100% { transform: translate(-50%,-50%) scale(1); opacity: .6; }
    50%     { transform: translate(-50%,-50%) scale(1.8); opacity: 0; }
  }
  .radar-center-pulse { animation: radar-center-pulse-anim 2s ease-out infinite; }

  @keyframes status-dot-pulse-anim {
    0%,100% { opacity: 1; transform: scale(1); }
    50%     { opacity: .5; transform: scale(.7); }
  }
  .status-dot-pulse { animation: status-dot-pulse-anim 1.5s ease-in-out infinite; }
</style>
@endpush

@endsection
