@extends('layouts.mitra')

@section('title', 'Upload Dokumen Mitra â€” Zasha.online')

@section('content')

{{-- INTENTIONALLY narrower than standard (max-w-2xl di /akun): focused
     single-form auth layout (upload dokumen mitra). --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-navy-50 via-white to-emerald-50/40 flex items-center">
  <div class="max-w-lg mx-auto w-full px-4 sm:px-6">

    {{-- Progress Stepper --}}
    <div class="flex items-center justify-center gap-2 mb-6">
      <div class="flex flex-col items-center">
        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center border-2 border-emerald-500">âœ“</div>
        <span class="text-xs font-semibold text-emerald-700 mt-1">Data</span>
      </div>
      <div class="flex-1 h-0.5 bg-emerald-500 max-w-[40px]"></div>
      <div class="flex flex-col items-center">
        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center border-2 border-emerald-500">âœ“</div>
        <span class="text-xs font-semibold text-emerald-700 mt-1">OTP</span>
      </div>
      <div class="flex-1 h-0.5 bg-emerald-500 max-w-[40px]"></div>
      <div class="flex flex-col items-center">
        <div class="w-8 h-8 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shadow-md">3</div>
        <span class="text-xs font-semibold text-emerald-700 mt-1">KTP</span>
      </div>
    </div>

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10">

      <div class="text-center mb-7">
        <div class="w-20 h-20 bg-gradient-to-br from-emerald-100 to-emerald-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <svg class="w-10 h-10 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Upload Dokumen Verifikasi</h1>
        <p class="text-sm text-slate-600">Langkah terakhir â€” admin akan review dokumen kamu</p>
      </div>

      @if (session('error'))
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
          {{ session('error') }}
        </div>
      @endif

      <form action="{{ route('mitra.register.dokumen.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-6" x-data="{
        ktpPreview: null,
        selfiePreview: null,
        previewKtp(e) { const f = e.target.files[0]; if (f) this.ktpPreview = URL.createObjectURL(f); },
        previewSelfie(e) { const f = e.target.files[0]; if (f) this.selfiePreview = URL.createObjectURL(f); },
      }">
        @csrf

        {{-- Upload KTP --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">
            <span class="inline-flex items-center justify-center w-6 h-6 bg-emerald-100 text-emerald-700 rounded-full text-xs font-bold mr-1">1</span>
            Foto KTP <span class="text-xs font-normal text-slate-500">(max 5 MB)</span>
          </label>
          <div class="relative">
            <input type="file" name="ktp_foto" accept="image/jpeg,image/png,image/webp" required
              @change="previewKtp($event)"
              class="block w-full text-sm text-slate-600 file:mr-3 file:py-3 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer border @error('ktp_foto') border-red-300 @else border-slate-200 @enderror rounded-xl p-1">
          </div>
          <template x-if="ktpPreview">
            <div class="mt-3 rounded-xl overflow-hidden border-2 border-emerald-200 bg-emerald-50 p-2">
              <img :src="ktpPreview" alt="Preview KTP" class="w-full h-40 object-contain rounded-lg"/>
              <p class="text-xs text-emerald-700 font-semibold mt-2 text-center">âœ“ Foto KTP siap dikirim</p>
            </div>
          </template>
          @error('ktp_foto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          <p class="mt-2 text-xs text-slate-500">ðŸ“¸ Foto jelas, semua sudut terlihat, tidak silau, tidak buram.</p>
        </div>

        {{-- Upload Selfie --}}
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">
            <span class="inline-flex items-center justify-center w-6 h-6 bg-emerald-100 text-emerald-700 rounded-full text-xs font-bold mr-1">2</span>
            Selfie Pegang KTP <span class="text-xs font-normal text-slate-500">(max 5 MB)</span>
          </label>
          <div class="relative">
            <input type="file" name="selfie_foto" accept="image/jpeg,image/png,image/webp" required
              @change="previewSelfie($event)"
              class="block w-full text-sm text-slate-600 file:mr-3 file:py-3 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer border @error('selfie_foto') border-red-300 @else border-slate-200 @enderror rounded-xl p-1">
          </div>
          <template x-if="selfiePreview">
            <div class="mt-3 rounded-xl overflow-hidden border-2 border-emerald-200 bg-emerald-50 p-2">
              <img :src="selfiePreview" alt="Preview Selfie" class="w-full h-40 object-contain rounded-lg"/>
              <p class="text-xs text-emerald-700 font-semibold mt-2 text-center">âœ“ Selfie siap dikirim</p>
            </div>
          </template>
          @error('selfie_foto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          <p class="mt-2 text-xs text-slate-500">ðŸ¤³ Wajah + KTP harus terlihat jelas dalam satu foto.</p>
        </div>

        {{-- Info Box --}}
        <div class="bg-blue-50 border-l-4 border-blue-500 text-blue-900 p-4 rounded-r-lg text-xs leading-relaxed">
          <p class="font-bold mb-1">ðŸ“‹ Setelah upload:</p>
          <ul class="list-disc list-inside space-y-1">
            <li>Admin akan review dokumen maksimal 1x24 jam</li>
            <li>Kamu akan dapat notifikasi WhatsApp saat verifikasi selesai</li>
            <li>Welcome bonus Rp 25.000 aktif setelah disetujui</li>
            <li>Data KTP kamu aman dan tidak dibagikan ke pelanggan</li>
          </ul>
        </div>

        <button type="submit" class="w-full bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold py-3.5 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
          Kirim & Selesai Pendaftaran âœ“
        </button>

        <p class="text-xs text-slate-500 text-center">
          Dengan submit, kamu setuju dokumen diverifikasi tim admin Zasha.online.
        </p>
      </form>
    </div>
  </div>
</section>

@push('head')
<script defer src="https://unpkg.com/alpinejs@3.13.3/dist/cdn.min.js"></script>
@endpush

@endsection
