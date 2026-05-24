@extends('layouts.mitra')

@section('title', 'Daftar Mitra — Zasha.online')
@section('description', 'Daftar jadi Mitra Zasha. Welcome bonus Rp 25.000, komisi cuma 5%.')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 via-white to-emerald-50/40 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    {{-- Progress Stepper --}}
    <div class="flex items-center justify-center gap-2 mb-6">
      <div class="flex flex-col items-center">
        <div class="w-8 h-8 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shadow-md">1</div>
        <span class="text-xs font-semibold text-emerald-700 mt-1">Data</span>
      </div>
      <div class="flex-1 h-0.5 bg-slate-200 max-w-[40px]"></div>
      <div class="flex flex-col items-center opacity-50">
        <div class="w-8 h-8 rounded-full bg-slate-300 text-white text-xs font-bold flex items-center justify-center">2</div>
        <span class="text-xs text-slate-500 mt-1">OTP</span>
      </div>
      <div class="flex-1 h-0.5 bg-slate-200 max-w-[40px]"></div>
      <div class="flex flex-col items-center opacity-50">
        <div class="w-8 h-8 rounded-full bg-slate-300 text-white text-xs font-bold flex items-center justify-center">3</div>
        <span class="text-xs text-slate-500 mt-1">KTP</span>
      </div>
    </div>

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">

      {{-- Header --}}
      <div class="text-center mb-7">
        <div class="inline-flex items-center gap-2 bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full text-xs font-semibold mb-3 border border-emerald-200">
          <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
          Pendaftaran Mitra
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Daftar Sebagai Mitra</h1>
        <p class="text-sm text-slate-600">Welcome bonus <strong class="text-emerald-700">Rp 25.000</strong> menanti</p>
      </div>

      @if (session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
          {{ session('error') }}
        </div>
      @endif

      <form action="{{ route('mitra.register') }}" method="POST" class="space-y-5">
        @csrf
        {{-- Referral kode dari ?ref=KODE URL — forward saat submit supaya
             upline_id ke-set di controller. Empty/null = no upline. --}}
        <input type="hidden" name="ref" value="{{ $ref ?? old('ref', request()->query('ref')) }}">

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nama Lengkap <span class="text-xs font-normal text-slate-500">(sesuai KTP)</span></label>
          <input type="text" name="nama" value="{{ old('nama') }}" required autofocus
            class="w-full px-4 py-3 border @error('nama') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="Nama sesuai KTP">
          @error('nama') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nomor WhatsApp</label>
          <input type="tel" name="hp" value="{{ old('hp') }}" required
            class="w-full px-4 py-3 border @error('hp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="08xxxxxxxxxx">
          @error('hp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          <p class="mt-1 text-xs text-slate-500">Kode OTP & notif order akan dikirim ke nomor ini</p>
        </div>

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">NIK KTP <span class="text-xs font-normal text-slate-500">(16 digit)</span></label>
          <input type="text" name="ktp_nik" value="{{ old('ktp_nik') }}" required maxlength="16" inputmode="numeric"
            class="w-full px-4 py-3 border @error('ktp_nik') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition font-mono"
            placeholder="3509xxxxxxxxxxxx">
          @error('ktp_nik') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          <p class="mt-1 text-xs text-slate-500">1 NIK = 1 akun. Anti-fraud: tidak bisa daftar 2x dengan KTP yang sama.</p>
        </div>

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Password <span class="text-xs font-normal text-slate-500">(min 6 karakter)</span></label>
          <input type="password" name="password" required
            class="w-full px-4 py-3 border @error('password') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="••••••••">
          @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Konfirmasi Password</label>
          <input type="password" name="password_confirmation" required
            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="••••••••">
        </div>

        <div class="flex items-start gap-2">
          <input type="checkbox" name="agree" id="agree" value="1" required {{ old('agree') ? 'checked' : '' }}
            class="mt-1 w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
          <label for="agree" class="text-xs text-slate-600 leading-relaxed">
            Saya menyetujui
            <a href="{{ route('terms') }}" target="_blank" class="text-navy-700 font-semibold hover:text-emerald-600">Syarat & Ketentuan</a>
            dan
            <a href="{{ route('privacy') }}" target="_blank" class="text-navy-700 font-semibold hover:text-emerald-600">Kebijakan Privasi</a>
            Zasha.online. Saya bersedia memberikan data KTP yang valid.
          </label>
        </div>
        @error('agree') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

        <button type="submit" class="w-full bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
          Lanjut Verifikasi OTP →
        </button>
      </form>

      <div class="my-6 flex items-center gap-3">
        <div class="flex-1 h-px bg-slate-200"></div>
        <span class="text-xs text-slate-400">atau</span>
        <div class="flex-1 h-px bg-slate-200"></div>
      </div>

      <p class="text-center text-sm text-slate-600">
        Sudah jadi mitra?
        <a href="{{ route('mitra.login') }}" class="text-emerald-700 font-bold hover:text-emerald-800 transition">Masuk di sini</a>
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
