@extends('layouts.mitra')

@section('title', 'Jadi Mitra Zasha — Dapat penghasilan dari skill kamu')
@section('description', 'Bergabung jadi Mitra Zasha. Welcome bonus Rp 25.000, komisi cuma 5%, kerja fleksibel di Jember & sekitarnya.')

@section('content')

{{-- HERO --}}
<section class="pt-28 pb-20 bg-white border-b border-slate-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">

    <div class="inline-flex items-center gap-2 bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-full text-xs font-semibold mb-6 border border-emerald-200">
      <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
      Pendaftaran terbuka untuk wilayah Jember
    </div>

    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 leading-tight mb-5">
      Dapat penghasilan dari<br class="hidden sm:block"/>
      <span class="text-emerald-600">skill kamu</span>
    </h1>

    <p class="text-base sm:text-lg text-slate-500 mb-8 max-w-xl mx-auto leading-relaxed">
      Punya keahlian? Daftar jadi Mitra Zasha dan terima order langsung dari pelanggan lokal Jember.
      Komisi cuma 5%, welcome bonus Rp 25.000 menanti.
    </p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center mb-14">
      <a href="#download"
         class="inline-flex items-center justify-center gap-2 bg-slate-900 text-white font-semibold px-6 py-3.5 rounded-xl hover:bg-slate-800 transition text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Download Aplikasi Mitra
      </a>
      <a href="#cara-kerja"
         class="inline-flex items-center justify-center gap-2 bg-white text-slate-700 font-semibold px-6 py-3.5 rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-50 transition text-sm">
        Cara Kerjanya
      </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-3 gap-px bg-slate-100 rounded-2xl overflow-hidden border border-slate-100">
      <div class="bg-white px-6 py-5 text-center">
        <div class="text-2xl sm:text-3xl font-extrabold text-emerald-600 mb-1">5%</div>
        <div class="text-xs text-slate-500">Komisi platform</div>
      </div>
      <div class="bg-white px-6 py-5 text-center">
        <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-1">25rb</div>
        <div class="text-xs text-slate-500">Welcome bonus</div>
      </div>
      <div class="bg-white px-6 py-5 text-center">
        <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-1">24/7</div>
        <div class="text-xs text-slate-500">Order masuk</div>
      </div>
    </div>

  </div>
</section>

{{-- CARA KERJA --}}
<section id="cara-kerja" class="py-20 bg-slate-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

    <div class="text-center mb-12">
      <p class="text-xs font-bold text-emerald-600 uppercase tracking-widest mb-2">Cara Kerja</p>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">4 langkah jadi Mitra Zasha</h2>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <div class="bg-white rounded-2xl p-6 border border-slate-100">
        <div class="text-xs font-bold text-slate-400 mb-3">01</div>
        <h3 class="font-bold text-slate-900 mb-1">Daftar & Upload KTP</h3>
        <p class="text-sm text-slate-500 leading-relaxed">Isi data dasar, upload foto KTP + selfie pegang KTP. Proses cepat, tidak ribet.</p>
      </div>

      <div class="bg-white rounded-2xl p-6 border border-slate-100">
        <div class="text-xs font-bold text-slate-400 mb-3">02</div>
        <h3 class="font-bold text-slate-900 mb-1">Diverifikasi Admin</h3>
        <p class="text-sm text-slate-500 leading-relaxed">Admin cek dokumen dalam 1×24 jam. Setelah disetujui, welcome bonus Rp 25.000 langsung masuk saldo.</p>
      </div>

      <div class="bg-white rounded-2xl p-6 border border-slate-100">
        <div class="text-xs font-bold text-slate-400 mb-3">03</div>
        <h3 class="font-bold text-slate-900 mb-1">Pilih Order di Board</h3>
        <p class="text-sm text-slate-500 leading-relaxed">Lihat daftar order yang masuk. Pilih yang kamu sanggupi, hubungi pelanggan via WhatsApp.</p>
      </div>

      <div class="bg-white rounded-2xl p-6 border border-slate-100">
        <div class="text-xs font-bold text-slate-400 mb-3">04</div>
        <h3 class="font-bold text-slate-900 mb-1">Selesai & Dibayar</h3>
        <p class="text-sm text-slate-500 leading-relaxed">Pelanggan bayar langsung ke kamu — cash, transfer, atau e-wallet. Komisi 5% dipotong otomatis dari saldo.</p>
      </div>
    </div>

  </div>
