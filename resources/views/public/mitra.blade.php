@extends('layouts.public')

@section('title', 'Jadi Mitra Zasha — Dapat penghasilan dari skill kamu')
@section('description', 'Bergabung jadi Mitra Zasha. Welcome bonus Rp 25.000, komisi cuma 5%, kerja fleksibel di Jember & sekitarnya.')

@section('content')

{{-- HERO --}}
<section class="relative pt-24 pb-16 sm:pt-32 sm:pb-24 overflow-hidden bg-gradient-to-br from-navy-50 via-white to-emerald-50/40">
  <div class="blob bg-emerald-200" style="width: 500px; height: 500px; top: -100px; right: -150px;"></div>
  <div class="blob bg-gold-200" style="width: 400px; height: 400px; bottom: -100px; left: -100px;"></div>

  <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 z-10">
    <div class="grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">

      {{-- Left: Copy --}}
      <div class="text-center lg:text-left">
        <div class="inline-flex items-center gap-2 bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-full text-xs font-semibold mb-5 border border-emerald-200">
          <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
          Pendaftaran terbuka untuk wilayah Jember
        </div>

        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-navy-800 mb-5">
          Earning dari<br/>
          <span class="gradient-text">skill kamu</span>
        </h1>

        <p class="text-base sm:text-lg text-slate-600 mb-8 max-w-xl mx-auto lg:mx-0 leading-relaxed">
          Punya keahlian? Bisa antar barang, beli titipan, jasa koder, tukang, atau lainnya?
          Daftar jadi <strong class="text-navy-700">Mitra Zasha</strong> dan dapat order langsung dari pelanggan lokal.
          <strong class="text-emerald-700">Welcome bonus Rp 25.000</strong> menanti.
        </p>

        <div class="flex flex-col sm:flex-row gap-3 justify-center lg:justify-start mb-8">
          <a href="#daftar" onclick="alert('Pendaftaran mitra akan dibuka segera. Tunggu pengumuman ya!'); return false;"
             class="inline-flex items-center justify-center gap-2 bg-navy-700 text-white font-semibold px-7 py-4 rounded-full hover:bg-navy-800 transition shadow-lg shadow-navy-700/30 text-base">
            Daftar Sebagai Mitra
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
          </a>
          <a href="#cara-kerja"
             class="inline-flex items-center justify-center gap-2 bg-white text-navy-700 font-semibold px-7 py-4 rounded-full border-2 border-navy-200 hover:border-gold-400 hover:text-gold-700 transition text-base">
            Cara Kerjanya
          </a>
        </div>

        {{-- Quick stats --}}
        <div class="grid grid-cols-3 gap-4 max-w-md mx-auto lg:mx-0">
          <div class="text-center lg:text-left">
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-600">5%</div>
            <div class="text-xs text-slate-500 font-medium">Komisi platform</div>
          </div>
          <div class="text-center lg:text-left">
            <div class="text-2xl sm:text-3xl font-extrabold text-gold-600">25rb</div>
            <div class="text-xs text-slate-500 font-medium">Welcome bonus</div>
          </div>
          <div class="text-center lg:text-left">
            <div class="text-2xl sm:text-3xl font-extrabold text-navy-700">24/7</div>
            <div class="text-xs text-slate-500 font-medium">Order masuk</div>
          </div>
        </div>
      </div>

      {{-- Right: Visual card --}}
      <div class="relative hidden lg:block">
        <div class="absolute inset-0 bg-gradient-to-br from-navy-100 to-gold-100 rounded-3xl rotate-3"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl p-8 border border-slate-100">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 flex items-center justify-center text-2xl">💼</div>
            <div>
              <div class="text-xs text-slate-500 font-medium">Order Tersedia Hari Ini</div>
              <div class="text-2xl font-extrabold text-navy-800">Banyak</div>
            </div>
          </div>

          <div class="space-y-3">
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <div class="flex items-start justify-between gap-3">
                <div class="flex-1 min-w-0">
                  <div class="text-xs text-emerald-700 font-bold mb-0.5">JASTIP BELI</div>
                  <div class="text-sm font-semibold text-navy-800 truncate">Beli kopi sachet 5 + roti...</div>
                </div>
                <div class="text-right flex-shrink-0">
                  <div class="text-sm font-bold text-emerald-700">Rp 50.000</div>
                  <div class="text-xs text-slate-400">2 km</div>
                </div>
              </div>
            </div>

            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <div class="flex items-start justify-between gap-3">
                <div class="flex-1 min-w-0">
                  <div class="text-xs text-gold-600 font-bold mb-0.5">PINDAHAN</div>
                  <div class="text-sm font-semibold text-navy-800 truncate">Pindah kos, butuh 2 orang...</div>
                </div>
                <div class="text-right flex-shrink-0">
                  <div class="text-sm font-bold text-emerald-700">Rp 200.000</div>
                  <div class="text-xs text-slate-400">5 km</div>
                </div>
              </div>
            </div>

            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <div class="flex items-start justify-between gap-3">
                <div class="flex-1 min-w-0">
                  <div class="text-xs text-navy-700 font-bold mb-0.5">JASA KODER</div>
                  <div class="text-sm font-semibold text-navy-800 truncate">Bikin landing page sederhana...</div>
                </div>
                <div class="text-right flex-shrink-0">
                  <div class="text-sm font-bold text-emerald-700">Rp 850.000</div>
                  <div class="text-xs text-slate-400">WFH</div>
                </div>
              </div>
            </div>
          </div>

          <div class="mt-4 pt-4 border-t border-slate-100 text-center">
            <span class="text-xs text-slate-500">Tangkapan ilustrasi · data dummy</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- CARA KERJA --}}
