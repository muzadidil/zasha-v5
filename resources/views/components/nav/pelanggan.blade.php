{{--
| Navbar pelanggan logged-in — fokus fitur pelanggan, tidak nampilkan
| menu marketing (Blog/Tentang/FAQ/Kontak/Mitra).
|
| Menu:
|   - Logo  → route('order.create') (action utama)
|   - Beranda → route('dashboard')
|   - Riwayat → route('order.saya')
|   - Notifikasi (bell + badge realtime) → route('notifikasi')
|   - Avatar dropdown → akun + alamat + logout
|
| Realtime:
|   - Badge "Notifikasi" awal di-render dari $navPendingRatings (server-side)
|   - Echo subscribe ke private channel 'pelanggan.{id}.notifications' kalau
|     window.Echo terinisialisasi (lihat layouts.pelanggan)
|   - Event 'NotifikasiBaru' naikkan count + toast preview
|
| Mobile: hamburger top-nav (TIDAK pakai bottom-nav).
--}}

@php
    $pelangganUser = auth('pelanggan')->user();
    $unreadCount = $pelangganUser
        ? \App\Models\Notifikasi::where('pelanggan_id', $pelangganUser->id)->whereNull('read_at')->count()
        : 0;
@endphp

<nav x-data="{
        mobileOpen: false,
        accountOpen: false,
        notifCount: {{ (int) $unreadCount }},
     }"
     x-init="$nextTick(() => window.zashaSubscribeNotif && window.zashaSubscribeNotif($data))"
     class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100">

  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">

      {{-- Logo → /order/create (action utama pelanggan) --}}
      <a href="{{ route('order.create') }}" class="flex items-center" aria-label="Posting Order Baru">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha.Online" class="h-11 w-auto" />
      </a>

      {{-- Menu desktop --}}
      <div class="hidden md:flex items-center gap-8">
        <a href="{{ route('dashboard') }}"
           class="text-sm font-medium text-slate-600 hover:text-navy-700 transition {{ request()->routeIs('dashboard') ? 'text-navy-700 font-semibold' : '' }}">
          Beranda
        </a>
        <a href="{{ route('order.saya') }}"
           class="text-sm font-medium text-slate-600 hover:text-navy-700 transition {{ request()->routeIs('order.saya') ? 'text-navy-700 font-semibold' : '' }}">
          Riwayat
        </a>
        <a href="{{ route('notifikasi') }}"
           class="relative inline-flex items-center text-sm font-medium text-slate-600 hover:text-navy-700 transition {{ request()->routeIs('notifikasi') ? 'text-navy-700 font-semibold' : '' }}"
           aria-label="Notifikasi">
          <x-zicon name="bell" class="w-5 h-5"/>
          <span x-show="notifCount > 0"
                x-text="notifCount > 99 ? '99+' : notifCount"
                x-cloak
                class="absolute -top-1 -right-2 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center border-2 border-white animate-pulse"></span>
        </a>
      </div>

      {{-- Right: avatar dropdown + mobile menu button --}}
      <div class="flex items-center gap-2">

        {{-- Avatar dropdown (desktop & mobile) --}}
        <div class="relative" @click.outside="accountOpen = false">
          <button @click="accountOpen = !accountOpen"
                  type="button"
                  class="flex items-center gap-2 text-sm font-semibold text-navy-700 hover:text-gold-600 transition rounded-full p-1"
                  aria-haspopup="menu"
                  :aria-expanded="accountOpen.toString()">
            <div class="w-9 h-9 rounded-full bg-navy-700 flex items-center justify-center text-gold-400 font-bold text-sm overflow-hidden">
              @if ($pelangganUser?->avatar_url)
                <img src="{{ $pelangganUser->avatar_url }}"
                     alt="{{ $pelangganUser->nama }}"
                     loading="lazy"
                     class="w-full h-full object-cover">
              @else
                {{ $pelangganUser?->initial }}
              @endif
            </div>
            <span class="hidden sm:inline">{{ Str::limit($pelangganUser?->nama ?? '', 12) }}</span>
            <x-zicon name="chevron-down" class="w-4 h-4 hidden sm:block"/>
          </button>

          <div x-show="accountOpen"
               x-transition
               x-cloak
               class="absolute right-0 mt-2 w-60 bg-white rounded-xl shadow-xl border border-slate-100 py-2 z-50">
            <div class="px-4 py-3 border-b border-slate-100">
              <p class="text-xs text-slate-500">Masuk sebagai</p>
              <p class="text-sm font-bold text-navy-800 truncate">{{ $pelangganUser?->nama }}</p>
              <p class="text-xs text-slate-500">{{ $pelangganUser?->hp }}</p>
            </div>
            <a href="{{ route('akun') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-navy-50 hover:text-navy-700 transition">
              <x-zicon name="user" class="w-4 h-4"/> Akun Saya
            </a>
            <a href="{{ route('pelanggan.alamat.index') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-navy-50 hover:text-navy-700 transition">
              <x-zicon name="map-pin" class="w-4 h-4"/> Alamat
            </a>
            <a href="{{ route('order.create') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-navy-50 hover:text-navy-700 transition">
              <x-zicon name="document-text" class="w-4 h-4"/> Posting Order
            </a>
            <div class="border-t border-slate-100 mt-1 pt-1">
              <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full text-left flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition">
                  <x-zicon name="logout" class="w-4 h-4"/> Keluar
                </button>
              </form>
            </div>
          </div>
        </div>

        {{-- Mobile hamburger --}}
        <button @click="mobileOpen = !mobileOpen"
                type="button"
                class="md:hidden p-2 text-navy-700"
                aria-label="Buka menu">
          <x-zicon name="menu" class="w-6 h-6"/>
        </button>
      </div>
    </div>

    {{-- Mobile menu (top-nav drawer, NOT bottom-nav) --}}
    <div x-show="mobileOpen"
         x-transition
         x-cloak
         class="md:hidden pb-4 border-t border-slate-100 pt-2">
      <a href="{{ route('dashboard') }}"
         class="block px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 rounded-lg {{ request()->routeIs('dashboard') ? 'text-navy-700 bg-navy-50' : '' }}">
        Beranda
      </a>
      <a href="{{ route('order.saya') }}"
         class="block px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 rounded-lg {{ request()->routeIs('order.saya') ? 'text-navy-700 bg-navy-50' : '' }}">
        Riwayat
      </a>
      <a href="{{ route('notifikasi') }}"
         class="flex items-center justify-between px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 rounded-lg {{ request()->routeIs('notifikasi') ? 'text-navy-700 bg-navy-50' : '' }}">
        <span class="flex items-center gap-2"><x-zicon name="bell" class="w-5 h-5"/> Notifikasi</span>
        <span x-show="notifCount > 0"
              x-text="notifCount > 99 ? '99+' : notifCount"
              x-cloak
              class="min-w-[20px] h-5 px-1.5 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center"></span>
      </a>
    </div>
  </div>
</nav>
