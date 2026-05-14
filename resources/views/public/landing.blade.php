@extends('layouts.public')

@section('title', 'Zasha.online — Butuh apa aja, Zasha aja')
@section('description', 'Platform agregator jasa lokal di Jember. Posting kebutuhanmu, atur sendiri harganya.')

@section('content')

{{-- FLASH MESSAGES --}}
@if (session('success'))
  <div id="flash-success" class="fixed top-20 left-1/2 -translate-x-1/2 z-40 max-w-md w-full px-4">
    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg shadow-lg flex items-start gap-3">
      <span class="text-xl">✓</span>
      <div class="flex-1 text-sm font-medium">{{ session('success') }}</div>
      <button onclick="document.getElementById('flash-success').remove()" class="text-emerald-600 hover:text-emerald-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>
  </div>
  <script>setTimeout(() => document.getElementById('flash-success')?.remove(), 5000);</script>
@endif

@if (session('error'))
  <div id="flash-error" class="fixed top-20 left-1/2 -translate-x-1/2 z-40 max-w-md w-full px-4">
    <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg shadow-lg flex items-start gap-3">
      <span class="text-xl">⚠</span>
      <div class="flex-1 text-sm font-medium">{{ session('error') }}</div>
      <button onclick="document.getElementById('flash-error').remove()" class="text-red-600 hover:text-red-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>
  </div>
  <script>setTimeout(() => document.getElementById('flash-error')?.remove(), 5000);</script>
@endif

