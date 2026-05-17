@extends('layouts.pelanggan')

@section('title', 'Akun — Zasha.online')

@section('pelanggan-content')

<section class="min-h-screen pt-24 pb-12 bg-slate-50">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    <h1 class="text-2xl font-extrabold text-navy-800 mb-1">Akun Saya</h1>
    <p class="text-sm text-slate-600 mb-6">Info profil & statistik order kamu.</p>

    {{-- Profil card --}}
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-5 mb-4">
      <div class="flex items-center gap-4">
        <div class="w-16 h-16 rounded-full bg-navy-700 flex items-center justify-center text-gold-400 text-2xl font-extrabold">
          {{ strtoupper(substr($pelanggan->nama, 0, 1)) }}
        </div>
        <div class="flex-1">
          <p class="text-lg font-bold text-navy-800">{{ $pelanggan->nama }}</p>
          <p class="text-sm text-slate-600">{{ $pelanggan->hp }}</p>
          @if ($pelanggan->email)
            <p class="text-xs text-slate-500">{{ $pelanggan->email }}</p>
          @endif
        </div>
      </div>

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
