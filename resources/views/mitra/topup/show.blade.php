@extends('layouts.mitra')

@section('title', 'Pembayaran Topup — Mitra Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): receipt
     topup, info terpusat (status QRIS + timer poll). --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8"
       x-data="topupPoll({{ $topup->id }}, '{{ $topup->status }}')"
       x-init="start()">

    <nav class="flex items-center gap-2 text-sm text-slate-500 mb-4">
      <a href="{{ route('mitra.dashboard') }}" class="hover:text-navy-700 transition">Dashboard</a>
      <span>/</span>
      <a href="{{ route('mitra.topup') }}" class="hover:text-navy-700 transition">Topup</a>
      <span>/</span>
      <span class="text-navy-700 font-semibold">#{{ $topup->id }}</span>
    </nav>

    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-4 text-sm flex items-start gap-3">
        <span class="text-lg">✓</span><div>{{ session('success') }}</div>
      </div>
    @endif
    @if (session('error'))
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-4 text-sm flex items-start gap-3">
        <span class="text-lg">⚠</span><div>{{ session('error') }}</div>
      </div>
    @endif

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden">

      {{-- Status header berubah sesuai state --}}
      <div class="p-6 sm:p-8 text-center border-b border-slate-100"
           :class="state === 'paid'    ? 'bg-gradient-to-br from-emerald-500 to-emerald-700 text-white' :
                   state === 'failed'  ? 'bg-gradient-to-br from-red-500 to-red-700 text-white' :
                   state === 'expired' ? 'bg-slate-100 text-slate-800' :
                                         'bg-gradient-to-br from-amber-400 to-amber-600 text-white'">

        {{-- Icon by state --}}
        <div class="w-20 h-20 mx-auto rounded-3xl flex items-center justify-center mb-4 text-4xl bg-white/20" x-cloak x-show="state === 'paid'">✓</div>
        <div class="w-20 h-20 mx-auto rounded-3xl flex items-center justify-center mb-4 text-4xl bg-white/20" x-cloak x-show="state === 'failed'">✗</div>
        <div class="w-20 h-20 mx-auto rounded-3xl flex items-center justify-center mb-4 text-4xl bg-white/20" x-cloak x-show="state === 'expired'">⌛</div>
        <div class="w-20 h-20 mx-auto rounded-3xl flex items-center justify-center mb-4 text-4xl bg-white/20" x-cloak x-show="state === 'pending'">
          <svg class="w-10 h-10 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
        </div>

        <h1 class="text-2xl font-extrabold mb-2"
            x-text="state === 'paid'    ? 'Pembayaran Berhasil' :
                    state === 'failed'  ? 'Pembayaran Gagal' :
                    state === 'expired' ? 'Pembayaran Kadaluarsa' :
                                          'Menunggu Pembayaran'">Menunggu Pembayaran</h1>
        <p class="text-3xl font-extrabold mb-1">Rp {{ number_format((float) $topup->amount, 0, ',', '.') }}</p>
        <p class="text-sm opacity-90" x-show="state === 'pending'">
          Selesaikan pembayaran dalam <strong x-text="countdown"></strong>
        </p>
        <p class="text-sm opacity-90" x-show="state === 'paid'">
          Saldo sudah masuk ke akun kamu
        </p>
      </div>

      {{-- Body: detail + QR / aksi --}}
      <div class="p-6 sm:p-8">

        {{-- PENDING --}}
        <div x-show="state === 'pending'" x-cloak>
          @if ($isFake)
            <div class="bg-amber-50 border-2 border-amber-200 rounded-2xl p-5 mb-5 text-center">
              <p class="text-sm font-bold text-amber-900 mb-2">🔧 Mode FAKE (Dev)</p>
              <p class="text-xs text-amber-800 mb-4 leading-relaxed">
                Tokopay belum dikonfigurasi. Tidak ada QRIS real.
                Klik tombol di bawah untuk simulasi pembayaran berhasil:
              </p>
              <form action="{{ route('mitra.topup.fakePay', ['id' => $topup->id]) }}" method="POST">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-emerald-600 text-white font-bold px-6 py-3 rounded-full hover:bg-emerald-700 transition shadow-md text-sm">
                  ✓ Simulasi Bayar Sekarang
                </button>
              </form>
            </div>
          @elseif ($topup->qr_link || $topup->payment_url)
            <div class="text-center mb-5">
              @if ($topup->qr_link)
                <p class="text-sm text-slate-500 mb-3">Scan QR di bawah dengan aplikasi pembayaran kamu:</p>
                <div class="bg-white border-2 border-slate-200 rounded-2xl p-4 inline-block mb-3">
                  <img src="{{ $topup->qr_link }}"
                       alt="QRIS Pembayaran Rp {{ number_format((float) $topup->amount, 0, ',', '.') }}"
                       class="w-56 h-56 mx-auto object-contain">
                </div>
                @if ($topup->payment_url)
                  <p class="text-xs text-slate-400">
                    Atau
                    <a href="{{ $topup->payment_url }}" target="_blank" rel="noopener"
                       class="text-navy-700 underline hover:text-navy-900">
                      buka halaman Tokopay
                    </a>
                  </p>
                @endif
              @else
                {{-- Fallback: tidak ada qr_link, hanya pay_url --}}
                <a href="{{ $topup->payment_url }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 bg-navy-700 text-white font-bold px-6 py-3 rounded-full hover:bg-navy-800 transition shadow-md text-sm">
                  Buka Halaman Pembayaran Tokopay
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
              @endif
            </div>
          @endif

          <div class="bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="text-slate-500">Reference ID</span>
              <span class="font-mono text-navy-800">{{ \Illuminate\Support\Str::limit($topup->reference_id, 16) }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-slate-500">Provider</span>
              <span class="font-semibold text-navy-800 uppercase">{{ $topup->provider }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-slate-500">Dibuat</span>
              <span class="font-semibold text-navy-800">{{ $topup->created_at->translatedFormat('d M H:i') }}</span>
            </div>
          </div>

          <p class="text-xs text-slate-500 text-center mt-4">
            Halaman ini auto-refresh tiap 5 detik. Setelah bayar, saldo otomatis terupdate.
          </p>
        </div>

        {{-- PAID --}}
        <div x-show="state === 'paid'" x-cloak class="text-center">
          <p class="text-sm text-slate-600 mb-5 leading-relaxed">
            Topup berhasil. Saldo komisi kamu sudah bertambah dan siap dipakai untuk ambil order.
          </p>
          <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('mitra.board') }}"
               class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold px-6 py-3 rounded-full hover:from-emerald-700 hover:to-emerald-800 transition shadow-md text-sm">
              Cari Order Baru
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </a>
            <a href="{{ route('mitra.dashboard') }}"
               class="inline-flex items-center justify-center gap-2 bg-white text-navy-700 font-bold px-6 py-3 rounded-full border-2 border-navy-200 hover:border-emerald-400 transition text-sm">
              Kembali ke Dashboard
            </a>
          </div>
        </div>

        {{-- FAILED --}}
        <div x-show="state === 'failed'" x-cloak class="text-center">
          <p class="text-sm text-red-700 mb-4">{{ $topup->failed_reason ?: 'Pembayaran tidak berhasil diproses.' }}</p>
          <a href="{{ route('mitra.topup.create') }}"
             class="inline-flex items-center gap-2 bg-emerald-600 text-white font-bold px-6 py-3 rounded-full hover:bg-emerald-700 transition shadow-md text-sm">
            Coba Topup Lagi
          </a>
        </div>

        {{-- EXPIRED --}}
        <div x-show="state === 'expired'" x-cloak class="text-center">
          <p class="text-sm text-slate-600 mb-4">Request topup ini sudah lewat batas waktu (30 menit). Silakan buat request baru.</p>
          <a href="{{ route('mitra.topup.create') }}"
             class="inline-flex items-center gap-2 bg-emerald-600 text-white font-bold px-6 py-3 rounded-full hover:bg-emerald-700 transition shadow-md text-sm">
            Topup Baru
          </a>
        </div>
      </div>
    </div>

    <div class="text-center mt-6">
      <a href="{{ route('mitra.topup') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Lihat Riwayat Topup
      </a>
    </div>
  </div>
</section>

@push('scripts')
<script>
  function topupPoll(id, initialState) {
    return {
      state: initialState,
      countdown: '—',
      pollInterval: null,
      countdownInterval: null,

      start() {
        if (this.state !== 'pending') return;
        this.poll();
        this.pollInterval = setInterval(() => this.poll(), 5000);
      },

      async poll() {
        try {
          const res = await fetch(`{{ route('mitra.topup.status', ['id' => $topup->id]) }}`);
          const data = await res.json();
          this.state = data.status;
          this.countdown = this.formatCountdown(data.expired_in_s);
          if (this.state !== 'pending') {
            clearInterval(this.pollInterval);
            // Reload setelah 1 detik untuk update flash & UI server-rendered
            if (this.state === 'paid') {
              setTimeout(() => window.location.reload(), 1500);
            }
          }
        } catch (e) {
          console.error('Poll error:', e);
        }
      },

      formatCountdown(seconds) {
        if (seconds <= 0) return 'Kadaluarsa';
        const m = Math.floor(seconds / 60);
        const s = seconds % 60;
        return `${m}:${s.toString().padStart(2, '0')}`;
      },
    };
  }
</script>
@endpush

@endsection
