@extends($layout ?? 'layouts.mitra')

@section('title', 'Upload Foto Massal — ' . ($prefix === 'seller' ? 'Zasha Seller' : 'Zasha Mitra'))
@section('page-title', 'Foto Massal')
@section('page-subtitle', 'Unggah banyak foto produk sekaligus')

@section('content')
<section class="min-h-screen pb-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-accent-700 transition">Beranda</a>
            <span>/</span>
            <a href="{{ route($prefix.'.produk.index') }}" class="hover:text-accent-700 transition">Produk Saya</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Upload Foto Massal</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-accent-700 mb-1">{{ $toko->nama_toko }}</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Upload Foto Massal</h1>
            <p class="text-sm text-slate-500 mt-1">Pasang foto ke banyak produk sekaligus tanpa edit satu-satu.</p>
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

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="flex items-start gap-3 bg-accent-50 border-l-4 border-accent-500 rounded-xl p-4 mb-5 text-accent-800 text-sm">
                <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('warning'))
            <div class="flex items-start gap-3 bg-amber-50 border-l-4 border-amber-500 rounded-xl p-4 mb-5 text-amber-800 text-sm">
                <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        {{-- File yang gagal dicocokkan saat upload terakhir --}}
        @if (session('foto_errors') && count(session('foto_errors')) > 0)
            <div class="bg-amber-50 border-l-4 border-amber-500 rounded-xl p-4 mb-5 text-amber-800 text-sm">
                <p class="font-semibold mb-1">File yang dilewati:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach (session('foto_errors') as $namaFile => $pesan)
                        <li>{{ $namaFile }}: {{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Step 1: cara penamaan file --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mb-5">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-accent-50 text-accent-700 font-bold flex items-center justify-center shrink-0">1</div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-900 mb-1">Beri nama file PERSIS nama produk</h2>
                    <p class="text-xs text-slate-500 mb-2">
                        Sistem cocokkan tiap foto ke produk berdasarkan <strong>nama file (tanpa ekstensi)</strong>
                        yang harus sama persis dengan <strong>nama produk</strong> (besar/kecil huruf tidak masalah).
                        Contoh: produk <strong>"Kopi Susu Gula Aren"</strong> → nama file
                        <strong>"Kopi Susu Gula Aren.jpg"</strong>.
                    </p>
                    <p class="text-xs text-slate-500">
                        Format JPG/PNG/WebP, maks 2 MB per foto, maksimal 50 foto per upload.
                    </p>
                </div>
            </div>
        </div>

        {{-- Step 1b: daftar produk yang belum ada foto (bantu cek nama persis) --}}
        @if ($tanpaFoto->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mb-5">
                <h2 class="text-sm font-bold text-slate-900 mb-2">
                    Produk belum ada foto ({{ $tanpaFoto->count() }})
                </h2>
                <p class="text-xs text-slate-500 mb-3">Salin nama persis dari daftar ini untuk nama file foto.</p>
                <div class="max-h-48 overflow-y-auto space-y-1">
                    @foreach ($tanpaFoto as $nama)
                        <p class="text-sm text-slate-700 bg-slate-50 rounded-lg px-3 py-1.5">{{ $nama }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Step 2: upload --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6" x-data="fotoMassalUpload()">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-accent-50 text-accent-700 font-bold flex items-center justify-center shrink-0">2</div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-900 mb-1">Pilih atau seret banyak foto sekaligus</h2>
                    <p class="text-xs text-slate-500 mb-4">Bisa pilih banyak file langsung dari galeri/file explorer.</p>

                    <form method="POST" action="{{ route($prefix.'.produk.foto.massal.store') }}" enctype="multipart/form-data">
                        @csrf

                        <label
                            @@dragover.prevent="dragging = true"
                            @@dragleave.prevent="dragging = false"
                            @@drop.prevent="handleDrop($event)"
                            :class="dragging ? 'border-accent-500 bg-accent-50' : 'border-slate-200'"
                            class="flex flex-col items-center justify-center gap-2 border-2 border-dashed rounded-xl p-8 cursor-pointer transition text-center">
                            <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l-3.75 3.75M12 9.75l3.75 3.75M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z"/></svg>
                            <span class="text-sm font-semibold text-slate-700">Seret foto ke sini, atau klik untuk pilih file</span>
                            <span class="text-xs text-slate-400" x-show="files.length === 0">Belum ada foto dipilih</span>
                            <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple
                                   class="hidden" @@change="handleSelect($event)">
                        </label>
                        @error('fotos')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @error('fotos.*')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        {{-- Preview daftar file terpilih --}}
                        <div x-show="files.length > 0" x-cloak class="mt-4 space-y-1.5 max-h-56 overflow-y-auto">
                            <template x-for="(file, idx) in files" :key="idx">
                                <div class="flex items-center justify-between bg-slate-50 rounded-lg px-3 py-2 text-sm">
                                    <span class="truncate text-slate-700" x-text="file.name"></span>
                                    <span class="text-xs text-slate-400 shrink-0 ml-2" x-text="(file.size / 1024).toFixed(0) + ' KB'"></span>
                                </div>
                            </template>
                        </div>

                        <p class="mt-3 text-xs" :class="files.length > 50 ? 'text-red-600 font-semibold' : 'text-slate-500'">
                            <span x-text="files.length"></span> / 50 foto dipilih
                        </p>

                        <div class="flex items-center gap-3 mt-4">
                            <button type="submit"
                                    :disabled="files.length === 0 || files.length > 50"
                                    class="inline-flex items-center gap-1.5 bg-accent-600 hover:bg-accent-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition">
                                Upload &amp; Pasang Foto
                            </button>
                            <a href="{{ route($prefix.'.produk.index') }}" class="text-sm text-slate-500 hover:text-slate-700 transition">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</section>

@push('scripts')
<script>
    function fotoMassalUpload() {
        return {
            dragging: false,
            files: [],

            handleSelect(e) {
                this.setFiles(e.target.files);
            },

            handleDrop(e) {
                this.dragging = false;
                const input = this.$el.querySelector('input[type=file]');
                input.files = e.dataTransfer.files;
                this.setFiles(e.dataTransfer.files);
            },

            setFiles(fileList) {
                this.files = Array.from(fileList);
            },
        };
    }
</script>
@endpush
@endsection
