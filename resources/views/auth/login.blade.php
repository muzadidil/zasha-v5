@extends('layouts.public')

@section('title', 'Masuk — Zasha.online')
@section('description', 'Masuk ke akun Zasha.online dengan nomor HP dan password.')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 to-gold-50 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    {{-- Card Login --}}
    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">
      
      {{-- Header --}}
      <div class="text-center mb-8">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha.Online" class="h-20 w-auto mx-auto mb-4" />
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Selamat Datang Kembali</h1>
        <p class="text-sm text-slate-600">Masuk ke akun Zasha.online kamu</p>
      </div>

      {{-- Flash Messages --}}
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

      {{-- Form Login --}}
      <form action="{{ route('login') }}" method="POST" class="space-y-5">
        @csrf

        {{-- Nomor HP --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nomor HP</label>
          <input type="tel" name="hp" value="{{ old('hp') }}" required autofocus
            class="w-full px-4 py-3 border @error('hp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="08xxxxxxxxxx">
          @error('hp')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
          @enderror
        </div>

        {{-- Password --}}
        <div>
          <div class="flex items-center justify-between mb-2">
            <label class="block text-sm font-semibold text-navy-800">Password</label>
            <a href="{{ route('password.forgot') }}" class="text-xs text-navy-700 hover:text-gold-600 font-medium">Lupa password?</a>
          </div>
          <div class="relative">
            <input type="password" name="password" id="password-input" required
              class="w-full px-4 py-3 pr-12 border @error('password') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
              placeholder="••••••••">
            <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-navy-700">
              <svg id="eye-open" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
              <svg id="eye-closed" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
            </button>
          </div>
          @error('password')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
          @enderror
        </div>

        {{-- Remember --}}
        <div class="flex items-center">
          <input type="checkbox" name="remember" id="remember" value="1"
            class="w-4 h-4 text-navy-700 border-slate-300 rounded focus:ring-navy-500">
          <label for="remember" class="ml-2 text-sm text-slate-600">Ingat saya</label>
        </div>

        {{-- Tombol Masuk --}}
        <button type="submit" class="w-full bg-navy-700 text-white font-bold py-3.5 rounded-xl hover:bg-navy-800 transition shadow-lg shadow-navy-700/20">
          Masuk
        </button>

      </form>

      {{-- Divider --}}
      <div class="my-6 flex items-center gap-3">
        <div class="flex-1 h-px bg-slate-200"></div>
        <span class="text-xs text-slate-400">atau</span>
        <div class="flex-1 h-px bg-slate-200"></div>
      </div>

      {{-- Link Register --}}
      <p class="text-center text-sm text-slate-600">
        Belum punya akun?
        <a href="{{ route('register') }}" class="text-navy-700 font-bold hover:text-gold-600 transition">Daftar gratis</a>
      </p>

    </div>

    {{-- Back to Home --}}
    <div class="text-center mt-6">
      <a href="{{ route('landing') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Beranda
      </a>
    </div>

  </div>
</section>

@push('scripts')
<script>
  function togglePassword() {
    const input = document.getElementById('password-input');
    const eyeOpen = document.getElementById('eye-open');
    const eyeClosed = document.getElementById('eye-closed');
    
    if (input.type === 'password') {
      input.type = 'text';
      eyeOpen.classList.add('hidden');
      eyeClosed.classList.remove('hidden');
    } else {
      input.type = 'password';
      eyeOpen.classList.remove('hidden');
      eyeClosed.classList.add('hidden');
    }
  }
</script>
@endpush

@endsection