{{-- HERO --}}
<section class="relative pt-24 pb-12 sm:pt-32 sm:pb-20 overflow-hidden">
  <div class="blob bg-navy-300" style="width: 500px; height: 500px; top: -100px; right: -150px;"></div>
  <div class="blob bg-gold-200" style="width: 400px; height: 400px; bottom: -100px; left: -100px;"></div>

  <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 z-10">
    <div class="grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">
      <div class="text-center lg:text-left">
        <div class="inline-flex items-center gap-2 bg-navy-50 text-navy-700 px-3 py-1.5 rounded-full text-xs font-semibold mb-5">
          <span class="w-2 h-2 bg-gold-500 rounded-full"></span>
          Untuk warga Jember & sekitarnya
        </div>
        @auth('pelanggan')
          <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-navy-800 mb-5">
            Halo, <span class="gradient-text">{{ Str::limit(auth('pelanggan')->user()->nama, 20) }}</span> 👋
          </h1>
          <p class="text-base sm:text-lg text-slate-600 mb-8 max-w-xl mx-auto lg:mx-0 leading-relaxed">
            Butuh sesuatu hari ini? Posting order kamu, biar Zasha lokal yang bantu. Mudah dan cepat.
          </p>
        @else
          <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-navy-800 mb-5">
            Butuh apa aja,<br/><span class="gradient-text">Zasha aja</span>
          </h1>
          <p class="text-base sm:text-lg text-slate-600 mb-8 max-w-xl mx-auto lg:mx-0 leading-relaxed">
            Posting kebutuhanmu, atur sendiri harganya. Zasha yang sanggup akan langsung jawab. Cepat, mudah, lokal.
          </p>
        @endauth

        <div class="flex flex-col sm:flex-row gap-3 justify-center lg:justify-start">
          <a href="#" class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-semibold px-7 py-4 rounded-full hover:bg-navy-800 transition shadow-lg shadow-navy-700/30 text-base">
            Posting Order Sekarang
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
          </a>
          <a href="#cara-kerja" class="inline-flex items-center justify-center gap-2 bg-white text-navy-700 font-semibold px-7 py-4 rounded-full border-2 border-navy-200 hover:border-gold-400 hover:text-gold-700 transition text-base">Lihat Cara Kerja</a>
        </div>
        <div class="mt-10 flex items-center justify-center lg:justify-start gap-6 text-sm">
          <div class="flex items-center gap-2">
            <div class="flex -space-x-2">
              <div class="w-8 h-8 rounded-full bg-navy-400 border-2 border-white"></div>
              <div class="w-8 h-8 rounded-full bg-gold-500 border-2 border-white"></div>
              <div class="w-8 h-8 rounded-full bg-navy-700 border-2 border-white"></div>
              <div class="w-8 h-8 rounded-full bg-slate-200 border-2 border-white flex items-center justify-center text-xs font-bold text-slate-700">99+</div>
            </div>
            <span class="text-slate-600 font-medium">Sudah dipakai</span>
          </div>
          <div class="flex items-center gap-1 text-gold-500"><span>⭐⭐⭐⭐⭐</span><span class="text-slate-700 font-semibold ml-1">4.9</span></div>
        </div>
      </div>

      <div class="relative">
        <div class="relative mx-auto max-w-xs sm:max-w-sm">
          <div class="bg-navy-900 rounded-[2.5rem] p-3 shadow-2xl shadow-navy-700/20">
            <div class="bg-white rounded-[2rem] overflow-hidden">
              <div class="bg-gradient-to-br from-navy-50 to-gold-50 px-5 pt-6 pb-4">
                <div class="flex items-center justify-between mb-4">
                  <div><p class="text-xs text-slate-500">Halo,</p><p class="font-bold text-navy-800">Pak Budi 👋</p></div>
                  <div class="w-10 h-10 rounded-full bg-navy-200 flex items-center justify-center font-bold text-navy-700">B</div>
                </div>
                <button class="w-full bg-navy-700 text-white py-3 rounded-xl font-semibold shadow-md text-sm">+ Posting Order Baru</button>
              </div>
              <div class="px-5 py-4 space-y-3">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Order Aktif</p>
                <div class="border border-slate-100 rounded-xl p-3 bg-white">
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-xs bg-gold-50 text-gold-700 px-2 py-0.5 rounded-full font-semibold">Mencari Zasha</span>
                    <span class="text-xs text-slate-400">5 mnt lalu</span>
                  </div>
                  <p class="text-sm font-semibold text-slate-900 mb-1">Beli surya 12 + nasi padang</p>
                  <p class="text-xs text-slate-500">Budget: Rp 50.000</p>
                </div>
                <div class="border border-slate-100 rounded-xl p-3 bg-white">
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-xs bg-navy-50 text-navy-700 px-2 py-0.5 rounded-full font-semibold">✓ Diambil Pak Joko</span>
                    <span class="text-xs text-slate-400">10 mnt lalu</span>
                  </div>
                  <p class="text-sm font-semibold text-slate-900 mb-1">Servis AC bocor</p>
                  <p class="text-xs text-slate-500">Budget: Rp 250.000</p>
                </div>
              </div>
            </div>
          </div>
          <div class="absolute -top-4 -right-4 bg-white rounded-2xl p-3 shadow-xl border border-slate-100 hidden sm:block">
            <div class="flex items-center gap-2">
              <div class="w-10 h-10 bg-navy-100 rounded-full flex items-center justify-center text-2xl">🎉</div>
              <div><p class="text-xs font-bold text-slate-900">Order Diambil!</p><p class="text-xs text-slate-500">Dalam 2 menit</p></div>
            </div>
          </div>
          <div class="absolute -bottom-4 -left-4 bg-white rounded-2xl p-3 shadow-xl border border-slate-100 hidden sm:block">
            <div class="flex items-center gap-2">
              <div class="w-10 h-10 bg-gold-100 rounded-full flex items-center justify-center text-2xl">💰</div>
              <div><p class="text-xs font-bold text-slate-900">Komisi 5%</p><p class="text-xs text-slate-500">Lebih hemat</p></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- TRUST BAR --}}
