{{--
| Beranda portal seller — halaman ringkasan (Seller\DashboardController).
| SELLER-ONLY: tidak di-share ke domain mitra (beda dari mitra/warung/*
| & mitra/produk/* yang sengaja reused dua domain).
--}}
@extends('layouts.seller')

@section('title', 'Beranda — Zasha Seller')
@section('page-title', 'Beranda')
@section('page-subtitle', 'Ringkasan toko, warung & produk kamu')

@php
    $sellerUser = auth('zasha')->user();
    $sapaan     = now()->hour < 11 ? 'Selamat pagi' : (now()->hour < 15 ? 'Selamat siang' : (now()->hour < 19 ? 'Selamat sore' : 'Selamat malam'));
    $siap       = $toko && $toko->boleh_kelola_produk;
    $belumBeres = collect($checklist)->reject(fn ($c) => $c['done']);
@endphp

@section('content')
<section class="px-4 sm:px-6 lg:px-8 py-6 pb-16">

    {{-- ================= Hero sambutan ================= --}}
    <div class="relative overflow-hidden rounded-2xl bg-navy-900 text-white p-6 sm:p-8 mb-6">
        {{-- Ornamen: dua lingkaran blur, murni dekoratif --}}
        <div class="pointer-events-none absolute -top-20 -right-16 w-72 h-72 rounded-full bg-gold-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-10 w-64 h-64 rounded-full bg-navy-500/40 blur-3xl"></div>

        <div class="relative flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-gold-300 mb-2">Portal Seller</p>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mb-1.5">
                    {{ $sapaan }}, {{ Str::limit($sellerUser->nama, 24) }}
                </h1>
                @if ($toko)
                    <p class="text-sm text-white/70">
                        Toko <span class="font-semibold text-white">{{ $toko->nama_toko }}</span>
                        @if ($toko->is_aktif)
                            <span class="ml-1.5 inline-flex items-center gap-1 rounded-full bg-emerald-400/15 px-2 py-0.5 text-[11px] font-bold text-emerald-300">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Aktif
                            </span>
                        @else
                            <span class="ml-1.5 inline-flex items-center gap-1 rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-bold text-white/70">
                                <span class="w-1.5 h-1.5 rounded-full bg-white/50"></span> Nonaktif
                            </span>
                        @endif
                    </p>
                @else
                    <p class="text-sm text-white/70">Kamu belum punya toko jastip.</p>
                @endif
            </div>

            @if ($siap)
                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('seller.produk.create') }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-gold-500 px-4 py-2.5 text-sm font-bold text-navy-900 hover:bg-gold-400 transition">
                        <x-zicon name="plus" class="w-4 h-4"/>
                        Tambah Produk
                    </a>
                    <a href="{{ route('seller.warung.create') }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/15 transition">
                        <x-zicon name="map-pin" class="w-4 h-4"/>
                        Tambah Warung
                    </a>
                </div>
            @endif
        </div>
    </div>

    {{-- ================= Belum punya toko / belum diizinkan ================= --}}
    @if (! $toko)
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-8 sm:p-10 text-center">
            <div class="mx-auto mb-4 w-14 h-14 rounded-2xl bg-slate-100 grid place-items-center">
                <x-zicon name="shopping-bag" class="w-7 h-7 text-slate-400"/>
            </div>
            <h2 class="text-base font-bold text-navy-900 mb-1">Belum punya toko jastip</h2>
            <p class="text-sm text-slate-500 max-w-md mx-auto">
                Portal Seller butuh toko jastip yang aktif. Hubungi admin Zasha untuk dibuatkan toko,
                lalu masuk lagi ke sini.
            </p>
        </div>

    @elseif (! $toko->boleh_kelola_produk)
        <div class="rounded-2xl bg-white ring-1 ring-gold-200 p-8 sm:p-10 text-center">
            <div class="mx-auto mb-4 w-14 h-14 rounded-2xl bg-gold-50 grid place-items-center">
                <x-zicon name="shield-check" class="w-7 h-7 text-gold-500"/>
            </div>
            <h2 class="text-base font-bold text-navy-900 mb-1">Menunggu izin admin</h2>
            <p class="text-sm text-slate-500 max-w-md mx-auto">
                Toko <strong class="text-navy-800">{{ $toko->nama_toko }}</strong> belum diizinkan mengelola produk &amp; warung.
                Hubungi admin Zasha untuk mengaktifkan akses ini.
            </p>
        </div>

    @else
        {{-- ================= Statistik ================= --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
            @php
                $kartu = [
                    ['label' => 'Warung',          'nilai' => $stats['warung'],          'icon' => 'map-pin',       'tone' => 'navy',    'href' => route('seller.warung.index')],
                    ['label' => 'Total Produk',    'nilai' => $stats['produk'],          'icon' => 'shopping-bag',  'tone' => 'gold',    'href' => route('seller.produk.index')],
                    ['label' => 'Siap Dijual',     'nilai' => $stats['produk_tersedia'], 'icon' => 'check-circle',  'tone' => 'emerald', 'href' => route('seller.produk.index')],
                    ['label' => 'Habis / Nonaktif','nilai' => $stats['produk_habis'],    'icon' => 'x-circle',      'tone' => 'rose',    'href' => route('seller.produk.index')],
                ];
                $tone = [
                    'navy'    => ['bg-navy-50',    'text-navy-700'],
                    'gold'    => ['bg-gold-50',    'text-gold-600'],
                    'emerald' => ['bg-emerald-50', 'text-emerald-600'],
                    'rose'    => ['bg-rose-50',    'text-rose-600'],
                ];
            @endphp

            @foreach ($kartu as $k)
                <a href="{{ $k['href'] }}"
                   class="group rounded-2xl bg-white ring-1 ring-slate-200 p-4 sm:p-5 hover:ring-emerald-300 hover:shadow-sm transition">
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl {{ $tone[$k['tone']][0] }} grid place-items-center">
                            <x-zicon :name="$k['icon']" class="w-5 h-5 {{ $tone[$k['tone']][1] }}"/>
                        </div>
                        <x-zicon name="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-emerald-600 transition"/>
                    </div>
                    <p class="text-2xl sm:text-3xl font-extrabold text-navy-900 leading-none mb-1 tabular-nums">{{ number_format($k['nilai'], 0, ',', '.') }}</p>
                    <p class="text-xs font-semibold text-slate-500">{{ $k['label'] }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid lg:grid-cols-3 gap-4 sm:gap-5">

            {{-- ================= Produk terbaru ================= --}}
            <div class="lg:col-span-2 rounded-2xl bg-white ring-1 ring-slate-200 overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-bold text-navy-900">Produk Terbaru</h2>
                        <p class="text-xs text-slate-500">5 produk yang terakhir kamu tambahkan</p>
                    </div>
                    <a href="{{ route('seller.produk.index') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800 transition shrink-0">Lihat semua &rarr;</a>
                </div>

                @if ($produkTerbaru->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <div class="mx-auto mb-3 w-12 h-12 rounded-2xl bg-slate-100 grid place-items-center">
                            <x-zicon name="shopping-bag" class="w-6 h-6 text-slate-400"/>
                        </div>
                        <p class="text-sm font-semibold text-navy-900 mb-1">Belum ada produk</p>
                        <p class="text-xs text-slate-500 mb-4 max-w-xs mx-auto">Cara tercepat: ambil dari Produk Master, kamu cukup isi harga &amp; stok.</p>
                        <a href="{{ route('seller.produk.master.index') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 transition">
                            <x-zicon name="cube" class="w-4 h-4"/>
                            Buka Produk Master
                        </a>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($produkTerbaru as $p)
                            <li>
                                <a href="{{ route('seller.produk.edit', $p->id) }}" class="flex items-center gap-3.5 px-5 py-3.5 hover:bg-slate-50 transition">
                                    <div class="w-11 h-11 rounded-xl bg-slate-100 overflow-hidden shrink-0 grid place-items-center">
                                        @if ($p->foto)
                                            <img src="{{ asset('storage/' . $p->foto) }}" alt="" class="w-full h-full object-cover" loading="lazy">
                                        @else
                                            <x-zicon name="shopping-bag" class="w-5 h-5 text-slate-300"/>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-navy-900 truncate">{{ $p->nama }}</p>
                                        <p class="text-xs text-slate-500">Rp{{ number_format((float) $p->harga, 0, ',', '.') }}</p>
                                    </div>
                                    @if ($p->is_tersedia && $p->stok > 0)
                                        <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 tabular-nums">Stok {{ $p->stok }}</span>
                                    @else
                                        <span class="shrink-0 rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-600">Habis</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- ================= Kolom kanan ================= --}}
            <div class="space-y-4 sm:space-y-5">

                {{-- Checklist kelengkapan --}}
                <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <h2 class="text-sm font-bold text-navy-900">Lengkapi Tokomu</h2>
                        <span class="text-xs font-bold text-slate-400 tabular-nums">
                            {{ count($checklist) - $belumBeres->count() }}/{{ count($checklist) }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mb-4">
                        {{ $belumBeres->isEmpty() ? 'Semua beres — tokomu sudah siap tampil.' : 'Selesaikan ini biar tokomu lebih dipercaya pelanggan.' }}
                    </p>

                    {{-- Progress bar --}}
                    @php $persen = (int) round(((count($checklist) - $belumBeres->count()) / max(count($checklist), 1)) * 100); @endphp
                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden mb-4">
                        <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $persen }}%"></div>
                    </div>

                    <ul class="space-y-3">
                        @foreach ($checklist as $c)
                            <li class="flex items-start gap-2.5">
                                @if ($c['done'])
                                    <span class="mt-0.5 w-4 h-4 rounded-full bg-emerald-500 grid place-items-center shrink-0">
                                        <svg class="w-2.5 h-2.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                @else
                                    <span class="mt-0.5 w-4 h-4 rounded-full border-2 border-slate-300 shrink-0"></span>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold {{ $c['done'] ? 'text-slate-400 line-through' : 'text-navy-800' }}">{{ $c['label'] }}</p>
                                    @unless ($c['done'])
                                        <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">{{ $c['hint'] }}</p>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Warung aktif --}}
                <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h2 class="text-sm font-bold text-navy-900">Warung Kamu</h2>
                        <a href="{{ route('seller.warung.index') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800 transition shrink-0">Kelola &rarr;</a>
                    </div>

                    @if ($warungs->isEmpty())
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Belum ada warung. Warung adalah lokasi fisik tempat kurir mengambil produkmu —
                            kamu bisa bikin baru atau gabung ke warung yang sudah ada.
                        </p>
                        <a href="{{ route('seller.warung.create') }}"
                           class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700 transition">
                            <x-zicon name="plus" class="w-3.5 h-3.5"/>
                            Tambah Warung
                        </a>
                    @else
                        <ul class="space-y-2.5">
                            @foreach ($warungs->take(4) as $w)
                                <li class="flex items-center gap-2.5">
                                    <span class="w-7 h-7 rounded-lg bg-navy-50 grid place-items-center shrink-0">
                                        <x-zicon name="map-pin" class="w-3.5 h-3.5 text-navy-600"/>
                                    </span>
                                    <span class="text-xs font-semibold text-navy-800 truncate">{{ $w->nama }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($warungs->count() > 4)
                            <p class="mt-3 text-[11px] text-slate-400">+{{ $warungs->count() - 4 }} warung lainnya</p>
                        @endif
                    @endif
                </div>

            </div>
        </div>
    @endif

</section>
@endsection