<section id="cara-kerja" class="py-16 sm:py-24 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12 sm:mb-16">
      <div class="inline-block text-xs font-bold text-gold-600 uppercase tracking-wider mb-3">Cara Kerja</div>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">4 Langkah jadi Mitra Zasha</h2>
      <p class="text-slate-600 max-w-xl mx-auto">Simpel. Cepat. Tidak ribet.</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
      {{-- Step 1 --}}
      <div class="relative">
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm card-hover h-full">
          <div class="w-12 h-12 rounded-2xl bg-navy-100 flex items-center justify-center text-2xl mb-4">📝</div>
          <div class="text-xs font-bold text-gold-600 mb-1">LANGKAH 1</div>
          <h3 class="font-bold text-navy-800 mb-2">Daftar & Upload KTP</h3>
          <p class="text-sm text-slate-600 leading-relaxed">Isi data dasar, upload KTP + selfie pegang KTP. Verifikasi instant via WhatsApp.</p>
        </div>
      </div>

      {{-- Step 2 --}}
      <div class="relative">
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm card-hover h-full">
          <div class="w-12 h-12 rounded-2xl bg-emerald-100 flex items-center justify-center text-2xl mb-4">✅</div>
          <div class="text-xs font-bold text-gold-600 mb-1">LANGKAH 2</div>
          <h3 class="font-bold text-navy-800 mb-2">Diverifikasi Admin</h3>
          <p class="text-sm text-slate-600 leading-relaxed">Admin cek dokumen. Setelah disetujui, kamu dapat <strong class="text-emerald-700">welcome bonus Rp 25.000</strong> langsung di saldo.</p>
        </div>
      </div>

      {{-- Step 3 --}}
      <div class="relative">
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm card-hover h-full">
          <div class="w-12 h-12 rounded-2xl bg-gold-100 flex items-center justify-center text-2xl mb-4">🎯</div>
          <div class="text-xs font-bold text-gold-600 mb-1">LANGKAH 3</div>
          <h3 class="font-bold text-navy-800 mb-2">Pilih Order di Board</h3>
          <p class="text-sm text-slate-600 leading-relaxed">Lihat order yang masuk. Pilih yang kamu sanggupi. Kontak pelanggan langsung via WhatsApp.</p>
        </div>
      </div>

      {{-- Step 4 --}}
      <div class="relative">
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm card-hover h-full">
          <div class="w-12 h-12 rounded-2xl bg-navy-100 flex items-center justify-center text-2xl mb-4">💰</div>
          <div class="text-xs font-bold text-gold-600 mb-1">LANGKAH 4</div>
          <h3 class="font-bold text-navy-800 mb-2">Selesai & Dibayar</h3>
          <p class="text-sm text-slate-600 leading-relaxed">Pelanggan bayar langsung ke kamu (cash/transfer). Komisi 5% dipotong otomatis dari saldo.</p>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- BENEFIT --}}
