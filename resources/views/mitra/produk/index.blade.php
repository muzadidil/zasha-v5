@extends('layouts.mitra')

@section('title', 'Produk Saya — Zasha Mitra')

@section('content')
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
    <div class="max-w-2xl mx-auto px-4 sm:px-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route('mitra.beranda') }}" class="hover:text-navy-700 transition">Beranda</a>
            <span>/</span>
            <span class="text-navy-700 font-semibold">Produk Saya</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700 mb-1">Toko Jastip</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">Produk Saya</h1>
        </div>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="flex items-start gap-3 bg-emerald-50 border-l-4 border-emerald-500 rounded-xl p-4 mb-5 text-emerald-800 text-sm">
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
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-8 text-center">
                <div class="w-14 h-14 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5A.75.75 0 0114.25 12h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72M6.75 18h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .414.336.75.75.75z"/></svg>
                </div>
                <h2 class="text-base font-bold text-navy-800 mb-1">Belum punya toko</h2>
                <p class="text-sm text-slate-500">Anda belum punya toko jastip. Hubungi admin untuk mendapatkan toko.</p>
            </div>

        {{-- Kondisi: punya toko tapi belum diizinkan --}}
        @elseif (! $toko->boleh_kelola_produk)
            <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-8 text-center">
                <div class="w-14 h-14 bg-amber-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-amber-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                </div>
                <h2 class="text-base font-bold text-navy-800 mb-1">Belum diizinkan</h2>
                <p class="text-sm text-slate-500">Toko <strong>{{ $toko->nama_toko }}</strong> belum diizinkan mengelola produk sendiri. Hubungi admin untuk mengaktifkan fitur ini.</p>
            </div>

        {{-- Kondisi: punya toko + diizinkan → tampilkan produk --}}
        @else
            {{-- Info toko + tombol tambah --}}
            <div class="flex items-center justify-between bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-5">
                <div>
                    <p class="text-xs text-slate-500 mb-0.5">Toko</p>
                    <p class="text-sm font-bold text-navy-800">{{ $toko->nama_toko }}</p>
                </div>
                <a href="{{ route('mitra.produk.create') }}"
                   class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl shadow-sm shadow-emerald-600/20 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Tambah Produk
                </a>
            </div>

            {{-- Daftar produk --}}
            @if ($produks->isEmpty())
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-10 text-center">
                    <p class="text-sm text-slate-400">Belum ada produk. Klik <strong>Tambah Produk</strong> untuk mulai.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($produks as $produk)
                        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 flex items-center gap-4">
                            {{-- Foto --}}
                            <div class="w-16 h-16 rounded-xl overflow-hidden bg-slate-100 shrink-0">
                                @if ($produk->foto)
                                    <img src="{{ Storage::url($produk->foto) }}" alt="{{ $produk->nama }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center">
                                        <svg class="w-6 h-6 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
                                    </div>
                                @endif
                            </div>

                            {{-- Info --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-navy-800 truncate">{{ $produk->nama }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Rp {{ number_format($produk->harga, 0, ',', '.') }}
                                    &nbsp;·&nbsp; Stok: {{ $produk->stok }}
                                    @if ($produk->kategori)
                                        &nbsp;·&nbsp; {{ $produk->kategori }}
                                    @endif
                                </p>
                                {{-- Status tersedia --}}
                                <div class="mt-1.5">
                                    @if ($produk->is_tersedia)
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>Tersedia
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span>Habis
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Aksi: Edit + Hapus --}}
                            <div class="shrink-0 flex items-center gap-2">
                                <a href="{{ route('mitra.produk.edit', $produk->id) }}"
                                   class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-navy-50 hover:bg-navy-100 text-navy-700 transition"
                                   title="Edit produk">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/></svg>
                                </a>

                                <form method="POST" action="{{ route('mitra.produk.destroy', $produk->id) }}"
                                      onsubmit="return confirm('Hapus produk \'{{ addslashes($produk->nama) }}\'? Tindakan ini tidak bisa dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 transition"
                                            title="Hapus produk">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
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
@endsection
