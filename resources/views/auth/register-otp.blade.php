@extends('layouts.public')

@section('title', 'Verifikasi OTP — Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 to-gold-50 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">
      
      {{-- Icon --}}
      <div class="text-center mb-6">
        <div class="w-20 h-20 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <span class="text-4xl">💬</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Cek WhatsApp Kamu</h1>
        <p class="text-sm text-slate-600">Kami sudah kirim kode 6 digit ke</p>
        <p class="text-base font-bold text-navy-700 mt-1">{{ $maskedHp }}</p>
      </div>

      {{-- Flash --}}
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

      {{-- Form OTP --}}
      <form action="{{ route('register.otp.verify') }}" method="POST" class="space-y-5" id="otp-form">
        @csrf

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-3 text-center">Masukkan Kode OTP</label>
          <input type="text" name="otp" id="otp-input" required autofocus maxlength="6" inputmode="numeric" pattern="[0-9]{6}"
            class="w-full px-4 py-4 text-center text-2xl font-bold tracking-[0.5em] border @error('otp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition"
            placeholder="······">
          @error('otp')
            <p class="mt-2 text-xs text-red-600 text-center">{{ $message }}</p>
          @enderror
        </div>

        {{-- Countdown --}}
        <div class="text-center text-sm text-slate-600">
          <p>Kode berlaku <span id="countdown" class="font-bold text-navy-700">5:00</span></p>
        </div>

        {{-- Tombol Verifikasi --}}
        <button type="submit" class="w-full bg-navy-700 text-white font-bold py-3.5 rounded-xl hover:bg-navy-800 transition shadow-lg shadow-navy-700/20">
          Verifikasi & Masuk
        </button>

      </form>

      {{-- Resend OTP --}}
      <div class="mt-6 text-center">
        <p class="text-sm text-slate-600 mb-2">Tidak menerima kode?</p>
        <form action="{{ route('register.otp.resend') }}" method="POST" class="inline">
          @csrf
          <button type="submit" id="resend-btn" class="text-sm text-navy-700 font-semibold hover:text-gold-600 transition disabled:opacity-50 disabled:cursor-not-allowed" disabled>
            Kirim Ulang OTP (<span id="resend-countdown">60</span>s)
          </button>
        </form>
      </div>

    </div>

    {{-- Back --}}
    <div class="text-center mt-6">
      <a href="{{ route('register') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Daftar dengan nomor lain
      </a>
    </div>

  </div>
</section>

@push('scripts')
<script>
  // Countdown OTP expired (5 menit = 300 detik)
  let otpSeconds = 300;
  const otpCountdown = document.getElementById('countdown');
  
  const otpTimer = setInterval(() => {
    otpSeconds--;
    const min = Math.floor(otpSeconds / 60);
    const sec = otpSeconds % 60;
    otpCountdown.textContent = `${min}:${sec.toString().padStart(2, '0')}`;
    
    if (otpSeconds <= 0) {
      clearInterval(otpTimer);
      otpCountdown.textContent = 'Kadaluarsa';
      otpCountdown.classList.remove('text-navy-700');
      otpCountdown.classList.add('text-red-600');
    }
  }, 1000);

  // Cooldown resend (60 detik)
  let resendSeconds = 60;
  const resendBtn = document.getElementById('resend-btn');
  const resendCountdown = document.getElementById('resend-countdown');
  
  const resendTimer = setInterval(() => {
    resendSeconds--;
    resendCountdown.textContent = resendSeconds;
    
    if (resendSeconds <= 0) {
      clearInterval(resendTimer);
      resendBtn.disabled = false;
      resendBtn.innerHTML = 'Kirim Ulang OTP';
    }
  }, 1000);

  // Auto-submit kalau OTP sudah 6 digit
  document.getElementById('otp-input').addEventListener('input', function(e) {
    e.target.value = e.target.value.replace(/\D/g, '');
    if (e.target.value.length === 6) {
      document.getElementById('otp-form').submit();
    }
  });
</script>
@endpush

@endsection