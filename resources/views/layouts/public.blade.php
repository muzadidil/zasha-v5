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
  .gradient-text { background: linear-gradient(135deg, #1f2f65 0%, #c9a227 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
  .blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.35; z-index: 0; }
  .card-hover { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
  .card-hover:hover { transform: translateY(-4px); box-shadow: 0 12px 24px -8px rgba(31, 47, 101, 0.15); }
  .legal h1 { color:#0f1a33; font-size:1.875rem; font-weight:800; margin-bottom:1rem; }
  .legal h2 { color:#172548; font-size:1.5rem; font-weight:800; margin-top:2rem; margin-bottom:1rem; }
  .legal h3 { color:#1f2f65; font-size:1.125rem; font-weight:700; margin-top:1.5rem; margin-bottom:0.5rem; }
  .legal p { color:#334155; line-height:1.75; margin-bottom:1rem; }
  .legal ul { margin-bottom:1rem; padding-left:1.5rem; list-style:disc; }
  .legal li { color:#334155; line-height:1.75; margin-bottom:0.5rem; }
  .legal strong { color:#172548; }
  .legal em { color:#64748b; }
  .legal a { color:#1f2f65; text-decoration:underline; }
  .legal a:hover { color:#c9a227; }
  .legal hr { border:none; border-top:1px solid #e2e8f0; margin:2rem 0; }
  .legal table { width:100%; border-collapse:collapse; margin-bottom:1.5rem; font-size:0.875rem; }
  .legal th, .legal td { border:1px solid #e2e8f0; padding:0.6rem 0.9rem; text-align:left; }
  .legal th { background:#f0f3fa; color:#172548; font-weight:700; }
  details[open] summary svg { transform: rotate(180deg); }
  details summary { list-style: none; cursor: pointer; }
  details summary::-webkit-details-marker { display: none; }
</style>
{{-- Alpine.js untuk interaktivitas ringan (form rating, dropdown, dll) --}}
<script defer src="https://unpkg.com/alpinejs@3.13.3/dist/cdn.min.js"></script>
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