<section class="py-8 bg-navy-700">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
      <div><p class="text-3xl sm:text-4xl font-extrabold text-gold-400">5%</p><p class="text-sm text-navy-100 mt-1">Komisi termurah</p></div>
      <div><p class="text-3xl sm:text-4xl font-extrabold text-gold-400">100+</p><p class="text-sm text-navy-100 mt-1">Zasha aktif</p></div>
      <div><p class="text-3xl sm:text-4xl font-extrabold text-gold-400">15</p><p class="text-sm text-navy-100 mt-1">Kategori jasa</p></div>
      <div><p class="text-3xl sm:text-4xl font-extrabold text-gold-400">24/7</p><p class="text-sm text-navy-100 mt-1">Selalu siap</p></div>
    </div>
  </div>
</section>

{{-- UNTUK ZASHA (BONUS + REFERRAL) --}}
<section id="untuk-zasha" class="py-16 sm:py-24 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10 sm:mb-12">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Untuk Calon Zasha</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Penghasilan tambahan, fleksibel</h2>
      <p class="text-base text-slate-600 max-w-2xl mx-auto">Daftar jadi Zasha, dapat bonus dan komisi referral.</p>
    </div>
    <div class="grid md:grid-cols-2 gap-5 lg:gap-6 mb-10">
      <div class="relative bg-gradient-to-br from-navy-700 to-navy-900 rounded-3xl p-7 sm:p-9 overflow-hidden card-hover">
        <div class="blob bg-gold-400" style="width: 200px; height: 200px; top: -40px; right: -40px; opacity: 0.2;"></div>
        <div class="relative z-10">
          <div class="inline-flex items-center gap-2 bg-gold-500/20 text-gold-300 px-3 py-1.5 rounded-full text-xs font-bold mb-4"><span>🎁</span><span>WELCOME BONUS</span></div>
          <h3 class="text-2xl sm:text-3xl font-extrabold text-white mb-3">Gratis Saldo<br><span class="text-gold-400">Rp 25.000</span></h3>
          <p class="text-sm text-navy-100 leading-relaxed mb-5">Setiap Zasha baru yang berhasil verifikasi KTP otomatis dapat saldo komisi Rp 25.000. Cukup untuk ambil 5–10 order pertama tanpa topup!</p>
          <div class="flex items-center gap-2 text-xs text-navy-200"><span class="w-1.5 h-1.5 bg-gold-400 rounded-full"></span><span>Berlaku 30 hari setelah aktivasi</span></div>
        </div>
      </div>
      <div class="relative bg-gradient-to-br from-gold-500 to-gold-700 rounded-3xl p-7 sm:p-9 overflow-hidden card-hover">
        <div class="blob bg-navy-700" style="width: 200px; height: 200px; bottom: -40px; left: -40px; opacity: 0.15;"></div>
        <div class="relative z-10">
          <div class="inline-flex items-center gap-2 bg-navy-900/20 text-navy-900 px-3 py-1.5 rounded-full text-xs font-bold mb-4"><span>🔗</span><span>PROGRAM REFERRAL</span></div>
          <h3 class="text-2xl sm:text-3xl font-extrabold text-white mb-3">Dapatkan<br><span class="text-navy-900">Komisi Tambahan</span></h3>
          <p class="text-sm text-gold-50 leading-relaxed mb-5">Punya jaringan luas? Bagikan kode referral kamu. Setiap transaksi dari Zasha yang kamu rekrut, kamu dapat komisi otomatis!</p>
          <div class="flex items-center gap-2 text-xs text-gold-100"><span class="w-1.5 h-1.5 bg-white rounded-full"></span><span>Fitur segera hadir untuk Zasha aktif</span></div>
        </div>
      </div>
    </div>
    <div class="text-center">
      <a href="#" class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-bold px-8 py-4 rounded-full hover:bg-navy-800 transition shadow-lg shadow-navy-700/30 text-base">
        Daftar Jadi Zasha Sekarang
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
      </a>
      <p class="text-xs text-slate-500 mt-3">Verifikasi KTP & selfie · 1×24 jam approval</p>
    </div>
  </div>
</section>

