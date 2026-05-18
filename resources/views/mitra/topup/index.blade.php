@extends('layouts.mitra')

@section('title', 'Topup Saldo â€” Mitra Zasha.online')

@section('content')

{{-- Container width: standardized to /akun (max-w-2xl mx-auto px-4 sm:px-6, pt-24 pb-12). --}}
<section class="min-h-screen pt-24 pb-12 bg-gradient-to-br from-slate-50 to-emerald-50/30">
  <div class="max-w-2xl mx-auto px-4 sm:px-6">

    <nav class="flex items-center gap-2 text-sm text-slate-500 mb-4">
      <a href="{{ route('mitra.dashboard') }}" class="hover:text-navy-700 transition">Dashboard</a>
      <span>/</span>
      <span class="text-navy-700 font-semibold">Topup Saldo</span>
    </nav>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4 mb-6 flex-wrap">
      <div>
        <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Mitra Zasha</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-800">Topup Saldo Komisi</h1>
        <p class="text-sm text-slate-600 mt-1">
          Saldo sekarang:
          <strong class="text-emerald-700">Rp {{ number_format((float) ($zasha->balanceFloat ?? 0), 0, ',', '.') }}</strong>
        </p>
      </div>
      <a href="{{ route('mitra.topup.create') }}"
         class="inline-flex items-center gap-2 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white font-semibold px-5 py-2.5 rounded-full hover:from-emerald-700 hover:to-emerald-800 transition shadow-lg shadow-emerald-600/30 text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
        Topup Baru
      </a>
    </div>

    {{-- FAKE mode warning --}}
    @if ($isFake)
      <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-4 rounded-r-lg mb-6 text-sm">
        <p class="font-bold mb-1">âš ï¸ Mode Development (Tokopay belum dikonfigurasi)</p>
        <p class="text-xs leading-relaxed">
          Saat ini topup pakai <strong>FAKE driver</strong> â€” tidak ada QRIS real, tidak ada pembayaran real.
          Halaman waiting akan punya tombol "Simulasi Bayar" untuk testing flow.
          Atur <code class="bg-amber-100 px-1 rounded">TOKOPAY_MERCHANT_ID</code> & <code class="bg-amber-100 px-1 rounded">TOKOPAY_SECRET</code> di .env untuk aktifkan mode REAL.
        </p>
      </div>
    @endif

    {{-- Flash --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-6 text-sm flex items-start gap-3">
        <span class="text-lg">âœ“</span>
        <div>{{ session('success') }}</div>
      </div>
    @endif

    {{-- List --}}
    @if ($topups->isEmpty())
      <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-10 text-center">
        <div class="w-20 h-20 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
          <svg class="w-10 h-10 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <h2 class="text-lg font-bold text-navy-800 mb-2">Belum pernah topup</h2>
        <p class="text-sm text-slate-600 mb-5 max-w-md mx-auto">
          Topup pertama kamu butuh nominal minimal Rp 10.000. Bayar via QRIS instan.
        </p>
        <a href="{{ route('mitra.topup.create') }}"
           class="inline-flex items-center gap-2 bg-emerald-600 text-white font-semibold px-6 py-3 rounded-full hover:bg-emerald-700 transition shadow-md">
          Topup Pertama
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
      </div>
    @else
      <div class="space-y-3">
        @foreach ($topups as $t)
          @php
            $cfg = [
              'pending' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-800', 'border' => 'border-amber-200', 'label' => 'â³ Menunggu', 'pulse' => true],
              'paid'    => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-800', 'border' => 'border-emerald-200', 'label' => 'âœ“ Berhasil', 'pulse' => false],
              'failed'  => ['bg' => 'bg-red-50', 'text' => 'text-red-800', 'border' => 'border-red-200', 'label' => 'âœ— Gagal', 'pulse' => false],
              'expired' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'label' => 'âŒ› Kadaluarsa', 'pulse' => false],
            ][$t->status] ?? ['bg' => 'bg-slate-50', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'label' => $t->status, 'pulse' => false];
          @endphp

          <a href="{{ route('mitra.topup.show', ['id' => $t->id]) }}"
             class="block bg-white rounded-2xl shadow-sm border border-slate-100 hover:border-emerald-200 hover:shadow-md transition p-5">
            <div class="flex items-start justify-between gap-3 mb-2 flex-wrap">
              <div>
                <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">{{ strtoupper($t->provider) }}</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format((float) $t->amount, 0, ',', '.') }}</p>
              </div>
              <span class="inline-flex items-center gap-1.5 {{ $cfg['bg'] }} {{ $cfg['text'] }} px-2.5 py-1 rounded-full text-xs font-semibold border {{ $cfg['border'] }}">
                @if ($cfg['pulse'])
                  <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                @endif
                {{ $cfg['label'] }}
              </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
              <div>
                <p class="text-slate-500">Reference</p>
                <p class="font-mono text-navy-800 truncate">{{ \Illuminate\Support\Str::limit($t->reference_id, 12) }}</p>
              </div>
              <div>
                <p class="text-slate-500">Dibuat</p>
                <p class="font-semibold text-navy-800">{{ $t->created_at->diffForHumans() }}</p>
              </div>
              <div>
                <p class="text-slate-500">@if ($t->isPaid()) Dibayar @elseif ($t->isPending()) Expired In @else Failed @endif</p>
                <p class="font-semibold text-navy-800">
                  @if ($t->isPaid() && $t->paid_at)
                    {{ $t->paid_at->diffForHumans() }}
                  @elseif ($t->isPending() && $t->expired_at)
                    {{ $t->expired_at->diffForHumans() }}
                  @elseif ($t->failed_at)
                    {{ $t->failed_at->diffForHumans() }}
                  @else
                    â€”
                  @endif
                </p>
              </div>
            </div>
          </a>
        @endforeach
      </div>

      @if ($topups->hasPages())
        <div class="mt-6">{{ $topups->links() }}</div>
      @endif
    @endif
  </div>
</section>

@endsection
