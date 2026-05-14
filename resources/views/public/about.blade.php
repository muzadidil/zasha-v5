@extends('layouts.public')

@section('title', 'Tentang Kami — Zasha.online')
@section('description', 'Tentang Zasha.online, platform agregator jasa lokal di Jember. Misi, visi, dan tim kami.')

@section('content')

<section class="pt-24 pb-12 sm:pt-32 sm:pb-16 bg-gradient-to-br from-navy-50 to-gold-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">About Us</p>
    <h1 class="text-4xl sm:text-5xl font-extrabold text-navy-800 mb-4">Tentang Zasha.online</h1>
    <p class="text-base sm:text-lg text-slate-600 max-w-2xl mx-auto">Platform agregator jasa lokal yang mempertemukan pelanggan dengan Zasha di Jember.</p>
  </div>
</section>

<section class="py-16 sm:py-20">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

    <div class="bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 mb-8">
      <h2 class="text-2xl font-bold text-navy-800 mb-4">Siapa Kami</h2>
      <p class="text-slate-600 leading-relaxed mb-4"><strong class="text-navy-700">Zasha.online</strong> adalah platform agregator jasa berbasis web dan mobile yang berlokasi di Jember, Jawa Timur. Kami mempertemukan dua pihak: pelanggan yang membutuhkan jasa, dan Zasha (mitra penyedia jasa) yang sanggup mengerjakannya.</p>
      <p class="text-slate-600 leading-relaxed">Berbeda dari platform lain, di Zasha.online <strong>pelanggan yang menentukan harga</strong>. Cukup tulis kebutuhan dan budget yang siap dibayarkan, lalu Zasha yang setuju akan mengambil orderan tersebut.</p>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 mb-8">
      <h2 class="text-2xl font-bold text-navy-800 mb-4">Visi & Misi</h2>
      <h3 class="text-lg font-bold text-navy-700 mb-2">Visi</h3>
      <p class="text-slate-600 leading-relaxed mb-6">Menjadi platform agregator jasa terpercaya nomor 1 di Jember dan Jawa Timur, dengan komunitas Zasha lokal yang aktif dan terpercaya.</p>
      <h3 class="text-lg font-bold text-navy-700 mb-2">Misi</h3>
      <p class="text-slate-600 leading-relaxed mb-2">• Memudahkan warga lokal untuk dapat bantuan jasa apapun dengan harga yang masuk akal.</p>
      <p class="text-slate-600 leading-relaxed mb-2">• Memberdayakan Zasha (mitra) lokal dengan platform yang adil dan komisi terjangkau (5%).</p>
      <p class="text-slate-600 leading-relaxed">• Membangun ekosistem ekonomi gotong-royong berbasis kepercayaan komunitas.</p>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 mb-8">
      <h2 class="text-2xl font-bold text-navy-800 mb-4">Informasi Bisnis</h2>
      <div class="grid sm:grid-cols-2 gap-4 mt-4">
        <div class="flex gap-3"><div class="w-10 h-10 bg-navy-50 rounded-xl flex items-center justify-center text-xl flex-shrink-0">🏢</div><div><p class="font-semibold text-navy-800 text-sm">Nama Bisnis</p><p class="text-sm text-slate-600">Zasha.online</p></div></div>
        <div class="flex gap-3"><div class="w-10 h-10 bg-navy-50 rounded-xl flex items-center justify-center text-xl flex-shrink-0">💼</div><div><p class="font-semibold text-navy-800 text-sm">Bentuk Usaha</p><p class="text-sm text-slate-600">Perorangan (UMKM)</p></div></div>
        <div class="flex gap-3"><div class="w-10 h-10 bg-navy-50 rounded-xl flex items-center justify-center text-xl flex-shrink-0">👤</div><div><p class="font-semibold text-navy-800 text-sm">Pemilik</p><p class="text-sm text-slate-600">Muzadidil Fuad</p></div></div>
        <div class="flex gap-3"><div class="w-10 h-10 bg-navy-50 rounded-xl flex items-center justify-center text-xl flex-shrink-0">📅</div><div><p class="font-semibold text-navy-800 text-sm">Berdiri</p><p class="text-sm text-slate-600">2026</p></div></div>
        <div class="flex gap-3 sm:col-span-2"><div class="w-10 h-10 bg-navy-50 rounded-xl flex items-center justify-center text-xl flex-shrink-0">📍</div><div><p class="font-semibold text-navy-800 text-sm">Alamat</p><p class="text-sm text-slate-600">Jl. Soekarno Hatta, Dusun Krajan, Desa Karangsono, Kecamatan Bangsalsari, Kabupaten Jember, Jawa Timur, Indonesia</p></div></div>
      </div>
    </div>

    <div class="bg-white border border-slate-100 rounded-2xl p-6 sm:p-8 mb-8">
      <h2 class="text-2xl font-bold text-navy-800 mb-4">Cara Kerja Zasha.online</h2>
      <p class="text-slate-600 leading-relaxed mb-4">Zasha.online berperan sebagai <strong>aggregator murni</strong> — kami hanya mempertemukan pelanggan dengan Zasha, tidak mengelola pembayaran transaksi.</p>
      <div class="space-y-3 mt-4">
        <div class="flex gap-3"><div class="w-8 h-8 rounded-full bg-navy-700 text-white font-bold flex items-center justify-center flex-shrink-0 text-sm">1</div><p class="text-slate-600"><strong>Pelanggan posting order</strong> berisi deskripsi kebutuhan dan budget.</p></div>
        <div class="flex gap-3"><div class="w-8 h-8 rounded-full bg-navy-700 text-white font-bold flex items-center justify-center flex-shrink-0 text-sm">2</div><p class="text-slate-600"><strong>Zasha melihat order</strong> di board dan memilih untuk mengambil.</p></div>
        <div class="flex gap-3"><div class="w-8 h-8 rounded-full bg-navy-700 text-white font-bold flex items-center justify-center flex-shrink-0 text-sm">3</div><p class="text-slate-600"><strong>Zasha dan pelanggan berkomunikasi langsung</strong> via WhatsApp untuk koordinasi.</p></div>
        <div class="flex gap-3"><div class="w-8 h-8 rounded-full bg-navy-700 text-white font-bold flex items-center justify-center flex-shrink-0 text-sm">4</div><p class="text-slate-600"><strong>Pembayaran dilakukan langsung</strong> dari pelanggan ke Zasha (cash/transfer/e-wallet).</p></div>
        <div class="flex gap-3"><div class="w-8 h-8 rounded-full bg-navy-700 text-white font-bold flex items-center justify-center flex-shrink-0 text-sm">5</div><p class="text-slate-600"><strong>Zasha membayar komisi 5%</strong> ke platform Zasha.online dari saldo internal.</p></div>
      </div>
    </div>

    <div class="bg-navy-50 border border-navy-100 rounded-2xl p-6 sm:p-8">
      <h2 class="text-2xl font-bold text-navy-800 mb-4">Hubungi Kami</h2>
      <p class="text-slate-600 mb-4">Punya pertanyaan, saran, atau kerjasama? Silakan hubungi:</p>
      <div class="space-y-2 text-sm">
        <p>📧 Email: <a href="mailto:cs@zasha.online" class="text-navy-700 font-semibold hover:text-gold-600">cs@zasha.online</a></p>
        <p>📱 WhatsApp: <a href="https://wa.me/6282232458226" class="text-navy-700 font-semibold hover:text-gold-600">+62 822-3245-8226</a></p>
        <p>📍 Alamat: Jl. Soekarno Hatta, Dusun Krajan, Desa Karangsono, Kec. Bangsalsari, Kab. Jember</p>
      </div>
    </div>

  </div>
</section>

@endsection