{{-- CARA KERJA --}}
<section id="cara-kerja" class="py-16 sm:py-24 bg-slate-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12 sm:mb-16">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Cara Kerja</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Cuma 3 langkah aja</h2>
      <p class="text-base text-slate-600 max-w-2xl mx-auto">Tidak ribet. Posting, tunggu yang sanggup, selesai.</p>
    </div>
    <div class="grid md:grid-cols-3 gap-6 lg:gap-8">
      <div class="card-hover bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 text-center">
        <div class="w-16 h-16 bg-navy-50 rounded-2xl flex items-center justify-center mx-auto mb-5"><span class="text-3xl">📝</span></div>
        <div class="inline-block bg-navy-100 text-navy-700 text-xs font-bold px-3 py-1 rounded-full mb-3">LANGKAH 1</div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">Posting Order</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Tulis apa yang kamu butuhkan dan budget yang siap kamu bayar. Bebas: beli, antar, jasa apapun.</p>
      </div>
      <div class="card-hover bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 text-center">
        <div class="w-16 h-16 bg-gold-50 rounded-2xl flex items-center justify-center mx-auto mb-5"><span class="text-3xl">🤝</span></div>
        <div class="inline-block bg-gold-100 text-gold-700 text-xs font-bold px-3 py-1 rounded-full mb-3">LANGKAH 2</div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">Zasha Ambil</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Zasha yang sanggup langsung ambil ordermu. Kalian saling kontak via WhatsApp untuk koordinasi.</p>
      </div>
      <div class="card-hover bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 text-center">
        <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto mb-5"><span class="text-3xl">✅</span></div>
        <div class="inline-block bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-full mb-3">LANGKAH 3</div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">Selesai & Rating</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Bayar langsung ke Zasha. Setelah selesai, kasih rating supaya komunitas tetap terjaga.</p>
      </div>
    </div>
  </div>
</section>

{{-- KATEGORI --}}
<section id="kategori" class="py-16 sm:py-24">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Kategori Populer</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Apa aja bisa</h2>
      <p class="text-base text-slate-600 max-w-2xl mx-auto">Dari titip beli sampai servis AC, semua Zasha lokal siap bantu.</p>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">🛍️</div><p class="text-sm font-semibold text-navy-800">Jastip Beli</p><p class="text-xs text-slate-500 mt-0.5">Beli + antar</p></div>
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">🍜</div><p class="text-sm font-semibold text-navy-800">Antar Makanan</p><p class="text-xs text-slate-500 mt-0.5">Warung & resto</p></div>
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">🛵</div><p class="text-sm font-semibold text-navy-800">Ojek Motor</p><p class="text-xs text-slate-500 mt-0.5">Antar penumpang</p></div>
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">📦</div><p class="text-sm font-semibold text-navy-800">Pindahan</p><p class="text-xs text-slate-500 mt-0.5">Angkut barang</p></div>
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">🔨</div><p class="text-sm font-semibold text-navy-800">Tukang</p><p class="text-xs text-slate-500 mt-0.5">Bangunan & renov</p></div>
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">🧹</div><p class="text-sm font-semibold text-navy-800">Bersih Rumah</p><p class="text-xs text-slate-500 mt-0.5">Cleaning service</p></div>
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">💻</div><p class="text-sm font-semibold text-navy-800">Jasa Koder</p><p class="text-xs text-slate-500 mt-0.5">Web & app</p></div>
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">🎨</div><p class="text-sm font-semibold text-navy-800">Desain</p><p class="text-xs text-slate-500 mt-0.5">Logo & grafis</p></div>
      <div class="card-hover bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100"><div class="text-3xl sm:text-4xl mb-2">🔧</div><p class="text-sm font-semibold text-navy-800">Servis Elektronik</p><p class="text-xs text-slate-500 mt-0.5">HP, AC, kulkas</p></div>
      <div class="card-hover bg-navy-700 rounded-2xl p-4 sm:p-5 text-center cursor-pointer"><div class="text-3xl sm:text-4xl mb-2">➕</div><p class="text-sm font-semibold text-white">Lihat Semua</p><p class="text-xs text-gold-300 mt-0.5">15+ kategori</p></div>
    </div>
  </div>
</section>

