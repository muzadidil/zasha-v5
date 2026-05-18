@extends('layouts.mitra')

@section('title', 'Masuk Mitra â€” Zasha.online')
@section('description', 'Masuk ke akun Mitra Zasha.online.')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 via-white to-emerald-50/40 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">

      <div class="text-center mb-7">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha.Online" class="h-16 w-auto mx-auto mb-4" />
        <div class="inline-flex items-center gap-2 bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full text-xs font-semibold mb-3 border border-emerald-200">
          <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"/></svg>
          Area Mitra
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-1">Masuk Sebagai Mitra</h1>
        <p class="text-sm text-slate-600">Akses board order & saldo komisi kamu</p>
      </div>

      @if (session('success'))
        <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-5 text-sm">
          {{ session('success') }}
        </div>
      @endif
      @if (session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
          {{ session('error') }}
        </div>
      @endif

      <form action="{{ route('mitra.login') }}" method="POST" class="space-y-5">
        @csrf

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nomor HP</label>
          <input type="tel" name="hp" value="{{ old('hp') }}" required autofocus
            class="w-full px-4 py-3 border @error('hp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="08xxxxxxxxxx">
          @error('hp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
          <div class="flex items-center justify-between mb-2">
            <label class="text-sm font-semibold text-navy-800">Password</label>
            <a href="{{ route('mitra.password.forgot') }}" class="text-xs text-emerald-700 font-semibold hover:text-emerald-800 transition">Lupa password?</a>
          </div>
          <input type="password" name="password" required
            class="w-full px-4 py-3 border @error('password') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢">
          @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-2">
          <input type="checkbox" name="remember" id="remember" value="1"
            class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
          <label for="remember" class="text-sm text-slate-600">Ingat saya di perangkat ini</label>
        </div>

        <button type="submit" class="w-full bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
          Masuk
        </button>
      </form>

      <div class="my-6 flex items-center gap-3">
        <div class="flex-1 h-px bg-slate-200"></div>
        <span class="text-xs text-slate-400">atau</span>
        <div class="flex-1 h-px bg-slate-200"></div>
      </div>

      <p class="text-center text-sm text-slate-600">
        Belum jadi mitra?
        <a href="{{ route('mitra.register') }}" class="text-emerald-700 font-bold hover:text-emerald-800 transition">Daftar di sini</a>
      </p>
    </div>

    <div class="text-center mt-6 space-y-2">
      <a href="{{ route('mitra.home') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Info Mitra
      </a>
      <p class="text-xs text-slate-400">Kamu pelanggan? <a href="{{ route('login') }}" class="text-navy-700 font-semibold hover:text-emerald-700">Masuk sebagai pelanggan</a></p>
    </div>
  </div>
</section>

@endsection
