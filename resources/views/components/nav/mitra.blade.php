{{--
| Navbar mitra — semua link resolve ke mitra subdomain (route('mitra.*')).
| Accent emerald (vs gold di pelanggan side) supaya visual cue jelas.
|
| Branch state:
|   - Mitra logged-in → navbar dashboard (Beranda, Produk Saya, nama + Keluar)
|   - Guest           → navbar landing (Beranda landing, FAQ, Kontak, Download App)
--}}

@auth('zasha')
{{-- =====================================================================
     NAVBAR DASHBOARD — mitra sudah login
     ===================================================================== --}}
@php $mitraUser = auth('zasha')->user(); @endphp
<nav x-data="{ mobileOpen: false }"
     class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">

      {{-- Logo → beranda dashboard --}}
      <a href="{{ route('mitra.beranda') }}" class="flex items-center" aria-label="Zasha Mitra — Dashboard">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha Mitra" class="h-11 w-auto" />
        <span class="ml-2 hidden sm:inline px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Mitra</span>
      </a>

      {{-- Menu desktop --}}
      <div class="hidden md:flex items-center gap-7">
        <a href="{{ route('mitra.beranda') }}"
           class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.beranda') ? 'text-emerald-700 font-semibold' : '' }}">
          Beranda
        </a>
        @if ($mitraUser->jastipToko?->boleh_kelola_produk)
        <a href="{{ route('mitra.produk.index') }}"
           class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.produk.*') ? 'text-emerald-700 font-semibold' : '' }}">
          Produk Saya
        </a>
        @endif
      </div>

      {{-- Kanan: nama + tombol keluar --}}
      <div class="hidden md:flex items-center gap-3">
        <span class="text-sm text-slate-600 font-medium">{{ Str::limit($mitraUser->nama, 16) }}</span>
        <form action="{{ route('mitra.logout') }}" method="POST">
          @csrf
          <button type="submit"
                  class="text-sm font-semibold text-red-600 hover:text-red-700 hover:bg-red-50 px-3 py-2 rounded-lg transition">
            Keluar
          </button>
        </form>
      </div>

      {{-- Mobile hamburger --}}
      <button @click="mobileOpen = !mobileOpen"
              type="button"
              class="md:hidden p-2 text-slate-600"
              aria-label="Buka menu">
        <x-zicon name="menu" class="w-6 h-6"/>
      </button>
    </div>

    {{-- Mobile menu --}}
    <div x-show="mobileOpen"
         x-transition
         x-cloak
         class="md:hidden pb-4 border-t border-slate-100 pt-2">
      <a href="{{ route('mitra.beranda') }}"
         class="block px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 rounded-lg {{ request()->routeIs('mitra.beranda') ? 'text-emerald-700 bg-emerald-50' : '' }}">
        Beranda
      </a>
      @if ($mitraUser->jastipToko?->boleh_kelola_produk)
      <a href="{{ route('mitra.produk.index') }}"
         class="block px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 rounded-lg {{ request()->routeIs('mitra.produk.*') ? 'text-emerald-700 bg-emerald-50' : '' }}">
        Produk Saya
      </a>
      @endif
      <div class="border-t border-slate-100 mt-2 pt-2">
        <p class="px-3 py-1 text-xs text-slate-400">Masuk sebagai <strong class="text-slate-600">{{ $mitraUser->nama }}</strong></p>
        <form action="{{ route('mitra.logout') }}" method="POST">
          @csrf
          <button type="submit"
                  class="w-full text-left px-3 py-3 text-sm font-semibold text-red-600 hover:bg-red-50 rounded-lg transition">
            Keluar
          </button>
        </form>
      </div>
    </div>
  </div>
</nav>

@else
{{-- =====================================================================
     NAVBAR LANDING — guest (belum login), tidak diubah dari aslinya
     ===================================================================== --}}
<nav class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      <a href="{{ route('mitra.home') }}" class="flex items-center" aria-label="Zasha Mitra — Beranda">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha Mitra" class="h-11 w-auto" />
        <span class="ml-2 hidden sm:inline px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Mitra</span>
      </a>

      <div class="hidden md:flex items-center gap-7">
        <a href="{{ route('mitra.home') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.home') ? 'text-emerald-700 font-semibold' : '' }}">Beranda</a>
        <a href="{{ route('faq') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition">FAQ</a>
        <a href="{{ route('contact') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition">Kontak</a>
        <a href="{{ route('mitra.home') . '#download' }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition">Download App</a>
      </div>

      <div class="flex items-center gap-3">
        <a href="{{ route('mitra.login') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition">Masuk</a>
        <a href="{{ route('mitra.home') . '#download' }}" class="text-sm font-semibold bg-emerald-700 text-white px-4 py-2 rounded-full hover:bg-emerald-800 transition shadow-md shadow-emerald-700/20">Download App</a>
      </div>
    </div>
  </div>
</nav>
@endauth
