@extends('layouts.public')

@section('title', 'Lupa Password — Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 to-gold-50 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">
      
      <div class="text-center mb-8">
        <div class="w-16 h-16 bg-gold-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <span class="text-3xl">🔑</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Lupa Password?</h1>
        <p class="text-sm text-slate-600">Masukkan nomor HP, kami kirim kode reset ke WhatsApp</p>
      </div>

      @if (session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
          {{ session('error') }}
        </div>
      @endif

      <form action="{{ route('password.forgot.send') }}" method="POST" class="space-y-5">
        @csrf

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nomor HP Terdaftar</label>
          <input type="tel" name="hp" value="{{ old('hp') }}" required autofocus
            class="w-full px-4 py-3 border @error('hp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="08xxxxxxxxxx">
          @error('hp')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
          @enderror
        </div>

        <button type="submit" class="w-full bg-navy-700 text-white font-bold py-3.5 rounded-xl hover:bg-navy-800 transition shadow-lg shadow-navy-700/20">
          Kirim Kode Reset
        </button>

      </form>

      <p class="text-center text-sm text-slate-600 mt-6">
        Ingat password kamu?
        <a href="{{ route('login') }}" class="text-navy-700 font-bold hover:text-gold-600 transition">Masuk di sini</a>
      </p>

    </div>

    <div class="text-center mt-6">
      <a href="{{ route('landing') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Beranda
      </a>
    </div>

  </div>
</section>

@endsection
