@extends('layouts.public')

@section('title', 'Syarat & Ketentuan — Zasha.online')
@section('description', 'Syarat dan Ketentuan penggunaan platform Zasha.online.')

@section('content')

<section class="pt-24 pb-10 bg-gradient-to-br from-navy-50 to-gold-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <p class="text-sm font-bold text-gold-600 uppercase tracking-wider mb-3">Terms of Service</p>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">Syarat & Ketentuan</h1>
    <p class="text-sm text-slate-600"><strong>Effective Date:</strong> 1 Januari 2026 &nbsp;·&nbsp; <strong>Last Updated:</strong> 14 Mei 2026</p>
  </div>
</section>

<section class="py-12 sm:py-16">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 legal">

    <div class="bg-gold-50 border-l-4 border-gold-500 p-5 rounded-r-lg mb-8">
      <p class="text-sm"><strong>Penting:</strong> Dengan mendaftar dan menggunakan Zasha.online, Anda menyetujui seluruh Syarat & Ketentuan di bawah ini. Mohon baca dengan teliti sebelum melanjutkan.</p>
    </div>

    <h2>1. Definisi</h2>
    <ul>
      <li><strong>Platform / Zasha.online:</strong> Website dan aplikasi mobile yang dioperasikan oleh Muzadidil Fuad sebagai usaha perorangan.</li>
      <li><strong>Pelanggan:</strong> Pengguna yang memposting kebutuhan jasa di platform.</li>
      <li><strong>Zasha:</strong> Mitra penyedia jasa (driver, kuli, tukang, koder, dll) yang mendaftar di platform untuk mengambil order pelanggan.</li>
      <li><strong>Admin Zasha:</strong> Tim pengelola platform Zasha.online.</li>
      <li><strong>Order:</strong> Permintaan jasa yang diposting oleh Pelanggan.</li>
      <li><strong>Komisi:</strong> Biaya 5% yang dipotong dari saldo Zasha saat mengambil order.</li>
    </ul>

    <h2>2. Layanan yang Disediakan</h2>
    <p>Zasha.online adalah <strong>platform agregator</strong> yang mempertemukan Pelanggan dengan Zasha. Kami:</p>
    <ul>
      <li>Menyediakan platform untuk posting dan ambil order.</li>
      <li>Memverifikasi identitas Zasha melalui KTP dan selfie.</li>
      <li>Menyediakan sistem rating dua arah.</li>
      <li>Memungut komisi 5% dari setiap order yang diambil Zasha.</li>
    </ul>
    <p>Kami <strong>BUKAN</strong>:</p>
    <ul>
      <li>Penyedia jasa langsung — kami hanya mempertemukan pihak.</li>
      <li>Penerima pembayaran transaksi — pembayaran langsung Pelanggan ke Zasha.</li>
      <li>Mediator dispute — sengketa antara Pelanggan dan Zasha adalah tanggung jawab kedua belah pihak.</li>
      <li>Penjamin kualitas jasa — kualitas tergantung pada Zasha yang bersangkutan.</li>
    </ul>

    <h2>3. Pendaftaran Akun</h2>
    <h3>3.1 Persyaratan Umum</h3>
    <ul>
      <li>Pengguna minimal berusia <strong>18 tahun</strong> atau memiliki kapasitas hukum sesuai hukum Indonesia.</li>
      <li>Data yang diberikan saat pendaftaran harus <strong>benar, akurat, dan terkini</strong>.</li>
      <li>1 (satu) orang hanya boleh memiliki 1 (satu) akun.</li>
      <li>Akun bersifat pribadi dan tidak boleh dialihkan kepada pihak lain.</li>
    </ul>
    <h3>3.2 Persyaratan Khusus untuk Zasha</h3>
    <ul>
      <li>Wajib upload foto KTP yang valid dan masih berlaku.</li>
      <li>Wajib melakukan selfie pegang KTP untuk verifikasi identitas.</li>
      <li>NIK KTP hanya bisa digunakan untuk 1 akun (unik per orang).</li>
      <li>Persetujuan admin Zasha diperlukan sebelum akun aktif.</li>
    </ul>
    <h3>3.3 Persyaratan Khusus untuk Pelanggan</h3>
    <ul>
      <li><strong>Tier 1</strong> (no KTP) untuk order: fisik ≤ Rp 250.000, WFH ≤ Rp 5.000.000, lokasi ramai, jam 06:00–22:00, dalam kota.</li>
      <li><strong>Tier 2</strong> (wajib upload KTP + SIM + SKCK + foto rumah) untuk order di luar kondisi Tier 1.</li>
    </ul>

    <h2>4. Aturan Penggunaan Platform</h2>
    <h3>4.1 Konten yang Dilarang</h3>
    <p>Anda dilarang memposting order atau konten yang berkaitan dengan:</p>
    <ul>
      <li>Layanan prostitusi atau bermuatan seksual (termasuk istilah halus seperti "teman tidur", "open BO").</li>
      <li>Layanan "teman ngobrol", "teman curhat", "temani jalan/makan".</li>
      <li>Jasa baby sitter, jaga anak, jaga lansia (untuk MVP, akan dievaluasi nanti).</li>
      <li>Narkoba, obat terlarang, dan barang ilegal.</li>
      <li>Senjata, airsoft, dan benda berbahaya.</li>
      <li>Konten yang melanggar SARA, ujaran kebencian, atau pornografi.</li>
    </ul>
    <h3>4.2 Sanksi Pelanggaran</h3>
    <ul>
      <li><strong>Pelanggaran Pertama:</strong> Peringatan + order di-block.</li>
      <li><strong>Pelanggaran Berulang:</strong> Akun di-suspend.</li>
      <li><strong>Pelanggaran Berat:</strong> Akun di-blacklist + NIK KTP di-blacklist.</li>
    </ul>

    <h2>5. Sistem Order & Komisi</h2>
    <h3>5.1 Posting Order (Pelanggan)</h3>
    <ul>
      <li>Pelanggan menulis deskripsi, budget, lokasi, metode bayar, dan timeout.</li>
      <li>Pelanggan wajib memberikan informasi yang akurat dan jujur.</li>
      <li>Order yang melanggar aturan akan otomatis di-block atau direview admin.</li>
    </ul>
    <h3>5.2 Ambil Order (Zasha)</h3>
    <ul>
      <li>Zasha memilih order yang sanggup dikerjakan (sistem FCFS — siapa cepat dia dapat).</li>
      <li><strong>Komisi 5% dipotong di depan</strong> dari saldo Zasha saat ambil order.</li>
      <li>Komisi <strong>tidak dikembalikan</strong> jika order cancel atau dispute.</li>
      <li>Zasha wajib menyelesaikan order yang sudah diambil dengan baik.</li>
    </ul>
    <h3>5.3 Saldo Komisi Zasha</h3>
    <ul>
      <li>Saldo Zasha digunakan <strong>HANYA</strong> untuk membayar komisi.</li>
      <li>Saldo <strong>TIDAK BISA</strong> dicairkan (no withdraw).</li>
      <li>Zasha baru mendapat <strong>welcome bonus Rp 25.000</strong> setelah verifikasi KTP disetujui.</li>
    </ul>
    <h3>5.4 Pembayaran Transaksi</h3>
    <ul>
      <li>Pembayaran dilakukan <strong>langsung dari Pelanggan ke Zasha</strong>.</li>
      <li>Metode pembayaran disepakati antara Pelanggan dan Zasha.</li>
      <li>Zasha.online <strong>tidak terlibat</strong> dalam pembayaran transaksi pelanggan-Zasha.</li>
    </ul>

    <h2>6. Rating & Reputasi</h2>
    <ul>
      <li>Setelah order selesai, Pelanggan dan Zasha wajib memberikan rating (1–5 bintang) satu sama lain.</li>
      <li>Rating wajib diselesaikan sebelum bisa posting/ambil order baru.</li>
      <li>Rating yang fitnah atau tidak benar dapat dilaporkan ke admin untuk investigasi.</li>
    </ul>

    <h2>7. Cancel & Dispute</h2>
    <ul>
      <li><strong>Sebelum matching:</strong> Pelanggan dapat cancel order kapan saja.</li>
      <li><strong>Setelah matching:</strong> Order tidak bisa di-cancel sepihak.</li>
      <li>Jika ada masalah setelah matching, Pelanggan dan Zasha menyelesaikan sendiri melalui komunikasi langsung.</li>
      <li>Zasha.online <strong>tidak memediasi dispute</strong> antara Pelanggan dan Zasha.</li>
    </ul>

    <h2>8. Batasan Tanggung Jawab Platform</h2>
    <p>Zasha.online sebagai platform agregator <strong>tidak bertanggung jawab atas</strong>:</p>
    <ul>
      <li>Kualitas jasa yang diberikan Zasha.</li>
      <li>Pembayaran yang gagal atau tidak sesuai antara Pelanggan dan Zasha.</li>
      <li>Kerugian, kerusakan, atau kehilangan yang timbul dari interaksi antara Pelanggan dan Zasha.</li>
      <li>Tindakan kriminal yang dilakukan pengguna platform.</li>
    </ul>

    <h2>9. Hak Kekayaan Intelektual</h2>
    <p>Seluruh konten, desain, logo, dan kode platform Zasha.online adalah milik Muzadidil Fuad. Dilarang menyalin tanpa izin tertulis.</p>

    <h2>10. Hukum yang Berlaku</h2>
    <p>Syarat & Ketentuan ini tunduk pada hukum Republik Indonesia. Sengketa diselesaikan melalui Pengadilan Negeri di Kabupaten Jember.</p>

    <h2>11. Kontak</h2>
    <div class="bg-navy-50 border border-navy-100 rounded-xl p-5 mt-3">
      <p class="mb-1"><strong>Zasha.online</strong></p>
      <p class="mb-1">Muzadidil Fuad (Pemilik)</p>
      <p class="mb-1">📧 Email: <a href="mailto:cs@zasha.online">cs@zasha.online</a></p>
      <p class="mb-1">📱 WhatsApp: <a href="https://wa.me/6282232458226">+62 822-3245-8226</a></p>
      <p>📍 Jl. Soekarno Hatta, Dusun Krajan, Desa Karangsono, Kec. Bangsalsari, Kab. Jember</p>
    </div>

  </div>
</section>

@endsection