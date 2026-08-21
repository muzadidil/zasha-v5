@extends($layout ?? 'layouts.mitra')

@section('title', 'Produk Saya — ' . ($prefix === 'seller' ? 'Zasha Seller' : 'Zasha Mitra'))
@section('page-title', 'Kelola Produk')
@section('page-subtitle', 'Katalog produk tokomu')

@section('content')
<section class="min-h-screen pb-12">
    <div class="{{ $layout === 'layouts.seller' ? '' : 'max-w-6xl mx-auto' }} px-4 sm:px-6 lg:px-8 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-accent-700 transition">Beranda</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Produk Saya</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-accent-700 mb-1">Toko Jastip</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Produk Saya</h1>
        </div>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="flex items-start gap-3 bg-accent-50 border-l-4 border-accent-500 rounded-xl p-4 mb-5 text-accent-800 text-sm">
                <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('warning'))
            <div class="flex items-start gap-3 bg-amber-50 border-l-4 border-amber-500 rounded-xl p-4 mb-5 text-amber-800 text-sm">
                <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        @if (session('info'))
            <div class="flex items-start gap-3 bg-sky-50 border-l-4 border-sky-500 rounded-xl p-4 mb-5 text-sky-800 text-sm">
                <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20A10 10 0 0012 2z"/></svg>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        {{-- Kondisi: belum punya toko --}}
        @if (! $toko)
            <div class="bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-8 text-center">
                <div class="w-14 h-14 bg-slate-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5A.75.75 0 0114.25 12h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72M6.75 18h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .414.336.75.75.75z"/></svg>
                </div>
                <h2 class="text-base font-bold text-slate-900 mb-1">Belum punya toko</h2>
                <p class="text-sm text-slate-500">Anda belum punya toko jastip. Hubungi admin untuk mendapatkan toko.</p>
            </div>

        {{-- Kondisi: punya toko tapi belum diizinkan --}}
        @elseif (! $toko->boleh_kelola_produk)
            <div class="bg-white rounded-xl ring-1 ring-amber-200 shadow-sm p-8 text-center">
                <div class="w-14 h-14 bg-amber-50 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-amber-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                </div>
                <h2 class="text-base font-bold text-slate-900 mb-1">Belum diizinkan</h2>
                <p class="text-sm text-slate-500">Toko <strong>{{ $toko->nama_toko }}</strong> belum diizinkan mengelola produk sendiri. Hubungi admin untuk mengaktifkan fitur ini.</p>
            </div>

        {{-- Kondisi: punya toko + diizinkan → tampilkan produk --}}
        @else
            {{-- Info toko + tombol tambah --}}
            <div class="flex items-center justify-between bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-4 mb-5">
                <div>
                    <p class="text-xs text-slate-500 mb-0.5">Toko</p>
                    <p class="text-sm font-bold text-slate-900">{{ $toko->nama_toko }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route($prefix.'.warung.index') }}"
                       class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        <x-zicon name="map-pin" class="w-4 h-4"/>
                        Kelola Warung
                    </a>
                    <a href="{{ route($prefix.'.produk.import.form') }}"
                       class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 12m0 0l4.5-4.5M12 12V3"/></svg>
                        Import Excel
                    </a>
                    <a href="{{ route($prefix.'.produk.foto.massal.form') }}"
                       class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l-3.75 3.75M12 9.75l3.75 3.75M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z"/></svg>
                        Foto Massal
                    </a>
                    <a href="{{ route($prefix.'.produk.create') }}"
                       class="inline-flex items-center gap-1.5 bg-accent-600 hover:bg-accent-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Tambah Produk
                    </a>
                </div>
            </div>

            {{-- Filter warung --}}
            @if ($warungs->isNotEmpty())
                <form method="GET" action="{{ route($prefix.'.produk.index') }}" class="flex items-center gap-2 mb-5">
                    <label for="warung_id" class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Sortir Warung</label>
                    <select name="warung_id" id="warung_id" onchange="this.form.submit()"
                            class="text-sm border border-slate-200 rounded-lg px-3 py-2 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">Semua Warung</option>
                        @foreach ($warungs as $warung)
                            <option value="{{ $warung->id }}" @selected($warungId === $warung->id)>{{ $warung->nama }}</option>
                        @endforeach
                    </select>
                    @if ($warungId)
                        <a href="{{ route($prefix.'.produk.index') }}" class="text-xs text-slate-500 hover:text-slate-700 transition">Reset</a>
                    @endif
                </form>
            @endif

            {{-- Baris yang dilewati saat import terakhir --}}
            @if (session('import_errors') && count(session('import_errors')) > 0)
                <div class="bg-amber-50 border-l-4 border-amber-500 rounded-xl p-4 mb-5 text-amber-800 text-sm">
                    <p class="font-semibold mb-1">Baris yang dilewati saat import:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach (session('import_errors') as $baris => $pesan)
                            <li>Baris {{ $baris }}: {{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Daftar produk --}}
            @if ($produks->isEmpty())
                <div class="bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-10 text-center">
                    @if ($warungId)
                        <p class="text-sm text-slate-400">Tidak ada produk di warung ini. <a href="{{ route($prefix.'.produk.index') }}" class="text-accent-700 font-semibold hover:underline">Lihat semua warung</a></p>
                    @else
                        <p class="text-sm text-slate-400">Belum ada produk. Klik <strong>Tambah Produk</strong> untuk mulai.</p>
                    @endif
                </div>
            @else
                {{-- Tabel data ala Filament (desktop) --}}
                <div class="hidden md:block bg-white rounded-xl ring-1 ring-slate-200 shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th class="text-left font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Produk</th>
                                <th class="text-left font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Harga</th>
                                <th class="text-left font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Stok</th>
                                <th class="text-left font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Status</th>
                                <th class="text-right font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($produks as $produk)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg overflow-hidden bg-slate-100 shrink-0">
                                                @if ($produk->foto_utama_url)
                                                    <img src="{{ $produk->foto_utama_url }}" alt="{{ $produk->nama }}" class="w-full h-full object-cover">
                                                @else
                                                    <div class="w-full h-full flex items-center justify-center">
                                                        <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-slate-900 truncate">{{ $produk->nama }}</p>
                                                @if ($produk->kategori)
                                                    <p class="text-xs text-slate-500">{{ $produk->kategori }}</p>
                                                @endif
                                                @if ($produk->warung)
                                                    <span class="inline-flex items-center gap-1 text-xs text-slate-500 mt-0.5">
                                                        <x-zicon name="map-pin" class="w-3 h-3"/>{{ $produk->warung->nama }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">Rp {{ number_format($produk->harga, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $produk->stok }}</td>
                                    <td class="px-4 py-3">
                                        @if ($produk->is_tersedia)
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-accent-700 bg-accent-50 px-2 py-0.5 rounded-full">
                                                <span class="w-1.5 h-1.5 bg-accent-500 rounded-full"></span>Tersedia
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span>Habis
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-2">
                                            <div x-data="shareProduk({
                                                    link: '{{ route('jastip.produk.share', $produk->id) }}',
                                                    text: {{ Js::from($produk->nama . ' — Rp ' . number_format($produk->harga, 0, ',', '.') . '. Pesan via Zasha!') }}
                                                })" class="relative">
                                                <button type="button" @click="open = !open"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                                        title="Bagikan produk">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z"/></svg>
                                                </button>
                                                <div x-show="open" @click.outside="open = false" x-cloak
                                                     class="absolute right-0 z-20 mt-2 w-48 bg-white rounded-lg shadow-lg ring-1 ring-slate-200 py-1 text-sm">
                                                    <button type="button" @click="copyLink()" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/></svg>
                                                        Salin Link
                                                    </button>
                                                    <a :href="waLink" target="_blank" rel="noopener" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
                                                        Bagikan ke WhatsApp
                                                    </a>
                                                </div>
                                                <div x-show="toast" x-transition x-cloak
                                                     class="absolute right-0 z-30 -bottom-9 whitespace-nowrap bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-lg">
                                                    Link disalin
                                                </div>
                                            </div>
                                            <a href="{{ route($prefix.'.produk.edit', $produk->id) }}"
                                               class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                               title="Edit produk">
                                                <x-zicon name="pencil" class="w-4 h-4"/>
                                            </a>
                                            <form method="POST" action="{{ route($prefix.'.produk.destroy', $produk->id) }}"
                                                  onsubmit="return confirm('Hapus produk \'{{ addslashes($produk->nama) }}\'? Tindakan ini tidak bisa dibatalkan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition"
                                                        title="Hapus produk">
                                                    <x-zicon name="trash" class="w-4 h-4"/>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Card list (mobile) --}}
                <div class="md:hidden space-y-3">
                    @foreach ($produks as $produk)
                        <div class="bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-4 flex items-center gap-4">
                            <div class="w-16 h-16 rounded-lg overflow-hidden bg-slate-100 shrink-0">
                                @if ($produk->foto_utama_url)
                                    <img src="{{ $produk->foto_utama_url }}" alt="{{ $produk->nama }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center">
                                        <svg class="w-6 h-6 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-slate-900 truncate">{{ $produk->nama }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Rp {{ number_format($produk->harga, 0, ',', '.') }}
                                    &nbsp;·&nbsp; Stok: {{ $produk->stok }}
                                    @if ($produk->kategori)
                                        &nbsp;·&nbsp; {{ $produk->kategori }}
                                    @endif
                                </p>
                                @if ($produk->warung)
                                    <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1">
                                        <x-zicon name="map-pin" class="w-3 h-3"/>{{ $produk->warung->nama }}
                                    </p>
                                @endif
                                <div class="mt-1.5">
                                    @if ($produk->is_tersedia)
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-accent-700 bg-accent-50 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 bg-accent-500 rounded-full"></span>Tersedia
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span>Habis
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="shrink-0 flex items-center gap-2">
                                <div x-data="shareProduk({
                                        link: '{{ route('jastip.produk.share', $produk->id) }}',
                                        text: {{ Js::from($produk->nama . ' — Rp ' . number_format($produk->harga, 0, ',', '.') . '. Pesan via Zasha!') }}
                                    })" class="relative">
                                    <button type="button" @click="open = !open"
                                            class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                            title="Bagikan produk">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z"/></svg>
                                    </button>
                                    <div x-show="open" @click.outside="open = false" x-cloak
                                         class="absolute right-0 z-20 mt-2 w-48 bg-white rounded-lg shadow-lg ring-1 ring-slate-200 py-1 text-sm">
                                        <button type="button" @click="copyLink()" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/></svg>
                                            Salin Link
                                        </button>
                                        <a :href="waLink" target="_blank" rel="noopener" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-slate-700 flex items-center gap-2">
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
                                            Bagikan ke WhatsApp
                                        </a>
                                    </div>
                                    <div x-show="toast" x-transition x-cloak
                                         class="absolute right-0 z-30 -bottom-9 whitespace-nowrap bg-slate-900 text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-lg">
                                        Link disalin
                                    </div>
                                </div>
                                <a href="{{ route($prefix.'.produk.edit', $produk->id) }}"
                                   class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                   title="Edit produk">
                                    <x-zicon name="pencil" class="w-4 h-4"/>
                                </a>
                                <form method="POST" action="{{ route($prefix.'.produk.destroy', $produk->id) }}"
                                      onsubmit="return confirm('Hapus produk \'{{ addslashes($produk->nama) }}\'? Tindakan ini tidak bisa dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition"
                                            title="Hapus produk">
                                        <x-zicon name="trash" class="w-4 h-4"/>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

    </div>
</section>

@push('scripts')
<script>
    function shareProduk({ link, text }) {
        return {
            open: false,
            toast: false,
            waLink: `https://wa.me/?text=${encodeURIComponent(text + '\n' + link)}`,
            copyLink() {
                navigator.clipboard.writeText(link).then(() => {
                    this.open = false;
                    this.toast = true;
                    setTimeout(() => this.toast = false, 2000);
                });
            },
        };
    }
</script>
@endpush
@endsection