<section class="py-16 sm:py-24 bg-gradient-to-br from-navy-50 to-gold-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12 sm:mb-16">
      <div class="inline-block text-xs font-bold text-gold-600 uppercase tracking-wider mb-3">Kenapa Zasha?</div>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">Benefit Jadi Mitra</h2>
      <p class="text-slate-600 max-w-xl mx-auto">Platform yang adil. Komisi kecil. Kerja fleksibel.</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
        <div class="w-14 h-14 rounded-2xl bg-emerald-100 flex items-center justify-center text-3xl mb-4">💵</div>
        <h3 class="font-bold text-navy-800 mb-2 text-lg">Komisi cuma 5%</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Paling kecil di industri. Kompetitor 15-30%. Sisanya 95% buat kamu.</p>
      </div>

      <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
        <div class="w-14 h-14 rounded-2xl bg-gold-100 flex items-center justify-center text-3xl mb-4">🎁</div>
        <h3 class="font-bold text-navy-800 mb-2 text-lg">Welcome bonus Rp 25.000</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Bisa langsung dipakai bayar komisi 5x order pertama. Aktif 30 hari.</p>
      </div>

      <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
        <div class="w-14 h-14 rounded-2xl bg-navy-100 flex items-center justify-center text-3xl mb-4">⏰</div>
        <h3 class="font-bold text-navy-800 mb-2 text-lg">Kerja fleksibel</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Ambil order yang kamu mau. Tolak yang nggak cocok. Kerja jadi side-hustle atau full-time.</p>
      </div>

      <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
        <div class="w-14 h-14 rounded-2xl bg-emerald-100 flex items-center justify-center text-3xl mb-4">📱</div>
        <h3 class="font-bold text-navy-800 mb-2 text-lg">Cuma butuh HP</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Tidak perlu app khusus. Buka browser di HP, login, langsung lihat order.</p>
      </div>

      <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
        <div class="w-14 h-14 rounded-2xl bg-gold-100 flex items-center justify-center text-3xl mb-4">🤝</div>
        <h3 class="font-bold text-navy-800 mb-2 text-lg">Lokal Jember</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Order dari tetangga sekitarmu. Bisa pakai motor sendiri, kenal jalan, hemat waktu.</p>
      </div>

      <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
        <div class="w-14 h-14 rounded-2xl bg-navy-100 flex items-center justify-center text-3xl mb-4">🛡️</div>
        <h3 class="font-bold text-navy-800 mb-2 text-lg">Aman & Terverifikasi</h3>
        <p class="text-sm text-slate-600 leading-relaxed">Semua pelanggan terverifikasi. Tier 2 wajib KTP untuk order besar. Kamu kerja tenang.</p>
      </div>
    </div>
  </div>
</section>

{{-- CONTOH KATEGORI ORDER --}}
<section class="py-16 sm:py-24 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <div class="inline-block text-xs font-bold text-gold-600 uppercase tracking-wider mb-3">Kategori</div>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">Order apa yang bisa kamu ambil?</h2>
      <p class="text-slate-600 max-w-xl mx-auto">Pilih kategori sesuai skill atau alat yang kamu punya.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
      @php
        $kategoriList = [
          ['icon' => '🛒', 'name' => 'Jastip Beli', 'desc' => 'Beli barang/makanan'],
          ['icon' => '🛵', 'name' => 'Ojek Motor', 'desc' => 'Antar jemput penumpang'],
          ['icon' => '🚚', 'name' => 'Pindahan', 'desc' => 'Bantu angkut barang'],
          ['icon' => '🔧', 'name' => 'Tukang Bangunan', 'desc' => 'Renovasi & reparasi'],
          ['icon' => '✨', 'name' => 'Bersih Rumah', 'desc' => 'Cleaning service'],
          ['icon' => '💻', 'name' => 'Jasa Koder', 'desc' => 'Web, app, otomasi'],
          ['icon' => '🎨', 'name' => 'Jasa Desain', 'desc' => 'Logo, poster, branding'],
          ['icon' => '✍️', 'name' => 'Jasa Tulis', 'desc' => 'Artikel, copywriting'],
          ['icon' => '📱', 'name' => 'Servis HP/Laptop', 'desc' => 'Reparasi gadget'],
          ['icon' => '⚡', 'name' => 'Servis Elektronik', 'desc' => 'AC, kulkas, mesin cuci'],
          ['icon' => '🚙', 'name' => 'Sewa Mobil', 'desc' => 'Dengan/tanpa supir'],
          ['icon' => '…', 'name' => 'Dan lainnya', 'desc' => 'Yang bisa kamu kerjakan'],
        ];
      @endphp
      @foreach ($kategoriList as $k)
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm card-hover text-center">
          <div class="text-4xl mb-2">{{ $k['icon'] }}</div>
          <div class="font-bold text-navy-800 text-sm mb-0.5">{{ $k['name'] }}</div>
          <div class="text-xs text-slate-500">{{ $k['desc'] }}</div>
        </div>
      @endforeach
    </div>
  </div>
