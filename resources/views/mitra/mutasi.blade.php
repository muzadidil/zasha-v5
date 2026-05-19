@extends('layouts.mitra')

@section('title', 'Mutasi Saldo — Zasha Mitra')
@section('description', 'Histori transaksi saldo komisi mitra.')

@section('content')

@php
    use App\Http\Controllers\Mitra\MutasiController;
    use Bavix\Wallet\Models\Transaction;
@endphp

<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">

    {{-- Header --}}
    <div class="mb-6">
      <h1 class="text-2xl font-extrabold text-navy-800">Mutasi Saldo</h1>
      <p class="text-sm text-slate-600 mt-0.5">Histori topup, komisi order, dan transaksi saldo lainnya.</p>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 gap-3 mb-5">
      <div class="bg-white rounded-2xl border border-emerald-200 p-4">
        <p class="text-xs text-emerald-700 font-semibold uppercase tracking-wide">Total Masuk</p>
        <p class="text-lg sm:text-xl font-extrabold text-emerald-700 mt-1">+ Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
      </div>
      <div class="bg-white rounded-2xl border border-red-200 p-4">
        <p class="text-xs text-red-700 font-semibold uppercase tracking-wide">Total Keluar</p>
        <p class="text-lg sm:text-xl font-extrabold text-red-700 mt-1">- Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
      </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('mitra.mutasi') }}"
          class="bg-white rounded-2xl border border-slate-100 p-4 mb-4 grid sm:grid-cols-2 md:grid-cols-5 gap-3">
      <div class="md:col-span-2">
        <label class="block text-xs font-semibold text-slate-600 mb-1">Cari keterangan</label>
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Misal: topup, komisi…"
               class="w-full px-3 py-2 text-sm border border-slate-200 rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Dari tanggal</label>
        <input type="date" name="from" value="{{ request('from') }}"
               class="w-full px-3 py-2 text-sm border border-slate-200 rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai tanggal</label>
        <input type="date" name="to" value="{{ request('to') }}"
               class="w-full px-3 py-2 text-sm border border-slate-200 rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
      </div>
      <div class="flex items-end gap-2">
        <button type="submit"
                class="flex-1 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold py-2 px-3 rounded-xl text-sm transition">
          Cari
        </button>
        @if (request()->hasAny(['search', 'from', 'to']))
          <a href="{{ route('mitra.mutasi') }}"
             class="px-3 py-2 text-sm font-semibold text-slate-600 hover:text-navy-700 transition"
             title="Reset filter">✕</a>
        @endif
      </div>
    </form>

    {{-- Per-page + Export --}}
    <div class="flex items-center justify-between mb-3 gap-3 flex-wrap">
      <form method="GET" action="{{ route('mitra.mutasi') }}" class="flex items-center gap-2">
        @foreach (['search', 'from', 'to'] as $key)
          @if (request()->filled($key))
            <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
          @endif
        @endforeach
        <label class="text-xs text-slate-600">Tampilkan</label>
        <select name="per_page" onchange="this.form.submit()"
                class="px-2 py-1 text-xs border border-slate-200 rounded-lg bg-white">
          @foreach ([20, 40, 100] as $opt)
            <option value="{{ $opt }}" @selected($perPage === $opt)>{{ $opt }} baris</option>
          @endforeach
        </select>
      </form>

      <a href="{{ route('mitra.mutasi.export', request()->only('search', 'from', 'to')) }}"
         class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2 px-4 rounded-xl transition shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Export CSV
      </a>
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-2xl border border-slate-100 overflow-hidden shadow-sm">
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
            <tr>
              <th class="px-4 py-3 text-left font-semibold">Tanggal</th>
              <th class="px-4 py-3 text-left font-semibold">Keterangan</th>
              <th class="px-4 py-3 text-center font-semibold">D/K</th>
              <th class="px-4 py-3 text-right font-semibold">Total</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($mutasis as $m)
              <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">
                <td class="px-4 py-3 whitespace-nowrap text-slate-700">
                  {{ $m->created_at->translatedFormat('d M Y') }}<br>
                  <span class="text-xs text-slate-400">{{ $m->created_at->format('H:i') }}</span>
                </td>
                <td class="px-4 py-3 text-slate-700">
                  {{ MutasiController::deriveKeterangan($m) }}
                </td>
                <td class="px-4 py-3 text-center">
                  @if ($m->type === Transaction::TYPE_DEPOSIT)
                    <span class="inline-block px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-md text-xs font-bold">D</span>
                  @else
                    <span class="inline-block px-2 py-0.5 bg-red-100 text-red-700 rounded-md text-xs font-bold">K</span>
                  @endif
                </td>
                <td class="px-4 py-3 text-right font-bold whitespace-nowrap
                           {{ $m->type === Transaction::TYPE_DEPOSIT ? 'text-emerald-700' : 'text-red-700' }}">
                  {{ $m->type === Transaction::TYPE_DEPOSIT ? '+' : '−' }} Rp {{ number_format(abs((float) $m->amountFloat), 0, ',', '.') }}
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="px-4 py-16 text-center text-slate-400">
                  <div class="text-3xl mb-2">📒</div>
                  <p class="text-sm">
                    @if (request()->hasAny(['search', 'from', 'to']))
                      Tidak ada mutasi sesuai filter.
                    @else
                      Belum ada mutasi saldo.
                    @endif
                  </p>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    {{-- Pagination --}}
    @if ($mutasis->hasPages())
      <div class="mt-4">
        {{ $mutasis->links() }}
      </div>
    @endif

    <div class="mt-6 text-center">
      <a href="{{ route('mitra.dashboard') }}" class="text-sm text-slate-500 hover:text-emerald-700 transition inline-flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Dashboard
      </a>
    </div>

  </div>
</section>

@endsection
