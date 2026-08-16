@extends($layout ?? 'layouts.mitra')

@section('title', 'Produk Master — Zasha')

@section('content')
<section class="min-h-screen pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-emerald-700 transition">Beranda</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Produk Master</span>
        </nav>

        {{-- Header --}}
        <div class="flex items-center justify-between mb-6 gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700 mb-1">{{ $toko->nama_toko }}</p>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Produk Master</h1>
            </div>
            <a href="{{ route($prefix.'.produk.master.usul.form') }}"
               class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition shrink-0">
                <x-zicon name="plus" class="w-4 h-4"/>
                Usul Produk Master
            </a>
        </div>

        @if (session('success'))
            <div class="flex items-start gap-3 bg-emerald-50 border-l-4 border-emerald-500 rounded-xl p-4 mb-5 text-emerald-800 text-sm">
                <x-zicon name="check-circle" class="w-5 h-5 mt-0.5 shrink-0"/>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Riwayat usulan saya --}}
        <div class="mb-8">
            <h2 class="text-sm font-bold text-navy-800 mb-3">Riwayat Usulan Saya</h2>

            @if ($riwayat->isEmpty())
                <div class="bg-white rounded-xl ring-1 ring-slate-200 p-6 text-center text-sm text-slate-500">
                    Kamu belum pernah usul Produk Master.
                </div>
            @else
                <div class="space-y-2">
                    @foreach ($riwayat as $r)
                        <div class="bg-white rounded-xl ring-1 ring-slate-200 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-navy-800 truncate">{{ $r->nama }}</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Diusulkan {{ $r->created_at->diffForHumans() }}</p>
                                </div>
                                <span @class([
                                    'shrink-0 text-xs font-semibold px-2.5 py-1 rounded-full',
                                    'bg-emerald-50 text-emerald-700' => $r->status === 'approved',
                                    'bg-amber-50 text-amber-700'     => $r->status === 'pending',
                                    'bg-red-50 text-red-700'         => $r->status === 'rejected',
                                ])>
                                    {{ ucfirst($r->status) }}
                                </span>
                            </div>
                            @if ($r->status === 'rejected' && $r->rejected_reason)
                                <p class="text-xs text-red-600 mt-2 bg-red-50 rounded-lg p-2">Alasan ditolak: {{ $r->rejected_reason }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Katalog --}}
        <div>
            <h2 class="text-sm font-bold text-navy-800 mb-3">Katalog Produk Master</h2>

            <form method="GET" class="mb-4">
                <div class="relative">
                    <x-zicon name="magnifying-glass" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"/>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau merek..."
                           class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
                </div>
            </form>

            @if ($katalog->isEmpty())
                <div class="bg-white rounded-xl ring-1 ring-slate-200 p-8 text-center">
                    <p class="text-sm text-slate-500">
                        @if ($q !== '')
                            Tidak ada Produk Master yang cocok dengan "{{ $q }}".
                        @else
                            Belum ada Produk Master yang disetujui. Jadi yang pertama usul!
                        @endif
                    </p>
                </div>
            @else
                <div class="grid sm:grid-cols-2 gap-3">
                    @foreach ($katalog as $m)
                        <div class="bg-white rounded-xl ring-1 ring-slate-200 p-4 flex items-center gap-3">
                            @if ($m->foto_url)
                                <img src="{{ $m->foto_url }}" class="w-12 h-12 rounded-lg object-cover bg-slate-100 shrink-0">
                            @else
                                <div class="w-12 h-12 rounded-lg bg-slate-100 shrink-0"></div>
                            @endif
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-navy-800 truncate">{{ $m->nama }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ collect([$m->merek?->nama, $m->produkKategori?->nama])->filter()->implode(' · ') ?: '—' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
