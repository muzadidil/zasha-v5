@extends('layouts.pelanggan')

@section('title', 'Jadi Zasha — Zasha.online')
@section('description', 'Daftar jadi penyedia jasa di Zasha.online. Dapatkan welcome bonus Rp 25.000.')

@section('pelanggan-content')

<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-emerald-50 via-white to-gold-50">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 sm:p-10 text-center">
      <div class="w-20 h-20 mx-auto bg-emerald-100 rounded-2xl flex items-center justify-center mb-5">
        <span class="text-5xl">💼</span>
      </div>

      <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-2">Jadi Zasha</h1>
      <p class="text-slate-600 mb-6">Tawarkan jasa kamu, ambil order yang sesuai, dapat penghasilan tambahan.</p>

      <div class="bg-gradient-to-r from-emerald-50 to-gold-50 border border-emerald-200 rounded-2xl p-4 mb-5 text-left">
        <p class="font-bold text-emerald-900 mb-2">🎁 Welcome Bonus Rp 25.000</p>
        <p class="text-xs text-emerald-800">Aktif otomatis setelah verifikasi KTP disetujui. Bisa dipakai untuk komisi order pertama kamu.</p>
      </div>

      <ul class="text-left space-y-2 mb-6 text-sm text-slate-700">
        <li class="flex items-start gap-2"><span class="text-emerald-600">✓</span> Pilih sendiri order yang kamu sanggupi</li>
        <li class="flex items-start gap-2"><span class="text-emerald-600">✓</span> Komisi cuma 5%, dipotong saat ambil order</li>
        <li class="flex items-start gap-2"><span class="text-emerald-600">✓</span> Bayar langsung pelanggan, tanpa escrow</li>
        <li class="flex items-start gap-2"><span class="text-emerald-600">✓</span> Rating bagus → pelanggan tetap kembali</li>
      </ul>

      <a href="https://{{ config('app.mitra_domain', 'mitra.zasha.online') }}/register"
         class="block w-full bg-emerald-600 text-white font-bold py-3 rounded-xl hover:bg-emerald-700 transition shadow-md">
        Daftar Sekarang →
      </a>
      <p class="text-xs text-slate-500 mt-3">Wajib upload KTP + Selfie + Liveness check</p>
    </div>

  </div>
</section>

@endsection
