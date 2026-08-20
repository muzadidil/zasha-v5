<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Zasha Driver — Kirim &amp; Antar untuk Zasha.online</title>
<meta name="description" content="App khusus driver Zasha — terima order antar-jemput & pengantaran barang. Segera hadir.">
<meta name="robots" content="index, follow">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-slate-900">

<header class="border-b border-slate-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
    <a href="https://driver.zasha.online" class="font-extrabold text-lg text-navy-700">Zasha <span class="gradient-text">Driver</span></a>
    <a href="https://zasha.online" class="text-xs text-slate-400 hover:text-slate-600">zasha.online &rarr;</a>
  </div>
</header>

<section class="relative pt-20 pb-16 overflow-hidden">
  <div class="blob bg-navy-300" style="width: 450px; height: 450px; top: -120px; right: -120px;"></div>
  <div class="blob bg-gold-200" style="width: 350px; height: 350px; bottom: -100px; left: -100px;"></div>

  <div class="relative z-10 max-w-3xl mx-auto px-4 sm:px-6 text-center">
    <div class="inline-flex items-center gap-2 bg-gold-50 text-gold-700 px-3 py-1.5 rounded-full text-xs font-semibold mb-6 border border-gold-200">
      <span class="w-1.5 h-1.5 bg-gold-500 rounded-full animate-pulse"></span>
      Segera hadir
    </div>

    <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 leading-tight mb-5">
      App khusus driver<br class="hidden sm:block"/> <span class="text-navy-700">Zasha</span>
    </h1>

    <p class="text-base sm:text-lg text-slate-500 mb-8 max-w-xl mx-auto leading-relaxed">
      App terpisah untuk driver — fokus terima &amp; antar order Jastip/ojek tanpa perlu buka fitur kelola toko/produk. Sedang dalam pengembangan.
    </p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
      <span class="inline-flex items-center justify-center gap-2 bg-slate-100 text-slate-400 font-semibold px-6 py-3.5 rounded-xl text-sm cursor-not-allowed">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Segera Hadir
      </span>
      <a href="https://zasha.online/downloads/mitra.apk"
         class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-semibold px-6 py-3.5 rounded-xl hover:bg-navy-800 transition text-sm">
        Pakai App Mitra Dulu
      </a>
    </div>
    <p class="text-xs text-slate-400 mt-4">Sementara ini, semua fitur driver (board, ambil order, antar) sudah tersedia lengkap di app Mitra Zasha.</p>
  </div>
</section>

<footer class="py-10 border-t border-slate-100 text-center">
  <p class="text-xs text-slate-400">&copy; {{ date('Y') }} Zasha.online — Bagian dari ekosistem Zasha.</p>
</footer>

</body>
</html>
