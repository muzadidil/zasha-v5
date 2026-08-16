{{--
| Sidebar navigasi seller — jauh lebih ringkas dari mitra-sidebar (tanpa
| Board Order/Riwayat Order/Topup/Mutasi/Notifikasi — zasha_seller cuma
| kelola warung+produk, lihat docblock layouts.seller & case-4).
| Dipakai layouts.seller untuk area dashboard (auth('zasha') saja).
--}}
@php
    $sellerUser = auth('zasha')->user();
@endphp

<div x-show="sidebarOpen"
     x-cloak
     x-transition.opacity
     @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

<aside
    x-cloak
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0">

    {{-- Brand --}}
    <div class="h-16 flex items-center gap-2 px-5 border-b border-slate-200 shrink-0">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha Seller" class="h-8 w-auto" />
        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Seller</span>
        <button @click="sidebarOpen = false" type="button" class="ml-auto p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu">
            <x-zicon name="x-mark" class="w-5 h-5"/>
        </button>
    </div>

    {{-- Nav items --}}
    <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-0.5">
        <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Menu</p>

        <a href="{{ route('seller.warung.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('seller.warung.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="map-pin" class="w-5 h-5"/>
            Kelola Warung
        </a>

        <a href="{{ route('seller.produk.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('seller.produk.*') && ! request()->routeIs('seller.produk.master.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="shopping-bag" class="w-5 h-5"/>
            Kelola Produk
        </a>

        <a href="{{ route('seller.produk.master.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('seller.produk.master.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="cube" class="w-5 h-5"/>
            Produk Master
        </a>

        <a href="{{ route('seller.merek.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-semibold transition
                  {{ request()->routeIs('seller.merek.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-50' }}">
            <x-zicon name="tag" class="w-5 h-5"/>
            Merek
        </a>
    </nav>

    {{-- User + logout --}}
    <div class="border-t border-slate-200 p-3 shrink-0">
        <div class="flex items-center gap-3 px-2 py-2">
            <div class="w-9 h-9 rounded-full bg-navy-700 text-white flex items-center justify-center text-sm font-bold shrink-0">
                {{ Str::of($sellerUser->nama)->substr(0, 1)->upper() }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-navy-800 truncate">{{ Str::limit($sellerUser->nama, 18) }}</p>
                <p class="text-xs text-slate-500 truncate">Seller Zasha</p>
            </div>
        </div>
        <form action="{{ route('seller.logout') }}" method="POST">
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
    <img src="{{ asset('images/logo.png') }}" alt="Zasha Seller" class="h-7 w-auto" />
    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Seller</span>
</div>
