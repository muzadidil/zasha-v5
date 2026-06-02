{{--
| Navbar guest — untuk landing pages, auth pages, dan halaman publik
| (about/faq/contact/terms/privacy). Selalu nampilkan menu marketing
| (Beranda/Blog/Tentang/FAQ/Kontak/Mitra) + tombol Masuk/Daftar.
|
| Tidak punya branching auth — pelanggan yang sudah login tetap bisa lihat
| navbar ini di /, /about, /faq, /kontak (sesuai spec: navbar guest tetap
| dipertahankan untuk landing/marketing). Untuk halaman fitur pelanggan
| pakai <x-nav.pelanggan>.
--}}

<nav x-data="{ downloadOpen: false, mobileOpen: false }" class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100">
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
        <div class="relative" @click.outside="downloadOpen = false">
          <button @click="downloadOpen = !downloadOpen"
                  type="button"
                  class="flex items-center gap-1 text-sm font-medium text-slate-600 hover:text-navy-700 transition"
                  :aria-expanded="downloadOpen.toString()">
            Download
            <svg class="w-4 h-4 transition-transform duration-200" :class="downloadOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </button>
          <div x-show="downloadOpen"
               x-transition
               x-cloak
               class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-slate-100 py-2 z-50">
            <a href="/downloads/zasha-mitra.apk" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 hover:text-navy-700 transition">
              <span>🛠️</span> Aplikasi Mitra
            </a>
            <a href="/downloads/zasha-pelanggan.apk" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 hover:text-navy-700 transition">
              <span>👤</span> Aplikasi Pelanggan
            </a>
          </div>
        </div>
      </div>
      <div class="flex items-center gap-3">
        @auth('pelanggan')
          {{-- Pelanggan login & buka halaman guest → kasih shortcut balik ke dashboard --}}
          <a href="{{ route('dashboard') }}" class="hidden sm:inline-block text-sm font-semibold text-slate-700 hover:text-navy-700 transition">Dashboard</a>
          <a href="{{ route('order.create') }}" class="text-sm font-semibold bg-navy-700 text-white px-4 py-2 rounded-full hover:bg-navy-800 transition shadow-md shadow-navy-700/20">Posting Order</a>
        @else
          <a href="@authRoute('login')" class="hidden sm:inline-block text-sm font-semibold text-slate-700 hover:text-navy-700 transition">Masuk</a>
          <a href="@authRoute('register')" class="text-sm font-semibold bg-navy-700 text-white px-4 py-2 rounded-full hover:bg-navy-800 transition shadow-md shadow-navy-700/20">Daftar</a>
        @endauth
      </div>
    </div>
  </div>
</nav>
