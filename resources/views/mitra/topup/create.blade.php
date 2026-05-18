@extends('layouts.mitra')

@section('title', 'Topup Baru â€” Mitra Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): form topup
     single-purpose, fokus ke nominal + tombol bayar. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">

    <nav class="flex items-center gap-2 text-sm text-slate-500 mb-4">
      <a href="{{ route('mitra.dashboard') }}" class="hover:text-navy-700 transition">Dashboard</a>
      <span>/</span>
      <a href="{{ route('mitra.topup') }}" class="hover:text-navy-700 transition">Topup</a>
      <span>/</span>
      <span class="text-navy-700 font-semibold">Topup Baru</span>
    </nav>

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-8">

      <div class="text-center mb-6">
        <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <svg class="w-8 h-8 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <h1 class="text-2xl font-extrabold text-navy-800 mb-1">Pilih Nominal Topup</h1>
        <p class="text-sm text-slate-600">Bayar via QRIS, saldo masuk instan setelah konfirmasi</p>
      </div>

      {{-- Info saldo --}}
      <div class="bg-slate-50 rounded-2xl p-4 mb-6">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Saldo Sekarang</p>
            <p class="text-lg font-extrabold text-emerald-700 mt-1">Rp {{ number_format($saldoSekarang, 0, ',', '.') }}</p>
          </div>
          <div>
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Maks Saldo</p>
            <p class="text-lg font-extrabold text-slate-700 mt-1">Rp {{ number_format($maxSaldo, 0, ',', '.') }}</p>
          </div>
        </div>
      </div>

      @if (session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-4 text-sm">
          {{ session('error') }}
        </div>
      @endif
      @if ($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-4 text-sm">
          @foreach ($errors->all() as $err)
            <p>{{ $err }}</p>
          @endforeach
        </div>
      @endif

      <form action="{{ route('mitra.topup.store') }}" method="POST"
            x-data="{ amount: {{ old('amount', 0) }} }">
        @csrf

        {{-- Preset nominal --}}
        <p class="text-sm font-bold text-navy-800 mb-3">Quick Select</p>
        <div class="grid grid-cols-3 gap-2 mb-5">
          @foreach ($presets as $preset)
            <button type="button" @click="amount = {{ $preset }}"
                    :class="amount === {{ $preset }}
                      ? 'bg-emerald-600 text-white border-emerald-600 shadow-md'
                      : 'bg-white text-navy-800 border-slate-200 hover:border-emerald-300'"
                    class="px-3 py-3 rounded-xl border-2 font-semibold text-sm transition">
              Rp {{ number_format($preset / 1000, 0) }}k
            </button>
          @endforeach
        </div>

        {{-- Custom amount --}}
        <div class="mb-5">
          <label class="block text-sm font-bold text-navy-800 mb-2">Atau Custom (Rp)</label>
          <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 font-semibold">Rp</span>
            <input type="number" name="amount" x-model.number="amount"
                   :min="{{ $minAmount }}" max="1000000" step="1000" required
                   class="w-full pl-12 pr-4 py-3 rounded-xl border-2 border-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition font-semibold text-lg">
          </div>
          <p class="mt-1.5 text-xs text-slate-500">
            Minimum Rp {{ number_format($minAmount, 0, ',', '.') }} Â· Saldo akhir tidak boleh melebihi Rp {{ number_format($maxSaldo, 0, ',', '.') }}
          </p>
        </div>

        {{-- Summary --}}
        <div class="bg-emerald-50 rounded-xl p-4 mb-5" x-show="amount >= {{ $minAmount }}" x-cloak>
          <div class="flex items-center justify-between text-sm">
            <span class="text-slate-700">Saldo setelah topup</span>
            <span class="font-extrabold text-emerald-700">
              Rp <span x-text="new Intl.NumberFormat('id-ID').format({{ (int) $saldoSekarang }} + amount)"></span>
            </span>
          </div>
        </div>

        {{-- Fake mode notice --}}
        @if ($isFake)
          <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-900 mb-5">
            <strong>Mode FAKE aktif.</strong> Tidak akan ada QRIS real. Halaman waiting punya tombol untuk simulasi pembayaran.
          </div>
        @endif

        <button type="submit"
                :disabled="amount < {{ $minAmount }}"
                :class="amount < {{ $minAmount }}
                  ? 'w-full bg-slate-300 text-white font-bold py-3.5 rounded-xl cursor-not-allowed'
                  : 'w-full bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30'">
          <span x-text="amount < {{ $minAmount }} ? 'Pilih nominal minimal Rp {{ number_format($minAmount, 0, ',', '.') }}' : 'Lanjut ke Pembayaran â†’'">Lanjut ke Pembayaran â†’</span>
        </button>
      </form>
    </div>

    <div class="text-center mt-6">
      <a href="{{ route('mitra.topup') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Riwayat Topup
      </a>
    </div>
  </div>
</section>

@endsection
