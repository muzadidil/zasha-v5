@extends('layouts.mitra')

@section('title', 'Profil Mitra — Zasha.online')

@section('content')

{{-- Container width: standardized to /akun (max-w-2xl mx-auto px-4 sm:px-6, pt-24 pb-12). --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-slate-500 mb-4">
      <a href="{{ route('mitra.dashboard') }}" class="hover:text-navy-700 transition">Dashboard</a>
      <span>/</span>
      <span class="text-navy-700 font-semibold">Profil</span>
    </nav>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 mb-6 flex-wrap">
      <div>
        <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Akun Mitra</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">Profil Saya</h1>
      </div>
    </div>

    {{-- Flash --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">✓</span>
        <div>{{ session('success') }}</div>
      </div>
    @endif

    @if ($errors->any())
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-6 text-sm">
        <p class="font-bold mb-1">Periksa kembali isianmu:</p>
        <ul class="list-disc list-inside space-y-0.5">
          @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    {{-- Card: Info Akun --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 sm:p-8 mb-6" x-data="{ uploading: false }">
      <div class="flex items-center gap-4 mb-6 pb-6 border-b border-slate-100">

        {{-- Avatar dengan edit overlay --}}
        <div class="relative flex-shrink-0">
          @if ($zasha->avatar_url)
            <img src="{{ $zasha->avatar_url }}"
                 alt="{{ $zasha->nama }}"
                 loading="lazy"
                 class="w-16 h-16 rounded-2xl object-cover border-2 border-emerald-100">
          @else
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-700 flex items-center justify-center text-white font-extrabold text-2xl shadow-md">
              {{ $zasha->initial }}
            </div>
          @endif

          {{-- Edit button overlay --}}
          <label for="avatar-input"
                 class="absolute -bottom-1 -right-1 w-7 h-7 bg-white rounded-full border border-slate-200 flex items-center justify-center cursor-pointer hover:bg-slate-50 transition shadow"
                 title="Ganti foto profil">
            <x-zicon name="pencil" class="w-3.5 h-3.5 text-emerald-700" stroke="2"/>
          </label>

          {{-- Loading spinner --}}
          <div x-show="uploading" x-cloak
               class="absolute inset-0 bg-black/40 rounded-2xl flex items-center justify-center">
            <svg class="animate-spin w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
              <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
              <path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
          </div>
        </div>

        <div class="flex-1 min-w-0">
          <h2 class="font-bold text-navy-800 text-lg truncate">{{ $zasha->nama }}</h2>
          <p class="text-sm text-slate-500">{{ $zasha->hp }}</p>
          <p class="mt-1">
            @if ($zasha->isPending())
              <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 px-2.5 py-0.5 rounded-full text-xs font-semibold border border-amber-200">
                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                Menunggu verifikasi
              </span>
            @elseif ($zasha->isActive())
              <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 px-2.5 py-0.5 rounded-full text-xs font-semibold border border-emerald-200">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
                Aktif
              </span>
            @elseif ($zasha->isSuspended())
              <span class="inline-flex items-center gap-1.5 bg-red-50 text-red-800 px-2.5 py-0.5 rounded-full text-xs font-semibold border border-red-200">
                Ditangguhkan
              </span>
            @endif
          </p>

          @if ($zasha->avatar)
            <form method="POST" action="{{ route('mitra.profile.avatar.delete') }}" class="mt-1.5"
                  @submit.prevent="window.confirmDialog('Hapus foto profil?', {
                      title: 'Hapus Foto',
                      type: 'danger',
                      confirmText: 'Ya, Hapus',
                  }).then(ok => ok && $event.target.submit())">
              @csrf
              @method('DELETE')
              <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">
                Hapus foto
              </button>
            </form>
          @endif
        </div>
      </div>

      {{-- Hidden upload form — auto-submit on file pick --}}
      <form id="avatar-form"
            method="POST"
            action="{{ route('mitra.profile.avatar.upload') }}"
            enctype="multipart/form-data"
            class="hidden">
        @csrf
        <input type="file"
               id="avatar-input"
               name="avatar"
               accept="image/jpeg,image/png,image/webp"
               @change="uploading = true; document.getElementById('avatar-form').submit()">
      </form>

      @error('avatar')
        <p class="mb-4 text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{{ $message }}</p>
      @enderror

      {{-- Stats ringkas --}}
      <div class="grid grid-cols-3 gap-3 mb-6">
        <div class="bg-slate-50 rounded-xl p-3 text-center">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Saldo</p>
          <p class="text-base font-extrabold text-emerald-700 mt-1">Rp {{ number_format($zasha->balanceFloat ?? 0, 0, ',', '.') }}</p>
        </div>
        <div class="bg-slate-50 rounded-xl p-3 text-center">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Order</p>
          <p class="text-base font-extrabold text-navy-800 mt-1">{{ $zasha->total_order }}</p>
        </div>
        <div class="bg-slate-50 rounded-xl p-3 text-center">
          <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Rating</p>
          <p class="text-base font-extrabold text-gold-600 mt-1">⭐ {{ number_format((float) $zasha->rating_avg, 1) }}</p>
        </div>
      </div>

      {{-- Form Edit --}}
      <form action="{{ route('mitra.profile.update') }}" method="POST" class="space-y-5">
        @csrf

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nama Lengkap</label>
          <input type="text" name="nama" value="{{ old('nama', $zasha->nama) }}" required
            class="w-full px-4 py-3 border @error('nama') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="Nama sesuai KTP">
          @error('nama') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          <p class="mt-1 text-xs text-slate-500">Sesuai KTP. Kalau ada kesalahan ketik, koreksi di sini.</p>
        </div>

        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Email <span class="text-xs font-normal text-slate-500">(opsional)</span></label>
          <input type="email" name="email" value="{{ old('email', $zasha->email) }}"
            class="w-full px-4 py-3 border @error('email') border-red-300 @else border-slate-200 @enderror rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition"
            placeholder="kamu@email.com">
          @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
          <p class="mt-1 text-xs text-slate-500">Notifikasi penting akan tetap dikirim ke WhatsApp. Email cuma backup.</p>
        </div>

        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-bold px-6 py-3 rounded-xl hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30">
          Simpan Perubahan
        </button>
      </form>
    </div>

    {{-- Card: Data terkunci --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 sm:p-8 mb-6">
      <div class="flex items-center gap-2 mb-4">
        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        <h2 class="font-bold text-navy-800">Data Terkunci</h2>
      </div>
      <p class="text-sm text-slate-600 mb-4">Field berikut tidak bisa diubah sendiri untuk keamanan dan anti-fraud. Hubungi admin kalau ada perubahan.</p>

      <div class="space-y-3">
        <div class="flex items-start justify-between gap-3 p-3 bg-slate-50 rounded-xl">
          <div class="min-w-0">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Nomor WhatsApp</p>
            <p class="font-mono text-sm text-navy-800 mt-0.5">{{ $zasha->hp }}</p>
          </div>
          <span class="text-xs text-slate-400 flex-shrink-0">🔒 Auth key</span>
        </div>

        <div class="flex items-start justify-between gap-3 p-3 bg-slate-50 rounded-xl">
          <div class="min-w-0">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">NIK KTP</p>
            <p class="font-mono text-sm text-navy-800 mt-0.5">{{ substr($zasha->ktp_nik, 0, 6) }}xxxxxxxxxx</p>
          </div>
          <span class="text-xs text-slate-400 flex-shrink-0">🔒 Anti-fraud</span>
        </div>

        @if ($zasha->verified_at)
          <div class="flex items-start justify-between gap-3 p-3 bg-emerald-50 rounded-xl border border-emerald-100">
            <div class="min-w-0">
              <p class="text-xs text-emerald-700 font-semibold uppercase tracking-wide">Diverifikasi Admin</p>
              <p class="text-sm text-emerald-900 mt-0.5">{{ $zasha->verified_at->translatedFormat('d M Y, H:i') }}</p>
            </div>
            <span class="text-xs text-emerald-600 flex-shrink-0">✓ Approved</span>
          </div>
        @endif
      </div>
    </div>

    {{-- Card: Keamanan --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 sm:p-8">
      <h2 class="font-bold text-navy-800 mb-4">Keamanan Akun</h2>
      <div class="space-y-3">
        <a href="{{ route('mitra.password.forgot') }}"
           class="flex items-center justify-between gap-3 p-4 bg-slate-50 hover:bg-emerald-50 rounded-xl transition group">
          <div>
            <p class="font-semibold text-navy-800 text-sm">Ganti Password</p>
            <p class="text-xs text-slate-500 mt-0.5">Reset password via OTP WhatsApp</p>
          </div>
          <svg class="w-5 h-5 text-slate-400 group-hover:text-emerald-700 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>

        <form action="{{ route('mitra.logout') }}" method="POST">
          @csrf
          <button type="submit"
                  class="w-full flex items-center justify-between gap-3 p-4 bg-slate-50 hover:bg-red-50 rounded-xl transition group">
            <div class="text-left">
              <p class="font-semibold text-red-700 text-sm">Keluar dari Akun</p>
              <p class="text-xs text-slate-500 mt-0.5">Logout dari perangkat ini</p>
            </div>
            <svg class="w-5 h-5 text-slate-400 group-hover:text-red-700 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
          </button>
        </form>
      </div>
    </div>

    {{-- Back link --}}
    <div class="mt-6 text-center">
      <a href="{{ route('mitra.dashboard') }}" class="text-sm text-slate-500 hover:text-navy-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Dashboard
      </a>
    </div>
  </div>
</section>

@endsection
