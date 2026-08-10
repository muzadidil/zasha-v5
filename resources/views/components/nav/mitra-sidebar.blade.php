{{--
| Sidebar navigasi mitra — gaya Filament (fixed sidebar kiri di desktop,
| drawer overlay di mobile via Alpine `sidebarOpen`).
| Dipakai oleh layouts.mitra untuk area dashboard (auth('zasha') saja).
--}}
@php
    $mitraUser = auth('zasha')->user();
    $unreadNotif = \App\Models\NotifikasiZasha::where('zasha_id', $mitraUser->id)->whereNull('read_at')->count();
@endphp

{{-- Overlay mobile --}}
<div x-show="sidebarOpen"
     x-cloak
     x-transition.opacity
     @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

<aside
    x-cloak
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0">

    {{-- Brand --}}
    <div class="h-16 flex items-center gap-2 px-5 border-b border-slate-200 shrink-0">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha Mitra" class="h-8 w-auto" />
        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Mitra</span>
        <button @click="sidebarOpen = false" type="button" class="ml-auto p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu">
            <x-zicon name="x-mark" class="w-5 h-5"/>
        </button>
    </div>

    {{-- Nav items --}}
    <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-0.5">
        <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Menu</p>

        <a href="{{ route('mitra.beranda') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.beranda') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="home" class="w-5 h-5"/>
            Beranda
        </a>

        <a href="{{ route('mitra.board') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.board') || request()->routeIs('mitra.board.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="clipboard-list" class="w-5 h-5"/>
            Board Order
        </a>

        <a href="{{ route('mitra.orders') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.orders') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="clipboard-check" class="w-5 h-5"/>
            Riwayat Order
        </a>

        @if ($mitraUser->jastipToko?->boleh_kelola_produk)
        <a href="{{ route('mitra.produk.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.produk.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="shopping-bag" class="w-5 h-5"/>
            Produk Saya
        </a>

        <a href="{{ route('mitra.warung.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.warung.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="map-pin" class="w-5 h-5"/>
            Kelola Warung
        </a>
        @endif

        <a href="{{ route('mitra.topup') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.topup*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="wallet" class="w-5 h-5"/>
            Topup Saldo
        </a>

        <a href="{{ route('mitra.mutasi') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.mutasi*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="banknotes" class="w-5 h-5"/>
            Mutasi Saldo
        </a>

        <a href="{{ route('mitra.notifikasi') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.notifikasi') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="bell" class="w-5 h-5"/>
            <span class="flex-1">Notifikasi</span>
            @if ($unreadNotif > 0)
                <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full bg-rose-500 text-white text-[11px] font-bold">
                    {{ $unreadNotif > 9 ? '9+' : $unreadNotif }}
                </span>
            @endif
        </a>

        <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1 mt-3">Akun</p>

        <a href="{{ route('mitra.profile') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('mitra.profile') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="user" class="w-5 h-5"/>
            Profil
        </a>

        {{-- Alamat Saya disembunyikan — fokus produk ke lokasi real-time
             (GPS live), bukan alamat tersimpan pilihan manual. Route & view
             tetap ada untuk rollback, cuma tidak ditautkan di sini. --}}
    </nav>

    {{-- User + logout --}}
    <div class="border-t border-slate-200 p-3 shrink-0">
        <div class="flex items-center gap-3 px-2 py-2">
            <div class="w-9 h-9 rounded-full bg-navy-700 text-white flex items-center justify-center text-sm font-bold shrink-0">
                {{ Str::of($mitraUser->nama)->substr(0, 1)->upper() }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-navy-800 truncate">{{ Str::limit($mitraUser->nama, 18) }}</p>
                <p class="text-xs text-slate-500 truncate">Mitra Zasha</p>
            </div>
        </div>
        <form action="{{ route('mitra.logout') }}" method="POST">
            @csrf
            <button type="submit"
                    class="mt-1 w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-semibold text-red-600 hover:bg-red-50 transition">
                <x-zicon name="logout" class="w-5 h-5"/>
                Keluar
            </button>
        </form>
    </div>
</aside>

{{-- Topbar mobile: hamburger + brand --}}
<div class="fixed top-0 left-0 right-0 z-30 h-16 bg-white border-b border-slate-200 flex items-center gap-3 px-4 lg:hidden">
    <button @click="sidebarOpen = true" type="button" class="p-2 -ml-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Buka menu">
        <x-zicon name="menu" class="w-6 h-6"/>
    </button>
    <img src="{{ asset('images/logo.png') }}" alt="Zasha Mitra" class="h-7 w-auto" />
    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Mitra</span>
</div>
