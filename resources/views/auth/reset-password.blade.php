@extends('layouts.public')

@section('title', 'Reset Password — Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 to-gold-50 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">
      
      <div class="text-center mb-6">
        <div class="w-16 h-16 bg-emerald-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <span class="text-3xl">🔐</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Reset Password</h1>
        <p class="text-sm text-slate-600">Kode OTP dikirim ke</p>
        <p class="text-base font-bold text-navy-700 mt-1">{{ $maskedHp }}</p>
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

      <form action="{{ route('password.reset') }}" method="POST" class="space-y-5">
        @csrf

        {{-- OTP --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Kode OTP (6 digit)</label>
          <input type="text" name="otp" required autofocus maxlength="6" inputmode="numeric"
            class="w-full px-4 py-3 text-center text-xl font-bold tracking-[0.3em] border @error('otp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="······">
          @error('otp')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
          @enderror
        </div>

        {{-- Password baru --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Password Baru</label>
          <input type="password" name="password" required
            class="w-full px-4 py-3 border @error('password') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="••••••••">
          @error('password')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
          @enderror
        </div>

        {{-- Confirm --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Konfirmasi Password</label>
          <input type="password" name="password_confirmation" required
            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="••••••••">
        </div>

        <button type="submit" class="w-full bg-navy-700 text-white font-bold py-3.5 rounded-xl hover:bg-navy-800 transition shadow-lg shadow-navy-700/20">
          Reset Password
        </button>

      </form>

    </div>

  </div>
</section>

@endsection
