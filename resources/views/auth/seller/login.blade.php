{{--
| Login Seller — halaman MANDIRI (full HTML sendiri), TIDAK extends
| layouts.seller. Pola sama persis auth/mitra/login.blade.php (lihat
| komentar di sana untuk alasan lengkap), disederhanakan: tanpa
| forgot-password (belum ada rute itu untuk seller, scope MVP), teks &
| tujuan redirect disesuaikan portal seller.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk Seller — Zasha.online</title>
<meta name="description" content="Masuk ke akun Seller Zasha.online.">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#0f1a33">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">

<style>
  *, *::before, *::after { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; }

  :root {
    --navy-900: #0f1a33;
    --navy-800: #172548;
    --navy-700: #1f2f65;
    --navy-500: #3a4f9d;
    --gold-300: #f0c453;
    --gold-500: #c9a227;
    --slate-200: #e2e8f0;
    --slate-400: #94a3b8;
    --slate-600: #475569;
  }

  body {
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    -webkit-font-smoothing: antialiased;
    color: var(--navy-800);
    min-height: 100vh;
    min-height: 100dvh;
    display: flex;
    background: var(--navy-900);
  }

  .hero { position: fixed; inset: 0; overflow: hidden; z-index: 0; }
  .hero-slide {
    position: absolute; inset: 0; opacity: 0;
    animation: heroFade 32s infinite;
    background-size: cover; background-position: center;
  }
  .hero-slide:nth-child(1) { animation-delay:  0s; background: linear-gradient(135deg, #0f1a33 0%, #1f2f65 55%, #3a4f9d 100%); }
  .hero-slide:nth-child(2) { animation-delay:  8s; background: linear-gradient(135deg, #172548 0%, #2a3d80 50%, #c9a227 160%); }
  .hero-slide:nth-child(3) { animation-delay: 16s; background: linear-gradient(200deg, #0f1a33 0%, #1f2f65 45%, #85661c 130%); }
  .hero-slide:nth-child(4) { animation-delay: 24s; background: linear-gradient(160deg, #1f2f65 0%, #172548 60%, #3a4f9d 120%); }

  @keyframes heroFade {
    0%, 22%   { opacity: 1; }
    28%, 94%  { opacity: 0; }
    100%      { opacity: 1; }
  }

  .hero-blob { position: absolute; border-radius: 50%; filter: blur(90px); opacity: 0.30; animation: blobDrift 26s ease-in-out infinite alternate; }
  .hero-blob--gold { width: 46vmax; height: 46vmax; top: -14vmax; right: -12vmax; background: var(--gold-500); }
  .hero-blob--blue { width: 40vmax; height: 40vmax; bottom: -16vmax; left: -12vmax; background: var(--navy-500); animation-delay: -13s; }

  @keyframes blobDrift {
    from { transform: translate3d(0, 0, 0) scale(1); }
    to   { transform: translate3d(4vmax, 5vmax, 0) scale(1.18); }
  }

  .hero-scrim { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(15,26,51,0.55) 0%, rgba(15,26,51,0.30) 40%, rgba(15,26,51,0.75) 100%); }

  .shell { position: relative; z-index: 1; display: flex; width: 100%; min-height: 100vh; min-height: 100dvh; }
  .brand-panel { display: none; }
  .form-panel { flex: 1; display: flex; align-items: center; justify-content: center; padding: 24px 18px; }

  .card {
    width: 100%; max-width: 420px;
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
    border-radius: 26px; border: 1px solid rgba(255, 255, 255, 0.55);
    box-shadow: 0 24px 60px -18px rgba(0, 0, 0, 0.55);
    padding: 26px 22px 24px; overflow: hidden; position: relative;
  }
  .card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--gold-500), var(--gold-300), var(--gold-500));
  }

  .brand-row { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
  .brand-logo { width: 82px; height: 82px; flex: none; display: block; object-fit: contain; border-radius: 16px; }
  .brand-pill {
    margin-left: auto; font-size: 10.5px; font-weight: 800; letter-spacing: .8px;
    color: var(--gold-500); background: #fdf9ed; border: 1px solid #f6dc8e;
    padding: 4px 9px; border-radius: 999px;
  }

  .card h1 { font-size: 25px; font-weight: 800; margin: 0 0 4px; color: var(--navy-900); letter-spacing: -0.4px; }
  .card .lede { margin: 0 0 18px; font-size: 13px; color: var(--slate-600); }

  .chips { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin-bottom: 18px; }
  .chip { border: 1px solid var(--slate-200); border-radius: 13px; padding: 9px 4px; text-align: center; background: #fff; }
  .chip b { display: block; font-size: 11.5px; font-weight: 800; color: var(--navy-700); letter-spacing: .3px; }
  .chip span { display: block; font-size: 9.5px; color: var(--slate-400); font-weight: 600; margin-top: 1px; }

  .field { margin-bottom: 14px; }
  .field label { display: block; font-size: 12.5px; font-weight: 700; color: var(--navy-800); margin-bottom: 6px; }

  .input {
    width: 100%; padding: 13px 14px; font: inherit; font-size: 16px;
    border: 1.5px solid var(--slate-200); border-radius: 14px; background: #fff;
    outline: none; transition: border-color .18s, box-shadow .18s;
  }
  .input:focus { border-color: var(--navy-500); box-shadow: 0 0 0 3px rgba(58, 79, 157, 0.14); }
  .input--error { border-color: #fca5a5; }
  .err { margin: 5px 0 0; font-size: 11.5px; color: #dc2626; font-weight: 600; }

  .remember { display: flex; align-items: center; gap: 8px; margin: 14px 0 18px; }
  .remember input { width: 17px; height: 17px; accent-color: var(--navy-700); }
  .remember label { font-size: 12.5px; color: var(--slate-600); }

  .btn-submit {
    width: 100%; padding: 15px; font: inherit; font-size: 15px; font-weight: 800; letter-spacing: .4px;
    color: #fff; background: linear-gradient(135deg, var(--navy-700), var(--navy-500));
    border: none; border-radius: 15px; cursor: pointer;
    box-shadow: 0 12px 24px -10px rgba(31, 47, 101, 0.7);
    transition: transform .12s, box-shadow .18s;
  }
  .btn-submit:hover { box-shadow: 0 16px 28px -10px rgba(31, 47, 101, 0.8); }
  .btn-submit:active { transform: translateY(1px); }

  .flash { padding: 12px 14px; border-radius: 13px; font-size: 12.5px; margin-bottom: 16px; font-weight: 600; }
  .flash--ok  { background: #ecfdf5; color: #065f46; border-left: 4px solid #10b981; }
  .flash--bad { background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444; }

  .foot { text-align: center; font-size: 12.5px; color: var(--slate-600); margin: 18px 0 0; }
  .foot a { color: var(--navy-700); font-weight: 800; text-decoration: none; }
  .foot a:hover { color: var(--navy-500); }

  .below { text-align: center; margin-top: 18px; }
  .below a { color: rgba(255,255,255,0.92); font-size: 12.5px; text-decoration: none; font-weight: 600; }
  .below a:hover { color: #fff; }

  @media (min-width: 900px) {
    .brand-panel { display: flex; flex: 1.1; flex-direction: column; justify-content: center; padding: 48px 56px; color: #fff; }
    .brand-panel h2 { font-size: clamp(30px, 3.4vw, 46px); font-weight: 800; line-height: 1.12; margin: 0 0 16px; letter-spacing: -1px; max-width: 15ch; }
    .brand-panel p { font-size: 15.5px; line-height: 1.65; color: rgba(255,255,255,0.82); margin: 0 0 30px; max-width: 46ch; }
    .points { list-style: none; padding: 0; margin: 0; display: grid; gap: 13px; }
    .points li { display: flex; align-items: center; gap: 11px; font-size: 14px; color: rgba(255,255,255,0.92); font-weight: 600; }
    .points .dot { width: 26px; height: 26px; flex: none; border-radius: 9px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); display: grid; place-items: center; }
    .points .dot svg { width: 14px; height: 14px; stroke: var(--gold-300); }
    .form-panel { flex: 0 0 clamp(420px, 38%, 520px); padding: 40px; }
  }

  @media (prefers-reduced-motion: reduce) {
    .hero-slide, .hero-blob { animation: none; }
    .hero-slide:nth-child(1) { opacity: 1; }
  }
</style>
</head>
<body>

<div class="hero" aria-hidden="true">
  <div class="hero-slide"></div>
  <div class="hero-slide"></div>
  <div class="hero-slide"></div>
  <div class="hero-slide"></div>
  <div class="hero-blob hero-blob--gold"></div>
  <div class="hero-blob hero-blob--blue"></div>
  <div class="hero-scrim"></div>
</div>

<div class="shell">

  <div class="brand-panel">
    <h2>Kelola warung &amp; produk jastip kamu.</h2>
    <p>Portal Seller Zasha.online — atur data warung, gabung ke warung yang sudah ada, dan kelola produk titipan tanpa perlu urus antar-jemput.</p>
    <ul class="points">
      <li>
        <span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg></span>
        Cari &amp; gabung ke warung yang sudah ada
      </li>
      <li>
        <span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg></span>
        Undang mitra lain jadi kontributor warung
      </li>
      <li>
        <span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg></span>
        Fokus jualan, tanpa beban antar-jemput
      </li>
    </ul>
  </div>

  <div class="form-panel">
    <div style="width:100%; max-width:420px;">

      <div class="card">

        <div class="brand-row">
          <img class="brand-logo" src="{{ asset('images/logo.png') }}"
               alt="Zasha.online" width="82" height="82">
          <span class="brand-pill">PORTAL SELLER</span>
        </div>

        <h1>Selamat Datang</h1>
        <p class="lede">Masuk untuk mengelola warung &amp; produk kamu.</p>

        <div class="chips">
          <div class="chip"><b>WARUNG</b><span>Kelola</span></div>
          <div class="chip"><b>PRODUK</b><span>Jastip</span></div>
        </div>

        @if (session('success'))
          <div class="flash flash--ok">{{ session('success') }}</div>
        @endif
        @if (session('error'))
          <div class="flash flash--bad">{{ session('error') }}</div>
        @endif

        <form action="{{ route('seller.login') }}" method="POST">
          @csrf

          <div class="field">
            <label for="hp">Nomor HP</label>
            <input id="hp" type="tel" name="hp" value="{{ old('hp') }}" required autofocus
                   inputmode="numeric" autocomplete="tel"
                   class="input @error('hp') input--error @enderror"
                   placeholder="08xxxxxxxxxx">
            @error('hp') <p class="err">{{ $message }}</p> @enderror
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required
                   autocomplete="current-password"
                   class="input @error('password') input--error @enderror"
                   placeholder="••••••••">
            @error('password') <p class="err">{{ $message }}</p> @enderror
          </div>

          <div class="remember">
            <input type="checkbox" name="remember" id="remember" value="1">
            <label for="remember">Ingat saya di perangkat ini</label>
          </div>

          <button type="submit" class="btn-submit">MASUK</button>
        </form>

        {{-- Akun seller = akun zasha (mitra) yang sama, cukup arahkan ke
             pendaftaran mitra existing — TIDAK ada pendaftaran seller
             terpisah. --}}
        <p class="foot">
          Belum punya akun? Daftar sebagai mitra lewat aplikasi Zasha Mitra — akun yang sama bisa dipakai di sini.
        </p>
      </div>

      <div class="below">
        <a href="{{ route('seller.home') }}">&larr; Kembali ke Beranda Seller</a>
      </div>

    </div>
  </div>

</div>

</body>
</html>
