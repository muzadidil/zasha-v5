@extends('layouts.public')

@section('title', 'Kontak — Zasha.online')
@section('description', 'Hubungi tim Zasha.online untuk pertanyaan, dukungan, atau kerjasama.')

@section('content')

<section class="pt-24 pb-12 sm:pt-32 sm:pb-16 bg-gradient-to-br from-navy-50 to-gold-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Kontak Kami</p>
    <h1 class="text-4xl sm:text-5xl font-extrabold text-navy-800 mb-4">Mari Terhubung</h1>
    <p class="text-base sm:text-lg text-slate-600 max-w-2xl mx-auto">Ada pertanyaan, saran, atau ingin kerjasama? Tim kami siap bantu.</p>
  </div>
</section>

<section class="py-16 sm:py-20">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid md:grid-cols-3 gap-6">

      <a href="https://wa.me/6282232458226" class="group bg-white border border-slate-100 rounded-2xl p-8 text-center hover:border-navy-300 hover:shadow-xl transition-all">
        <div class="w-16 h-16 bg-emerald-100 rounded-2xl flex items-center justify-center mx-auto mb-5 group-hover:scale-110 transition"><span class="text-3xl">📱</span></div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">WhatsApp</h3>
        <p class="text-sm text-slate-600 mb-3">Chat langsung dengan tim CS kami</p>
        <p class="font-semibold text-navy-700">+62 822-3245-8226</p>
        <p class="text-xs text-slate-500 mt-2">Senin–Sabtu, 08:00–20:00 WIB</p>
      </a>

      <a href="mailto:cs@zasha.online" class="group bg-white border border-slate-100 rounded-2xl p-8 text-center hover:border-navy-300 hover:shadow-xl transition-all">
        <div class="w-16 h-16 bg-navy-100 rounded-2xl flex items-center justify-center mx-auto mb-5 group-hover:scale-110 transition"><span class="text-3xl">📧</span></div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">Email</h3>
        <p class="text-sm text-slate-600 mb-3">Untuk pertanyaan resmi</p>
        <p class="font-semibold text-navy-700">cs@zasha.online</p>
        <p class="text-xs text-slate-500 mt-2">Balasan dalam 1×24 jam</p>
      </a>

      <div class="bg-white border border-slate-100 rounded-2xl p-8 text-center">
        <div class="w-16 h-16 bg-gold-100 rounded-2xl flex items-center justify-center mx-auto mb-5"><span class="text-3xl">📍</span></div>
        <h3 class="text-lg font-bold text-navy-800 mb-2">Alamat Kantor</h3>
        <p class="text-sm text-slate-600 leading-relaxed">
          Jl. Soekarno Hatta<br>
          Dusun Krajan, Desa Karangsono<br>
          Kec. Bangsalsari, Kab. Jember<br>
          Jawa Timur, Indonesia
        </p>
      </div>

    </div>
  </div>
</section>

<section class="py-16 sm:py-20 bg-slate-50">
  <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10">
      <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Kirim Pesan</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">Punya pertanyaan?</h2>
      <p class="text-slate-600">Isi form di bawah, kami akan balas via email kamu.</p>
    </div>

    <form class="bg-white rounded-3xl p-6 sm:p-10 border border-slate-100 space-y-5"
          onsubmit="event.preventDefault(); window.toast?.success('Pesan kamu sudah terkirim. Kami akan balas dalam 1x24 jam.', { title: 'Terima kasih!' }); this.reset();">
      <div class="grid sm:grid-cols-2 gap-5">
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Nama Lengkap</label>
          <input type="text" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition" placeholder="Nama kamu">
        </div>
        <div>
          <label class="block text-sm font-semibold text-navy-800 mb-2">Email</label>
          <input type="email" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition" placeholder="email@example.com">
        </div>
      </div>
      <div>
        <label class="block text-sm font-semibold text-navy-800 mb-2">Nomor WhatsApp</label>
        <input type="tel" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition" placeholder="08xxxxxxxxxx">
      </div>
      <div>
        <label class="block text-sm font-semibold text-navy-800 mb-2">Topik</label>
        <select required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition bg-white">
          <option value="">Pilih topik</option>
          <option>Pertanyaan Umum</option>
          <option>Bantuan Akun</option>
          <option>Pelaporan Pengguna</option>
          <option>Kerjasama Bisnis</option>
          <option>Saran & Kritik</option>
          <option>Lainnya</option>
        </select>
      </div>
      <div>
        <label class="block text-sm font-semibold text-navy-800 mb-2">Pesan</label>
        <textarea required rows="5" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition resize-none" placeholder="Tulis pesan kamu di sini..."></textarea>
      </div>
      <button type="submit" class="w-full bg-navy-700 text-white font-bold py-4 rounded-xl hover:bg-navy-800 transition shadow-lg shadow-navy-700/20">Kirim Pesan</button>
      <p class="text-xs text-slate-500 text-center">Dengan mengirim pesan, kamu setuju dengan <a href="{{ route('privacy') }}" class="text-navy-700 underline">Kebijakan Privasi</a> kami.</p>
    </form>
  </div>
</section>

@endsection