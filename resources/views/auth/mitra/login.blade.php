{{--
| Login Mitra — halaman MANDIRI (full HTML sendiri), TIDAK extends
| layouts.mitra.
|
| Alasan: layout mitra untuk guest merender <x-nav.mitra> + <x-footer>, yang
| menabrak layout full-bleed hero di sini (navbar fixed bikin hero kepotong,
| footer bikin halaman scroll padahal harus pas 1 layar). Pola "halaman
| mandiri" ini sudah dipakai resources/views/home.blade.php untuk alasan yang
| sama — lihat catatan di public/landing.blade.php.
|
| PHOTO-READY: background sekarang gradient brand karena repo belum punya
| foto suasana (public/images/ cuma berisi logo.png). Untuk memasang foto
| nanti, taruh file di public/images/hero/ lalu ganti isi tiap
| <div class="hero-slide"> dengan background-image — animasi crossfade,
| scrim, dan seluruh layout TIDAK perlu diubah.
|
| Form, nama field, route, dan penanganan error SENGAJA dipertahankan persis
| seperti versi sebelumnya — ini perubahan tampilan saja.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk Mitra — Zasha.online</title>
<meta name="description" content="Masuk ke akun Mitra Zasha.online.">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#0f1a33">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">

<style>
  /* CSS ditulis tangan (bukan Tailwind CDN) — halaman ini cuma butuh sedikit
     aturan, jadi tidak perlu menarik ~3 MB runtime Tailwind hanya untuk 1
     layar login. */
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
    /* dvh: hindari card kepotong saat address bar browser HP muncul/hilang */
    min-height: 100dvh;
    display: flex;
    background: var(--navy-900);
  }

  /* ── Background hero ────────────────────────────────────────────────── */
  .hero {
    position: fixed;
    inset: 0;
    overflow: hidden;
    z-index: 0;
  }

  /* Tiap slide crossfade bergantian. Murni CSS — tanpa JS, tanpa timer,
     tidak ada kerja di main thread selain compositing opacity. */
  .hero-slide {
    position: absolute;
    inset: 0;
    opacity: 0;
    animation: heroFade 32s infinite;
    background-size: cover;
    background-position: center;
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

  /* Blob emas — memberi kesan "bergerak" tanpa butuh foto. */
  .hero-blob {
    position: absolute;
    border-radius: 50%;
    filter: blur(90px);
    opacity: 0.30;
    animation: blobDrift 26s ease-in-out infinite alternate;
  }
  .hero-blob--gold  { width: 46vmax; height: 46vmax; top: -14vmax; right: -12vmax; background: var(--gold-500); }
  .hero-blob--blue  { width: 40vmax; height: 40vmax; bottom: -16vmax; left: -12vmax; background: var(--navy-500); animation-delay: -13s; }

  @keyframes blobDrift {
    from { transform: translate3d(0, 0, 0) scale(1); }
    to   { transform: translate3d(4vmax, 5vmax, 0) scale(1.18); }
  }

  /* Scrim: WAJIB. Tanpa ini teks/kartu tenggelam saat nanti background
     diganti foto terang. */
  .hero-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(15,26,51,0.55) 0%, rgba(15,26,51,0.30) 40%, rgba(15,26,51,0.75) 100%);
  }

  /* ── Shell ──────────────────────────────────────────────────────────── */
  .shell {
    position: relative;
    z-index: 1;
    display: flex;
    width: 100%;
    min-height: 100vh;
    min-height: 100dvh;
  }

  /* Panel kiri: hanya tampil di layar lebar. Di HP disembunyikan supaya
     kartu login dapat seluruh layar (justru inilah yang gagal di contoh
     MyPos — kartunya lebar tetap sehingga hero cuma kepotong). */
  .brand-panel { display: none; }

  .form-panel {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 18px;
  }

  /* ── Kartu login ────────────────────────────────────────────────────── */
  .card {
    width: 100%;
    max-width: 420px;
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    border-radius: 26px;
    border: 1px solid rgba(255, 255, 255, 0.55);
    box-shadow: 0 24px 60px -18px rgba(0, 0, 0, 0.55);
    padding: 26px 22px 24px;
    overflow: hidden;
    position: relative;
  }
  /* Aksen emas di bibir atas kartu — padanan garis merah di contoh MyPos. */
  .card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--gold-500), var(--gold-300), var(--gold-500));
  }

  .brand-row { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
  /* logo.png adalah WORDMARK persegi (monogram + teks "ZaSha.Online") di atas
     latar PUTIH SOLID — bukan ikon transparan. Karena itu:
       - jangan ditaruh di atas tile gradient (latar putihnya akan terlihat
         sebagai kotak putih yang janggal),
       - jangan dikecilkan ke ukuran ikon (teksnya jadi tidak terbaca).
     Ditampilkan apa adanya, cukup besar untuk dibaca. */
  .brand-logo {
    width: 82px; height: 82px; flex: none;
    display: block;
    object-fit: contain;
    border-radius: 16px;
  }
  .brand-pill {
    margin-left: auto;
    font-size: 10.5px; font-weight: 800; letter-spacing: .8px;
    color: var(--gold-500);
    background: #fdf9ed;
    border: 1px solid #f6dc8e;
    padding: 4px 9px; border-radius: 999px;
  }

  .card h1 { font-size: 25px; font-weight: 800; margin: 0 0 4px; color: var(--navy-900); letter-spacing: -0.4px; }
  .card .lede { margin: 0 0 18px; font-size: 13px; color: var(--slate-600); }

  /* Chip fitur — padanan 3 chip USER/MITRA/Multi di contoh MyPos. Statis
     (bukan tab), murni penanda apa yang didapat setelah masuk. */
  .chips { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 18px; }
  .chip {
    border: 1px solid var(--slate-200);
    border-radius: 13px;
    padding: 9px 4px;
    text-align: center;
    background: #fff;
  }
  .chip b { display: block; font-size: 11.5px; font-weight: 800; color: var(--navy-700); letter-spacing: .3px; }
  .chip span { display: block; font-size: 9.5px; color: var(--slate-400); font-weight: 600; margin-top: 1px; }

  .field { margin-bottom: 14px; }
  .field label { display: block; font-size: 12.5px; font-weight: 700; color: var(--navy-800); margin-bottom: 6px; }
  .field-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
  .field-head label { margin: 0; }
  .field-head a { font-size: 11.5px; font-weight: 700; color: var(--navy-500); text-decoration: none; }
  .field-head a:hover { color: var(--navy-700); }

  .input {
    width: 100%;
    padding: 13px 14px;
    font: inherit;
    /* 16px, bukan lebih kecil: Safari iOS otomatis zoom saat fokus ke input
       ber-font <16px. Menambah maximum-scale di viewport juga "menyelesaikan"
       ini tapi sekaligus mematikan pinch-zoom — merugikan aksesibilitas. */
    font-size: 16px;
    border: 1.5px solid var(--slate-200);
    border-radius: 14px;
    background: #fff;
    outline: none;
    transition: border-color .18s, box-shadow .18s;
  }
  .input:focus { border-color: var(--navy-500); box-shadow: 0 0 0 3px rgba(58, 79, 157, 0.14); }
  .input--error { border-color: #fca5a5; }
  .err { margin: 5px 0 0; font-size: 11.5px; color: #dc2626; font-weight: 600; }

  .remember { display: flex; align-items: center; gap: 8px; margin: 14px 0 18px; }
  .remember input { width: 17px; height: 17px; accent-color: var(--navy-700); }
  .remember label { font-size: 12.5px; color: var(--slate-600); }

  .btn-submit {
    width: 100%;
    padding: 15px;
    font: inherit;
    font-size: 15px; font-weight: 800; letter-spacing: .4px;
    color: #fff;
    background: linear-gradient(135deg, var(--navy-700), var(--navy-500));
    border: none; border-radius: 15px;
    cursor: pointer;
    box-shadow: 0 12px 24px -10px rgba(31, 47, 101, 0.7);
    transition: transform .12s, box-shadow .18s;
  }
  .btn-submit:hover { box-shadow: 0 16px 28px -10px rgba(31, 47, 101, 0.8); }
  .btn-submit:active { transform: translateY(1px); }

  .flash { padding: 12px 14px; border-radius: 13px; font-size: 12.5px; margin-bottom: 16px; font-weight: 600; }
  .flash--ok  { background: #ecfdf5; color: #065f46; border-left: 4px solid #10b981; }
  .flash--bad { background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444; }

  .divider { display: flex; align-items: center; gap: 10px; margin: 18px 0 14px; }
  .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: var(--slate-200); }
  .divider span { font-size: 11px; color: var(--slate-400); font-weight: 600; }

  .foot { text-align: center; font-size: 12.5px; color: var(--slate-600); margin: 0; }
  .foot a { color: var(--navy-700); font-weight: 800; text-decoration: none; }
  .foot a:hover { color: var(--navy-500); }

  .below { text-align: center; margin-top: 18px; }
  .below a { color: rgba(255,255,255,0.92); font-size: 12.5px; text-decoration: none; font-weight: 600; }
  .below a:hover { color: #fff; }
  .below p { margin: 7px 0 0; font-size: 11.5px; color: rgba(255,255,255,0.62); }
  .below p a { font-weight: 800; }

  /* ── Layar lebar: split hero kiri + kartu kanan ─────────────────────── */
  @media (min-width: 900px) {
    .brand-panel {
      display: flex;
      flex: 1.1;
      flex-direction: column;
      justify-content: center;
      padding: 48px 56px;
      color: #fff;
    }
    .brand-panel h2 {
      font-size: clamp(30px, 3.4vw, 46px);
      font-weight: 800; line-height: 1.12; margin: 0 0 16px;
      letter-spacing: -1px;
      max-width: 15ch;
    }
    .brand-panel p { font-size: 15.5px; line-height: 1.65; color: rgba(255,255,255,0.82); margin: 0 0 30px; max-width: 46ch; }
    .points { list-style: none; padding: 0; margin: 0; display: grid; gap: 13px; }
    .points li { display: flex; align-items: center; gap: 11px; font-size: 14px; color: rgba(255,255,255,0.92); font-weight: 600; }
    .points .dot {
      width: 26px; height: 26px; flex: none; border-radius: 9px;
      background: rgba(255,255,255,0.14);
      border: 1px solid rgba(255,255,255,0.22);
      display: grid; place-items: center;
    }
    .points .dot svg { width: 14px; height: 14px; stroke: var(--gold-300); }
    .form-panel { flex: 0 0 clamp(420px, 38%, 520px); padding: 40px; }
    .below a { color: rgba(255,255,255,0.92); }
  }

  /* Hormati preferensi sistem: matikan animasi kalau user minta. */
  @media (prefers-reduced-motion: reduce) {
    .hero-slide, .hero-blob { animation: none; }
    .hero-slide:nth-child(1) { opacity: 1; }
  }
</style>
</head>
<body>

{{-- Background: 4 lapis crossfade + 2 blob. Ganti isi .hero-slide dengan
     background-image kalau foto sudah tersedia. --}}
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

  {{-- Panel kiri — hanya layar lebar. Di HP disembunyikan total. --}}
  <div class="brand-panel">
    <h2>Ambil order, atur toko, cairkan hasilnya.</h2>
    <p>Portal mitra Zasha.online — pantau board order, kelola produk jastip, dan awasi saldo komisi dari satu tempat.</p>
    <ul class="points">
      <li>
        <span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg></span>
        Board order realtime, ambil yang kamu sanggup
      </li>
      <li>
        <span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg></span>
        Toko jastip sendiri, produk kamu yang atur
      </li>
      <li>
        <span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg></span>
        Komisi transparan, cuma 5% per order
      </li>
    </ul>
  </div>

  {{-- Panel kanan / kartu utama di HP --}}
  <div class="form-panel">
    <div style="width:100%; max-width:420px;">

      <div class="card">

        <div class="brand-row">
          <img class="brand-logo" src="{{ asset('images/logo.png') }}"
               alt="Zasha.online" width="82" height="82">
          <span class="brand-pill">PORTAL MITRA</span>
        </div>

        <h1>Selamat Datang</h1>
        <p class="lede">Masuk untuk mengakses board order &amp; saldo komisi.</p>

        <div class="chips">
          <div class="chip"><b>ORDER</b><span>Board</span></div>
          <div class="chip"><b>TOKO</b><span>Jastip</span></div>
          <div class="chip"><b>SALDO</b><span>Komisi</span></div>
        </div>

        @if (session('success'))
          <div class="flash flash--ok">{{ session('success') }}</div>
        @endif
        @if (session('error'))
          <div class="flash flash--bad">{{ session('error') }}</div>
        @endif

        <form action="{{ route('mitra.login') }}" method="POST">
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
            <div class="field-head">
              <label for="password">Password</label>
              <a href="{{ route('mitra.password.forgot') }}">Lupa password?</a>
            </div>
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

        <div class="divider"><span>atau</span></div>

        {{-- Teks disesuaikan dengan tujuan sebenarnya: route mitra.register
             dan login (pelanggan) DUA-DUANYA redirect ke /#download —
             pendaftaran mitra hanya lewat app Flutter, dan pelanggan memang
             tidak bisa login lewat web. Label lama ("Daftar di sini",
             "Masuk sebagai pelanggan") menjanjikan halaman yang tidak ada. --}}
        <p class="foot">
          Belum jadi mitra?
          <a href="{{ route('mitra.register') }}">Daftar lewat aplikasi</a>
        </p>
      </div>

      <div class="below">
        <a href="{{ route('mitra.home') }}">&larr; Kembali ke Info Mitra</a>
        <p>Kamu pelanggan? <a href="{{ route('login') }}">Download aplikasi Zasha</a></p>
      </div>

    </div>
  </div>

</div>

</body>
</html>
