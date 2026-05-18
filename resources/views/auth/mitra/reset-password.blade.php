@extends('layouts.mitra')

@section('title', 'Reset Password Mitra â€” Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 via-white to-emerald-50/40 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">

      <div class="text-center mb-7">
        <div class="w-20 h-20 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <svg class="w-10 h-10 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Reset Password</h1>
        <p class="text-sm text-slate-600">OTP dikirim ke <strong class="text-navy-700">{{ $maskedHp }}</strong></p>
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

      <form action="{{ route('mitra.password.reset') }}" method="POST" class="space-y-5">
        @csrf

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2 text-center">Kode OTP</label>
          <input type="text" name="otp" required autofocus maxlength="6" inputmode="numeric"
            class="w-full px-4 py-4 text-center text-2xl font-bold tracking-[0.5em] border @error('otp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="Â·Â·Â·Â·Â·Â·">
          @error('otp') <p class="mt-1 text-xs text-red-600 text-center">{{ $message }}</p> @enderror
        </div>

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Password Baru</label>
          <input type="password" name="password" required
            class="w-full px-4 py-3 border @error('password') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢">
          @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Konfirmasi Password Baru</label>
          <input type="password" name="password_confirmation" required
            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢">
        </div>

        <button type="submit" class="w-full bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
          Reset Password & Masuk
        </button>
      </form>
    </div>

    <div class="text-center mt-6">
      <a href="{{ route('mitra.password.forgot') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kirim OTP ke nomor lain
      </a>
    </div>
  </div>
</section>

@endsection
