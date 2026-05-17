@extends('layouts.public')

{{--
| Layout pelanggan — extend layouts.public lalu inject bottom-navigation.
| Section konten utama tetap pakai @section('content') seperti layout induk,
| navbar atas dan footer juga di-share. Bottom-nav muncul di mobile saja
| (hidden di breakpoint >= sm).
|
| Anak view tinggal extend layout ini dan isi @section('content').
--}}

@section('content')
  {{-- Konten utama (anak view bisa override section 'pelanggan-content') --}}
  <div class="pb-24 sm:pb-12">
    @yield('pelanggan-content')
  </div>

  {{-- Bottom nav (mobile only) --}}
  <nav class="sm:hidden fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-slate-100 shadow-[0_-4px_20px_-4px_rgba(0,0,0,0.08)]">
    <div class="grid grid-cols-4 max-w-md mx-auto">
      @php
        $routes = [
          'dashboard'   => ['label' => 'Home',       'icon' => '🏠'],
          'order.saya'  => ['label' => 'Riwayat',    'icon' => '📋'],
          'notifikasi'  => ['label' => 'Notifikasi', 'icon' => '🔔'],
          'akun'        => ['label' => 'Akun',       'icon' => '👤'],
        ];
        $pelangganUser = auth('pelanggan')->user();
        $pendingRatings = $navPendingRatings ?? 0;
      @endphp
      @foreach ($routes as $name => $cfg)
        @php
          $active = request()->routeIs($name) || ($name === 'order.saya' && request()->routeIs('order.saya'));
          $isNotifikasi = $name === 'notifikasi';
        @endphp
        <a href="{{ route($name) }}"
           class="flex flex-col items-center justify-center py-2.5 transition relative
                  {{ $active ? 'text-navy-700' : 'text-slate-500 hover:text-navy-600' }}">
          <span class="text-xl mb-0.5 relative">
            {{ $cfg['icon'] }}
            @if ($isNotifikasi && $pendingRatings > 0)
              <span class="absolute -top-1 -right-2 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white animate-pulse"></span>
            @endif
          </span>
          <span class="text-[10px] font-semibold uppercase tracking-wide {{ $active ? 'text-navy-700' : '' }}">{{ $cfg['label'] }}</span>
          @if ($active)
            <span class="absolute top-0 left-1/2 -translate-x-1/2 w-8 h-0.5 bg-navy-700 rounded-b-full"></span>
          @endif
        </a>
      @endforeach
    </div>
  </nav>
@endsection
