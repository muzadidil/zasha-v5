{{--
| Navbar pelanggan + guest (kompat dengan landing/about/auth pages).
| Branch state:
|   - @auth('pelanggan') → user dropdown (avatar gold/navy)
|   - @elseauth('zasha') → mitra dropdown (avatar emerald) — fallback kalau
|                          mitra somehow open di domain pelanggan
|   - @else              → tombol Masuk/Daftar (pakai @authRoute)
|
| Semua menu nav atas (Beranda/Blog/About/FAQ/Kontak/Mitra) pakai route
| pelanggan-side. Aman dipakai di domain pelanggan / landing guest.
--}}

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
          <div class="relative" x-data="{ open: false }">
            <button onclick="document.getElementById('user-menu').classList.toggle('hidden')" class="flex items-center gap-2 text-sm font-semibold text-navy-700 hover:text-gold-600 transition relative">
              <div class="w-9 h-9 rounded-full bg-navy-700 flex items-center justify-center text-gold-400 font-bold text-sm relative overflow-hidden">
                @if (auth('pelanggan')->user()->avatar_url)
                  <img src="{{ auth('pelanggan')->user()->avatar_url }}"
                       alt="{{ auth('pelanggan')->user()->nama }}"
                       loading="lazy"
                       class="w-full h-full object-cover">
                @else
                  {{ auth('pelanggan')->user()->initial }}
                @endif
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
              <a href="{{ route('akun') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-navy-50 hover:text-navy-700 transition">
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
        @else
          <a href="@authRoute('login')" class="hidden sm:inline-block text-sm font-semibold text-slate-700 hover:text-navy-700 transition">Masuk</a>
          <a href="@authRoute('register')" class="text-sm font-semibold bg-navy-700 text-white px-4 py-2 rounded-full hover:bg-navy-800 transition shadow-md shadow-navy-700/20">Daftar</a>
        @endauth
      </div>
    </div>
  </div>
</nav>