</section>

{{-- BENEFIT --}}
<section class="py-20 bg-white border-t border-slate-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

    <div class="text-center mb-12">
      <p class="text-xs font-bold text-emerald-600 uppercase tracking-widest mb-2">Kenapa Zasha?</p>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Benefit jadi Mitra</h2>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div class="p-6 rounded-2xl border border-slate-100 bg-slate-50">
        <div class="text-2xl mb-3">💵</div>
        <h3 class="font-bold text-slate-900 mb-1">Komisi cuma 5%</h3>
        <p class="text-sm text-slate-500">Platform sebelah biasa 15–30%. Di Zasha kamu bawa pulang 95%.</p>
      </div>

      <div class="p-6 rounded-2xl border border-slate-100 bg-slate-50">
        <div class="text-2xl mb-3">🎁</div>
        <h3 class="font-bold text-slate-900 mb-1">Welcome bonus Rp 25.000</h3>
        <p class="text-sm text-slate-500">Bisa langsung dipakai bayar komisi order-order pertama kamu.</p>
      </div>

      <div class="p-6 rounded-2xl border border-slate-100 bg-slate-50">
        <div class="text-2xl mb-3">⏰</div>
        <h3 class="font-bold text-slate-900 mb-1">Kerja fleksibel</h3>
        <p class="text-sm text-slate-500">Ambil order yang kamu mau. Bisa jadi side-hustle atau penghasilan utama.</p>
      </div>

      <div class="p-6 rounded-2xl border border-slate-100 bg-slate-50">
        <div class="text-2xl mb-3">📱</div>
        <h3 class="font-bold text-slate-900 mb-1">Cukup HP</h3>
        <p class="text-sm text-slate-500">Buka browser, login, langsung lihat order. Tidak perlu app khusus.</p>
      </div>

      <div class="p-6 rounded-2xl border border-slate-100 bg-slate-50">
        <div class="text-2xl mb-3">📍</div>
        <h3 class="font-bold text-slate-900 mb-1">Lokal Jember</h3>
        <p class="text-sm text-slate-500">Order dari tetangga sekitarmu. Kenal jalan, hemat waktu, dekat pelanggan.</p>
      </div>

      <div class="p-6 rounded-2xl border border-slate-100 bg-slate-50">
        <div class="text-2xl mb-3">🛡️</div>
        <h3 class="font-bold text-slate-900 mb-1">Aman & terverifikasi</h3>
        <p class="text-sm text-slate-500">Semua mitra wajib verifikasi KTP. Kamu kerja dengan identitas yang jelas.</p>
      </div>
    </div>

  </div>
</section>

{{-- KATEGORI --}}
<section class="py-20 bg-slate-50 border-t border-slate-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

    <div class="text-center mb-12">
      <p class="text-xs font-bold text-emerald-600 uppercase tracking-widest mb-2">Kategori</p>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Order apa yang bisa kamu ambil?</h2>
    </div>

    <div class="grid grid-cols-3 gap-3">
      <div class="bg-white rounded-xl p-4 border border-slate-100 text-center">
        <div class="text-2xl mb-2">🛍️</div>
        <div class="text-sm font-semibold text-slate-800">Jastip Beli</div>
        <div class="text-xs text-slate-400 mt-0.5">Beli barang/makanan</div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-slate-100 text-center">
        <div class="text-2xl mb-2">🏍️</div>
        <div class="text-sm font-semibold text-slate-800">Ojek Motor</div>
        <div class="text-xs text-slate-400 mt-0.5">Antar jemput</div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-slate-100 text-center">
        <div class="text-2xl mb-2">📦</div>
        <div class="text-sm font-semibold text-slate-800">Pindahan</div>
        <div class="text-xs text-slate-400 mt-0.5">Angkut barang</div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-slate-100 text-center">
        <div class="text-2xl mb-2">🔧</div>
        <div class="text-sm font-semibold text-slate-800">Tukang</div>
        <div class="text-xs text-slate-400 mt-0.5">Renovasi & reparasi</div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-slate-100 text-center">
        <div class="text-2xl mb-2">🧹</div>
        <div class="text-sm font-semibold text-slate-800">Bersih Rumah</div>
        <div class="text-xs text-slate-400 mt-0.5">Cleaning service</div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-slate-100 text-center">
        <div class="text-2xl mb-2">💻</div>
        <div class="text-sm font-semibold text-slate-800">Jasa Koder</div>
        <div class="text-xs text-slate-400 mt-0.5">Web, app, otomasi</div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-slate-100 text-center">
        <div class="text-2xl mb-2">🎨</div>
        <div class="text-sm font-semibold text-slate-800">Jasa Desain</div>
        <div class="text-xs text-slate-400 mt-0.5">Logo, poster</div>
      </div>

      <div class="bg-white rounded-xl p-4 border border-slate-100 text-center">
        <div class="text-2xl mb-2">📱</div>
        <div class="text-sm font-semibold text-slate-800">Servis HP/Laptop</div>
        <div class="text-xs text-slate-400 mt-0.5">Reparasi gadget</div>
      </div>

      <div class="bg-slate-900 rounded-xl p-4 border border-slate-900 text-center">
        <div class="text-2xl mb-2">✦</div>
        <div class="text-sm font-semibold text-white">Dan lainnya</div>
        <div class="text-xs text-slate-400 mt-0.5">Skill apapun</div>
      </div>
    </div>

  </div>
