@extends('layouts.public')

@section('title', 'Daftar — Zasha.online')
@section('description', 'Daftar akun baru Zasha.online. Gratis dan mudah, verifikasi via WhatsApp.')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 to-gold-50 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">
      
      {{-- Header --}}
      <div class="text-center mb-8">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha.Online" class="h-20 w-auto mx-auto mb-4" />
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Daftar Akun Baru</h1>
        <p class="text-sm text-slate-600">Gratis, verifikasi via WhatsApp</p>
      </div>

      {{-- Flash --}}
      @if (session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
          {{ session('error') }}
        </div>
      @endif

      {{-- Form Register --}}
      <form action="{{ route('register') }}" method="POST" class="space-y-5">
        @csrf

        {{-- Nama --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nama Lengkap</label>
          <input type="text" name="nama" value="{{ old('nama') }}" required autofocus
            class="w-full px-4 py-3 border @error('nama') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="Nama kamu">
          @error('nama')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
          @enderror
        </div>

        {{-- Nomor HP --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nomor HP <span class="text-xs font-normal text-slate-500">(yang aktif WhatsApp)</span></label>
          <input type="tel" name="hp" value="{{ old('hp') }}" required
            class="w-full px-4 py-3 border @error('hp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="08xxxxxxxxxx">
          @error('hp')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
          @enderror
          <p class="mt-1 text-xs text-slate-500">Kode OTP akan dikirim ke WhatsApp ini</p>
        </div>

        {{-- Password --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Password <span class="text-xs font-normal text-slate-500">(min 6 karakter)</span></label>
          <input type="password" name="password" required
            class="w-full px-4 py-3 border @error('password') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="••••••••">
          @error('password')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
          @enderror
        </div>

        {{-- Confirm Password --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Konfirmasi Password</label>
          <input type="password" name="password_confirmation" required
            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="••••••••">
        </div>

        {{-- Agree --}}
        <div class="flex items-start gap-2">
          <input type="checkbox" name="agree" id="agree" value="1" required {{ old('agree') ? 'checked' : '' }}
            class="mt-1 w-4 h-4 text-navy-700 border-slate-300 rounded focus:ring-navy-500">
          <label for="agree" class="text-xs text-slate-600 leading-relaxed">
            Saya menyetujui 
            <a href="{{ route('terms') }}" target="_blank" class="text-navy-700 font-semibold hover:text-gold-600">Syarat & Ketentuan</a>
            dan 
            <a href="{{ route('privacy') }}" target="_blank" class="text-navy-700 font-semibold hover:text-gold-600">Kebijakan Privasi</a>
            Zasha.online
          </label>
        </div>
        @error('agree')
          <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror

        {{-- Tombol --}}
        <button type="submit" class="w-full bg-navy-700 text-white font-bold py-3.5 rounded-xl hover:bg-navy-800 transition shadow-lg shadow-navy-700/20">
          Daftar & Kirim OTP
        </button>

      </form>

      {{-- Divider --}}
      <div class="my-6 flex items-center gap-3">
        <div class="flex-1 h-px bg-slate-200"></div>
        <span class="text-xs text-slate-400">atau</span>
        <div class="flex-1 h-px bg-slate-200"></div>
      </div>

      {{-- Link Login --}}
      <p class="text-center text-sm text-slate-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="text-navy-700 font-bold hover:text-gold-600 transition">Masuk di sini</a>
      </p>

    </div>

    {{-- Back --}}
    <div class="text-center mt-6">
      <a href="{{ route('landing') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Beranda
      </a>
    </div>

  </div>
</section>

@endsection