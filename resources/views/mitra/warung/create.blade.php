@extends($layout ?? 'layouts.mitra')

@section('title', 'Tambah Warung — ' . ($prefix === 'seller' ? 'Zasha Seller' : 'Zasha Mitra'))
@section('page-title', 'Tambah Warung')
@section('page-subtitle', 'Cari warung yang sudah ada, atau buat baru')

@section('content')
<section class="min-h-screen pb-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-accent-700 transition">Beranda</a>
            <span>/</span>
            <a href="{{ route($prefix.'.warung.index') }}" class="hover:text-accent-700 transition">Kelola Warung</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Tambah Warung</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-accent-700 mb-1">{{ $toko->nama_toko }}</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Tambah Warung</h1>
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

        {{-- ============================================================
             STEP 1 — Cari warung dulu (Warung Master, 18 Agustus 2026).
             Mitra reseller, warung fisik yang SAMA tidak boleh jadi baris
             data baru — cari & pilih dulu sebelum "Buat Baru" di step 2.
             ============================================================ --}}
        <div x-data="warungSearch()" x-init="init()" class="mb-6">

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-1">
                    <div class="w-6 h-6 rounded-full bg-accent-600 text-white text-xs font-bold flex items-center justify-center">1</div>
                    <h2 class="text-sm font-bold text-navy-800">Cari Warung Dulu</h2>
                </div>
                <p class="text-xs text-slate-500 mb-4 ml-8">
                    Warung fisik yang sama tidak boleh didaftarkan dua kali. Ketik nama warung —
                    kalau sudah ada yang cocok (dalam radius 100m dari lokasi kamu), gabung ke situ saja.
                </p>

                <div class="ml-8 space-y-3">
                    <div class="relative">
                        <input type="text" x-model="nama" @@input.debounce.400ms="cari"
                               placeholder="Ketik nama warung, mis. Warung Bu Sri..."
                               class="w-full px-4 py-3 pr-10 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                        <div x-show="loading" class="absolute right-3.5 top-1/2 -translate-y-1/2" style="display:none;">
                            <svg class="animate-spin h-4 w-4 text-accent-600" fill="none" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
                                <path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                        </div>
                    </div>

                    <p x-show="!lokasiSiap" x-cloak class="text-xs text-amber-600">
                        ⚠️ Aktifkan lokasi HP/browser dulu supaya pencarian bisa membandingkan jarak.
                    </p>

                    {{-- Hasil pencarian --}}
                    <div x-show="nama.length > 0 && lokasiSiap" x-cloak class="space-y-2">
                        <template x-if="!loading && hasil.length === 0 && nama.length >= 2">
                            <p class="text-xs text-slate-400 py-2">Tidak ada warung yang cocok — lanjut ke "Buat Baru" di bawah.</p>
                        </template>

                        <template x-for="w in hasil" :key="w.id">
                            <div class="flex items-center justify-between gap-3 border border-slate-200 rounded-xl p-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-navy-800 truncate" x-text="w.nama"></p>
                                    <p class="text-xs text-slate-500 truncate" x-text="w.alamat || 'Alamat belum diisi'"></p>
                                </div>
                                <form method="POST" :action="joinUrl(w.id)" class="shrink-0">
                                    @csrf
                                    <button type="submit"
                                            class="text-xs font-semibold bg-accent-600 hover:bg-accent-700 text-white px-3 py-2 rounded-lg transition">
                                        Gabung
                                    </button>
                                </form>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- ========================================================
                 STEP 2 — Buat baru (form manual existing, tidak diubah
                 selain penomoran & sedikit teks pengantar).
                 ======================================================== --}}
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mt-4">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-6 h-6 rounded-full bg-slate-300 text-white text-xs font-bold flex items-center justify-center">2</div>
                    <h2 class="text-sm font-bold text-navy-800">Atau Buat Warung Baru</h2>
                </div>

                <form method="POST" action="{{ route($prefix.'.warung.store') }}" enctype="multipart/form-data" class="space-y-5 ml-8">
                    @csrf

                    {{-- Nama --}}
                    <div>
                        <label for="nama" class="block text-sm font-semibold text-navy-800 mb-1.5">
                            Nama Warung <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="nama" name="nama"
                               value="{{ old('nama') }}"
                               placeholder="cth. Warung Bu Sri Cabang Timur"
                               maxlength="150"
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('nama') border-red-400 @enderror">
                        @error('nama')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Deskripsi --}}
                    <div>
                        <label for="deskripsi" class="block text-sm font-semibold text-navy-800 mb-1.5">Deskripsi (opsional)</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000"
                                  placeholder="cth. Warung sembako lengkap, buka tiap hari..."
                                  class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('deskripsi') border-red-400 @enderror">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-slate-400">Tampil di halaman detail warung — app & web pelanggan.</p>
                    </div>

                    {{-- Foto Profil & Sampul --}}
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="foto" class="block text-sm font-semibold text-navy-800 mb-1.5">Foto Profil (opsional)</label>
                            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                                   class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-accent-50 file:text-accent-700 hover:file:bg-accent-100 @error('foto') border-red-400 @enderror">
                            @error('foto')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="sampul" class="block text-sm font-semibold text-navy-800 mb-1.5">Foto Sampul (opsional)</label>
                            <input type="file" id="sampul" name="sampul" accept="image/jpeg,image/png,image/webp"
                                   class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-accent-50 file:text-accent-700 hover:file:bg-accent-100 @error('sampul') border-red-400 @enderror">
                            @error('sampul')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-slate-400">Header besar di halaman detail warung.</p>
                        </div>
                    </div>

                    {{-- Lokasi (map picker, wajib) --}}
                    <x-alamat-input
                        name="alamat"
                        label="Lokasi Warung"
                        lat-name="lat"
                        lng-name="lng"
                        :value="old('alamat')"
                        :lat="old('lat')"
                        :lng="old('lng')"
                        placeholder="Ketik alamat warung atau pilih di peta..."
                        required
                    />
                    @error('lat')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    @error('lng')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    {{-- Jam operasional --}}
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="jam_buka" class="block text-sm font-semibold text-navy-800 mb-1.5">Jam Buka (opsional)</label>
                            <input type="time" id="jam_buka" name="jam_buka"
                                   value="{{ old('jam_buka') }}"
                                   class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('jam_buka') border-red-400 @enderror">
                            @error('jam_buka')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jam_tutup" class="block text-sm font-semibold text-navy-800 mb-1.5">Jam Tutup (opsional)</label>
                            <input type="time" id="jam_tutup" name="jam_tutup"
                                   value="{{ old('jam_tutup') }}"
                                   class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('jam_tutup') border-red-400 @enderror">
                            @error('jam_tutup')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 -mt-3">Kosongkan keduanya jika warung buka 24 jam.</p>

                    {{-- Status aktif --}}
                    <div>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', true))
                                   class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                            <span class="text-sm font-semibold text-navy-800">Warung Aktif</span>
                        </label>
                        <p class="mt-1 text-xs text-slate-400">Kalau dimatikan, warung ini tidak bisa dipilih sebagai asal produk baru.</p>
                    </div>

                    {{-- Tombol aksi --}}
                    <div class="flex items-center gap-3 pt-1">
                        <button type="submit"
                                class="flex-1 bg-accent-600 hover:bg-accent-700 text-white text-sm font-semibold py-3 px-6 rounded-xl shadow-sm shadow-accent-600-20 transition">
                            Simpan Warung Baru
                        </button>
                        <a href="{{ route($prefix.'.warung.index') }}"
                           class="flex-1 text-center bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold py-3 px-6 rounded-xl transition">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

    </div>
