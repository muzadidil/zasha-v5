<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Zasha.online — Butuh apa aja, Zasha aja')</title>
<meta name="description" content="@yield('description', 'Zasha.online adalah platform agregator jasa di Jember. Posting kebutuhanmu, atur sendiri harganya. Zasha lokal yang siap bantu.')">
<meta name="robots" content="index, follow">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
</head>
<body class="bg-white text-slate-900">

{{-- NAVBAR guest — marketing menu (Beranda/Blog/Tentang/FAQ/Kontak/Mitra)
     untuk landing, about, faq, contact, terms, privacy, auth pages.
     Halaman pelanggan login pakai layouts.pelanggan dengan <x-nav.pelanggan>. --}}
<x-nav.guest />

{{-- MAIN CONTENT --}}
@yield('content')

{{-- FOOTER variant=pelanggan (default) --}}
<x-footer />

{{-- Global toast + confirm-modal — dipakai semua page lewat
     window.toast.* dan window.confirmDialog() helper. --}}
<x-toast />
<x-confirm-modal />

{{-- Auto-fire toast dari session flash. Banner inline di view masing-masing
     tetap dipertahankan (redundancy intentional: toast untuk perhatian instan,
     banner untuk persistent reminder kalau user baru buka page). --}}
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

@stack('scripts')
</body>
</html>