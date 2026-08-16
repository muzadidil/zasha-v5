<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Zasha Seller — Dashboard')</title>
<meta name="description" content="@yield('description', 'Portal seller Zasha.online — kelola warung & produk Jastip.')">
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
  [x-cloak] { display: none !important; }
</style>
{{-- Sengaja TIDAK ada Pusher/Echo di sini — beda dari layouts.mitra.
     zasha_seller/mitra.zasha.online sisi mitra dengar notif order realtime,
     seller cuma kelola warung+produk, tidak ada event apa pun yang perlu
     didengar. Lihat catatan "seller TIDAK register FCM" di case-2. --}}
<script defer src="https://unpkg.com/alpinejs@3.13.3/dist/cdn.min.js"></script>
@stack('head')
</head>
<body class="bg-slate-50 text-slate-900">

@auth('zasha')
<div x-data="{ sidebarOpen: false }">
    <x-nav.seller-sidebar />

    <div class="lg:pl-64">
        <div class="pt-16 lg:pt-0">
            @yield('content')
        </div>
    </div>
</div>
@else
{{-- Guest: cukup halaman polos, tidak ada navbar kompleks seperti mitra
     (seller belum punya landing marketing sendiri — @yield('content')
     dari login.blade.php sudah mandiri, sama pola auth/mitra/login.blade.php). --}}
@yield('content')
@endauth

<x-toast />
<x-confirm-modal />

@if (session('success'))
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.success(@json(session('success'))));
    </script>
  @endpush
@endif
@if (session('warning'))
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.error(@json(session('warning'))));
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

@stack('scripts')
</body>
</html>