{{-- ABOUT RINGKAS --}}
<section class="py-16 sm:py-24 bg-slate-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid md:grid-cols-2 gap-10 lg:gap-16 items-center">
      <div>
        <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Tentang Kami</p>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-5">Platform agregator jasa lokal Jember</h2>
        <p class="text-base text-slate-600 mb-4 leading-relaxed"><strong class="text-navy-700">Zasha.online</strong> adalah platform agregator yang mempertemukan pelanggan dengan Zasha (penyedia jasa) di Jember dan sekitarnya.</p>
        <p class="text-base text-slate-600 mb-6 leading-relaxed">Misi kami: memudahkan warga Jember untuk dapat bantuan apapun — dari titip beli, ojek, sampai jasa profesional — dengan harga yang kamu tentukan sendiri.</p>
        <a href="{{ route('about') }}" class="inline-flex items-center gap-2 text-navy-700 font-semibold hover:text-gold-600 transition">
          Selengkapnya tentang kami
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
      </div>
      <div class="bg-gradient-to-br from-navy-50 to-gold-50 rounded-3xl p-8 border border-slate-100">
        <div class="space-y-4">
          <div class="flex items-start gap-3"><div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-xl flex-shrink-0">📍</div><div><p class="font-semibold text-navy-800 text-sm">Lokasi</p><p class="text-sm text-slate-600">Bangsalsari, Jember, Jawa Timur</p></div></div>
          <div class="flex items-start gap-3"><div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-xl flex-shrink-0">💼</div><div><p class="font-semibold text-navy-800 text-sm">Bentuk Usaha</p><p class="text-sm text-slate-600">Perorangan / UMKM</p></div></div>
          <div class="flex items-start gap-3"><div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-xl flex-shrink-0">📅</div><div><p class="font-semibold text-navy-800 text-sm">Berdiri</p><p class="text-sm text-slate-600">2026</p></div></div>
          <div class="flex items-start gap-3"><div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-xl flex-shrink-0">👤</div><div><p class="font-semibold text-navy-800 text-sm">Pemilik</p><p class="text-sm text-slate-600">Muzadidil Fuad</p></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- KENAPA --}}
<section class="py-16 sm:py-24">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Kenapa Zasha.online?</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Beda dari yang lain</h2>
    </div>
    <div class="grid md:grid-cols-2 gap-6 lg:gap-8">
      <div class="flex gap-4 p-6 bg-white border border-slate-100 rounded-2xl card-hover">
        <div class="w-12 h-12 bg-navy-50 rounded-xl flex items-center justify-center flex-shrink-0"><span class="text-2xl">💰</span></div>
        <div><h3 class="text-lg font-bold text-navy-800 mb-1">Kamu yang tentukan harga</h3><p class="text-sm text-slate-600">Bukan sistem yang patok harga. Tulis budget yang masuk akal, Zasha yang setuju yang ambil.</p></div>
      </div>
      <div class="flex gap-4 p-6 bg-white border border-slate-100 rounded-2xl card-hover">
        <div class="w-12 h-12 bg-gold-50 rounded-xl flex items-center justify-center flex-shrink-0"><span class="text-2xl">🏘️</span></div>
        <div><h3 class="text-lg font-bold text-navy-800 mb-1">Zasha lokal Jember</h3><p class="text-sm text-slate-600">Bukan driver asing. Komunitas lokal yang saling kenal, lebih dipercaya, lebih cepat.</p></div>
      </div>
      <div class="flex gap-4 p-6 bg-white border border-slate-100 rounded-2xl card-hover">
        <div class="w-12 h-12 bg-emerald-50 rounded-xl flex items-center justify-center flex-shrink-0"><span class="text-2xl">🛡️</span></div>
        <div><h3 class="text-lg font-bold text-navy-800 mb-1">Zasha terverifikasi KTP</h3><p class="text-sm text-slate-600">Semua Zasha wajib verifikasi KTP + selfie. Identitas jelas, tidak anonim.</p></div>
      </div>
      <div class="flex gap-4 p-6 bg-white border border-slate-100 rounded-2xl card-hover">
        <div class="w-12 h-12 bg-pink-50 rounded-xl flex items-center justify-center flex-shrink-0"><span class="text-2xl">⭐</span></div>
        <div><h3 class="text-lg font-bold text-navy-800 mb-1">Rating dua arah</h3><p class="text-sm text-slate-600">Pelanggan rate Zasha, Zasha rate pelanggan. Saling menghargai, komunitas terjaga.</p></div>
      </div>
    </div>
  </div>