</section>

{{-- SYARAT DAFTAR --}}
<section class="py-20 bg-white border-t border-slate-100">
  <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">

    <div class="text-center mb-12">
      <p class="text-xs font-bold text-emerald-600 uppercase tracking-widest mb-2">Syarat Daftar</p>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Apa yang kamu butuhkan?</h2>
    </div>

    <div class="divide-y divide-slate-100 border border-slate-100 rounded-2xl overflow-hidden" x-data="{ open: null }">

      <div>
        <button @click="open = open === 1 ? null : 1"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-slate-50 transition">
          <span class="font-semibold text-slate-800 text-sm">KTP & Selfie pegang KTP</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open === 1 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 1" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed">
          Diperlukan untuk verifikasi identitas. Data kamu aman dan tidak dibagikan ke pelanggan.
        </div>
      </div>

      <div>
        <button @click="open = open === 2 ? null : 2"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-slate-50 transition">
          <span class="font-semibold text-slate-800 text-sm">Nomor WhatsApp aktif</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open === 2 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 2" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed">
          Untuk verifikasi OTP dan komunikasi dengan pelanggan setelah order diambil.
        </div>
      </div>

      <div>
        <button @click="open = open === 3 ? null : 3"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-slate-50 transition">
          <span class="font-semibold text-slate-800 text-sm">Usia minimal 17 tahun</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open === 3 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 3" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed">
          Sesuai ketentuan KTP. Tidak ada batas usia maksimum.
        </div>
      </div>

      <div>
        <button @click="open = open === 4 ? null : 4"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-slate-50 transition">
          <span class="font-semibold text-slate-800 text-sm">Domisili Jember & sekitarnya</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open === 4 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 4" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed">
          Sementara wilayah operasi di Jember. Tahap berikutnya diperluas ke kabupaten tetangga.
        </div>
      </div>

      <div>
        <button @click="open = open === 5 ? null : 5"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-slate-50 transition">
          <span class="font-semibold text-slate-800 text-sm">Skill / alat sesuai kategori</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform" :class="open === 5 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 5" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed">
          Motor (ojek/jastip), tools tukang, laptop (koder/desain), atau skill lain yang kamu punya.
        </div>
      </div>

    </div>
  </div>
</section>

