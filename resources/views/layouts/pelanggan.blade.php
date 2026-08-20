<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Zasha.online')</title>
<meta name="description" content="@yield('description', 'Dashboard pelanggan Zasha.online — kelola order, riwayat, dan notifikasi.')">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])

{{-- Pusher + Laravel Echo (CDN, no Vite). Echo init conditional di footer
     supaya kalau PUSHER_APP_KEY belum ada (env=local) tidak crash. --}}
@if (config('broadcasting.connections.pusher.key'))
  <script src="https://js.pusher.com/8.0/pusher.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
@endif

@stack('head')
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col">

{{-- NAVBAR pelanggan logged-in (top-nav, no bottom-nav) --}}
<x-nav.pelanggan />

{{-- MAIN CONTENT --}}
<main class="flex-1">
  @yield('content')
</main>

{{-- FOOTER variant=pelanggan --}}
<x-footer />

{{-- Global toast + confirm-modal --}}
<x-toast />
<x-confirm-modal />

{{-- Auto-fire toast dari session flash --}}
@if (session('success'))
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.success(@json(session('success'))));
    </script>
  @endpush
@endif
@if (session('error'))
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.error(@json(session('error'))));
    </script>
  @endpush
@endif
@if ($errors->any())
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.error(
        @json($errors->first()),
        { title: 'Validasi gagal' }
      ));
    </script>
  @endpush
@endif

{{-- Echo init + helper subscribe untuk nav.
     - Subscribe ke private channel pelanggan.{id}.notifications
     - Naikkan x-data.notifCount di nav saat event NotifikasiBaru masuk
     - Toast preview kalau body tersedia
     Kalau Pusher creds belum ada, fungsi no-op (nav tetap render badge dari
     server-side $navPendingRatings). --}}
<script>
(function () {
  @auth('pelanggan')
    const PELANGGAN_ID = {{ (int) auth('pelanggan')->id() }};
  @else
    const PELANGGAN_ID = null;
  @endauth

  @if (config('broadcasting.connections.pusher.key'))
    // CATATAN: echo.iife.js auto-assign Echo class ke window.Echo saat
    // bundle execute. Init instance overwrite class via flag __echoInited
    // (idempotent kalau script dipanggil 2x mis. dari layout berbeda).
    if (!window.__echoInited) {
      try {
        window.Pusher = Pusher;
        window.Echo = new Echo({
          broadcaster: 'pusher',
          key: @json(config('broadcasting.connections.pusher.key')),
          cluster: @json(config('broadcasting.connections.pusher.options.cluster')),
          forceTLS: true,
          authEndpoint: '/broadcasting/auth',
          auth: {
            headers: {
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
          }
        });
        window.__echoInited = true;
      } catch (e) {
        console.warn('Echo init failed:', e);
      }
    }
  @endif

  window.zashaSubscribeNotif = function (alpineData) {
    // Cek __echoInited bukan window.Echo karena class auto-assign global.
    if (!window.__echoInited || !PELANGGAN_ID) return;
    window.Echo.private('pelanggan.' + PELANGGAN_ID + '.notifications')
      .listen('.NotifikasiBaru', function (e) {
        alpineData.notifCount = (alpineData.notifCount || 0) + 1;
        if (window.toast && e?.title) {
          window.toast.info(e.body || e.title, { title: e.title });
        }
      });
  };
})();
</script>

@stack('scripts')
</body>
</html>