</section>

{{-- PERSYARATAN --}}
<section class="py-16 sm:py-24 bg-navy-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10">
      <div class="inline-block text-xs font-bold text-gold-600 uppercase tracking-wider mb-3">Syarat Daftar</div>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">Apa yang kamu butuhkan?</h2>
    </div>

    <div class="bg-white rounded-3xl shadow-lg border border-slate-100 p-6 sm:p-10">
      <div class="space-y-5">
        <div class="flex items-start gap-4">
          <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0 text-emerald-700">✓</div>
          <div class="flex-1">
            <h3 class="font-bold text-navy-800 mb-1">KTP & Selfie pegang KTP</h3>
            <p class="text-sm text-slate-600">Diperlukan untuk verifikasi identitas. Data kamu aman dan tidak dibagikan ke pelanggan.</p>
          </div>
        </div>

        <div class="flex items-start gap-4">
          <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0 text-emerald-700">✓</div>
          <div class="flex-1">
            <h3 class="font-bold text-navy-800 mb-1">Nomor WhatsApp aktif</h3>
            <p class="text-sm text-slate-600">Untuk verifikasi OTP dan komunikasi dengan pelanggan.</p>
          </div>
        </div>

        <div class="flex items-start gap-4">
          <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0 text-emerald-700">✓</div>
          <div class="flex-1">
            <h3 class="font-bold text-navy-800 mb-1">Usia minimal 17 tahun</h3>
            <p class="text-sm text-slate-600">Sesuai dengan ketentuan KTP. Tidak ada batas maksimum.</p>
          </div>
        </div>

        <div class="flex items-start gap-4">
          <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0 text-emerald-700">✓</div>
          <div class="flex-1">
            <h3 class="font-bold text-navy-800 mb-1">Domisili Jember & sekitarnya</h3>
            <p class="text-sm text-slate-600">Sementara wilayah operasi di Jember. Tahap berikutnya akan diperluas ke kabupaten tetangga.</p>
          </div>
        </div>

        <div class="flex items-start gap-4">
          <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0 text-emerald-700">✓</div>
          <div class="flex-1">
            <h3 class="font-bold text-navy-800 mb-1">Skill / alat untuk order</h3>
            <p class="text-sm text-slate-600">Sesuai kategori yang kamu pilih. Bisa motor (ojek/jastip), tools tukang, laptop (koder/desain), dll.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- FAQ MITRA --}}