{{-- FAQ --}}
<section class="py-20 bg-slate-50 border-t border-slate-100">
  <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">

    <div class="text-center mb-12">
      <p class="text-xs font-bold text-emerald-600 uppercase tracking-widest mb-2">FAQ</p>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Pertanyaan yang sering ditanyakan</h2>
    </div>

    <div class="divide-y divide-slate-100 border border-slate-100 rounded-2xl overflow-hidden" x-data="{ open: null }">

      <div>
        <button @click="open = open === 1 ? null : 1"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-white transition">
          <span class="font-semibold text-slate-800 text-sm">Apakah pendaftaran gratis?</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform flex-shrink-0" :class="open === 1 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 1" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed bg-white">
          Ya, 100% gratis. Tidak ada biaya pendaftaran, biaya bulanan, atau biaya hidden. Kamu malah dapat welcome bonus Rp 25.000 saat verifikasi disetujui.
        </div>
      </div>

      <div>
        <button @click="open = open === 2 ? null : 2"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-white transition">
          <span class="font-semibold text-slate-800 text-sm">Bagaimana saya dibayar?</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform flex-shrink-0" :class="open === 2 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 2" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed bg-white">
          Pelanggan bayar langsung ke kamu — cash, transfer bank, atau e-wallet. Zasha tidak pegang uang pelanggan. Kamu cukup bayar komisi 5% dari saldo internal.
        </div>
      </div>

      <div>
        <button @click="open = open === 3 ? null : 3"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-white transition">
          <span class="font-semibold text-slate-800 text-sm">Komisi 5% dipotong dari mana?</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform flex-shrink-0" :class="open === 3 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 3" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed bg-white">
          Dari saldo komisi kamu (topup atau welcome bonus). Dipotong di depan saat kamu ambil order. Saldo bisa di-topup via QRIS minimal Rp 10.000.
        </div>
      </div>

      <div>
        <button @click="open = open === 4 ? null : 4"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-white transition">
          <span class="font-semibold text-slate-800 text-sm">Bisa daftar lebih dari satu akun?</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform flex-shrink-0" :class="open === 4 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 4" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed bg-white">
          Tidak bisa. 1 NIK KTP = 1 akun. Akun yang melanggar akan di-blacklist permanen.
        </div>
      </div>

      <div>
        <button @click="open = open === 5 ? null : 5"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-white transition">
          <span class="font-semibold text-slate-800 text-sm">Berapa lama proses verifikasi?</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform flex-shrink-0" :class="open === 5 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 5" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed bg-white">
          Maksimal 1×24 jam setelah upload dokumen. Biasanya selesai dalam beberapa jam di jam kerja (08.00–17.00 WIB). Notifikasi dikirim via WhatsApp.
        </div>
      </div>

      <div>
        <button @click="open = open === 6 ? null : 6"
                class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-white transition">
          <span class="font-semibold text-slate-800 text-sm">Apa bedanya Zasha dengan ojol/marketplace lain?</span>
          <svg class="w-4 h-4 text-slate-400 transition-transform flex-shrink-0" :class="open === 6 ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open === 6" x-collapse class="px-5 pb-4 text-sm text-slate-500 leading-relaxed bg-white">
          Kamu pilih order sendiri, bukan di-auto-assign. Harga ditentukan pelanggan. Multi-kategori (bukan cuma ride). Komisi cuma 5%. Fokus lokal Jember.
        </div>
      </div>

    </div>

    <div class="mt-6 text-center">
      <a href="{{ route('faq') }}" class="text-sm font-semibold text-emerald-600 hover:text-emerald-700 transition">
        Lihat FAQ lengkap →
      </a>
    </div>

  </div>
</section>

{{-- CTA BAWAH --}}
<section id="download" class="py-20 bg-white border-t border-slate-100 scroll-mt-20">
  <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 text-center">

    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-3">Siap mulai?</h2>
    <p class="text-slate-500 text-sm mb-8">Download aplikasi mitra, daftar, dan terima order pertamamu hari ini.</p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
      <a href="https://zasha.online/downloads/mitra.apk"
         class="inline-flex items-center justify-center gap-2 bg-slate-900 text-white font-semibold px-6 py-3.5 rounded-xl hover:bg-slate-800 transition text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Download Aplikasi Mitra
      </a>
      <a href="https://wa.me/6282232458226?text=Halo%20admin%20Zasha%2C%20saya%20mau%20tanya%20soal%20daftar%20mitra"
         target="_blank" rel="noopener"
         class="inline-flex items-center justify-center gap-2 bg-white text-slate-700 font-semibold px-6 py-3.5 rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-50 transition text-sm">
        <span>💬</span> Tanya Admin Dulu
      </a>
    </div>

    <p class="text-xs text-slate-400 mt-5">File .APK untuk Android · Aktifkan "Instal dari sumber tidak dikenal" saat memasang.</p>

  </div>
</section>

@endsection
