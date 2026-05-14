@extends('layouts.public')

@section('title', 'Privacy Policy — Zasha.online')
@section('description', 'Kebijakan privasi Zasha.online. Bagaimana kami mengumpulkan, menggunakan, dan melindungi data pengguna.')

@section('content')

<section class="pt-24 pb-10 bg-gradient-to-br from-navy-50 to-gold-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Privacy Policy</p>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">Kebijakan Privasi</h1>
    <p class="text-sm text-slate-600"><strong>Effective Date:</strong> 1 Januari 2026 &nbsp;·&nbsp; <strong>Last Updated:</strong> 14 Mei 2026</p>
  </div>
</section>

<section class="py-12 sm:py-16">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 legal">

    <div class="bg-navy-50 border-l-4 border-navy-700 p-5 rounded-r-lg mb-8">
      <p class="text-sm"><strong>Ringkasan:</strong> Zasha.online ("kami") menghargai privasi Anda. Kebijakan ini menjelaskan bagaimana kami mengumpulkan, menggunakan, dan melindungi data pribadi Anda.</p>
    </div>

    <h2>1. Introduction (Pendahuluan)</h2>
    <p>Selamat datang di <strong>Zasha.online</strong>, platform agregator jasa berbasis di Jember, Jawa Timur, Indonesia. Platform ini dioperasikan oleh <strong>Muzadidil Fuad</strong> sebagai usaha perorangan.</p>
    <p>Kebijakan Privasi ini berlaku untuk semua pengguna platform Zasha.online, baik melalui website (zasha.online) maupun aplikasi mobile. Dengan menggunakan layanan kami, Anda menyetujui kebijakan ini.</p>

    <h2>2. Information We Collect (Data yang Kami Kumpulkan)</h2>
    <h3>2.1 Data yang Anda Berikan Langsung</h3>
    <ul>
      <li><strong>Untuk Pelanggan:</strong> Nama lengkap, nomor HP, password (terenkripsi), email (opsional).</li>
      <li><strong>Untuk Zasha:</strong> Nama, NIK, foto KTP, selfie verifikasi, nomor HP, alamat, email.</li>
      <li><strong>Untuk Tier 2:</strong> Foto SIM, SKCK, foto rumah.</li>
      <li><strong>Konten Posting:</strong> Deskripsi order, budget, kategori, alamat lokasi.</li>
    </ul>
    <h3>2.2 Data Otomatis</h3>
    <ul>
      <li><strong>Data Lokasi:</strong> Koordinat GPS (dengan izin Anda).</li>
      <li><strong>Device Information:</strong> Tipe perangkat, OS, browser, IP address.</li>
      <li><strong>Device Fingerprint:</strong> Identifier unik untuk mencegah duplikasi.</li>
      <li><strong>Cookies:</strong> Untuk menjaga sesi login.</li>
    </ul>
    <h3>2.3 Data dari Pihak Ketiga</h3>
    <p>Jika Anda mendaftar via <strong>Google OAuth</strong>, kami menerima informasi dasar profil Google (nama, email, foto). Kami tidak mengakses kontak/kalender/data Google lainnya.</p>

    <h2>3. How We Use Your Information</h2>
    <ul>
      <li><strong>Menyediakan Layanan:</strong> Mempertemukan pelanggan dengan Zasha.</li>
      <li><strong>Verifikasi Identitas:</strong> Memverifikasi KTP Zasha.</li>
      <li><strong>Pencegahan Penipuan:</strong> Mendeteksi aktivitas mencurigakan.</li>
      <li><strong>Komunikasi:</strong> Mengirim OTP via WhatsApp.</li>
      <li><strong>Peningkatan Layanan:</strong> Menganalisis penggunaan platform.</li>
      <li><strong>Kepatuhan Hukum:</strong> Memenuhi kewajiban hukum Indonesia.</li>
    </ul>

    <h2>4. Data Sharing</h2>
    <p><strong>Kami TIDAK menjual data pribadi Anda kepada pihak ketiga.</strong></p>
    <p>Data dibagikan hanya kepada:</p>
    <ul>
      <li><strong>Antar Pengguna Platform:</strong> Nomor WA dan alamat dibagikan setelah order ter-match.</li>
      <li><strong>Penyedia Layanan:</strong> Fonnte (OTP WA), Google Maps API, Hostinger (hosting).</li>
      <li><strong>Otoritas Hukum:</strong> Jika diwajibkan hukum.</li>
    </ul>

    <h2>5. Data Security</h2>
    <ul>
      <li>Password dienkripsi menggunakan <strong>bcrypt</strong>.</li>
      <li>Koneksi website dilindungi dengan <strong>SSL/HTTPS</strong>.</li>
      <li>Foto sensitif (KTP) disimpan dengan akses terbatas.</li>
      <li>Audit log untuk deteksi akses tidak sah.</li>
    </ul>

    <h2>6. Data Retention</h2>
    <ul>
      <li>Data personal dihapus dalam <strong>30 hari</strong> setelah akun dihapus.</li>
      <li>Data transaksi disimpan hingga <strong>5 tahun</strong> untuk audit & pajak.</li>
      <li>Data anonim dapat disimpan untuk analisis statistik.</li>
    </ul>

    <h2>7. Your Rights</h2>
    <ul>
      <li><strong>Akses Data:</strong> Meminta salinan data pribadi Anda.</li>
      <li><strong>Koreksi Data:</strong> Memperbarui data yang tidak akurat.</li>
      <li><strong>Penghapusan Data:</strong> Meminta penghapusan akun.</li>
      <li><strong>Penolakan:</strong> Menolak penggunaan data untuk tujuan tertentu.</li>
      <li><strong>Portabilitas:</strong> Meminta data dalam format yang dapat dibaca mesin.</li>
    </ul>
    <p>Hubungi <a href="mailto:cs@zasha.online">cs@zasha.online</a> untuk menggunakan hak-hak ini.</p>

    <h2>8. Children's Privacy</h2>
    <p>Zasha.online <strong>tidak ditujukan untuk pengguna di bawah usia 18 tahun</strong>. Kami tidak secara sengaja mengumpulkan data dari anak di bawah umur.</p>

    <h2>9. Permissions (Izin Aplikasi)</h2>
    <ul>
      <li><strong>Lokasi:</strong> Untuk alamat order dan Zasha terdekat.</li>
      <li><strong>Kamera:</strong> Untuk foto KTP dan selfie verifikasi.</li>
      <li><strong>Penyimpanan:</strong> Untuk cache aplikasi.</li>
      <li><strong>Notifikasi:</strong> Untuk status order.</li>
      <li><strong>Internet:</strong> Untuk koneksi ke server.</li>
    </ul>

    <h2>10. Cookies & Tracking</h2>
    <p>Kami menggunakan cookies untuk menjaga sesi login, mengingat preferensi, dan menganalisis traffic (Google Analytics). Anda dapat menonaktifkan cookies melalui pengaturan browser.</p>

    <h2>11. International Data Transfer</h2>
    <p>Data Anda disimpan di server berlokasi di Indonesia. Transfer ke luar negeri hanya jika diperlukan oleh penyedia layanan pihak ketiga.</p>

    <h2>12. Changes to This Policy</h2>
    <p>Kami dapat memperbarui Kebijakan Privasi sewaktu-waktu. Perubahan signifikan diberitahukan melalui email, notifikasi aplikasi, atau update tanggal "Last Updated".</p>

    <h2>13. Contact Us</h2>
    <p>Untuk pertanyaan terkait privasi data:</p>
    <div class="bg-navy-50 border border-navy-100 rounded-xl p-5 mt-3">
      <p class="mb-1"><strong>Zasha.online</strong></p>
      <p class="mb-1">Muzadidil Fuad (Data Protection Officer)</p>
      <p class="mb-1">📧 Email: <a href="mailto:cs@zasha.online">cs@zasha.online</a></p>
      <p class="mb-1">📱 WhatsApp: <a href="https://wa.me/6282232458226">+62 822-3245-8226</a></p>
      <p>📍 Jl. Soekarno Hatta, Dusun Krajan, Desa Karangsono, Kec. Bangsalsari, Kab. Jember</p>
    </div>

    <p class="mt-8 text-sm text-slate-500 text-center">Kebijakan ini disusun sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP) dan persyaratan Google Play Store.</p>

  </div>
</section>

@endsection