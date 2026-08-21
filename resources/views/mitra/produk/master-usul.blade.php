@extends($layout ?? 'layouts.mitra')

@section('title', 'Usul Produk Master — Zasha')
@section('page-title', 'Usul Produk Master')
@section('page-subtitle', 'Ajukan produk baru untuk ditinjau admin')

@section('content')
<section class="min-h-screen pb-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-accent-700 transition">Beranda</a>
            <span>/</span>
            <a href="{{ route($prefix.'.produk.index') }}" class="hover:text-accent-700 transition">Produk Saya</a>
            <span>/</span>
            <a href="{{ route($prefix.'.produk.create') }}" class="hover:text-accent-700 transition">Tambah Produk</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Usul Produk Master</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-accent-700 mb-1">{{ $toko->nama_toko }}</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Usul Produk Master Baru</h1>
            <p class="text-sm text-slate-500 mt-1">
                Belum ketemu di katalog master? Usulkan di sini — admin akan review dulu sebelum aktif.
                Sambil menunggu, kamu tetap bisa <a href="{{ route($prefix.'.produk.create') }}" class="text-accent-700 font-semibold hover:underline">tambahkan produk secara manual</a>.
            </p>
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

        <form method="POST" action="{{ route($prefix.'.produk.master.usul.store') }}" enctype="multipart/form-data"
              x-data="usulMerekPicker({{ Js::from($mereks->map(fn ($m) => ['id' => $m->id, 'nama' => $m->nama])) }}, '{{ route($prefix.'.produk.master.usul-merek') }}', '{{ route($prefix.'.produk.master.nama-mirip') }}')"
              class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-navy-800 mb-1">Nama Produk *</label>
                <input type="text" name="nama" required maxlength="200" x-model="nama" @blur="cekNamaMirip()"
                       placeholder="mis. Sabun Giv 100gr"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                <p x-show="namaMirip.length > 0" x-cloak class="text-xs text-amber-700 bg-amber-50 rounded-lg p-2 mt-1.5">
                    ⚠️ Sudah ada yang mirip: <span x-text="namaMirip.join(', ')"></span>. Yakin ini barang berbeda?
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-navy-800 mb-1">Barcode (opsional)</label>
                <input type="text" name="barcode" maxlength="64" value="{{ old('barcode') }}"
                       placeholder="EAN-13/UPC di kemasan, kosongkan kalau tidak ada"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-navy-800 mb-1">Merek</label>
                <div class="flex gap-2" x-show="!mode">
                    <select name="merek_id" x-model="merekId"
                            class="flex-1 px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                        <option value="">— Tanpa merek —</option>
                        <template x-for="m in mereks" :key="m.id">
                            <option :value="m.id" x-text="m.nama"></option>
                        </template>
                    </select>
                    <button type="button" @click="mode = 'usul'"
                            class="shrink-0 text-xs font-semibold text-accent-700 hover:underline whitespace-nowrap px-2">
                        + Usul Merek Baru
                    </button>
                </div>

                <div x-show="mode === 'usul'" x-cloak class="flex gap-2">
                    <input type="text" x-model="merekBaru" placeholder="Nama merek baru"
                           class="flex-1 px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                    <button type="button" @click="usulMerek()" :disabled="loadingMerek"
                            class="shrink-0 bg-accent-600 hover:bg-accent-700 disabled:opacity-50 text-white text-xs font-semibold px-4 rounded-xl transition">
                        <span x-show="!loadingMerek">Kirim Usul</span>
                        <span x-show="loadingMerek">...</span>
                    </button>
                    <button type="button" @click="mode = null; merekBaru = ''"
                            class="shrink-0 text-xs text-slate-500 hover:underline px-2">Batal</button>
                </div>
                <p x-show="merekPesan" x-cloak class="text-xs text-accent-700 mt-1" x-text="merekPesan"></p>
                <p class="text-xs text-slate-400 mt-1">Merek yang kamu usulkan sendiri baru bisa dipakai setelah disetujui admin — untuk produk ini, biarkan kosong dulu kalau belum disetujui.</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-navy-800 mb-1">Kategori</label>
                    <select name="produk_kategori_id"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                        <option value="">— Pilih —</option>
                        @foreach ($kategoris as $k)
                            <option value="{{ $k->id }}" @selected(old('produk_kategori_id') == $k->id)>{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-navy-800 mb-1">Satuan Dasar</label>
                    <select name="satuan_produk_id"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                        <option value="">— Pilih —</option>
                        @foreach ($satuans as $s)
                            <option value="{{ $s->id }}" @selected(old('satuan_produk_id') == $s->id)>{{ $s->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-navy-800 mb-1">Berat (gram)</label>
                    <input type="number" name="berat" min="0" value="{{ old('berat') }}"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-navy-800 mb-1">Isi per Satuan Grosir</label>
                    <input type="number" name="isi_per_satuan" min="1" value="{{ old('isi_per_satuan') }}"
                           placeholder="mis. 1 dus = 24"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-navy-800 mb-1">Harga Referensi (opsional)</label>
                <input type="number" name="harga_referensi" min="0" value="{{ old('harga_referensi') }}"
                       placeholder="mis. 12000"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                <p class="text-xs text-slate-400 mt-1">Bantu warung lain kasih estimasi harga wajar saat mereka pakai master ini — bukan harga jual yang dipaksa, tiap toko tetap bebas set harga sendiri.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-navy-800 mb-1">Deskripsi</label>
                <textarea name="deskripsi" rows="3" maxlength="1000"
                          class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">{{ old('deskripsi') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-navy-800 mb-1">Foto</label>
                <input type="file" name="foto" accept="image/*"
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-accent-50 file:text-accent-700 file:text-sm file:font-semibold hover:file:bg-accent-100">
                <p class="text-xs text-slate-400 mt-1">Foto ini akan dipakai bersama semua seller yang memakai master ini nanti.</p>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                        class="flex-1 bg-accent-600 hover:bg-accent-700 text-white text-sm font-semibold py-3 px-6 rounded-xl shadow-sm shadow-accent-600-20 transition">
                    Kirim Usulan
                </button>
                <a href="{{ route($prefix.'.produk.create') }}"
                   class="flex-1 text-center bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold py-3 px-6 rounded-xl transition">
                    Batal
                </a>
            </div>
        </form>
    </div>
</section>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('usulMerekPicker', (mereksAwal, usulMerekUrl, namaMiripUrl) => ({
        mereks: mereksAwal,
        merekId: '{{ old('merek_id') }}',
        mode: null,
        merekBaru: '',
        loadingMerek: false,
        merekPesan: '',

        // Sub-tugas 3.7 — peringatan lunak "nama mirip" (bukan blokir,
        // TETAP bisa submit). Dipanggil saat blur field nama, bukan tiap
        // keystroke, sama filosofi live(onBlur:true) versi admin Filament.
        nama: '{{ old('nama') }}',
        namaMirip: [],

        async cekNamaMirip() {
            const nama = this.nama.trim();
            if (nama.length < 3) {
                this.namaMirip = [];
                return;
            }

            try {
                const res = await fetch(namaMiripUrl + '?nama=' + encodeURIComponent(nama), {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.namaMirip = data.mirip ?? [];
            } catch (e) {
                this.namaMirip = [];
            }
        },

        async usulMerek() {
            const nama = this.merekBaru.trim();
            if (nama === '') return;

            this.loadingMerek = true;
            try {
                const res = await fetch(usulMerekUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ nama }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.merekPesan = data.message ?? 'Gagal mengirim usulan merek.';
                    return;
                }
                this.merekPesan = data.message;
                this.merekBaru = '';
                this.mode = null;
            } catch (e) {
                this.merekPesan = 'Gagal mengirim usulan merek, coba lagi.';
            } finally {
                this.loadingMerek = false;
            }
        },
    }));
});
</script>
@endsection
