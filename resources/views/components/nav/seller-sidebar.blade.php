{{--
| Sidebar navigasi seller — jauh lebih ringkas dari mitra-sidebar (tanpa
| Board Order/Riwayat Order/Topup/Mutasi/Notifikasi — zasha_seller cuma
| kelola warung+produk, lihat docblock layouts.seller & case-4).
| Dipakai layouts.seller untuk area dashboard (auth('zasha') saja).
|
| Palet: navy/gold (brand Zasha, lihat resources/css/app.css @theme).
| SEBELUMNYA pakai emerald — tidak konsisten dengan landing & login yang
| sudah navy/gold, jadi diselaraskan (21 Agustus 2026).
--}}
@php
    $sellerUser = auth('zasha')->user();

    $navItems = [
        ['route' => 'seller.beranda',            'active' => 'seller.beranda',       'icon' => 'home',              'label' => 'Beranda'],
        ['route' => 'seller.warung.index',       'active' => 'seller.warung.*',      'icon' => 'map-pin',           'label' => 'Kelola Warung'],
        ['route' => 'seller.produk.index',       'active' => 'seller.produk.*',      'icon' => 'shopping-bag',      'label' => 'Kelola Produk', 'except' => 'seller.produk.master.*'],
    ];

    $katalogItems = [
        ['route' => 'seller.produk.master.index', 'active' => 'seller.produk.master.*', 'icon' => 'cube', 'label' => 'Produk Master'],
        ['route' => 'seller.merek.index',         'active' => 'seller.merek.*',         'icon' => 'tag',  'label' => 'Merek'],
    ];

    $isActive = function (array $item): bool {
        if (! request()->routeIs($item['active'])) {
            return false;
        }

        return empty($item['except']) || ! request()->routeIs($item['except']);
    };
@endphp

<div x-show="sidebarOpen"
     x-cloak
     x-transition.opacity
     @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-navy-900/60 backdrop-blur-sm lg:hidden"></div>

<aside
    x-cloak
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-navy-900 text-white flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0">

    {{-- Brand --}}
    <div class="h-16 flex items-center gap-2.5 px-5 border-b border-white/10 shrink-0">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha Seller" class="h-8 w-auto" />
        <div class="leading-none">
            <span class="block text-sm font-extrabold tracking-tight">Zasha</span>
            <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-gold-300">Seller</span>
        </div>
        <button @click="sidebarOpen = false" type="button" class="ml-auto p-1.5 rounded-lg text-white/50 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
            <x-zicon name="x-mark" class="w-5 h-5"/>
        </button>
    </div>

    {{-- Nav items --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        <p class="px-3 text-[10px] font-bold uppercase tracking-[0.14em] text-white/35 mb-2">Menu</p>

        @foreach ($navItems as $item)
            @php $active = $isActive($item); @endphp
            <a href="{{ route($item['route']) }}"
               @if ($active) aria-current="page" @endif
               class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition
                      {{ $active ? 'bg-white/10 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                @if ($active)
                    <span class="absolute left-0 top-1/2 -translate-y-1/2 h-6 w-1 rounded-r-full bg-gold-300"></span>
                @endif
                <x-zicon :name="$item['icon']" class="w-5 h-5 {{ $active ? 'text-gold-300' : 'text-white/45 group-hover:text-white/80' }}"/>
                {{ $item['label'] }}
            </a>
        @endforeach

        <p class="px-3 pt-5 text-[10px] font-bold uppercase tracking-[0.14em] text-white/35 mb-2">Katalog</p>

        @foreach ($katalogItems as $item)
            @php $active = $isActive($item); @endphp
            <a href="{{ route($item['route']) }}"
               @if ($active) aria-current="page" @endif
               class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition
                      {{ $active ? 'bg-white/10 text-white' : 'text-white/65 hover:bg-white/5 hover:text-white' }}">
                @if ($active)
                    <span class="absolute left-0 top-1/2 -translate-y-1/2 h-6 w-1 rounded-r-full bg-gold-300"></span>
                @endif
                <x-zicon :name="$item['icon']" class="w-5 h-5 {{ $active ? 'text-gold-300' : 'text-white/45 group-hover:text-white/80' }}"/>
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    {{-- User + logout --}}
    <div class="border-t border-white/10 p-3 shrink-0">
        <div class="flex items-center gap-3 px-2 py-2">
            <div class="w-9 h-9 rounded-full bg-gold-500 text-navy-900 flex items-center justify-center text-sm font-extrabold shrink-0">
                {{ Str::of($sellerUser->nama)->substr(0, 1)->upper() }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-white truncate">{{ Str::limit($sellerUser->nama, 18) }}</p>
                <p class="text-xs text-white/45 truncate">Seller Zasha</p>
            </div>
        </div>
        <form action="{{ route('seller.logout') }}" method="POST">
            @csrf
            <button type="submit"
                    class="mt-1 w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-red-300 hover:bg-red-500/15 hover:text-red-200 transition">
                <x-zicon name="logout" class="w-5 h-5"/>
                Keluar
            </button>
        </form>
    </div>
</aside>

{{-- Topbar mobile: hamburger + brand --}}
<div class="fixed top-0 left-0 right-0 z-30 h-16 bg-navy-900 text-white flex items-center gap-3 px-4 lg:hidden">
    <button @click="sidebarOpen = true" type="button" class="p-2 -ml-2 rounded-lg text-white/70 hover:bg-white/10 hover:text-white" aria-label="Buka menu">
        <x-zicon name="menu" class="w-6 h-6"/>
    </button>
    <img src="{{ asset('images/logo.png') }}" alt="Zasha Seller" class="h-7 w-auto" />
    <div class="leading-none">
        <span class="block text-sm font-extrabold tracking-tight">Zasha</span>
        <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-gold-300">Seller</span>
    </div>
</div>
