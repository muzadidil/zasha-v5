<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Zasha Seller — Kelola Produk Toko Jastip Kamu</title>
<meta name="description" content="Kelola produk toko Jastip kamu dari HP. Tambah produk dari Produk Master cukup isi harga & stok — nama, foto, deskripsi otomatis ikut.">
<meta name="robots" content="index, follow">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { theme: { extend: {
    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
    colors: {
      navy: { 50:'#f0f3fa', 100:'#dde4f3', 200:'#b8c5e3', 300:'#92a3d0', 400:'#5c70b3', 500:'#3a4f9d', 600:'#2a3d80', 700:'#1f2f65', 800:'#172548', 900:'#0f1a33' },
      gold: { 50:'#fdf9ed', 100:'#fbeec9', 200:'#f6dc8e', 300:'#f0c453', 400:'#dba835', 500:'#c9a227', 600:'#a8841f', 700:'#85661c', 800:'#5f4914', 900:'#3e2f0d' },
    },
  }}};
</script>
<style>
  body { font-family: 'Plus Jakarta Sans', sans-serif; -webkit-font-smoothing: antialiased; }
  .gradient-text { background: linear-gradient(135deg, #1f2f65 0%, #c9a227 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
  .blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.3; z-index: 0; }
</style>
</head>
<body class="bg-white text-slate-900">

<header class="border-b border-slate-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
    <a href="https://seller.zasha.online" class="font-extrabold text-lg text-navy-700">Zasha <span class="gradient-text">Seller</span></a>
    <div class="flex items-center gap-4">
      <a href="{{ route('seller.login') }}" class="text-xs font-semibold text-navy-700 hover:text-navy-800">Masuk &rarr;</a>
      <a href="https://zasha.online" class="text-xs text-slate-400 hover:text-slate-600">zasha.online &rarr;</a>
    </div>
  </div>
</header>

<section class="relative pt-20 pb-16 overflow-hidden">
  <div class="blob bg-navy-300" style="width: 450px; height: 450px; top: -120px; right: -120px;"></div>
  <div class="blob bg-gold-200" style="width: 350px; height: 350px; bottom: -100px; left: -100px;"></div>

  <div class="relative z-10 max-w-3xl mx-auto px-4 sm:px-6 text-center">
    <div class="inline-flex items-center gap-2 bg-navy-50 text-navy-700 px-3 py-1.5 rounded-full text-xs font-semibold mb-6 border border-navy-100">
      Khusus mitra toko Jastip
    </div>

    <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 leading-tight mb-5">
      Kelola produk tokomu<br class="hidden sm:block"/> <span class="text-navy-700">dari HP</span>
    </h1>

    <p class="text-base sm:text-lg text-slate-500 mb-8 max-w-xl mx-auto leading-relaxed">
      App khusus kelola produk toko Jastip — tambah produk, atur harga &amp; stok, pantau pesanan masuk. Terpisah dari app Mitra supaya lebih ringkas.
    </p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
      <a href="{{ route('seller.login') }}"
         class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-semibold px-6 py-3.5 rounded-xl hover:bg-navy-800 transition text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        Kelola Warung (Web)
      </a>
      <a href="https://zasha.online/downloads/seller.apk"
         class="inline-flex items-center justify-center gap-2 bg-white text-slate-700 font-semibold px-6 py-3.5 rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-50 transition text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Download App
      </a>
    </div>
    <p class="text-xs text-slate-400 mt-4">Kelola warung langsung dari browser, atau download app untuk kelola produk · Butuh akun Mitra Zasha yang sudah punya toko Jastip.</p>
  </div>
</section>

<section class="py-16 bg-slate-50 border-t border-slate-100">
  <div class="max-w-3xl mx-auto px-4 sm:px-6">
    <div class="grid sm:grid-cols-3 gap-4">
      <div class="bg-white rounded-2xl p-6 border border-slate-100">
        <div class="text-2xl mb-3">📦</div>
        <h3 class="font-bold text-slate-900 mb-1 text-sm">Kelola Produk</h3>
        <p class="text-sm text-slate-500 leading-relaxed">Tambah, edit, atur varian, dan pantau stok produk tokomu kapan saja.</p>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-slate-100">
        <div class="text-2xl mb-3">⚡</div>
        <h3 class="font-bold text-slate-900 mb-1 text-sm">Produk Master</h3>
        <p class="text-sm text-slate-500 leading-relaxed">Barang bermerek sudah ada masternya — kamu cukup isi harga &amp; stok, sisanya otomatis.</p>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-slate-100">
        <div class="text-2xl mb-3">🔔</div>
        <h3 class="font-bold text-slate-900 mb-1 text-sm">Pesanan Masuk</h3>
        <p class="text-sm text-slate-500 leading-relaxed">Notifikasi langsung saat produkmu dipesan pelanggan.</p>
      </div>
    </div>
  </div>
</section>

<footer class="py-10 border-t border-slate-100 text-center">
  <p class="text-xs text-slate-400">&copy; {{ date('Y') }} Zasha.online — Bagian dari ekosistem Zasha.</p>
</footer>

</body>
</html>
