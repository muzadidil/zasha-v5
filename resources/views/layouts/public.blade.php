<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Zasha.online — Butuh apa aja, Zasha aja')</title>
<meta name="description" content="@yield('description', 'Zasha.online adalah platform agregator jasa di Jember. Posting kebutuhanmu, atur sendiri harganya. Zasha lokal yang siap bantu.')">
<meta name="robots" content="index, follow">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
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
  .blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.35; z-index: 0; }
  .card-hover { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
  .card-hover:hover { transform: translateY(-4px); box-shadow: 0 12px 24px -8px rgba(31, 47, 101, 0.15); }
  .legal h2 { color:#172548; font-size:1.5rem; font-weight:800; margin-top:2rem; margin-bottom:1rem; }
  .legal h3 { color:#1f2f65; font-size:1.125rem; font-weight:700; margin-top:1.5rem; margin-bottom:0.5rem; }
  .legal p { color:#334155; line-height:1.75; margin-bottom:1rem; }
  .legal ul { margin-bottom:1rem; padding-left:1.5rem; list-style:disc; }
  .legal li { color:#334155; line-height:1.75; margin-bottom:0.5rem; }
  .legal strong { color:#172548; }
  .legal a { color:#1f2f65; text-decoration:underline; }
  .legal a:hover { color:#c9a227; }
  details[open] summary svg { transform: rotate(180deg); }
  details summary { list-style: none; cursor: pointer; }
  details summary::-webkit-details-marker { display: none; }
</style>
{{-- Alpine.js untuk interaktivitas ringan (form rating, dropdown, dll) --}}
<script defer src="https://unpkg.com/alpinejs@3.13.3/dist/cdn.min.js"></script>
@stack('head')
</head>
<body class="bg-white text-slate-900">

{{-- NAVBAR --}}
<nav class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      <a href="{{ route('landing') }}" class="flex items-center" aria-label="Zasha.Online — Beranda">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha.Online" class="h-11 w-auto" />
      </a>
      <div class="hidden md:flex items-center gap-7">
        <a href="{{ route('landing') }}" class="text-sm font-medium text-slate-600 hover:text-navy-700 transition {{ request()->routeIs('landing') ? 'text-navy-700 font-semibold' : '' }}">Beranda</a>
        <a href="https://blog.zasha.online" target="_blank" rel="noopener" class="text-sm font-medium text-slate-600 hover:text-navy-700 transition">Blog</a>
        <a href="{{ route('about') }}" class="text-sm font-medium text-slate-600 hover:text-navy-700 transition {{ request()->routeIs('about') ? 'text-navy-700 font-semibold' : '' }}">Tentang</a>
        <a href="{{ route('faq') }}" class="text-sm font-medium text-slate-600 hover:text-navy-700 transition {{ request()->routeIs('faq') ? 'text-navy-700 font-semibold' : '' }}">FAQ</a>
        <a href="{{ route('contact') }}" class="text-sm font-medium text-slate-600 hover:text-navy-700 transition {{ request()->routeIs('contact') ? 'text-navy-700 font-semibold' : '' }}">Kontak</a>
        <a href="{{ route('mitra.home') }}" class="text-sm font-medium text-slate-600 hover:text-navy-700 transition {{ request()->routeIs('mitra') ? 'text-navy-700 font-semibold' : '' }}">Mitra</a>
      </div>
      <div class="flex items-center gap-3">
  @auth('pelanggan')
    {{-- Pelanggan sudah login --}}
    <div class="relative" x-data="{ open: false }">
      <button onclick="document.getElementById('user-menu').classList.toggle('hidden')" class="flex items-center gap-2 text-sm font-semibold text-navy-700 hover:text-gold-600 transition relative">
        <div class="w-9 h-9 rounded-full bg-navy-700 flex items-center justify-center text-gold-400 font-bold text-sm relative">
          {{ strtoupper(substr(auth('pelanggan')->user()->nama, 0, 1)) }}
          @if (($navPendingRatings ?? 0) > 0)
            <span class="absolute -top-1 -right-1 w-3 h-3 bg-red-500 rounded-full border-2 border-white animate-pulse"></span>
          @endif
        </div>
        <span class="hidden sm:inline">{{ Str::limit(auth('pelanggan')->user()->nama, 12) }}</span>
        <svg class="w-4 h-4 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
      </button>

      <div id="user-menu" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl border border-slate-100 py-2 z-50">
        <div class="px-4 py-3 border-b border-slate-100">
          <p class="text-xs text-slate-500">Masuk sebagai</p>
          <p class="text-sm font-bold text-navy-800 truncate">{{ auth('pelanggan')->user()->nama }}</p>
          <p class="text-xs text-slate-500">{{ auth('pelanggan')->user()->hp }}</p>
        </div>
        <a href="{{ route('order.create') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-navy-50 hover:text-navy-700 transition">
          📝 Posting Order Baru
        </a>
        <a href="{{ route('order.saya') }}" class="flex items-center justify-between px-4 py-2 text-sm text-slate-700 hover:bg-navy-50 hover:text-navy-700 transition">
          <span>📋 Riwayat Order</span>
          @if (($navPendingRatings ?? 0) > 0)
            <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 bg-red-500 text-white text-xs font-bold rounded-full">
              {{ $navPendingRatings }}
            </span>
          @endif
        </a>
        <a href="#" class="block px-4 py-2 text-sm text-slate-700 hover:bg-navy-50 hover:text-navy-700 transition">
          ⚙️ Pengaturan
        </a>
        <div class="border-t border-slate-100 mt-2 pt-2">
          <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition">
              🚪 Keluar
            </button>
          </form>
        </div>
      </div>
    </div>
  @elseauth('zasha')
    {{-- Mitra sudah login.
         Saldo & nama ditampilkan di trigger karena itu info paling sering
         dicek (board view depend on saldo ≥ Rp 25.000 — MASTER SPEC § 8.1). --}}
    @php($zashaUser = auth('zasha')->user())
    <div class="relative">
      <button onclick="document.getElementById('mitra-menu').classList.toggle('hidden')" class="flex items-center gap-2 text-sm font-semibold text-navy-700 hover:text-gold-600 transition">
        <div class="w-9 h-9 rounded-full bg-emerald-700 flex items-center justify-center text-white font-bold text-sm">
          {{ strtoupper(substr($zashaUser->nama, 0, 1)) }}
        </div>
        <span class="hidden sm:inline">{{ Str::limit($zashaUser->nama, 12) }}</span>
        <svg class="w-4 h-4 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
      </button>

      <div id="mitra-menu" class="hidden absolute right-0 mt-2 w-60 bg-white rounded-xl shadow-xl border border-slate-100 py-2 z-50">
        <div class="px-4 py-3 border-b border-slate-100">
          <p class="text-xs text-slate-500">Masuk sebagai Mitra</p>
          <p class="text-sm font-bold text-navy-800 truncate">{{ $zashaUser->nama }}</p>
          <p class="text-xs text-emerald-700 font-semibold mt-1">Saldo: Rp {{ number_format((float) $zashaUser->balanceFloat, 0, ',', '.') }}</p>
        </div>
        <a href="{{ route('mitra.dashboard') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
          🏠 Dashboard
        </a>
        <a href="{{ route('mitra.board') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
          📋 Board Order
        </a>
        <a href="{{ route('mitra.topup') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
          💰 Topup Saldo
        </a>
        <a href="{{ route('mitra.alamat.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
          📍 Alamat Tersimpan
        </a>
        <a href="{{ route('mitra.profile') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
          ⚙️ Profil
        </a>
        <div class="border-t border-slate-100 mt-2 pt-2">
          <form action="{{ route('mitra.logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition">
              🚪 Keluar
            </button>
          </form>
        </div>
      </div>
    </div>
  @else
    {{-- Belum login. @authRoute auto-prefix `mitra.` saat host = mitra_domain
         supaya tombol Masuk/Daftar mengarah ke domain yang sedang dibuka. --}}
    <a href="@authRoute('login')" class="hidden sm:inline-block text-sm font-semibold text-slate-700 hover:text-navy-700 transition">Masuk</a>
    <a href="@authRoute('register')" class="text-sm font-semibold bg-navy-700 text-white px-4 py-2 rounded-full hover:bg-navy-800 transition shadow-md shadow-navy-700/20">Daftar</a>
  @endauth
</div>
    </div>
  </div>
</nav>

{{-- MAIN CONTENT --}}
@yield('content')

{{-- FOOTER --}}
<footer class="bg-navy-900 text-slate-300 py-12 sm:py-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 mb-10">
      <div>
        <div class="inline-flex items-center bg-white rounded-xl px-3 py-2 mb-4 shadow-md">
          <img src="{{ asset('images/logo.png') }}" alt="Zasha.Online" class="h-10 w-auto" />
        </div>
        <p class="text-sm text-slate-400 leading-relaxed mb-4">Platform agregator jasa lokal Jember. Butuh apa aja, Zasha aja.</p>
        <p class="text-xs text-slate-500">© {{ date('Y') }} Zasha.online</p>
      </div>
      <div>
        <h4 class="font-bold text-white mb-3 text-sm">Layanan</h4>
        <ul class="space-y-2 text-sm">
          <li><a href="{{ route('landing') }}#cara-kerja" class="hover:text-gold-400 transition">Cara Kerja</a></li>
          <li><a href="{{ route('landing') }}#kategori" class="hover:text-gold-400 transition">Kategori</a></li>
          <li><a href="{{ route('mitra.home') }}" class="hover:text-gold-400 transition">Jadi Zasha</a></li>
          <li><a href="{{ route('faq') }}" class="hover:text-gold-400 transition">FAQ</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-bold text-white mb-3 text-sm">Legal</h4>
        <ul class="space-y-2 text-sm">
          <li><a href="{{ route('about') }}" class="hover:text-gold-400 transition">Tentang Kami</a></li>
          <li><a href="{{ route('terms') }}" class="hover:text-gold-400 transition">Syarat & Ketentuan</a></li>
          <li><a href="{{ route('privacy') }}" class="hover:text-gold-400 transition">Kebijakan Privasi</a></li>
          <li><a href="{{ route('contact') }}" class="hover:text-gold-400 transition">Kontak</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-bold text-white mb-3 text-sm">Hubungi Kami</h4>
        <ul class="space-y-2 text-sm text-slate-400">
          <li class="flex items-start gap-2"><span>📧</span><a href="mailto:cs@zasha.online" class="hover:text-gold-400 transition">cs@zasha.online</a></li>
          <li class="flex items-start gap-2"><span>📱</span><a href="https://wa.me/6282232458226" class="hover:text-gold-400 transition">+62 822-3245-8226</a></li>
          <li class="flex items-start gap-2"><span>📍</span><span>Jl. Soekarno Hatta, Dusun Krajan, Desa Karangsono, Kec. Bangsalsari, Kab. Jember</span></li>
        </ul>
      </div>
    </div>
    <div class="pt-8 border-t border-navy-800 flex flex-col sm:flex-row justify-between items-center gap-4">
      <p class="text-sm text-slate-500">All rights reserved · Made with ❤️ in Jember</p>
      <div class="flex gap-4 text-sm">
        <a href="{{ route('terms') }}" class="text-slate-500 hover:text-gold-400 transition">Terms</a>
        <a href="{{ route('privacy') }}" class="text-slate-500 hover:text-gold-400 transition">Privacy</a>
        <a href="{{ route('contact') }}" class="text-slate-500 hover:text-gold-400 transition">Contact</a>
      </div>
    </div>
  </div>
</footer>

{{-- Global toast + confirm-modal — dipakai semua page lewat
     window.toast.* dan window.confirmDialog() helper. --}}
<x-toast />
<x-confirm-modal />

{{-- Auto-fire toast dari session flash. Banner inline di view masing-masing
     tetap dipertahankan (redundancy intentional: toast untuk perhatian instan,
     banner untuk persistent reminder kalau user baru buka page). --}}
@if (session('success'))
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.success(@json(session('success'))));
    </script>
  @endpush
@endif
@if (session('error'))
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.error(@json(session('error'))));
    </script>
  @endpush
@endif
@if ($errors->any())
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.error(
        @json($errors->first()),
        { title: 'Validasi gagal' }
      ));
    </script>
  @endpush
@endif

@stack('scripts')
</body>
</html>