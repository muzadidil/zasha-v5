@extends($layout ?? 'layouts.mitra')

@section('title', 'Import Produk — Zasha Mitra')

@section('content')
<section class="min-h-screen pb-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-emerald-700 transition">Beranda</a>
            <span>/</span>
            <a href="{{ route($prefix.'.produk.index') }}" class="hover:text-emerald-700 transition">Produk Saya</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Import Produk</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700 mb-1">{{ $toko->nama_toko }}</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Import Produk dari Excel</h1>
            <p class="text-sm text-slate-500 mt-1">Tambahkan banyak produk sekaligus tanpa input manual satu-satu.</p>
        </div>

        {{-- Validation errors --}}
        @if ($errors->any())
            <div class="bg-red-50 border-l-4 border-red-500 rounded-xl p-4 mb-5 text-red-800 text-sm">
                <p class="font-semibold mb-1">Perbaiki kesalahan berikut:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Baris yang dilewati saat import terakhir --}}
        @if (session('import_errors') && count(session('import_errors')) > 0)
            <div class="bg-amber-50 border-l-4 border-amber-500 rounded-xl p-4 mb-5 text-amber-800 text-sm">
                <p class="font-semibold mb-1">Baris yang dilewati:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach (session('import_errors') as $baris => $pesan)
                        <li>Baris {{ $baris }}: {{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Step 1: unduh template --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mb-5">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-50 text-emerald-700 font-bold flex items-center justify-center shrink-0">1</div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-900 mb-1">Unduh template Excel</h2>
                    <p class="text-xs text-slate-500 mb-3">
                        Isi kolom <strong>nama_produk, deskripsi, kategori, satuan, harga, stok</strong>.
                        Kolom kategori &amp; satuan bebas diisi teks (dicocokkan otomatis).
                        Kolom <strong>harga</strong> dan <strong>stok</strong> harus diisi angka polos tanpa
                        "Rp", titik, atau koma (contoh: <strong>15000</strong>, bukan Rp 15.000).
                    </p>
                    <p class="text-xs text-slate-500 mb-3">
                        Kolom tambahan (opsional): <strong>warung_asal</strong> — nama warung asal produk
                        (kosongkan kalau tidak pakai warung). <strong>boleh_kurir_lain</strong> — isi
                        "ya"/"tidak" (default ya kalau kosong). <strong>harga_promo</strong> — angka polos,
                        kosongkan kalau produk tidak sedang promo. <strong>ongkir_mode</strong> —
                        "normal"/"gratis"/"potongan" (default normal). <strong>ongkir_potongan_persen</strong>
                        — angka 1-99, cuma dipakai kalau ongkir_mode diisi "potongan".
                    </p>
                    <a href="{{ route($prefix.'.produk.import.template') }}"
                       class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 12m0 0l4.5-4.5M12 12V3"/></svg>
                        Unduh Template
                    </a>
                </div>
            </div>
        </div>

        {{-- Step 2: upload --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-50 text-emerald-700 font-bold flex items-center justify-center shrink-0">2</div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-900 mb-1">Upload file yang sudah diisi</h2>
                    <p class="text-xs text-slate-500 mb-4">Format .xlsx atau .xls — maksimal 5 MB.</p>

                    <form method="POST" action="{{ route($prefix.'.produk.import.store') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="file" accept=".xlsx,.xls" required
                               class="block w-full text-sm text-slate-700 mb-4
                                      file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0
                                      file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700
                                      hover:file:bg-emerald-100">
                        @error('file')
                            <p class="mt-1 mb-3 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <div class="flex items-center gap-3">
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition">
                                Import Produk
                            </button>
                            <a href="{{ route($prefix.'.produk.index') }}" class="text-sm text-slate-500 hover:text-slate-700 transition">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Step 3: foto (opsional, setelah produk berhasil dibuat) --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mt-5">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-500 font-bold flex items-center justify-center shrink-0">3</div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-900 mb-1">Tambahkan foto (opsional)</h2>
                    <p class="text-xs text-slate-500 mb-3">
                        Excel tidak bisa membawa gambar. Setelah produk berhasil diimpor, pasang foto
                        banyak produk sekaligus lewat halaman terpisah — nama file foto harus persis
                        sama dengan nama produk.
                    </p>
                    <a href="{{ route($prefix.'.produk.foto.massal.form') }}"
                       class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold px-4 py-2.5 rounded-lg transition">
                        Upload Foto Massal
                    </a>
                </div>
            </div>
        </div>

    </div>
</section>
@endsection
