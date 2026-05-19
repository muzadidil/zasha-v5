@extends('layouts.pelanggan')

@section('title', 'Akun — Zasha.online')

@section('pelanggan-content')

<section class="min-h-screen pt-24 pb-12 bg-slate-50">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    <h1 class="text-2xl font-extrabold text-navy-800 mb-1">Akun Saya</h1>
    <p class="text-sm text-slate-600 mb-6">Info profil & statistik order kamu.</p>

    {{-- Profil card dengan avatar upload --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-5 mb-4" x-data="{ uploading: false }">
      <div class="flex items-center gap-4">

        {{-- Avatar dengan edit overlay --}}
        <div class="relative flex-shrink-0">
          @if ($pelanggan->avatar_url)
            <img src="{{ $pelanggan->avatar_url }}"
                 alt="{{ $pelanggan->nama }}"
                 loading="lazy"
                 class="w-20 h-20 rounded-full object-cover border-2 border-navy-100">
          @else
            <div class="w-20 h-20 rounded-full bg-navy-700 flex items-center justify-center text-gold-400 text-3xl font-extrabold">
              {{ $pelanggan->initial }}
            </div>
          @endif

          {{-- Edit button overlay --}}
          <label for="avatar-input"
                 class="absolute -bottom-1 -right-1 w-8 h-8 bg-white rounded-full border border-slate-200 flex items-center justify-center cursor-pointer hover:bg-slate-50 transition shadow"
                 title="Ganti foto profil">
            <x-zicon name="pencil" class="w-4 h-4 text-navy-700" stroke="2"/>
          </label>

          {{-- Loading spinner --}}
          <div x-show="uploading" x-cloak
               class="absolute inset-0 bg-black/40 rounded-full flex items-center justify-center">
            <svg class="animate-spin w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
              <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
              <path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
          </div>
        </div>

        {{-- Info --}}
        <div class="flex-1 min-w-0">
          <p class="text-lg font-bold text-navy-800 truncate">{{ $pelanggan->nama }}</p>
          <p class="text-sm text-slate-600">{{ $pelanggan->hp }}</p>
          @if ($pelanggan->email)
            <p class="text-xs text-slate-500 truncate">{{ $pelanggan->email }}</p>
          @endif

          @if ($pelanggan->avatar)
            <form method="POST" action="{{ route('akun.avatar.delete') }}" class="mt-1.5"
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
            action="{{ route('akun.avatar.upload') }}"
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
        <p class="mt-2 text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{{ $message }}</p>
      @enderror

      <div class="grid grid-cols-2 gap-2 mt-4 pt-4 border-t border-slate-100 text-xs">
        <div>
          <p class="text-slate-500">Tier</p>
          <p class="font-bold text-navy-800">Tier {{ $pelanggan->tier }}</p>
        </div>
        <div>
          <p class="text-slate-500">Verifikasi</p>
          <p class="font-bold {{ $pelanggan->isHpVerified() ? 'text-emerald-700' : 'text-amber-600' }}">
            {{ $pelanggan->isHpVerified() ? '✓ HP Terverifikasi' : '⚠️ Belum verifikasi' }}
          </p>
        </div>
      </div>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-3 gap-2 mb-4">
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 text-center">
        <p class="text-2xl font-extrabold text-navy-800">{{ $totalOrders }}</p>
        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mt-1">Total Order</p>
      </div>
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 text-center">
        <p class="text-2xl font-extrabold text-emerald-700">{{ $totalSelesai }}</p>
        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mt-1">Selesai</p>
      </div>
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 text-center">
        <p class="text-2xl font-extrabold text-gold-600">{{ $totalAktif }}</p>
        <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold mt-1">Aktif</p>
      </div>
    </div>

    {{-- Menu links --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
      <a href="{{ route('order.saya') }}" class="flex items-center justify-between px-5 py-4 hover:bg-slate-50 transition border-b border-slate-100">
        <span class="text-sm font-semibold text-navy-800">📋 Riwayat Order</span>
        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
      </a>
      <a href="{{ route('jadi-zasha') }}" class="flex items-center justify-between px-5 py-4 hover:bg-slate-50 transition border-b border-slate-100">
        <span class="text-sm font-semibold text-navy-800">💼 Daftar Jadi Zasha</span>
        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
      </a>
      <a href="{{ route('terms') }}" class="flex items-center justify-between px-5 py-4 hover:bg-slate-50 transition border-b border-slate-100">
        <span class="text-sm font-semibold text-navy-800">📜 Syarat & Ketentuan</span>
        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
      </a>
      <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="w-full flex items-center justify-between px-5 py-4 hover:bg-red-50 transition text-left">
          <span class="text-sm font-semibold text-red-600">🚪 Keluar</span>
          <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </button>
      </form>
    </div>

  </div>
</section>

@endsection
