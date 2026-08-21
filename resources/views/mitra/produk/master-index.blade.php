@extends($layout ?? 'layouts.mitra')

@section('title', 'Produk Master — Zasha')
@section('page-title', 'Produk Master')
@section('page-subtitle', 'Katalog produk siap pakai dari Zasha')

@section('content')
<section class="min-h-screen pb-12">
    <div class="{{ $layout === 'layouts.seller' ? '' : 'max-w-4xl mx-auto' }} px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-accent-700 transition">Beranda</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Produk Master</span>
        </nav>

        {{-- Header --}}
        <div class="flex items-center justify-between mb-6 gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-accent-700 mb-1">{{ $toko->nama_toko }}</p>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Produk Master</h1>
            </div>
            <a href="{{ route($prefix.'.produk.master.usul.form') }}"
               class="inline-flex items-center gap-1.5 bg-accent-600 hover:bg-accent-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition shrink-0">
                <x-zicon name="plus" class="w-4 h-4"/>
                Usul Produk Master
            </a>
        </div>

        @if (session('success'))
            <div class="flex items-start gap-3 bg-accent-50 border-l-4 border-accent-500 rounded-xl p-4 mb-5 text-accent-800 text-sm">
                <x-zicon name="check-circle" class="w-5 h-5 mt-0.5 shrink-0"/>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Riwayat usulan saya --}}
        <div class="mb-8">
            <h2 class="text-sm font-bold text-navy-800 mb-3">Riwayat Usulan Saya</h2>

            @if ($riwayat->isEmpty())
                <div class="bg-white rounded-xl ring-1 ring-slate-200 p-6 text-center text-sm text-slate-500">
                    Kamu belum pernah usul Produk Master.
                </div>
            @else
                <div class="space-y-2">
                    @foreach ($riwayat as $r)
                        <div class="bg-white rounded-xl ring-1 ring-slate-200 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-navy-800 truncate">{{ $r->nama }}</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Diusulkan {{ $r->created_at->diffForHumans() }}</p>
                                </div>
                                <span @class([
                                    'shrink-0 text-xs font-semibold px-2.5 py-1 rounded-full',
                                    'bg-accent-50 text-accent-700' => $r->status === 'approved',
                                    'bg-amber-50 text-amber-700'     => $r->status === 'pending',
                                    'bg-red-50 text-red-700'         => $r->status === 'rejected',
                                ])>
                                    {{ ucfirst($r->status) }}
                                </span>
                            </div>
                            @if ($r->status === 'rejected' && $r->rejected_reason)
                                <p class="text-xs text-red-600 mt-2 bg-red-50 rounded-lg p-2">Alasan ditolak: {{ $r->rejected_reason }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Katalog --}}
        <div x-data="produkMasterMassal('{{ route($prefix.'.produk.master.pakai-massal') }}', @js($katalog->map(fn ($m) => ['id' => $m->id, 'nama' => $m->nama, 'harga' => $m->harga_referensi])->values()))">
            <h2 class="text-sm font-bold text-navy-800 mb-3">Katalog Produk Master</h2>

            <form method="GET" class="space-y-2 mb-4">
                <div class="relative">
                    <x-zicon name="magnifying-glass" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"/>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau merek..."
                           class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                </div>
                <div class="flex gap-2 flex-wrap">
                    {{-- Filter kategori — combobox yang bisa DIKETIK (permintaan user
                         21 Agustus 2026, minta seperti Filament). Kategori ada ratusan,
                         <select> biasa terlalu panjang untuk dicari. Seluruh daftar
                         sudah tersedia di $kategoris, jadi penyaringan dikerjakan di
                         sisi klien — tanpa request tambahan ke server. --}}
                    <div x-data="kategoriCombo(@js($kategoris->map(fn ($k) => ['id' => (string) $k->id, 'nama' => $k->nama])->values()), '{{ (string) $kategoriId }}')"
                         @keydown.escape.window="buka = false"
                         class="relative flex-1 min-w-[8rem]">

                        <input type="hidden" name="kategori" :value="terpilih">

                        <button type="button" @click="bukaTutup()"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs text-left focus:border-accent-500 outline-none">
                            <span class="truncate" x-text="labelTerpilih"></span>
                            <span class="flex items-center gap-1 shrink-0 text-slate-400">
                                <span x-show="terpilih !== ''" @click.stop="pilih('')"
                                      class="hover:text-slate-600 px-0.5">&times;</span>
                                <span>&#9662;</span>
                            </span>
                        </button>

                        <div x-show="buka" x-cloak @click.outside="buka = false"
                             class="absolute z-20 mt-1 w-full bg-white rounded-lg border border-slate-200 shadow-lg">
                            <input type="text" x-model="cari" x-ref="kotakCari"
                                   placeholder="Ketik untuk mencari..."
                                   class="w-full px-3 py-2 text-xs border-b border-slate-200 outline-none">
                            <ul class="max-h-56 overflow-y-auto py-1">
                                <li>
                                    <button type="button" @click="pilih('')"
                                            class="w-full text-left px-3 py-2 text-xs hover:bg-slate-100">Semua Kategori</button>
                                </li>
                                <template x-for="item in hasil" :key="item.id">
                                    <li>
                                        <button type="button" @click="pilih(item.id)"
                                                class="w-full text-left px-3 py-2 text-xs hover:bg-slate-100"
                                                :class="item.id === terpilih ? 'font-semibold text-accent-700' : ''"
                                                x-text="item.nama"></button>
                                    </li>
                                </template>
                                <li x-show="hasil.length === 0"
                                    class="px-3 py-2 text-xs text-slate-400">Tidak ada kategori yang cocok.</li>
                            </ul>
                        </div>
                    </div>
                    <select name="merek" onchange="this.form.submit()"
                            class="flex-1 min-w-[8rem] px-3 py-2 rounded-lg border border-slate-200 text-xs focus:border-accent-500 outline-none">
                        <option value="">Semua Merek</option>
                        @foreach ($mereks as $m)
                            <option value="{{ $m->id }}" @selected((string) $merekId === (string) $m->id)>{{ $m->nama }}</option>
                        @endforeach
                    </select>
                    <select name="sort" onchange="this.form.submit()"
                            class="flex-1 min-w-[8rem] px-3 py-2 rounded-lg border border-slate-200 text-xs focus:border-accent-500 outline-none">
                        <option value="nama" @selected($sort === 'nama')>Urutkan: Nama A-Z</option>
                        <option value="merek" @selected($sort === 'merek')>Urutkan: Merek</option>
                        <option value="kategori" @selected($sort === 'kategori')>Urutkan: Kategori</option>
                    </select>
                    {{-- Jumlah baris per halaman — permintaan user 21 Agustus 2026.
                         Sengaja di dalam form filter yang sama supaya q/kategori/
                         merek/sort ikut terbawa saat pilihan ini diganti. --}}
                    <select name="per_page" onchange="this.form.submit()"
                            class="flex-1 min-w-[8rem] px-3 py-2 rounded-lg border border-slate-200 text-xs focus:border-accent-500 outline-none">
                        @foreach ($perPageOptions as $opt)
                            <option value="{{ $opt }}" @selected($perPage === $opt)>Tampilkan: {{ $opt }} baris</option>
                        @endforeach
                        <option value="{{ $perPageSemua }}" @selected($perPage === $perPageSemua)>Tampilkan: Semua</option>
                    </select>
                </div>
            </form>

            @if ($katalog->isEmpty())
                <div class="bg-white rounded-xl ring-1 ring-slate-200 p-8 text-center">
                    <p class="text-sm text-slate-500">
                        @if ($q !== '' || $kategoriId || $merekId)
                            Tidak ada Produk Master yang cocok dengan filter ini.
                        @else
                            Belum ada Produk Master yang disetujui. Jadi yang pertama usul!
                        @endif
                    </p>
                </div>
            @else
                <div class="flex items-center justify-between mb-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 cursor-pointer">
                        <input type="checkbox"
                               class="w-4 h-4 rounded border-slate-300 text-accent-600 focus:ring-accent-500"
                               :checked="semuaTerpilih"
                               @change="$event.target.checked ? pilihSemua() : batalSemuaHalamanIni()">
                        Pilih semua di halaman ini ({{ $katalog->count() }} produk)
                    </label>
                    @if ($katalog->hasPages())
                        <span class="text-[11px] text-slate-400">Filter cocok {{ $katalog->total() }} produk di {{ $katalog->lastPage() }} halaman — checklist ini cuma pilih yang tampil di halaman ini.</span>
                    @endif
                </div>

                <div class="grid sm:grid-cols-2 gap-3 pb-20">
                    @foreach ($katalog as $m)
                        <label class="bg-white rounded-xl ring-1 ring-slate-200 p-4 flex items-center gap-3 cursor-pointer transition"
                               :class="dipilih[{{ $m->id }}] ? 'ring-2 ring-accent-500 bg-accent-50-40' : ''">
                            <input type="checkbox"
                                   class="w-4 h-4 rounded border-slate-300 text-accent-600 focus:ring-accent-500 shrink-0"
                                   :checked="!!dipilih[{{ $m->id }}]"
                                   @change="toggle({{ $m->id }}, $event.target.checked, {
                                        nama: @js($m->nama),
                                        harga: {{ $m->harga_referensi ?? 'null' }},
                                   })">
                            @if ($m->foto_url)
                                <img src="{{ $m->foto_url }}" class="w-12 h-12 rounded-lg object-cover bg-slate-100 shrink-0">
                            @else
                                <div class="w-12 h-12 rounded-lg bg-slate-100 shrink-0"></div>
                            @endif
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-navy-800 truncate">{{ $m->nama }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ collect([$m->merek?->nama, $m->produkKategori?->nama])->filter()->implode(' · ') ?: '—' }}</p>
                                @if ($m->harga_referensi)
                                    <p class="text-xs text-accent-700 font-semibold mt-0.5">Harga referensi: Rp {{ number_format($m->harga_referensi, 0, ',', '.') }}</p>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>

                <div class="mt-4 space-y-2">
                    <p class="text-xs text-slate-500">
                        Menampilkan {{ number_format($katalog->count(), 0, ',', '.') }}
                        dari {{ number_format($katalog->total(), 0, ',', '.') }} produk
                    </p>
                    {{ $katalog->onEachSide(1)->links() }}
                </div>
            @endif

            {{-- Toolbar sticky bulk-select --}}
            <div x-show="jumlah > 0" x-cloak
                 class="fixed bottom-0 left-0 right-0 z-30 bg-white border-t border-slate-200 shadow-lg px-4 py-3">
                <div class="{{ $layout === 'layouts.seller' ? '' : 'max-w-4xl mx-auto' }} flex items-center justify-between gap-3">
                    <span class="text-sm font-semibold text-navy-800" x-text="jumlah + ' dipilih'"></span>
                    <div class="flex gap-2">
                        <button type="button" @click="reset()" class="text-xs font-semibold text-slate-500 px-3 py-2">Batal</button>
                        <button type="button" @click="bukaModal()"
                                class="bg-accent-600 hover:bg-accent-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition">
                            Tambah ke Warung
                        </button>
                    </div>
                </div>
            </div>

            {{-- Modal isi warung tujuan + harga+stok per baris --}}
            <div x-show="modalTerbuka" x-cloak
                 class="fixed inset-0 z-40 bg-black/40 flex items-end sm:items-center justify-center p-0 sm:p-4">
                <div @click.outside="modalTerbuka = false"
                     class="bg-white rounded-t-2xl sm:rounded-2xl w-full sm:max-w-lg max-h-[85vh] flex flex-col">
                    <div class="p-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                        <h3 class="text-sm font-bold text-navy-800">Tambah ke Warung</h3>
                        <button type="button" @click="modalTerbuka = false" class="text-slate-400"><x-zicon name="x-mark" class="w-5 h-5"/></button>
                    </div>

                    <form :action="pakaiMassalUrl" method="POST" class="overflow-y-auto p-4 space-y-3"
                          @submit="mengirim = true">
                        @csrf

                        {{-- Warung tetap (lokasi fisik) — 1 pilihan berlaku untuk
                             SEMUA produk yang dicentang, toko bisa punya banyak
                             warung berbeda lokasi. --}}
                        <div>
                            <label class="text-[10px] text-slate-500">Warung Tujuan</label>
                            @if ($toko->warungs->isEmpty())
                                <p class="text-xs text-red-600 mt-1">Toko belum punya warung. Buat warung dulu di menu Kelola Warung sebelum menambah produk.</p>
                            @else
                                <select name="warung_id" required
                                        class="w-full px-2 py-1.5 rounded-lg border border-slate-200 text-sm">
                                    <option value="">— Pilih warung —</option>
                                    @foreach ($toko->warungs as $w)
                                        <option value="{{ $w->id }}">{{ $w->nama }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <template x-for="(item, id) in dipilih" :key="id">
                            <div class="bg-slate-50 rounded-xl p-3">
                                <p class="text-xs font-semibold text-navy-800 mb-2" x-text="item.nama"></p>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="text-[10px] text-slate-500">Harga</label>
                                        <input type="number" min="0" required
                                               :name="'items['+id+'][harga]'" x-model.number="item.harga"
                                               class="w-full px-2 py-1.5 rounded-lg border border-slate-200 text-sm">
                                    </div>
                                    <div>
                                        <label class="text-[10px] text-slate-500">Stok</label>
                                        <input type="number" min="0" required
                                               :name="'items['+id+'][stok]'" x-model.number="item.stok"
                                               class="w-full px-2 py-1.5 rounded-lg border border-slate-200 text-sm">
                                    </div>
                                </div>
                                <input type="hidden" :name="'items['+id+'][id]'" :value="id">
                            </div>
                        </template>

                        <button type="submit"
                                :disabled="mengirim || {{ $toko->warungs->isEmpty() ? 'true' : 'false' }}"
                                class="w-full bg-accent-600 hover:bg-accent-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-semibold py-2.5 rounded-lg shadow-sm transition">
                            <span x-show="!mengirim">Tambah <span x-text="jumlah"></span> Produk ke Warung</span>
                            <span x-show="mengirim" x-cloak>Menambahkan...</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
/**
 * Combobox kategori yang bisa diketik — pengganti <select> panjang.
 * Penyaringan murni di klien; daftar kategori sudah ikut dirender server.
 */
function kategoriCombo(items, terpilihAwal) {
    return {
        items,
        terpilih: terpilihAwal,
        cari: '',
        buka: false,
        get labelTerpilih() {
            const k = this.items.find(i => i.id === this.terpilih);
            return k ? k.nama : 'Semua Kategori';
        },
        get hasil() {
            const q = this.cari.trim().toLowerCase();
            return q === ''
                ? this.items
                : this.items.filter(i => i.nama.toLowerCase().includes(q));
        },
        bukaTutup() {
            this.buka = ! this.buka;
            if (this.buka) {
                this.cari = '';
                this.$nextTick(() => this.$refs.kotakCari?.focus());
            }
        },
        // Submit form filter begitu kategori dipilih — perilaku sama seperti
        // onchange di <select> merek/sort supaya konsisten.
        pilih(id) {
            this.terpilih = id;
            this.buka = false;
            this.$nextTick(() => this.$el.closest('form').submit());
        },
    };
}

function produkMasterMassal(pakaiMassalUrl, halamanIni) {
    return {
        pakaiMassalUrl,
        halamanIni,
        dipilih: {},
        modalTerbuka: false,
        // Guard klik dobel/submit ganda (laporan user 21 Agustus 2026: submit
        // 2x bikin produk sama ke-insert 2x dari Produk Master). Cuma penanda
        // UI — guard SEBENARNYA ada di backend (ProdukMasterWebController::
        // pakaiMassal()), ini supaya user juga tidak bisa iseng klik lagi
        // SEBELUM redirect selesai.
        mengirim: false,
        get jumlah() {
            return Object.keys(this.dipilih).length;
        },
        // Semua produk di HALAMAN INI sudah tercentang — dipakai checkbox
        // "Pilih semua di halaman ini" supaya reflect balik kalau user
        // sempat uncheck satu-satu manual setelah pilih semua.
        get semuaTerpilih() {
            return this.halamanIni.length > 0
                && this.halamanIni.every(p => !!this.dipilih[p.id]);
        },
        toggle(id, checked, data) {
            if (checked) {
                this.dipilih[id] = { nama: data.nama, harga: data.harga, stok: 5 };
            } else {
                delete this.dipilih[id];
            }
        },
        // Cuma pilih produk yang tampil di HALAMAN INI (setelah filter +
        // pagination) — kalau hasil filter lebih dari 1 halaman, ulangi di
        // halaman berikutnya (dipilih tetap kesimpan lintas halaman).
        pilihSemua() {
            this.halamanIni.forEach(p => {
                this.dipilih[p.id] = { nama: p.nama, harga: p.harga, stok: 5 };
            });
        },
        // Cuma lepas centang produk di HALAMAN INI — beda dari reset() yang
        // hapus SEMUA pilihan termasuk dari halaman lain.
        batalSemuaHalamanIni() {
            this.halamanIni.forEach(p => { delete this.dipilih[p.id]; });
        },
        bukaModal() {
            this.modalTerbuka = true;
        },
        reset() {
            this.dipilih = {};
            this.modalTerbuka = false;
            document.querySelectorAll('input[type=checkbox]').forEach(c => c.checked = false);
        },
    };
}
</script>
@endsection
