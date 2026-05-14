<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title') — Zasha.online</title>
<meta name="robots" content="noindex, nofollow">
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
<body class="bg-white text-slate-900 min-h-screen flex items-center justify-center relative overflow-hidden">

<div class="blob bg-navy-300" style="width: 500px; height: 500px; top: -100px; right: -150px;"></div>
<div class="blob bg-gold-200" style="width: 400px; height: 400px; bottom: -100px; left: -100px;"></div>

<div class="relative z-10 max-w-lg w-full px-4 sm:px-6 py-12 text-center">

  {{-- Logo --}}
  <a href="{{ url('/') }}" class="inline-block mb-8">
    <img src="{{ asset('images/logo.png') }}" alt="Zasha.Online" class="h-12 w-auto mx-auto" />
  </a>

  {{-- Big code --}}
  <p class="text-7xl sm:text-9xl font-extrabold gradient-text leading-none mb-3">@yield('code')</p>

  {{-- Heading --}}
  <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800 mb-3">@yield('heading')</h1>

  {{-- Description --}}
  <p class="text-base text-slate-600 mb-8 max-w-md mx-auto leading-relaxed">@yield('description')</p>

  {{-- Optional content slot --}}
  @hasSection('content')
    <div class="mb-8">
      @yield('content')
    </div>
  @endif

  {{-- Actions --}}
  <div class="flex flex-col sm:flex-row gap-3 justify-center mb-8">
    <a href="{{ url('/') }}"
       class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-semibold px-6 py-3 rounded-full hover:bg-navy-800 transition shadow-lg shadow-navy-700/20 text-sm">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
      Kembali ke Beranda
    </a>
    <button onclick="history.back()"
       class="inline-flex items-center justify-center gap-2 bg-white text-navy-700 font-semibold px-6 py-3 rounded-full border-2 border-navy-200 hover:border-gold-400 hover:text-gold-700 transition text-sm">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
      Halaman Sebelumnya
    </button>
  </div>

  {{-- Quick links --}}
  <div class="text-xs text-slate-500">
    <p class="mb-2">Atau mungkin kamu mencari:</p>
    <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
      <a href="{{ url('/') }}" class="text-navy-700 font-semibold hover:text-gold-600 transition">Beranda</a>
      <span class="text-slate-300">·</span>
      <a href="{{ url('/mitra') }}" class="text-navy-700 font-semibold hover:text-gold-600 transition">Info Mitra</a>
      <span class="text-slate-300">·</span>
      <a href="{{ url('/faq') }}" class="text-navy-700 font-semibold hover:text-gold-600 transition">FAQ</a>
      <span class="text-slate-300">·</span>
      <a href="{{ url('/contact') }}" class="text-navy-700 font-semibold hover:text-gold-600 transition">Kontak</a>
    </div>
  </div>

</div>

</body>
</html>
