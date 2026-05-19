@extends('layouts.mitra')

@section('title', 'Detail Order — Mitra Zasha.online')

@section('content')

@php
  // Helper: tentukan apakah data sensitif pelanggan boleh ditampilkan.
  // Hanya kalau order ini sudah diambil oleh mitra yang lagi buka halaman.
  $showSensitiveData = $isMine;

  // Build WA link dengan pesan template (otomatis ke chat dgn pesan ke-prefill).
  // Normalisasi nomor: strip non-digit, ubah leading 0 → 62 (format wa.me).
  $waLink = null;
  $telLink = null;
  if ($showSensitiveData && $order->pelanggan?->hp) {
      $hp = preg_replace('/\D/', '', $order->pelanggan->hp);
      if (str_starts_with($hp, '0')) $hp = '62' . substr($hp, 1);
      $orderLabel = $order->title ?: \Illuminate\Support\Str::limit($order->deskripsi, 50);
      $waMessage = "Halo Mas/Mbak {$order->pelanggan->nama}, saya Zasha untuk order: {$orderLabel}. "
          . "Sudah saya ambil ya, untuk koordinasi detail bisa langsung di sini.";
      $waLink  = "https://wa.me/{$hp}?text=" . rawurlencode($waMessage);
      $telLink = 'tel:' . $order->pelanggan->hp;
  }
@endphp