</section>

{{-- TESTIMONI --}}
<section class="py-16 sm:py-24 bg-slate-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Testimoni</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-4">Kata mereka tentang Zasha.online</h2>
    </div>
    <div class="grid md:grid-cols-3 gap-6">
      <div class="bg-white rounded-2xl p-6 border border-slate-100 card-hover">
        <div class="flex gap-1 mb-3 text-gold-500">⭐⭐⭐⭐⭐</div>
        <p class="text-sm text-slate-700 leading-relaxed mb-4">"Praktis banget. Biasanya saya ribet titip-titip ke teman. Sekarang tinggal posting di Zasha, cepat dapat yang sanggup."</p>
        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full bg-navy-200 flex items-center justify-center font-bold text-navy-700">A</div><div><p class="font-semibold text-sm text-navy-800">Ani</p><p class="text-xs text-slate-500">Pelanggan, Bangsalsari</p></div></div>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-slate-100 card-hover">
        <div class="flex gap-1 mb-3 text-gold-500">⭐⭐⭐⭐⭐</div>
        <p class="text-sm text-slate-700 leading-relaxed mb-4">"Komisi cuma 5%, jauh lebih murah dari Gojek. Saya dapat lebih banyak income, jam kerja juga fleksibel."</p>
        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full bg-gold-200 flex items-center justify-center font-bold text-gold-700">J</div><div><p class="font-semibold text-sm text-navy-800">Pak Joko</p><p class="text-xs text-slate-500">Zasha, Jember</p></div></div>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-slate-100 card-hover">
        <div class="flex gap-1 mb-3 text-gold-500">⭐⭐⭐⭐⭐</div>
        <p class="text-sm text-slate-700 leading-relaxed mb-4">"Suka karena tidak ribet pakai aplikasi besar. Cukup posting, tunggu yang ambil. Lokal banget."</p>
        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-full bg-emerald-200 flex items-center justify-center font-bold text-emerald-700">B</div><div><p class="font-semibold text-sm text-navy-800">Pak Budi</p><p class="text-xs text-slate-500">Pelanggan, Karangsono</p></div></div>
      </div>
    </div>
  </div>
</section>

{{-- CTA --}}
@guest('pelanggan')
<section class="py-16 sm:py-24">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-gradient-to-br from-navy-700 to-navy-900 rounded-3xl p-8 sm:p-12 lg:p-16 text-center relative overflow-hidden">
      <div class="blob bg-gold-500" style="width: 300px; height: 300px; top: -50px; right: -50px; opacity: 0.25;"></div>
      <div class="blob bg-navy-300" style="width: 250px; height: 250px; bottom: -50px; left: -50px; opacity: 0.2;"></div>
      <div class="relative z-10">
        <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white mb-4">Siap mulai?</h2>
        <p class="text-base sm:text-lg text-navy-100 mb-8 max-w-xl mx-auto">Gabung sekarang, posting order pertama dalam 1 menit.</p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
          <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 bg-gold-500 text-navy-900 font-bold px-7 py-4 rounded-full hover:bg-gold-400 transition shadow-lg text-base">Daftar Gratis</a>
          <a href="#" class="inline-flex items-center justify-center gap-2 bg-transparent text-white font-bold px-7 py-4 rounded-full border-2 border-white/30 hover:bg-white/10 transition text-base">Daftar Jadi Zasha</a>
        </div>
      </div>
    </div>
  </div>
</section>
@endguest

@endsection