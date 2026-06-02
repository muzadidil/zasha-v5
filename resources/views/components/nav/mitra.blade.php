{{--
| Navbar mitra — semua link resolve ke mitra subdomain (route('mitra.*')).
| Accent emerald (vs gold di pelanggan side) supaya visual cue jelas.
|
| Branch state:
|   - Mitra logged-in → user dropdown emerald + bell notif badge
|   - Guest           → tombol Masuk/Daftar ke mitra login/register
|
| Realtime:
|   - Badge "Notifikasi" awal di-render dari unread count NotifikasiZasha
|     (query langsung di Blade php block — fresh per request, no composer)
|   - Echo subscribe ke private channel 'zasha.{id}.notifications' kalau
|     window.Echo terinisialisasi (lihat layouts.mitra)
|   - Event '.NotifikasiBaruZasha' naikkan count + toast preview
--}}

@php
    $zashaUser = auth('zasha')->user();
    $unreadCount = $zashaUser
        ? \App\Models\NotifikasiZasha::where('zasha_id', $zashaUser->id)->whereNull('read_at')->count()
        : 0;
@endphp

<nav x-data="{
        mobileOpen: false,
        accountOpen: false,
        downloadOpen: false,
        notifCount: {{ (int) $unreadCount }},
     }"
     x-init="$nextTick(() => window.zashaSubscribeMitraNotif && window.zashaSubscribeMitraNotif($data))"
     @click.outside.window="accountOpen = false"
     class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      {{-- Logo → home mitra (atau dashboard kalau sudah login) --}}
      <a href="{{ auth('zasha')->check() ? route('mitra.dashboard') : route('mitra.home') }}" class="flex items-center" aria-label="Zasha Mitra — Beranda">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha Mitra" class="h-11 w-auto" />
        <span class="ml-2 hidden sm:inline px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Mitra</span>
      </a>

      {{-- Menu nav atas — semua link ke mitra-side --}}
      <div class="hidden md:flex items-center gap-7">
        @auth('zasha')
          <a href="{{ route('mitra.dashboard') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.dashboard') ? 'text-emerald-700 font-semibold' : '' }}">Dashboard</a>
          <a href="{{ route('mitra.board') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.board*') ? 'text-emerald-700 font-semibold' : '' }}">Board</a>
          <a href="{{ route('mitra.orders') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.orders') ? 'text-emerald-700 font-semibold' : '' }}">Order Saya</a>
          <a href="{{ route('mitra.topup') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.topup*') ? 'text-emerald-700 font-semibold' : '' }}">Topup</a>
          <a href="{{ route('mitra.notifikasi') }}"
             class="relative inline-flex items-center text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.notifikasi') ? 'text-emerald-700 font-semibold' : '' }}"
             aria-label="Notifikasi">
            <x-zicon name="bell" class="w-5 h-5"/>
            <span x-show="notifCount > 0"
                  x-text="notifCount > 99 ? '99+' : notifCount"
                  x-cloak
                  class="absolute -top-1 -right-2 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center border-2 border-white animate-pulse"></span>
          </a>
        @else
          <a href="{{ route('mitra.home') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.home') ? 'text-emerald-700 font-semibold' : '' }}">Beranda</a>
          <a href="{{ route('faq') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition">FAQ</a>
          <a href="{{ route('contact') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition">Kontak</a>
          <div class="relative" @click.outside="downloadOpen = false">
            <button @click="downloadOpen = !downloadOpen"
                    type="button"
                    class="flex items-center gap-1 text-sm font-medium text-slate-600 hover:text-emerald-700 transition"
                    :aria-expanded="downloadOpen.toString()">
              Download
              <svg class="w-4 h-4 transition-transform duration-200" :class="downloadOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="downloadOpen"
                 x-transition
                 x-cloak
                 class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-slate-100 py-2 z-50">
              <a href="/downloads/zasha-mitra.apk" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                <span>🛠️</span> Aplikasi Mitra
              </a>
              <a href="/downloads/zasha-pelanggan.apk" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                <span>👤</span> Aplikasi Pelanggan
              </a>
            </div>
          </div>
        @endauth
      </div>

      <div class="flex items-center gap-3">
        @auth('zasha')
          <div class="relative" @click.outside="accountOpen = false">
            <button @click="accountOpen = !accountOpen"
                    type="button"
                    class="flex items-center gap-2 text-sm font-semibold text-navy-700 hover:text-emerald-700 transition"
                    aria-haspopup="menu"
                    :aria-expanded="accountOpen.toString()">
              <div class="w-9 h-9 rounded-full bg-emerald-700 flex items-center justify-center text-white font-bold text-sm overflow-hidden">
                @if ($zashaUser->avatar_url)
                  <img src="{{ $zashaUser->avatar_url }}"
                       alt="{{ $zashaUser->nama }}"
                       loading="lazy"
                       class="w-full h-full object-cover">
                @else
                  {{ $zashaUser->initial }}
                @endif
              </div>
              <span class="hidden sm:inline">{{ Str::limit($zashaUser->nama, 12) }}</span>
              <svg class="w-4 h-4 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="accountOpen"
                 x-transition
                 x-cloak
                 class="absolute right-0 mt-2 w-60 bg-white rounded-xl shadow-xl border border-slate-100 py-2 z-50">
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
              <a href="{{ route('mitra.orders') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                📦 Order Saya
              </a>
              <a href="{{ route('mitra.notifikasi') }}" class="flex items-center justify-between px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                <span>🔔 Notifikasi</span>
                <span x-show="notifCount > 0"
                      x-text="notifCount > 99 ? '99+' : notifCount"
                      x-cloak
                      class="min-w-[20px] h-5 px-1.5 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center"></span>
              </a>
              <a href="{{ route('mitra.topup') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                💰 Topup Saldo
              </a>
              <a href="{{ route('mitra.mutasi') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                📊 Mutasi Saldo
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
          <a href="{{ route('mitra.login') }}" class="hidden sm:inline-block text-sm font-semibold text-slate-700 hover:text-emerald-700 transition">Masuk</a>
          <a href="{{ route('mitra.register') }}" class="text-sm font-semibold bg-emerald-700 text-white px-4 py-2 rounded-full hover:bg-emerald-800 transition shadow-md shadow-emerald-700/20">Daftar Mitra</a>
        @endauth
      </div>
    </div>
  </div>
</nav>
