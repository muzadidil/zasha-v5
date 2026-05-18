@extends('layouts.mitra')

@section('title', 'Verifikasi OTP Mitra â€” Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout. --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 via-white to-emerald-50/40 flex items-center">
  <div class="max-w-md mx-auto w-full px-4 sm:px-6">

    {{-- Progress Stepper --}}
    <div class="flex items-center justify-center gap-2 mb-6">
      <div class="flex flex-col items-center">
        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center border-2 border-emerald-500">âœ“</div>
        <span class="text-xs font-semibold text-emerald-700 mt-1">Data</span>
      </div>
      <div class="flex-1 h-0.5 bg-emerald-500 max-w-[40px]"></div>
      <div class="flex flex-col items-center">
        <div class="w-8 h-8 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shadow-md">2</div>
        <span class="text-xs font-semibold text-emerald-700 mt-1">OTP</span>
      </div>
      <div class="flex-1 h-0.5 bg-slate-200 max-w-[40px]"></div>
      <div class="flex flex-col items-center opacity-50">
        <div class="w-8 h-8 rounded-full bg-slate-300 text-white text-xs font-bold flex items-center justify-center">3</div>
        <span class="text-xs text-slate-500 mt-1">KTP</span>
      </div>
    </div>

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">

      <div class="text-center mb-6">
        <div class="w-20 h-20 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <svg class="w-10 h-10 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Cek WhatsApp Kamu</h1>
        <p class="text-sm text-slate-600">Kami sudah kirim kode 6 digit ke</p>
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

      <form action="{{ route('mitra.register.otp.verify') }}" method="POST" class="space-y-5" id="otp-form">
        @csrf

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-3 text-center">Masukkan Kode OTP</label>
          <input type="text" name="otp" id="otp-input" required autofocus maxlength="6" inputmode="numeric" pattern="[0-9]{6}"
            class="w-full px-4 py-4 text-center text-2xl font-bold tracking-[0.5em] border @error('otp') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="Â·Â·Â·Â·Â·Â·">
          @error('otp') <p class="mt-2 text-xs text-red-600 text-center">{{ $message }}</p> @enderror
        </div>

        <div class="text-center text-sm text-slate-600">
          <p>Kode berlaku <span id="countdown" class="font-bold text-emerald-700">5:00</span></p>
        </div>

        <button type="submit" class="w-full bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
          Verifikasi & Lanjut Upload KTP â†’
        </button>
      </form>

      <div class="mt-6 text-center">
        <p class="text-sm text-slate-600 mb-2">Tidak menerima kode?</p>
        <form action="{{ route('mitra.register.otp.resend') }}" method="POST" class="inline">
          @csrf
          <button type="submit" id="resend-btn" class="text-sm text-emerald-700 font-semibold hover:text-emerald-800 transition disabled:opacity-50 disabled:cursor-not-allowed" disabled>
            Kirim Ulang OTP (<span id="resend-countdown">60</span>s)
          </button>
        </form>
      </div>
    </div>

    <div class="text-center mt-6">
      <a href="{{ route('mitra.register') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Daftar ulang dengan nomor lain
      </a>
    </div>
  </div>
</section>

@push('scripts')
<script>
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
      otpCountdown.classList.remove('text-emerald-700');
      otpCountdown.classList.add('text-red-600');
    }
  }, 1000);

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

  document.getElementById('otp-input').addEventListener('input', function(e) {
    e.target.value = e.target.value.replace(/\D/g, '');
    if (e.target.value.length === 6) {
      document.getElementById('otp-form').submit();
    }
  });
</script>
@endpush

@endsection
