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
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { theme: { extend: {
    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
    colors: {
      navy: { 50:'#f0f3fa', 100:'#dde4f3', 200:'#b8c5e3', 300:'#92a3d0', 400:'#5c70b3', 500:'#3a4f9d', 600:'#2a3d80', 700:'#1f2f65', 800:'#172548', 900:'#0f1a33' },
      gold: { 50:'#fdf9ed', 100:'#fbeec9', 200:'#f6dc8e', 300:'#f0c453', 400:'#dba835', 500:'#c9a227', 600:'#a8841f', 700:'#85661c', 800:'#5f4914', 900:'#3e2f0d' },
    },
  }}};
</script>
<style>
  body { font-family: 'Plus Jakarta Sans', sans-serif; -webkit-font-smoothing: antialiased; }
  .gradient-text { background: linear-gradient(135deg, #1f2f65 0%, #047857 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
  /* Blob = blur decoration di hero/CTA section. Tanpa rule ini, <div class="blob"> render sebagai persegi solid (tidak ada border-radius/blur/opacity). */
  .blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.35; z-index: 0; }
  .card-hover { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
  .card-hover:hover { transform: translateY(-4px); box-shadow: 0 12px 24px -8px rgba(4, 120, 87, 0.15); }
  /* .legal = wrapper untuk konten markdown halaman TOS/Privacy/FAQ/Tentang/
     Kontak mitra (dirender dari tabel legal_pages). Mirror layouts.public. */
  .legal h1 { color:#0f1a33; font-size:1.875rem; font-weight:800; margin-bottom:1rem; }
  .legal h2 { color:#172548; font-size:1.5rem; font-weight:800; margin-top:2rem; margin-bottom:1rem; }
  .legal h3 { color:#1f2f65; font-size:1.125rem; font-weight:700; margin-top:1.5rem; margin-bottom:0.5rem; }
  .legal p { color:#334155; line-height:1.75; margin-bottom:1rem; }
  .legal ul { margin-bottom:1rem; padding-left:1.5rem; list-style:disc; }
  .legal li { color:#334155; line-height:1.75; margin-bottom:0.5rem; }
  .legal strong { color:#172548; }
  .legal em { color:#64748b; }
  .legal a { color:#1f2f65; text-decoration:underline; }
  .legal a:hover { color:#047857; }
  .legal hr { border:none; border-top:1px solid #e2e8f0; margin:2rem 0; }
  .legal table { width:100%; border-collapse:collapse; margin-bottom:1.5rem; font-size:0.875rem; }
  .legal th, .legal td { border:1px solid #e2e8f0; padding:0.6rem 0.9rem; text-align:left; }
  .legal th { background:#f0f3fa; color:#172548; font-weight:700; }
  details[open] summary svg { transform: rotate(180deg); }
  details summary { list-style: none; cursor: pointer; }
  details summary::-webkit-details-marker { display: none; }
  [x-cloak] { display: none !important; }
</style>
{{-- Alpine.js untuk interaktivitas ringan --}}
<script defer src="https://unpkg.com/alpinejs@3.13.3/dist/cdn.min.js"></script>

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