<section class="py-16 sm:py-24 bg-white">
  <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <div class="inline-block text-xs font-bold text-gold-600 uppercase tracking-wider mb-3">FAQ</div>
      <h2 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">Pertanyaan Sering Ditanyakan</h2>
    </div>

    <div class="space-y-3">
      <details class="group bg-slate-50 rounded-xl p-5 border border-slate-100">
        <summary class="flex justify-between items-center font-semibold text-navy-800 cursor-pointer">
          <span>Apakah pendaftaran gratis?</span>
          <svg class="w-5 h-5 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <p class="mt-3 text-sm text-slate-600 leading-relaxed">
          Ya. 100% gratis. Tidak ada biaya pendaftaran, biaya bulanan, atau biaya hidden lainnya.
          Kamu malah dapat welcome bonus Rp 25.000 saat pertama kali verifikasi disetujui.
        </p>
      </details>

      <details class="group bg-slate-50 rounded-xl p-5 border border-slate-100">
        <summary class="flex justify-between items-center font-semibold text-navy-800 cursor-pointer">
          <span>Bagaimana saya dibayar?</span>
          <svg class="w-5 h-5 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <p class="mt-3 text-sm text-slate-600 leading-relaxed">
          Pelanggan bayar <strong>langsung ke kamu</strong> (cash di tempat, transfer bank, atau e-wallet — tergantung kesepakatan).
          Zasha.online <strong>tidak megang uang pelanggan</strong>. Kamu cuma bayar komisi 5% ke platform dari saldo internal.
        </p>
      </details>

      <details class="group bg-slate-50 rounded-xl p-5 border border-slate-100">
        <summary class="flex justify-between items-center font-semibold text-navy-800 cursor-pointer">
          <span>Komisi 5% dipotong dari mana?</span>
          <svg class="w-5 h-5 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <p class="mt-3 text-sm text-slate-600 leading-relaxed">
          Dari saldo komisi kamu (yang kamu topup atau dari welcome bonus). Komisi dipotong <strong>di depan</strong>
          saat kamu klik "Ambil Order". Kalau saldo kurang, kamu nggak bisa ambil order — topup dulu.
          Saldo bisa di-topup via QRIS (Tokopay) minimal Rp 10.000.
        </p>
      </details>

      <details class="group bg-slate-50 rounded-xl p-5 border border-slate-100">
        <summary class="flex justify-between items-center font-semibold text-navy-800 cursor-pointer">
          <span>Bisa daftar lebih dari satu akun?</span>
          <svg class="w-5 h-5 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <p class="mt-3 text-sm text-slate-600 leading-relaxed">
          Tidak bisa. 1 NIK KTP = 1 akun, 1 device = 1 akun. Sistem anti-fraud kami (face match + device fingerprint)
          akan deteksi pendaftaran ulang. Akun yang melanggar akan di-blacklist permanen.
        </p>
      </details>

      <details class="group bg-slate-50 rounded-xl p-5 border border-slate-100">
        <summary class="flex justify-between items-center font-semibold text-navy-800 cursor-pointer">
          <span>Berapa lama verifikasi?</span>
          <svg class="w-5 h-5 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <p class="mt-3 text-sm text-slate-600 leading-relaxed">
          Maksimal 1×24 jam setelah upload dokumen. Biasanya admin proses dalam beberapa jam pada jam kerja
          (08:00–17:00 WIB). Kamu akan dapat notifikasi WhatsApp saat verifikasi selesai.
        </p>
      </details>

      <details class="group bg-slate-50 rounded-xl p-5 border border-slate-100">
        <summary class="flex justify-between items-center font-semibold text-navy-800 cursor-pointer">
          <span>Apa beda Zasha dengan Gojek/Grab?</span>
          <svg class="w-5 h-5 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <p class="mt-3 text-sm text-slate-600 leading-relaxed">
          (1) Kamu <strong>pilih order</strong>, bukan auto-assign. (2) Harga ditentukan pelanggan, bukan algoritma.
          (3) Multi-kategori (bukan cuma ride/food). (4) Komisi cuma <strong>5%</strong> (kompetitor 15-30%).
          (5) Lokal — fokus Jember, kenal jalan, kenal pelanggan.
        </p>
      </details>
    </div>

    <div class="mt-8 text-center">
      <a href="{{ route('faq') }}" class="inline-flex items-center gap-2 text-navy-700 font-semibold hover:text-gold-600 transition">
        Lihat FAQ lengkap
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
      </a>
    </div>
  </div>
</section>

{{-- CTA FOOTER --}}
<section id="daftar" class="py-16 sm:py-24 bg-gradient-to-br from-navy-700 to-navy-900 relative overflow-hidden">
  <div class="absolute inset-0 opacity-10">
    <div class="absolute top-10 right-10 w-64 h-64 bg-gold-400 rounded-full blur-3xl"></div>
    <div class="absolute bottom-10 left-10 w-64 h-64 bg-emerald-400 rounded-full blur-3xl"></div>
  </div>

  <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <h2 class="text-3xl sm:text-5xl font-extrabold text-white mb-5 leading-tight">
      Siap mulai dapat<br/>
      <span class="text-gold-400">penghasilan tambahan?</span>
    </h2>
    <p class="text-base sm:text-lg text-navy-100 mb-8 max-w-xl mx-auto leading-relaxed">
      Daftar sekarang. Verifikasi 1×24 jam. Welcome bonus Rp 25.000 langsung masuk saldo.
    </p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
      <button onclick="alert('Pendaftaran mitra akan dibuka segera. Tunggu pengumuman di WhatsApp atau follow IG @zasha.online ya!')"
              class="inline-flex items-center justify-center gap-2 bg-gold-500 text-navy-900 font-bold px-8 py-4 rounded-full hover:bg-gold-400 transition shadow-2xl shadow-gold-500/30 text-base">
        Daftar Sebagai Mitra
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
      </button>
      <a href="https://wa.me/6282232458226?text=Halo%20admin%20Zasha%2C%20saya%20mau%20tanya%20soal%20daftar%20mitra"
         target="_blank" rel="noopener"
         class="inline-flex items-center justify-center gap-2 bg-white/10 text-white font-semibold px-8 py-4 rounded-full border-2 border-white/20 hover:bg-white/20 transition text-base">
        <span>💬</span> Tanya Admin Dulu
      </a>
    </div>

    <p class="mt-8 text-sm text-navy-200">
      Sudah jadi mitra? <a href="#" class="text-gold-400 font-semibold underline hover:text-gold-300">Login di sini</a>
    </p>
  </div>
</section>

@endsection