</section>

@push('scripts')
<script>
function warungSearch() {
    return {
        nama: '',
        hasil: [],
        loading: false,
        lokasiSiap: false,
        lat: null,
        lng: null,

        init() {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.lat = pos.coords.latitude;
                    this.lng = pos.coords.longitude;
                    this.lokasiSiap = true;
                },
                () => { this.lokasiSiap = false; }
            );
        },

        async cari() {
            if (this.nama.trim().length < 2 || !this.lokasiSiap) {
                this.hasil = [];
                return;
            }
            this.loading = true;
            try {
                const params = new URLSearchParams({ nama: this.nama, lat: this.lat, lng: this.lng });
                const res = await fetch('{{ route($prefix.'.warung.search') }}?' + params.toString(), {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.hasil = data.warungs || [];
            } catch (e) {
                this.hasil = [];
            } finally {
                this.loading = false;
            }
        },

        // Route Laravel domain-aware (mitra.zasha.online tanpa prefix /mitra
        // di production, /mitra/... di local dev) — tidak bisa di-generate
        // per-item di server (id dinamis dari hasil pencarian JS), jadi
        // ambil template URL dari route() sekali (pakai placeholder angka
        // yang mustahil jadi ID asli), lalu substitusi id sungguhan di JS.
        joinUrlTemplate: '{{ route($prefix.'.warung.join', ['id' => '999999999']) }}',
        joinUrl(id) {
            return this.joinUrlTemplate.replace('999999999', id);
        },
    };
}
</script>
@endpush
@endsection
