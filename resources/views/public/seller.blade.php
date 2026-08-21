{{--
| Landing publik seller.zasha.online — halaman MANDIRI (full HTML sendiri,
| tidak extends layouts.seller karena layout itu untuk area login).
| Palet navy/gold konsisten dengan login & sidebar seller.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Zasha Seller — Kelola Produk Toko Jastip Kamu</title>
<meta name="description" content="Portal seller Zasha.online: kelola warung & produk toko Jastip dari browser atau HP. Tambah produk dari Produk Master cukup isi harga & stok — nama, foto, dan deskripsi otomatis ikut.">
<meta name="robots" content="index, follow">
<meta name="theme-color" content="#0f1a33">
<link rel="canonical" href="https://seller.zasha.online">
<meta property="og:type" content="website">
<meta property="og:title" content="Zasha Seller — Kelola Produk Toko Jastip Kamu">
<meta property="og:description" content="Kelola warung & produk toko Jastip dari browser atau HP. Ambil dari Produk Master, cukup isi harga & stok.">
<meta property="og:url" content="https://seller.zasha.online">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-slate-900 antialiased">

{{-- ===================== Header ===================== --}}
<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-100 bg-white/85 backdrop-blur">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
    <a href="{{ route('seller.home') }}" class="flex items-center gap-2.5 shrink-0">
      <img src="{{ asset('images/logo.png') }}" alt="" class="h-8 w-auto">
      <span class="leading-none">
        <span class="block text-base font-extrabold tracking-tight text-navy-900">Zasha</span>
        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-gold-600">Seller</span>
      </span>
    </a>

    <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600">
      <a href="#fitur" class="hover:text-navy-700 transition">Fitur</a>
      <a href="#cara-kerja" class="hover:text-navy-700 transition">Cara Kerja</a>
      <a href="#tanya" class="hover:text-navy-700 transition">Tanya Jawab</a>
    </nav>

    <div class="hidden md:flex items-center gap-3 shrink-0">
      <a href="https://zasha.online" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition">zasha.online</a>
      <a href="{{ route('seller.login') }}"
         class="inline-flex items-center gap-1.5 rounded-xl bg-navy-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-navy-800 transition">
        Masuk
      </a>
    </div>

    <button @click="open = !open" type="button" class="md:hidden p-2 -mr-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Buka menu">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
  </div>

  <div x-show="open" x-cloak x-transition class="md:hidden border-t border-slate-100 bg-white px-4 py-4 space-y-1">
    <a href="#fitur" @click="open = false" class="block px-3 py-2.5 rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-50">Fitur</a>
    <a href="#cara-kerja" @click="open = false" class="block px-3 py-2.5 rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-50">Cara Kerja</a>
    <a href="#tanya" @click="open = false" class="block px-3 py-2.5 rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-50">Tanya Jawab</a>
    <a href="{{ route('seller.login') }}" class="mt-2 block rounded-xl bg-navy-700 px-4 py-3 text-center text-sm font-bold text-white">Masuk</a>
  </div>
</header>

{{-- ===================== Hero ===================== --}}
<section class="relative overflow-hidden bg-navy-900 text-white">
  <div class="pointer-events-none absolute -top-32 -right-24 w-[34rem] h-[34rem] rounded-full bg-gold-500/20 blur-3xl"></div>
  <div class="pointer-events-none absolute -bottom-40 -left-24 w-[30rem] h-[30rem] rounded-full bg-navy-500/40 blur-3xl"></div>

  <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-24 grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">

    <div>
      <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.12em] text-gold-300 mb-6">
        Khusus mitra toko Jastip
      </div>

      <h1 class="text-4xl sm:text-5xl lg:text-[3.4rem] font-extrabold leading-[1.08] tracking-tight mb-5">
        Kelola produk tokomu,<br class="hidden sm:block">
        <span class="text-gold-300">tanpa ribet.</span>
      </h1>

      <p class="text-base sm:text-lg text-white/70 leading-relaxed mb-8 max-w-lg">
        Portal Seller Zasha — atur warung, tambah produk, dan pantau stok dari browser
        atau HP. Barang bermerek sudah ada di Produk Master: kamu cukup isi harga &amp; stok.
      </p>

      <div class="flex flex-col sm:flex-row gap-3 mb-6">
        <a href="{{ route('seller.login') }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-gold-500 px-6 py-3.5 text-sm font-bold text-navy-900 hover:bg-gold-400 transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14M13 4h5a2 2 0 012 2v12a2 2 0 01-2 2h-5"/></svg>
          Masuk Portal Seller
        </a>
        <a href="https://zasha.online/downloads/seller.apk"
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-white/10 px-6 py-3.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/15 transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
          Download App
        </a>
      </div>

      <p class="text-xs text-white/45 leading-relaxed max-w-md">
        Butuh akun Mitra Zasha yang sudah punya toko Jastip. Akun mitra dan seller sama —
        tidak perlu daftar dua kali.
      </p>
    </div>

    {{-- Mock panel — ilustrasi tampilan portal, murni dekoratif --}}
    <div class="relative hidden lg:block" aria-hidden="true">
      <div class="rounded-2xl bg-white/[0.07] ring-1 ring-white/15 backdrop-blur p-5 shadow-2xl">
        <div class="flex items-center gap-2 mb-5">
          <span class="w-2.5 h-2.5 rounded-full bg-white/20"></span>
          <span class="w-2.5 h-2.5 rounded-full bg-white/20"></span>
          <span class="w-2.5 h-2.5 rounded-full bg-white/20"></span>
          <span class="ml-2 text-[11px] font-semibold text-white/40">seller.zasha.online</span>
        </div>

        <div class="grid grid-cols-3 gap-3 mb-4">
          @foreach ([['Warung', '3'], ['Produk', '128'], ['Siap Jual', '119']] as [$l, $v])
            <div class="rounded-xl bg-white/[0.06] ring-1 ring-white/10 p-3.5">
              <p class="text-2xl font-extrabold leading-none mb-1">{{ $v }}</p>
              <p class="text-[10px] font-semibold uppercase tracking-wider text-white/40">{{ $l }}</p>
            </div>
          @endforeach
        </div>

        <div class="space-y-2.5">
          @foreach ([['Indomie Goreng', 'Rp3.500'], ['Aqua 600ml', 'Rp4.000'], ['Beras Pandan 5kg', 'Rp72.000']] as [$n, $h])
            <div class="flex items-center gap-3 rounded-xl bg-white/[0.06] ring-1 ring-white/10 p-3">
              <div class="w-8 h-8 rounded-lg bg-gold-500/20"></div>
              <div class="min-w-0 flex-1">
                <div class="text-xs font-semibold text-white/85 truncate">{{ $n }}</div>
                <div class="text-[10px] text-white/40">{{ $h }}</div>
              </div>
              <span class="rounded-full bg-emerald-400/15 px-2 py-0.5 text-[10px] font-bold text-emerald-300">Aktif</span>
            </div>
          @endforeach
        </div>
      </div>
    </div>

  </div>
</section>

{{-- ===================== Fitur ===================== --}}
<section id="fitur" class="py-16 sm:py-24 bg-white scroll-mt-16">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="max-w-2xl mb-12">
      <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-gold-600 mb-3">Fitur</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-navy-900 mb-4">
        Semua yang kamu butuh untuk jualan
      </h2>
      <p class="text-base text-slate-500 leading-relaxed">
        Dirancang khusus untuk pemilik toko Jastip — ringkas, tanpa menu yang tidak kamu pakai.
      </p>
    </div>

    @php
      $fitur = [
        ['📦', 'Kelola Produk', 'Tambah, edit, atur varian, harga, dan stok produk tokomu kapan saja dari browser atau HP.'],
        ['⚡', 'Produk Master', 'Barang bermerek sudah ada masternya — nama, foto, dan deskripsi otomatis ikut. Kamu cukup isi harga & stok.'],
        ['📍', 'Warung Master', 'Satu lokasi fisik bisa dipakai bersama beberapa toko. Cari warung yang sudah ada lalu gabung, tidak perlu input ulang.'],
        ['📄', 'Impor Massal Excel', 'Punya ratusan produk? Unduh template, isi sekali, unggah — semuanya masuk sekaligus.'],
        ['🖼️', 'Foto Massal', 'Unggah banyak foto produk sekaligus, dicocokkan otomatis ke produk yang sesuai.'],
        ['🤝', 'Kontributor Warung', 'Undang mitra lain jadi kontributor warung, atau pindahkan kepemilikan tanpa kehilangan data.'],
      ];
    @endphp

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
      @foreach ($fitur as [$ikon, $judul, $isi])
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-6 hover:ring-navy-300 hover:shadow-sm transition">
          <div class="w-11 h-11 rounded-xl bg-navy-50 grid place-items-center text-xl mb-4">{{ $ikon }}</div>
          <h3 class="text-base font-bold text-navy-900 mb-2">{{ $judul }}</h3>
          <p class="text-sm text-slate-500 leading-relaxed">{{ $isi }}</p>
        </div>
      @endforeach
    </div>
  </div>
</section>

{{-- ===================== Cara kerja ===================== --}}
<section id="cara-kerja" class="py-16 sm:py-24 bg-slate-50 border-y border-slate-100 scroll-mt-16">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="max-w-2xl mb-12">
      <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-gold-600 mb-3">Cara Kerja</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-navy-900 mb-4">
        Tiga langkah, tokomu siap
      </h2>
      <p class="text-base text-slate-500 leading-relaxed">
        Dari masuk sampai produk pertama tayang — biasanya kurang dari sepuluh menit.
      </p>
    </div>

    @php
      $langkah = [
        ['Masuk pakai akun mitra', 'Gunakan nomor HP dan password akun Zasha Mitra kamu. Tidak perlu daftar akun baru.'],
        ['Atur warung', 'Tentukan lokasi fisik tempat kurir mengambil barang. Bisa bikin baru atau gabung ke warung yang sudah terdaftar.'],
        ['Tambah produk', 'Ambil dari Produk Master lalu isi harga & stok, atau unggah massal lewat Excel kalau produkmu banyak.'],
      ];
    @endphp

    <div class="grid md:grid-cols-3 gap-5">
      @foreach ($langkah as $i => [$judul, $isi])
        <div class="relative rounded-2xl bg-white ring-1 ring-slate-200 p-6">
          <div class="w-10 h-10 rounded-xl bg-navy-900 text-gold-300 grid place-items-center text-base font-extrabold mb-4">
            {{ $i + 1 }}
          </div>
          <h3 class="text-base font-bold text-navy-900 mb-2">{{ $judul }}</h3>
          <p class="text-sm text-slate-500 leading-relaxed">{{ $isi }}</p>
        </div>
      @endforeach
    </div>
  </div>
</section>

{{-- ===================== FAQ ===================== --}}
<section id="tanya" class="py-16 sm:py-24 bg-white scroll-mt-16">
  <div class="max-w-3xl mx-auto px-4 sm:px-6">
    <div class="mb-10">
      <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-gold-600 mb-3">Tanya Jawab</p>
      <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-navy-900">Pertanyaan yang sering muncul</h2>
    </div>

    @php
      $faq = [
        ['Apa bedanya Portal Seller dengan app Zasha Mitra?', 'App Mitra dipakai untuk menerima dan mengantar order. Portal Seller khusus untuk mengelola katalog — warung, produk, harga, dan stok. Akunnya sama, tinggal pilih mau kerja di mana.'],
        ['Saya harus daftar akun baru?', 'Tidak. Portal Seller memakai akun Zasha Mitra yang sudah kamu punya. Kalau belum punya akun sama sekali, daftar dulu lewat aplikasi Zasha Mitra.'],
        ['Kenapa akun saya belum bisa mengelola produk?', 'Tokomu perlu diizinkan admin lebih dulu. Setelah masuk, halaman beranda akan menunjukkan status ini — hubungi admin Zasha kalau masih tertahan.'],
        ['Apa itu warung, dan kenapa perlu diatur?', 'Warung adalah lokasi fisik tempat kurir mengambil produkmu. Satu toko bisa punya beberapa warung, dan satu warung bisa dipakai bersama beberapa toko sekaligus.'],
        ['Produk saya ratusan, harus input satu-satu?', 'Tidak perlu. Ada impor massal lewat Excel dan unggah foto massal. Untuk barang bermerek, ambil saja dari Produk Master lalu isi harga & stok.'],
      ];
    @endphp

    <div class="space-y-3">
      @foreach ($faq as [$tanya, $jawab])
        <details class="group rounded-2xl bg-white ring-1 ring-slate-200 open:ring-navy-300 transition">
          <summary class="flex items-center justify-between gap-4 px-5 py-4 cursor-pointer">
            <span class="text-sm font-bold text-navy-900">{{ $tanya }}</span>
            <svg class="w-5 h-5 shrink-0 text-slate-400 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
          </summary>
          <p class="px-5 pb-5 -mt-1 text-sm text-slate-500 leading-relaxed">{{ $jawab }}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>

{{-- ===================== CTA ===================== --}}
<section class="py-16 sm:py-20 bg-slate-50 border-t border-slate-100">
  <div class="max-w-4xl mx-auto px-4 sm:px-6">
    <div class="relative overflow-hidden rounded-3xl bg-navy-900 text-white px-6 py-12 sm:px-12 sm:py-16 text-center">
      <div class="pointer-events-none absolute -top-24 -right-16 w-80 h-80 rounded-full bg-gold-500/20 blur-3xl"></div>
      <div class="relative">
        <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight mb-4">Siap mulai jualan?</h2>
        <p class="text-base text-white/70 max-w-lg mx-auto mb-8 leading-relaxed">
          Masuk pakai akun Zasha Mitra kamu, atur warung, dan tayangkan produk pertamamu hari ini.
        </p>
        <a href="{{ route('seller.login') }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-gold-500 px-7 py-3.5 text-sm font-bold text-navy-900 hover:bg-gold-400 transition">
          Masuk Portal Seller
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
      </div>
    </div>
  </div>
</section>

{{-- ===================== Footer ===================== --}}
<footer class="bg-white border-t border-slate-100">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
      <div>
        <a href="{{ route('seller.home') }}" class="flex items-center gap-2.5 mb-3">
          <img src="{{ asset('images/logo.png') }}" alt="" class="h-7 w-auto">
          <span class="leading-none">
            <span class="block text-sm font-extrabold tracking-tight text-navy-900">Zasha</span>
            <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-gold-600">Seller</span>
          </span>
        </a>
        <p class="text-xs text-slate-400 max-w-xs leading-relaxed">
          Portal pengelolaan katalog untuk mitra toko Jastip Zasha.online.
        </p>
      </div>

      <nav class="flex flex-wrap gap-x-6 gap-y-2 text-xs font-semibold text-slate-500">
        <a href="#fitur" class="hover:text-navy-700 transition">Fitur</a>
        <a href="#cara-kerja" class="hover:text-navy-700 transition">Cara Kerja</a>
        <a href="#tanya" class="hover:text-navy-700 transition">Tanya Jawab</a>
        <a href="{{ route('seller.login') }}" class="hover:text-navy-700 transition">Masuk</a>
        <a href="https://zasha.online" class="hover:text-navy-700 transition">zasha.online</a>
      </nav>
    </div>

    <div class="mt-10 pt-6 border-t border-slate-100">
      <p class="text-xs text-slate-400">&copy; {{ date('Y') }} Zasha.online — Bagian dari ekosistem Zasha.</p>
    </div>
  </div>
</footer>

</body>
</html>
