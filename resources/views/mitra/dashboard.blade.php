@extends('layouts.mitra')

@section('title', 'Dashboard Mitra — Zasha.online')
@section('description', 'Dashboard mitra Zasha — board order, saldo komisi, rating.')

@section('content')

{{-- Filament-style page shell: gray-50 bg, max width, breadcrumb-less header bar. --}}
<section class="min-h-screen pb-12">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    {{-- Flash messages --}}
    @if (session('success'))
      <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl mb-6 text-sm flex items-start gap-3">
        <x-zicon name="check-circle" class="w-5 h-5 flex-shrink-0 mt-0.5"/>
        <div>{{ session('success') }}</div>
      </div>
    @endif

    {{-- Page header --}}
    <div class="flex items-start justify-between gap-4 flex-wrap mb-6">
      <div>
        <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-1">Dashboard Mitra</p>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Halo, {{ $zasha->nama }} 👋</h1>
        <div class="mt-2">
          @if ($zasha->isPending())
            <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 px-2.5 py-1 rounded-lg text-xs font-semibold border border-amber-200">
              <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
              Menunggu verifikasi admin
            </span>
          @elseif ($zasha->isActive())
            <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 px-2.5 py-1 rounded-lg text-xs font-semibold border border-emerald-200">
              <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
              Aktif · Kelola produk &amp; saldo di sini. Order lewat aplikasi.
            </span>
          @endif
        </div>
      </div>
    </div>


    {{-- Pending state: belum diverifikasi admin --}}
    @if ($zasha->isPending())
      <div class="bg-white border border-amber-200 rounded-xl p-6 sm:p-10 text-center mb-6 shadow-sm">
        <div class="w-16 h-16 bg-amber-50 rounded-xl flex items-center justify-center mx-auto mb-5">
          <x-zicon name="clock" class="w-8 h-8 text-amber-600"/>
        </div>
        <h2 class="text-lg sm:text-xl font-bold text-slate-900 mb-2">Dokumen Sedang Direview Admin</h2>
        <p class="text-sm text-slate-600 mb-5 max-w-md mx-auto leading-relaxed">
          Pendaftaran kamu sudah kami terima. Admin Zasha akan verifikasi KTP & selfie kamu
          <strong>maksimal 1x24 jam</strong>. Notifikasi akan dikirim via WhatsApp saat verifikasi selesai.
        </p>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 max-w-md mx-auto text-left space-y-3 mb-5">
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-slate-800">Data dasar tersimpan</p>
              <p class="text-xs text-slate-500">Nama, HP, NIK</p>
            </div>
          </div>
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-slate-800">Nomor WhatsApp terverifikasi</p>
              <p class="text-xs text-slate-500">{{ $zasha->hp_verified_at?->translatedFormat('d M Y, H:i') }}</p>
            </div>
          </div>
          <div class="flex items-start gap-3">
            <x-zicon name="check" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" stroke="2"/>
            <div>
              <p class="text-sm font-semibold text-slate-800">Dokumen KTP + Selfie tersimpan</p>
              <p class="text-xs text-slate-500">Menunggu review admin</p>
            </div>
          </div>
          <div class="flex items-start gap-3 opacity-50">
            <x-zicon name="clock" class="w-5 h-5 text-slate-400 flex-shrink-0 mt-0.5"/>
            <div>
              <p class="text-sm font-semibold text-slate-600">Welcome bonus Rp 25.000</p>
              <p class="text-xs text-slate-500">Aktif setelah disetujui admin</p>
            </div>
          </div>
        </div>
        <a href="https://wa.me/6282232458226?text=Halo%20admin%2C%20saya%20mau%20tanya%20status%20verifikasi%20mitra%20saya" target="_blank"
           class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition">
          <x-zicon name="chat-bubble" class="w-5 h-5"/>
          Tanya status ke admin
        </a>
      </div>
    @endif

    {{-- Active state: stat widgets ala Filament (ring tipis, flat shadow, icon badge) --}}
    @if ($zasha->isActive())

      {{-- Banner: rating menggantung (order selesai belum di-rating oleh mitra) --}}
      @if ($pendingRatings->isNotEmpty())
        <div class="bg-white border border-rose-200 rounded-xl p-4 mb-6 shadow-sm flex items-start gap-3">
          <div class="w-9 h-9 rounded-lg bg-rose-50 flex items-center justify-center shrink-0">
            <span class="relative flex h-2.5 w-2.5">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500"></span>
            </span>
          </div>
          <div class="flex-1">
            <p class="text-sm font-semibold text-slate-900">
              {{ $pendingRatings->count() }} order selesai menunggu rating dari kamu
            </p>
            <p class="text-xs text-slate-500 mt-0.5">
              Beri rating ke pelanggan sebelum bisa ambil order baru.
            </p>
          </div>
        </div>
      @endif

      {{-- Stat widgets --}}
      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Saldo Komisi</p>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center">
              <x-zicon name="wallet" class="w-4 h-4 text-emerald-700"/>
            </div>
          </div>
          <p class="text-2xl font-bold text-emerald-700">Rp {{ number_format($zasha->saldoTotal(), 0, ',', '.') }}</p>
          <p class="text-xs text-slate-500 mt-1">Untuk bayar komisi 5%</p>
        </div>
        <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Total Order</p>
            <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center">
              <x-zicon name="clipboard-check" class="w-4 h-4 text-slate-700"/>
            </div>
          </div>
          <p class="text-2xl font-bold text-slate-900">{{ $zasha->total_order }}</p>
          <p class="text-xs text-slate-500 mt-1">Order selesai</p>
        </div>
        <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Rating</p>
            <div class="w-8 h-8 rounded-lg bg-amber-50 flex items-center justify-center">
              <x-zicon name="star" class="w-4 h-4 text-amber-500"/>
            </div>
          </div>
          @php $ratingColor = ['success' => 'text-emerald-700', 'info' => 'text-sky-700', 'warning' => 'text-amber-600', 'danger' => 'text-red-600'][$zasha->getRatingBadgeColor()]; @endphp
          <p class="text-2xl font-bold {{ $ratingColor }}">{{ number_format((float) $zasha->rating_avg, 1) }}</p>
          <p class="text-xs text-slate-500 mt-1">Dari pelanggan</p>
        </div>
        <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <p class="text-xs text-slate-500 font-semibold uppercase tracking-wide">Komisi Dibayar</p>
            <div class="w-8 h-8 rounded-lg bg-navy-50 flex items-center justify-center">
              <x-zicon name="banknotes" class="w-4 h-4 text-navy-700"/>
            </div>
          </div>
          <p class="text-2xl font-bold text-slate-900">Rp {{ number_format((float) $zasha->total_komisi_dibayar, 0, ',', '.') }}</p>
          <p class="text-xs text-slate-500 mt-1">Total sepanjang waktu</p>
        </div>
      </div>

      <div class="grid lg:grid-cols-3 gap-4 mb-6">

        {{-- Kolom kiri (2/3): kategori jasa + info toko + referral --}}
        <div class="lg:col-span-2 space-y-4">

          {{-- Kategori jasa yang dilayani --}}
          <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Kategori Jasa Saya</h3>
            @if ($zasha->kategoris->isNotEmpty())
              <div class="flex flex-wrap gap-2">
                @foreach ($zasha->kategoris as $kategori)
                  <span class="inline-flex items-center gap-1.5 bg-slate-50 text-slate-700 text-xs font-semibold px-3 py-1.5 rounded-lg ring-1 ring-slate-200">
                    {{ $kategori->nama }}
                  </span>
                @endforeach
              </div>
            @else
              <p class="text-sm text-slate-400">Belum ada kategori jasa yang terdaftar. Hubungi admin.</p>
            @endif
          </div>

          {{-- Info toko jastip (kalau punya) --}}
          @if ($zasha->jastipToko)
            <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
              <div class="flex items-center justify-between gap-4 flex-wrap">
                <div class="flex items-center gap-3">
                  <div class="w-11 h-11 rounded-lg bg-emerald-50 flex items-center justify-center shrink-0">
                    <x-zicon name="shopping-bag" class="w-5 h-5 text-emerald-700"/>
                  </div>
                  <div>
                    <p class="text-sm font-bold text-slate-900">{{ $zasha->jastipToko->nama_toko }}</p>
                    <p class="text-xs text-slate-500">
                      {{ $zasha->jastipToko->produks()->count() }} produk
                      @if ($zasha->jastipToko->is_aktif)
                        &nbsp;·&nbsp; <span class="text-emerald-600 font-semibold">Toko aktif</span>
                      @else
                        &nbsp;·&nbsp; <span class="text-slate-400 font-semibold">Toko nonaktif</span>
                      @endif
                    </p>
                  </div>
                </div>
                @if ($zasha->jastipToko->boleh_kelola_produk)
                  <a href="{{ route('mitra.produk.index') }}"
                     class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition shrink-0">
                    Kelola Produk
                    <x-zicon name="arrow-right" class="w-4 h-4" stroke="2"/>
                  </a>
                @endif
              </div>
            </div>
          @endif

          {{-- Rating terbaru dari pelanggan --}}
          <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Rating Terbaru</h3>
            @if ($ratingsTerbaru->isNotEmpty())
              <div class="space-y-3">
                @foreach ($ratingsTerbaru as $rating)
                  <div class="flex items-start gap-3 pb-3 {{ ! $loop->last ? 'border-b border-slate-100' : '' }}">
                    <div class="flex items-center gap-0.5 shrink-0 mt-0.5">
                      @for ($i = 1; $i <= 5; $i++)
                        <x-zicon name="star" class="w-3.5 h-3.5 {{ $i <= $rating->bintang ? 'text-amber-400' : 'text-slate-200' }}"/>
                      @endfor
                    </div>
                    <div class="flex-1 min-w-0">
                      <p class="text-sm text-slate-700 {{ ! $rating->komentar ? 'italic text-slate-400' : '' }}">
                        {{ $rating->komentar ?: 'Tidak ada komentar' }}
                      </p>
                      <p class="text-xs text-slate-400 mt-0.5">{{ $rating->created_at->translatedFormat('d M Y') }}</p>
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              <p class="text-sm text-slate-400">Belum ada rating masuk dari pelanggan.</p>
            @endif
          </div>
        </div>

        {{-- Kolom kanan (1/3): welcome bonus + referral --}}
        <div class="space-y-4">

          @if ($zasha->bonus_aktif)
            <div class="bg-white rounded-xl p-5 ring-1 ring-emerald-200 shadow-sm">
              <div class="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center mb-3">
                <x-zicon name="gift" class="w-5 h-5 text-emerald-700"/>
              </div>
              <p class="text-sm font-bold text-slate-900">Welcome Bonus Aktif</p>
              <p class="text-xs text-slate-500 mt-1">Rp 25.000 untuk bayar komisi, tidak ada masa berlaku.</p>
            </div>
          @endif

          <div class="bg-white rounded-xl p-5 ring-1 ring-slate-200 shadow-sm">
            <div class="flex items-center gap-2 mb-3">
              <div class="w-10 h-10 rounded-lg bg-navy-50 flex items-center justify-center shrink-0">
                <x-zicon name="user-plus" class="w-5 h-5 text-navy-700"/>
              </div>
              <div>
                <p class="text-sm font-bold text-slate-900">Kode Referral</p>
                <p class="text-xs text-slate-500">{{ $jumlahDownline }} mitra bergabung lewat kode kamu</p>
              </div>
            </div>
            <div class="bg-slate-50 rounded-lg px-3 py-2.5 flex items-center justify-between gap-2">
              <span class="font-mono text-sm font-bold text-slate-800 tracking-wider">{{ $zasha->referral_code }}</span>
            </div>
          </div>
        </div>
      </div>

    @endif

  </div>
</section>

@endsection
