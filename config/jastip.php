<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kurir Talangan
    |--------------------------------------------------------------------------
    |
    | Saat pemilik toko sedang mengantar order lain, order produk yang baru
    | boleh dilempar ke mitra lain sebagai kurir. Kurir MENALANGI harga barang
    | ke toko saat jemput, lalu menarik uang barang + ongkir dari pelanggan.
    |
    | Ongkir TIDAK dinegosiasi ulang — tetap memakai tarif per km toko, jadi
    | pelanggan bayar sama saja siapa pun pengantarnya.
    |
    */

    'kurir' => [

        // Master switch. false = order selalu eksklusif pemilik toko
        // (perilaku lama: pelanggan ditolak saat toko sibuk).
        'enabled' => env('JASTIP_KURIR_ENABLED', true),

        // Batas nominal barang yang boleh ditalangi kurir. Order dengan
        // total barang di atas ini TIDAK dilempar — risiko talangan terlalu
        // besar untuk kurir, pelanggan tetap menunggu pemilik toko.
        // Null = tanpa batas.
        'talangan_max' => env('JASTIP_KURIR_TALANGAN_MAX', 200_000),

        // Radius jemput: kurir harus berada maksimal sekian km dari toko.
        // Ongkos jemput kurir→toko tidak dibayar siapa pun, jadi radius
        // ketat mencegah kurir tekor.
        'radius_km' => env('JASTIP_KURIR_RADIUS_KM', 3),

        // Mitra yang belum punya koordinat (`zashas.lokasi_lat/lng`) di-SKIP
        // dari board kurir. Sengaja kebalikan dari BiddingService::filterRadius
        // yang meloloskan mitra tanpa lokasi — di sini jarak ke toko adalah
        // inti kelayakannya, bukan sekadar penyaring notifikasi.
        'wajib_punya_lokasi' => true,

        // Batas order boleh menggantung di `nego` + `kurir_dibuka_at` terisi
        // (menunggu kurir ambil) sebelum di-auto-batal oleh
        // `jastip:kurir-timeout` (bug-2, 18 Agustus 2026 — sebelumnya TIDAK
        // ADA timeout sama sekali, order bisa menggantung selamanya sampai
        // pelanggan batal manual).
        'timeout_menit' => env('JASTIP_KURIR_TIMEOUT_MENIT', 20),
    ],

];