{{-- Container width: standardized to /akun (max-w-2xl mx-auto px-4 sm:px-6, pt-24 pb-12). --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500 mb-4 flex-wrap">
      <a href="{{ route('mitra.dashboard') }}" class="hover:text-navy-700 transition">Dashboard</a>
      <span>/</span>
      <a href="{{ route('mitra.board') }}" class="hover:text-navy-700 transition">Board</a>
      <span>/</span>
      <span class="text-navy-700 font-semibold truncate">{{ \Illuminate\Support\Str::limit($order->uuid, 12) }}</span>
    </nav>

    {{-- Flash --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">✓</span>
        <div>{{ session('success') }}</div>
      </div>
    @endif
    @if (session('error'))
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">⚠</span>
        <div>{{ session('error') }}</div>
      </div>
    @endif

    {{-- Status banner kalau sudah diambil oleh kamu --}}
    @if ($isMine)
      @if ($order->isSelesai())
        <div class="bg-gradient-to-r from-navy-700 to-navy-800 rounded-2xl p-5 mb-6 text-white shadow-lg shadow-navy-700/30">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl">✓</div>
            <div>
              <p class="font-bold text-lg">Order Selesai</p>
              <p class="text-sm text-navy-100">Order ditandai selesai pada {{ $order->updated_at->translatedFormat('d M Y, H:i') }}.</p>
            </div>
          </div>
        </div>
      @elseif ($order->isDiambil())
        <div class="bg-gradient-to-r from-emerald-500 to-emerald-600 rounded-2xl p-5 mb-6 text-white shadow-lg shadow-emerald-500/30">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl">🎉</div>
            <div>
              <p class="font-bold text-lg">Order ini sudah kamu ambil</p>
              <p class="text-sm text-emerald-50">Kontak pelanggan via WhatsApp, koordinasi langsung untuk eksekusi.</p>
            </div>
          </div>
        </div>
      @endif
    @endif

    {{-- Card utama --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden mb-6">

      {{-- Header --}}
      <div class="p-6 sm:p-8 border-b border-slate-100">
        <div class="flex items-start gap-4 mb-4">
          <div class="w-14 h-14 rounded-2xl bg-emerald-50 flex items-center justify-center flex-shrink-0">
            <x-cat-icon :icon="$order->kategoriRef->icon ?? null" class="w-8 h-8 text-emerald-700"/>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-emerald-700 uppercase tracking-wide">{{ $order->kategori }}</p>
            <h1 class="text-lg sm:text-xl font-extrabold text-navy-800 mt-1 leading-tight">{{ $order->deskripsi }}</h1>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Budget</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format($order->budget, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Dibayar pelanggan ke kamu</p>
          </div>
          <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Komisi 5%</p>
            <p class="text-2xl font-extrabold text-amber-700 mt-1">Rp {{ number_format($order->komisi, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Dipotong dari saldomu</p>
          </div>
        </div>
      </div>

      {{-- Detail --}}
      <div class="p-6 sm:p-8 space-y-5">

        <div class="grid sm:grid-cols-2 gap-5">
          <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Metode Bayar</p>
            <p class="text-sm text-navy-800 font-semibold uppercase">{{ str_replace('_', ' ', $order->metode_bayar) }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Timeout</p>
            <p class="text-sm font-semibold {{ $order->timeout_at->diffInMinutes(now()) < 15 ? 'text-red-600' : 'text-navy-800' }}">
              {{ $order->timeout_at->translatedFormat('d M H:i') }} ({{ $order->timeout_at->diffForHumans() }})
            </p>
          </div>
          <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Posted</p>
            <p class="text-sm text-navy-800">{{ $order->created_at->translatedFormat('d M Y, H:i') }} ({{ $order->created_at->diffForHumans() }})</p>
          </div>
          <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Tier Pelanggan</p>
            <p class="text-sm font-semibold text-navy-800">
              Tier {{ $order->pelanggan?->tier ?? '1' }}
              @if ($order->tier_required === '2' || $order->tier_required === 2)
                <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-800 px-2 py-0.5 rounded-full text-xs font-semibold border border-amber-200 ml-1">
                  Order butuh tier 2
                </span>
              @endif
            </p>
          </div>
        </div>

        {{-- Lokasi --}}
        <div>
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Lokasi</p>
          @if ($showSensitiveData)
            <p class="text-sm text-navy-800 mb-3">{{ $order->alamat ?: '—' }}</p>
            @if ($order->lokasi_lat && $order->lokasi_lng)
              {{-- Tombol prominent: directions mode (api=1&destination=) → buka turn-by-turn navigation,
                   bukan cuma pin. Mobile auto-redirect ke app Google Maps native. --}}
              <a href="https://www.google.com/maps/dir/?api=1&destination={{ $order->lokasi_lat }},{{ $order->lokasi_lng }}"
                 target="_blank" rel="noopener"
                 class="inline-flex items-center justify-center gap-2 w-full bg-navy-700 hover:bg-navy-800 text-white font-semibold py-3 px-6 rounded-2xl transition shadow-md">
                <x-zicon name="map-pin" class="w-5 h-5"/>
                <span>Navigasi ke Lokasi</span>
              </a>
            @endif
          @else
            <p class="text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($order->alamat, 60, '...') }}</p>
            <p class="text-xs text-slate-400 mt-0.5 italic">🔒 Alamat lengkap muncul setelah kamu ambil order</p>
          @endif
        </div>

        {{-- Pelanggan info --}}
        <div class="bg-slate-50 rounded-2xl p-4">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-3">Pelanggan</p>
          <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-navy-200 flex items-center justify-center font-bold text-navy-700 flex-shrink-0">
              {{ strtoupper(substr($order->pelanggan?->nama ?? 'P', 0, 1)) }}
            </div>
            <div class="flex-1 min-w-0">
              <p class="font-semibold text-navy-800 text-sm truncate">{{ $order->pelanggan?->nama ?? 'Pelanggan' }}</p>
              @if ($showSensitiveData && $order->pelanggan?->hp)
                <p class="text-xs text-slate-600 font-mono">{{ $order->pelanggan->hp }}</p>
              @else
                <p class="text-xs text-slate-400 italic">🔒 Nomor WhatsApp muncul setelah ambil order</p>
              @endif
            </div>
          </div>

          @if ($showSensitiveData && $waLink && $telLink)
            {{-- Grid 2 tombol kontak — WA (pesan ter-prefill) + Telepon (device dial) --}}
            <div class="grid grid-cols-2 gap-2">
              <a href="{{ $waLink }}" target="_blank" rel="noopener"
                 class="inline-flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white font-semibold py-3 px-4 rounded-xl transition shadow-sm">
                <x-zicon name="chat-bubble" class="w-5 h-5"/>
                <span>WhatsApp</span>
              </a>
              <a href="{{ $telLink }}"
                 class="inline-flex items-center justify-center gap-2 bg-slate-700 hover:bg-slate-800 text-white font-semibold py-3 px-4 rounded-xl transition shadow-sm">
                <x-zicon name="phone" class="w-5 h-5"/>
                <span>Telepon</span>
              </a>
            </div>
          @endif
        </div>

        {{-- Tag eksklusif info --}}
        @if ($order->isTagAktif() && $order->tag_zasha_id === $zasha->id)
          <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3 rounded-r-lg text-xs leading-relaxed">
            <strong>⭐ Order eksklusif untuk kamu.</strong>
            Pelanggan pernah pakai jasa kamu dan ingin booking ulang. Kamu punya
            <strong>{{ $order->tag_expired_at?->diffForHumans() }}</strong> untuk ambil.
            Setelah itu order masuk board terbuka.
          </div>
        @endif
      </div>

      {{-- Footer aksi --}}
      <div class="bg-slate-50 px-6 sm:px-8 py-5 border-t border-slate-100">

        @if ($isMine && $order->isDiambil())
          {{-- Status: diambil, belum selesai → tombol Tandai Selesai --}}
          <div class="space-y-4">
            <p class="text-sm text-slate-600 leading-relaxed">
              Sudah selesai koordinasi & eksekusi dengan pelanggan?
              Tandai selesai di sini biar bisa kasih rating & ambil order baru.
            </p>
            <form action="{{ route('mitra.board.complete', ['uuid' => $order->uuid]) }}" method="POST"
                  onsubmit="event.preventDefault(); window.confirmDialog('Yakin order sudah selesai? Tindakan ini tidak bisa dibatalkan.', { title: 'Tandai Selesai', type: 'warning', confirmText: 'Ya, Selesai', cancelText: 'Belum' }).then(ok => ok && event.target.submit());">
              @csrf
              <button type="submit"
                      class="w-full inline-flex items-center justify-center gap-2 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Tandai Order Selesai
              </button>
            </form>
          </div>

        @elseif ($isMine && $order->isSelesai())
          {{-- Status: selesai → form rating ATAU tampil rating yang sudah dikirim --}}
          @if ($hasRated)
            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 text-center">
              <div class="w-12 h-12 mx-auto bg-emerald-100 rounded-full flex items-center justify-center mb-3">
                <svg class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              </div>
              <p class="font-bold text-emerald-900 mb-1">Order Selesai & Sudah Di-rating</p>
              <p class="text-xs text-emerald-800">Makasih sudah kasih rating ke pelanggan!</p>

              @if ($ratingFromPelanggan)
                <div class="mt-4 pt-4 border-t border-emerald-200 text-left">
                  <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide mb-1">Pelanggan kasih kamu</p>
                  <div class="flex items-center gap-1 mb-1">
                    @for ($i = 1; $i <= 5; $i++)
                      <span class="text-lg {{ $i <= $ratingFromPelanggan->bintang ? 'text-gold-500' : 'text-slate-200' }}">★</span>
                    @endfor
                    <span class="text-sm font-bold text-navy-800 ml-2">{{ $ratingFromPelanggan->bintang }}/5</span>
                  </div>
                  @if ($ratingFromPelanggan->komentar)
                    <p class="text-xs text-slate-700 italic">"{{ $ratingFromPelanggan->komentar }}"</p>
                  @endif
                </div>
              @endif

              <div class="mt-4 pt-4 border-t border-emerald-200">
                <a href="{{ route('mitra.board') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition">
                  Cari order baru →
                </a>
              </div>
            </div>
          @else
            <form action="{{ route('mitra.board.rate', ['uuid' => $order->uuid]) }}" method="POST"
                  x-data="{ bintang: {{ old('bintang', 0) }}, hover: 0 }">
              @csrf
              <p class="text-sm font-bold text-navy-800 mb-3">Kasih rating ke pelanggan</p>

              {{-- Bintang interaktif --}}
              <div class="flex items-center gap-1 mb-3">
                @for ($i = 1; $i <= 5; $i++)
                  <button type="button" @click="bintang = {{ $i }}" @mouseover="hover = {{ $i }}" @mouseleave="hover = 0"
                          class="text-3xl transition-transform hover:scale-110">
                    <span :class="(hover || bintang) >= {{ $i }} ? 'text-gold-500' : 'text-slate-200'">★</span>
                  </button>
                @endfor
                <span class="text-sm text-slate-500 ml-3" x-text="bintang ? bintang + '/5' : 'Pilih bintang'"></span>
              </div>
              <input type="hidden" name="bintang" :value="bintang">
              @error('bintang') <p class="text-xs text-red-600 mb-2">{{ $message }}</p> @enderror

              <textarea name="komentar" rows="3" maxlength="500"
                        placeholder="Komentar (opsional) — misal: pelanggan ramah, pembayaran lancar..."
                        class="w-full px-4 py-3 rounded-xl border @error('komentar') border-red-300 @else border-slate-200 @enderror focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition text-sm resize-none">{{ old('komentar') }}</textarea>
              @error('komentar') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

              <button type="submit"
                      :disabled="bintang === 0"
                      :class="bintang === 0
                        ? 'mt-3 w-full bg-slate-300 text-white font-bold py-3 rounded-xl cursor-not-allowed'
                        : 'mt-3 w-full bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30'">
                <span x-text="bintang === 0 ? 'Pilih bintang dulu' : 'Kirim Rating'">Pilih bintang dulu</span>
              </button>
            </form>
          @endif

        @elseif ($isMine)
          {{-- Status lain (cancelled, dst) untuk order yang pernah kita ambil --}}
          <div class="text-sm text-slate-600 text-center">
            Status order: <strong>{{ $order->status }}</strong>.
            <a href="{{ route('mitra.board') }}" class="text-emerald-700 font-semibold hover:text-emerald-800 transition ml-2">Kembali ke Board →</a>
          </div>

        @elseif (!$order->isPending())
          <div class="text-sm text-slate-600 text-center">
            Order ini sudah {{ $order->status }} — tidak bisa diambil lagi.
            <a href="{{ route('mitra.board') }}" class="text-emerald-700 font-semibold hover:text-emerald-800 transition ml-2">Lihat order lain →</a>
          </div>

        @elseif (!$zasha->isActive())
          <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3 rounded-r-lg text-xs">
            <strong>Akun belum aktif.</strong>
            Tunggu admin verifikasi dulu sebelum bisa ambil order.
          </div>

        @elseif (!$saldoCukup)
          <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-4 rounded-r-lg">
            <p class="font-bold text-sm mb-1">Saldo tidak cukup untuk komisi</p>
            <p class="text-xs leading-relaxed mb-3">
              Kamu butuh saldo minimal <strong>Rp {{ number_format($order->komisi, 0, ',', '.') }}</strong>
              (saldo sekarang: Rp {{ number_format($zasha->balanceFloat ?? 0, 0, ',', '.') }}).
              Topup dulu untuk ambil order ini.
            </p>
            <a href="{{ route('mitra.topup.create') }}"
               class="inline-flex items-center gap-2 bg-amber-600 text-white font-bold px-4 py-2 rounded-full hover:bg-amber-700 transition shadow-md text-xs">
              Topup Saldo Sekarang
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </a>
          </div>

        @else
          <form action="{{ route('mitra.board.take', ['uuid' => $order->uuid]) }}" method="POST"
                onsubmit="event.preventDefault(); window.confirmDialog('Komisi Rp {{ number_format($order->komisi, 0, ',', '.') }} akan dipotong dari saldomu sekarang (hangus kalau order cancel). Lanjut?', { title: 'Ambil Order', type: 'warning', confirmText: 'Ya, Ambil', cancelText: 'Batal' }).then(ok => ok && event.target.submit());">
            @csrf
            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
              Ambil Order Ini (Komisi Rp {{ number_format($order->komisi, 0, ',', '.') }})
            </button>
            <p class="mt-2 text-xs text-slate-500 text-center">
              Dengan klik, kamu setuju komisi 5% dipotong di depan. Lihat <a href="{{ route('terms') }}" target="_blank" class="text-navy-700 underline hover:text-emerald-700">Syarat & Ketentuan</a>.
            </p>
          </form>
        @endif
      </div>
    </div>

    <div class="text-center">
      <a href="{{ route('mitra.board') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Board
      </a>
    </div>
  </div>
</section>

@endsection
