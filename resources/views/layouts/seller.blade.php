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
@vite(['resources/css/app.css', 'resources/js/app.js'])
{{-- Aksen navy/gold untuk SELURUH area seller, termasuk view yang dipakai
     bersama domain mitra (mitra/warung/*, mitra/produk/*). View itu pakai
     kelas *-accent-* yang membaca variabel di bawah — lihat blok penjelasan
     di resources/css/app.css. Mitra tidak meng-override apa pun, jadi tetap
     emerald seperti sebelumnya. --}}
<style>
  body {
    --accent-50:  #f0f3fa;
    --accent-100: #dde4f3;
    --accent-300: #92a3d0;
    --accent-400: #5c70b3;
    --accent-500: #3a4f9d;
    --accent-600: #2a3d80;
    --accent-700: #1f2f65;
    --accent-800: #172548;
    --accent-600-90: rgb(42 61 128 / 0.9);
    --accent-50-40:  rgb(240 243 250 / 0.4);
    --accent-600-20: rgb(42 61 128 / 0.2);
  }
</style>
{{-- Sengaja TIDAK ada Pusher/Echo di sini — beda dari layouts.mitra.
     zasha_seller/mitra.zasha.online sisi mitra dengar notif order realtime,
     seller cuma kelola warung+produk, tidak ada event apa pun yang perlu
     didengar. Lihat catatan "seller TIDAK register FCM" di case-2. --}}
@stack('head')
</head>
<body class="bg-slate-50 text-slate-900 antialiased">

@auth('zasha')
<div x-data="{ sidebarOpen: false }">
    <x-nav.seller-sidebar />

    <div class="lg:pl-64">
        {{-- Topbar desktop — sidebar sudah punya identitas brand, di sini
             cukup judul halaman + pintasan keluar portal. Sengaja TIDAK
             ada di mobile (topbar hamburger dari sidebar sudah mengisi
             slot yang sama, lihat seller-sidebar). --}}
        <header class="hidden lg:flex sticky top-0 z-20 h-16 items-center gap-4 border-b border-slate-200 bg-white/85 backdrop-blur px-8">
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-navy-900 truncate">@yield('page-title', 'Portal Seller')</h2>
                <p class="text-xs text-slate-500 truncate">@yield('page-subtitle', 'Kelola warung & produk jastip kamu')</p>
            </div>
            <a href="https://zasha.online" target="_blank" rel="noopener"
               class="ml-auto inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-navy-700 transition">
                zasha.online
                <x-zicon name="arrow-up-right" class="w-3.5 h-3.5"/>
            </a>
        </header>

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
{{-- Pakai toast.warning (bukan .error) — memang sudah tersedia di
     components/toast.blade.php, cuma belum dipakai di sini. Durasi
     diperpanjang: pesan warning di alur import produk cukup panjang
     (instruksi download ulang template), 5 detik default tidak cukup
     untuk dibaca. --}}
@if (session('warning'))
  @push('scripts')
    <script>
      window.addEventListener('load', () => window.toast?.warning(@json(session('warning')), { duration: 9000 }));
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
