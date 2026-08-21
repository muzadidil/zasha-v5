@extends($layout ?? 'layouts.mitra')

@section('title', 'Merek — Zasha')
@section('page-title', 'Merek')
@section('page-subtitle', 'Daftar merek yang tersedia')

@section('content')
<section class="min-h-screen pb-12">
    <div class="{{ $layout === 'layouts.seller' ? '' : 'max-w-4xl mx-auto' }} px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-accent-700 transition">Beranda</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Merek</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-accent-700 mb-1">{{ $toko->nama_toko }}</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Merek</h1>
        </div>

        {{-- Usul merek baru --}}
        <div class="mb-8">
            @include('mitra.produk._usul-merek-widget', ['usulMerekUrl' => route($prefix.'.produk.master.usul-merek')])
        </div>

        {{-- Riwayat usulan saya --}}
        <div class="mb-8">
            <h2 class="text-sm font-bold text-navy-800 mb-3">Riwayat Usulan Saya</h2>

            @if ($riwayat->isEmpty())
                <div class="bg-white rounded-xl ring-1 ring-slate-200 p-6 text-center text-sm text-slate-500">
                    Kamu belum pernah usul Merek.
                </div>
            @else
                <div class="space-y-2">
                    @foreach ($riwayat as $r)
                        <div class="bg-white rounded-xl ring-1 ring-slate-200 p-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-navy-800 truncate">{{ $r->nama }}</p>
                                <p class="text-xs text-slate-400 mt-0.5">Diusulkan {{ $r->created_at->diffForHumans() }}</p>
                                @if ($r->status === 'rejected' && $r->rejected_reason)
                                    <p class="text-xs text-red-600 mt-2 bg-red-50 rounded-lg p-2">Alasan ditolak: {{ $r->rejected_reason }}</p>
                                @endif
                            </div>
                            <span @class([
                                'shrink-0 text-xs font-semibold px-2.5 py-1 rounded-full',
                                'bg-accent-50 text-accent-700' => $r->status === 'approved',
                                'bg-amber-50 text-amber-700'     => $r->status === 'pending',
                                'bg-red-50 text-red-700'         => $r->status === 'rejected',
                            ])>
                                {{ ucfirst($r->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Katalog --}}
        <div>
            <h2 class="text-sm font-bold text-navy-800 mb-3">Katalog Merek</h2>

            <form method="GET" class="mb-4">
                <div class="relative">
                    <x-zicon name="magnifying-glass" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"/>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama merek..."
                           class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                </div>
            </form>

            @if ($katalog->isEmpty())
                <div class="bg-white rounded-xl ring-1 ring-slate-200 p-8 text-center">
                    <p class="text-sm text-slate-500">
                        @if ($q !== '')
                            Tidak ada merek yang cocok dengan "{{ $q }}".
                        @else
                            Belum ada merek yang disetujui. Jadi yang pertama usul!
                        @endif
                    </p>
                </div>
            @else
                <div class="grid sm:grid-cols-3 gap-3">
                    @foreach ($katalog as $m)
                        <div class="bg-white rounded-xl ring-1 ring-slate-200 p-4 flex items-center gap-3">
                            @if ($m->logo_url)
                                <img src="{{ $m->logo_url }}" class="w-10 h-10 rounded-lg object-cover bg-slate-100 shrink-0">
                            @else
                                <div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center shrink-0">
                                    <x-zicon name="tag" class="w-4 h-4 text-accent-600"/>
                                </div>
                            @endif
                            <p class="text-sm font-semibold text-navy-800 truncate">{{ $m->nama }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
