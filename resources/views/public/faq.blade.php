@extends('layouts.public')

@section('title', 'FAQ — Zasha.online')
@section('description', 'Pertanyaan yang sering ditanyakan tentang Zasha.online.')

@section('content')

<section class="pt-24 pb-12 sm:pt-32 sm:pb-16 bg-gradient-to-br from-navy-50 to-gold-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">FAQ</p>
    <h1 class="text-4xl sm:text-5xl font-extrabold text-navy-800 mb-4">Pertanyaan yang Sering Ditanyakan</h1>
    <p class="text-base sm:text-lg text-slate-600 max-w-2xl mx-auto">Jawaban untuk pertanyaan umum tentang Zasha.online.</p>
  </div>
</section>

<section class="py-16 sm:py-20">
  <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

    <div class="mb-10">
      <h2 class="text-2xl font-bold text-navy-800 mb-5 flex items-center gap-3">
        <span class="w-10 h-10 bg-navy-100 rounded-xl flex items-center justify-center text-xl">💡</span>
        Umum
      </h2>
      <div class="space-y-3">
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Apa itu Zasha.online?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">Zasha.online adalah platform agregator jasa yang mempertemukan pelanggan dengan Zasha (mitra penyedia jasa) di Jember dan sekitarnya. Pelanggan posting kebutuhan + budget, Zasha yang sanggup mengambil orderan.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Siapa itu "Zasha"?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">"Zasha" adalah sebutan untuk semua mitra penyedia jasa di platform kami — apapun bentuknya: driver, kuli, tukang, koder, desainer, dan lainnya. Satu nama untuk semua.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Apa bedanya dengan aplikasi ojol atau marketplace jasa lain?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">Di aplikasi besar (G**k/G**b), sistem yang patok harga dan auto-assign driver. Di Zasha.online, <strong>kamu yang tentukan harga sendiri</strong>, dan Zasha yang setuju yang mengambil order. Lebih fleksibel, lebih lokal.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Apakah tersedia di luar Jember?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">Saat ini fokus melayani Kabupaten Jember dan sekitarnya. Ke depan, kami akan ekspansi ke kota-kota lain di Jawa Timur.</p>
        </details>
      </div>
    </div>

    <div class="mb-10">
      <h2 class="text-2xl font-bold text-navy-800 mb-5 flex items-center gap-3">
        <span class="w-10 h-10 bg-gold-100 rounded-xl flex items-center justify-center text-xl">👤</span>
        Untuk Pelanggan
      </h2>
      <div class="space-y-3">
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Bagaimana cara posting order?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">1) Daftar akun dengan nomor HP + password. 2) Login. 3) Klik "Posting Order Baru". 4) Pilih kategori, tulis deskripsi, set budget, isi alamat. 5) Submit dan tunggu Zasha mengambil order.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Apakah saya wajib upload KTP?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">Tidak wajib untuk order standar (Tier 1: order fisik ≤ Rp 250.000 atau WFH ≤ Rp 5.000.000, tempat ramai, jam 06:00–22:00). KTP wajib hanya untuk order Tier 2.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Bagaimana cara bayar Zasha?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed"><strong>Langsung ke Zasha</strong>, bukan ke Zasha.online. Saat posting order, kamu pilih metode pembayaran (cash, transfer bank, e-wallet). Setelah matching, koordinasi via WhatsApp.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Apakah ada biaya yang dipotong dari saya?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed"><strong>TIDAK ADA.</strong> Pelanggan gratis posting order. Yang membayar komisi 5% ke platform adalah Zasha (mitra penyedia jasa).</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Bagaimana kalau Zasha tidak datang?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">Setelah order selesai, kamu bisa kasih rating buruk untuk Zasha tersebut. Zasha dengan rating jelek akan kesulitan dapat order lagi. Untuk kasus serius (penipuan), laporkan ke admin via WhatsApp atau email.</p>
        </details>
      </div>
    </div>

    <div class="mb-10">
      <h2 class="text-2xl font-bold text-navy-800 mb-5 flex items-center gap-3">
        <span class="w-10 h-10 bg-emerald-100 rounded-xl flex items-center justify-center text-xl">🛵</span>
        Untuk Zasha (Mitra)
      </h2>
      <div class="space-y-3">
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Bagaimana cara daftar jadi Zasha?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">1) Klik "Daftar Jadi Zasha". 2) Isi data diri. 3) Upload foto KTP. 4) Selfie verifikasi dengan liveness detection. 5) Tunggu approval admin (1×24 jam). 6) Dapat welcome bonus Rp 25.000.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Apa itu komisi 5%?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">Komisi 5% adalah biaya platform yang dipotong dari saldo Zasha <strong>saat kamu mengambil order</strong> (di depan). Contoh: order budget Rp 100.000 → komisi Rp 5.000 langsung potong saldo kamu. Komisi tidak dikembalikan jika order cancel.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Apakah saya bisa cash out saldo?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed"><strong>Tidak bisa.</strong> Saldo Zasha hanya untuk membayar komisi 5%. Pembayaran dari pelanggan diterima Zasha <strong>langsung</strong>, tidak melalui platform.</p>
        </details>
        <details class="bg-white border border-slate-100 rounded-2xl p-5 hover:border-navy-200 transition">
          <summary class="flex items-center justify-between gap-3">
            <span class="font-semibold text-navy-800">Apa welcome bonus Rp 25.000?</span>
            <svg class="w-5 h-5 text-slate-400 transition-transform flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed">Setiap Zasha baru yang berhasil verifikasi KTP mendapat saldo bonus Rp 25.000. Cukup untuk mengambil 5–10 order awal tanpa perlu top-up. Bonus berlaku 30 hari setelah aktivasi.</p>
        </details>
      </div>
    </div>

    <div class="bg-gradient-to-br from-navy-700 to-navy-900 rounded-3xl p-8 sm:p-10 text-center text-white">
      <h2 class="text-2xl sm:text-3xl font-extrabold mb-3">Masih ada pertanyaan?</h2>
      <p class="text-navy-100 mb-6">Tim CS kami siap bantu via WhatsApp atau email.</p>
      <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="https://wa.me/6282232458226" class="inline-flex items-center justify-center gap-2 bg-gold-500 text-navy-900 font-bold px-6 py-3 rounded-full hover:bg-gold-400 transition">💬 Chat WhatsApp</a>
        <a href="mailto:cs@zasha.online" class="inline-flex items-center justify-center gap-2 bg-transparent text-white font-bold px-6 py-3 rounded-full border-2 border-white/30 hover:bg-white/10 transition">📧 Email Kami</a>
      </div>
    </div>

  </div>
</section>

@endsection