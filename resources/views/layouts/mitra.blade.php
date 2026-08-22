<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Zasha Mitra — Dashboard')</title>
<meta name="description" content="@yield('description', 'Portal mitra Zasha.online — Board order, topup saldo, dan kelola profil mitra.')">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])

{{-- Pusher + Echo (CDN, no Vite). Conditional load supaya kalau
     PUSHER_APP_KEY kosong → no init, no crash. Mirror layouts.pelanggan. --}}
@if (config('broadcasting.connections.pusher.key'))
  <script src="https://js.pusher.com/8.0/pusher.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
@endif

@stack('head')
</head>
<body class="bg-slate-50 text-slate-900">

@auth('zasha')
{{-- Shell dashboard ala Filament: sidebar kiri (desktop) / drawer (mobile) --}}
<div x-data="{ sidebarOpen: false }">
    <x-nav.mitra-sidebar />

    <div class="lg:pl-72">
        <div class="pt-16 lg:pt-0">
            @yield('content')
        </div>
    </div>
</div>
@else
{{-- NAVBAR landing (guest, login/register) --}}
<x-nav.mitra />

{{-- MAIN CONTENT --}}
@yield('content')

{{-- FOOTER variant=mitra --}}
<x-footer variant="mitra" />
@endauth

{{-- Global toast + confirm-modal — sama dengan layouts.public --}}
<x-toast />
<x-confirm-modal />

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
{{-- `warning` sempat TERLEWAT di layout ini: beberapa controller (mis.
     ProdukController::importStore) sudah lama mengirim ->with('warning', ...)
     tapi tidak pernah tampil di layar sama sekali. window.toast.warning
     memang sudah tersedia (components/toast.blade.php), cuma belum pernah
     dipanggil dari sini. Ditambahkan 22 Agustus 2026. --}}
@if (session('warning'))
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.warning(@json(session('warning')), { duration: 9000 }));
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

{{-- Echo init + helper subscribe untuk nav mitra (mirror layouts.pelanggan).
     - Subscribe ke private channel zasha.{id}.notifications
     - Naikkan x-data.notifCount di nav saat event NotifikasiBaruZasha masuk
     - Toast preview kalau body tersedia
     Kalau Pusher creds belum ada, fungsi no-op (nav tetap render badge dari
     server-side $navUnreadNotifZasha). --}}
<script>
(function () {
  @auth('zasha')
    const ZASHA_ID = {{ (int) auth('zasha')->id() }};
  @else
    const ZASHA_ID = null;
  @endauth

  @if (config('broadcasting.connections.pusher.key'))
    // CATATAN: echo.iife.js auto-assign Echo class ke window.Echo saat
    // bundle execute (var Echo = (function(){...})()). Jangan pakai
    // `if (!window.Echo)` untuk guard — class-nya sudah ada, cek itu
    // selalu false dan instance never created → .private() error.
    // Pakai flag terpisah __echoInited supaya idempotent + eksplisit.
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

  window.zashaSubscribeMitraNotif = function (alpineData) {
    // Cek __echoInited bukan window.Echo karena class auto-assign global.
    if (!window.__echoInited || !ZASHA_ID) return;
    window.Echo.private('zasha.' + ZASHA_ID + '.notifications')
      .listen('.NotifikasiBaruZasha', function (e) {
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
