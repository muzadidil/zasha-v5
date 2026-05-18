@extends('layouts.mitra')

@section('title', 'Lupa Password Mitra â€” Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 via-white to-emerald-50/40 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">

      <div class="text-center mb-7">
        <div class="w-20 h-20 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <svg class="w-10 h-10 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Lupa Password Mitra</h1>
        <p class="text-sm text-slate-600">Masukkan nomor HP mitra kamu. Kami kirim OTP via WhatsApp.</p>
      </div>

      @if (session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
          {{ session('error') }}
        </div>
      @endif

      <form action="{{ route('mitra.password.forgot.send') }}" method="POST" class="space-y-5">
        @csrf

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nomor HP Terdaftar</label>
          <input type="tel" name="hp" value="{{ old('hp') }}" required autofocus
            class="w-full px-4 py-3 border @error('hp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="08xxxxxxxxxx">
          @error('hp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
          Kirim Kode OTP via WhatsApp
        </button>
      </form>

      <p class="text-center text-sm text-slate-600 mt-6">
        Ingat password?
        <a href="{{ route('mitra.login') }}" class="text-emerald-700 font-bold hover:text-emerald-800 transition">Masuk</a>
      </p>
    </div>

    <div class="text-center mt-6">
      <a href="{{ route('mitra.home') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Info Mitra
      </a>
    </div>
  </div>
</section>

@endsection
