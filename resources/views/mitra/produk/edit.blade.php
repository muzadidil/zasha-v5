@extends($layout ?? 'layouts.mitra')

@section('title', 'Edit Produk — ' . ($prefix === 'seller' ? 'Zasha Seller' : 'Zasha Mitra'))
@section('page-title', 'Edit Produk')
@section('page-subtitle', 'Perbarui harga, stok, dan detail produk')

@section('content')
<section class="min-h-screen pb-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-accent-700 transition">Beranda</a>
            <span>/</span>
            <a href="{{ route($prefix.'.produk.index') }}" class="hover:text-accent-700 transition">Produk Saya</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Edit Produk</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-accent-700 mb-1">{{ $toko->nama_toko }}</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Edit Produk</h1>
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

        {{-- Form --}}
        <form method="POST" action="{{ route($prefix.'.produk.update', $produk->id) }}" enctype="multipart/form-data"
              x-data="{
                  ongkirMode: '{{ old('ongkir_mode', $produk->ongkir_mode ?? 'normal') }}',
                  isPromo: {{ old('is_promo', $produk->is_promo) ? 'true' : 'false' }},
              }">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-5">

                {{-- Nama --}}
                <div>
                    <label for="nama" class="block text-sm font-semibold text-navy-800 mb-1.5">
                        Nama Produk <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="nama" name="nama"
                           value="{{ old('nama', $produk->nama) }}"
                           placeholder="cth. Nasi Padang Ayam"
                           maxlength="200"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('nama') border-red-400 @enderror">
                    @error('nama')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Kategori --}}
                <div x-data="{ kategoriId: '{{ old('produk_kategori_id', $produk->produk_kategori_id) }}', kategoris: {{ $kategoris->map(fn ($k) => ['id' => (string) $k->id, 'tampilkan_dimensi' => (bool) $k->tampilkan_dimensi, 'tampilkan_sifat_barang' => (bool) $k->tampilkan_sifat_barang])->values()->toJson() }} }">
                    <label for="produk_kategori_id" class="block text-sm font-semibold text-navy-800 mb-1.5">Kategori</label>
                    <select id="produk_kategori_id" name="produk_kategori_id" x-model="kategoriId"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('produk_kategori_id') border-red-400 @enderror">
                        <option value="">— Pilih kategori —</option>
                        @foreach ($kategoris as $kategori)
                            <option value="{{ $kategori->id }}" @selected((string) old('produk_kategori_id', $produk->produk_kategori_id) === (string) $kategori->id)>{{ $kategori->nama }}</option>
                        @endforeach
                    </select>
                    @error('produk_kategori_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    {{-- Dimensi & Sifat Barang — kategori-driven (sub-tugas 3.16), murni info operasional driver --}}
                    <div x-show="kategoris.find(k => k.id === kategoriId)?.tampilkan_dimensi" x-cloak class="mt-4 grid grid-cols-3 gap-3">
                        <div>
                            <label for="panjang" class="block text-xs font-semibold text-navy-800 mb-1.5">Panjang (cm)</label>
                            <input type="number" id="panjang" name="panjang" value="{{ old('panjang', $produk->panjang) }}" min="0" step="0.1"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('panjang') border-red-400 @enderror">
                            @error('panjang')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="lebar" class="block text-xs font-semibold text-navy-800 mb-1.5">Lebar (cm)</label>
                            <input type="number" id="lebar" name="lebar" value="{{ old('lebar', $produk->lebar) }}" min="0" step="0.1"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('lebar') border-red-400 @enderror">
                            @error('lebar')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="tinggi" class="block text-xs font-semibold text-navy-800 mb-1.5">Tinggi (cm)</label>
                            <input type="number" id="tinggi" name="tinggi" value="{{ old('tinggi', $produk->tinggi) }}" min="0" step="0.1"
                                   class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('tinggi') border-red-400 @enderror">
                            @error('tinggi')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div x-show="kategoris.find(k => k.id === kategoriId)?.tampilkan_sifat_barang" x-cloak class="mt-4 space-y-2">
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="mudah_pecah" value="1" @checked(old('mudah_pecah', $produk->mudah_pecah))
                                   class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                            <span class="text-sm text-slate-700">⚠️ Mudah Pecah</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="makhluk_hidup" value="1" @checked(old('makhluk_hidup', $produk->makhluk_hidup))
                                   class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                            <span class="text-sm text-slate-700">🌱 Makhluk Hidup (Hewan/Tumbuhan)</span>
                        </label>
                    </div>
                </div>

                {{-- Harga + Stok (2 kolom) --}}
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="harga" class="block text-sm font-semibold text-navy-800 mb-1.5">
                            Harga <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400 font-medium pointer-events-none">Rp</span>
                            <input type="number" id="harga" name="harga"
                                   value="{{ old('harga', $produk->harga) }}"
                                   placeholder="0"
                                   min="0"
                                   step="500"
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('harga') border-red-400 @enderror">
                        </div>
                        @error('harga')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="stok" class="block text-sm font-semibold text-navy-800 mb-1.5">
                            Stok <span class="text-red-500">*</span>
                        </label>
                        <input type="number" id="stok" name="stok"
                               value="{{ old('stok', $produk->stok) }}"
                               placeholder="0"
                               min="0"
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('stok') border-red-400 @enderror">
                        @error('stok')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Satuan --}}
                <div>
                    <label for="satuan_produk_id" class="block text-sm font-semibold text-navy-800 mb-1.5">Satuan</label>
                    <select id="satuan_produk_id" name="satuan_produk_id"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('satuan_produk_id') border-red-400 @enderror">
                        <option value="">— Pilih satuan —</option>
                        @foreach ($satuans as $satuan)
                            <option value="{{ $satuan->id }}" @selected((string) old('satuan_produk_id', $produk->satuan_produk_id) === (string) $satuan->id)>{{ $satuan->nama }}</option>
                        @endforeach
                    </select>
                    @error('satuan_produk_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Berat (opsional) --}}
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="berat" class="block text-sm font-semibold text-navy-800 mb-1.5">Berat (opsional)</label>
                        <input type="number" id="berat" name="berat"
                               value="{{ old('berat', $produk->berat) }}"
                               placeholder="0"
                               min="0"
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('berat') border-red-400 @enderror">
                        @error('berat')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="satuan_berat" class="block text-sm font-semibold text-navy-800 mb-1.5">Satuan Berat</label>
                        <select id="satuan_berat" name="satuan_berat"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('satuan_berat') border-red-400 @enderror">
                            <option value="">— Pilih —</option>
                            @foreach (\App\Models\JastipProduk::SATUAN_BERAT_OPTIONS as $value => $label)
                                <option value="{{ $value }}" @selected(old('satuan_berat', $produk->satuan_berat) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('satuan_berat')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Warung Asal (wajib — case-13) --}}
                @if ($warungs->count() === 1)
                    <div>
                        <label class="block text-sm font-semibold text-navy-800 mb-1.5">Warung Asal</label>
                        <div class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-700">
                            {{ $warungs->first()->nama }}
                        </div>
                        <input type="hidden" name="warung_id" value="{{ $warungs->first()->id }}">
                    </div>
                @elseif ($warungs->isNotEmpty())
                    <div>
                        <label for="warung_id" class="block text-sm font-semibold text-navy-800 mb-1.5">Warung Asal</label>
                        <select id="warung_id" name="warung_id" required
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('warung_id') border-red-400 @enderror">
                            <option value="">— Pilih warung —</option>
                            @foreach ($warungs as $warung)
                                <option value="{{ $warung->id }}" @selected((string) old('warung_id', $produk->warung_id) === (string) $warung->id)>{{ $warung->nama }}</option>
                            @endforeach
                        </select>
                        @error('warung_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        Toko ini belum punya warung. Tambahkan warung dulu sebelum bisa menyimpan produk.
                    </div>
                @endif

                {{-- Harga Promo --}}
                <div>
                    <label class="flex items-center gap-2 mb-1.5 cursor-pointer select-none">
                        <input type="checkbox" name="is_promo" value="1" x-model="isPromo"
                               class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                        <span class="text-sm font-semibold text-navy-800">Harga Promo</span>
                    </label>
                    <div x-show="isPromo" x-cloak>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400 font-medium pointer-events-none">Rp</span>
                            <input type="number" id="harga_promo" name="harga_promo"
                                   value="{{ old('harga_promo', $produk->harga_promo) }}"
                                   placeholder="0"
                                   min="0"
                                   step="500"
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('harga_promo') border-red-400 @enderror">
                        </div>
                        <p class="mt-1 text-xs text-slate-400">Harus lebih murah dari harga asli.</p>
                        @error('harga_promo')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Ongkir --}}
                <div>
                    <label class="block text-sm font-semibold text-navy-800 mb-1.5">Ongkir</label>
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="radio" name="ongkir_mode" value="normal" x-model="ongkirMode"
                                   class="border-slate-300 text-accent-600 focus:ring-accent-500">
                            <span class="text-sm text-slate-700">Ongkir Normal</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="radio" name="ongkir_mode" value="gratis" x-model="ongkirMode"
                                   class="border-slate-300 text-accent-600 focus:ring-accent-500">
                            <span class="text-sm text-slate-700">Gratis Ongkir</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="radio" name="ongkir_mode" value="potongan" x-model="ongkirMode"
                                   class="border-slate-300 text-accent-600 focus:ring-accent-500">
                            <span class="text-sm text-slate-700">Potongan Ongkir</span>
                        </label>
                    </div>
                    <div x-show="ongkirMode === 'potongan'" x-cloak class="mt-2">
                        <div class="relative">
                            <input type="number" id="ongkir_potongan_persen" name="ongkir_potongan_persen"
                                   value="{{ old('ongkir_potongan_persen', $produk->ongkir_potongan_persen) }}"
                                   placeholder="cth. 20"
                                   min="1" max="99"
                                   class="w-full pl-4 pr-9 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition @error('ongkir_potongan_persen') border-red-400 @enderror">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-sm text-slate-400 font-medium pointer-events-none">%</span>
                        </div>
                        @error('ongkir_potongan_persen')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Kurir Talangan --}}
                <div>
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="boleh_kurir_lain" value="1" @checked(old('boleh_kurir_lain', $produk->boleh_kurir_lain))
                               class="rounded border-slate-300 text-accent-600 focus:ring-accent-500">
                        <span class="text-sm font-semibold text-navy-800">Boleh diantar kurir lain</span>
                    </label>
                    <p class="mt-1 text-xs text-slate-400">Kalau dimatikan, order produk ini hanya boleh diantar kamu sendiri (pemilik toko).</p>
                </div>

                {{-- Deskripsi --}}
                <div>
                    <label for="deskripsi" class="block text-sm font-semibold text-navy-800 mb-1.5">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi"
                              rows="3"
                              maxlength="1000"
                              placeholder="Opsional — ceritakan produk ini singkat"
                              class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition resize-none @error('deskripsi') border-red-400 @enderror">{{ old('deskripsi', $produk->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Foto --}}
                <div x-data="fotoEditPicker({{ 5 - ($produk->foto ? 1 : 0) - $produk->fotos->count() }})">
                    <label for="fotos" class="block text-sm font-semibold text-navy-800 mb-1.5">Foto Produk (maks 5)</label>

                    {{-- Foto yang sudah ada — id 0 = kolom `foto` lama (sampul), sisanya id jastip_produk_fotos --}}
                    @if ($produk->foto || $produk->fotos->isNotEmpty())
                        <div class="mb-3 grid grid-cols-5 gap-2">
                            @if ($produk->foto)
                                <label class="relative aspect-square rounded-lg overflow-hidden border border-slate-200 cursor-pointer group">
                                    <img src="{{ Storage::url($produk->foto) }}" class="w-full h-full object-cover">
                                    <span class="absolute bottom-0 inset-x-0 bg-accent-600-90 text-white text-[10px] font-semibold text-center py-0.5">Sampul</span>
                                    <input type="checkbox" name="hapus_foto_ids[]" value="0"
                                           class="absolute top-1 right-1 w-4 h-4 accent-red-600">
                                </label>
                            @endif
                            @foreach ($produk->fotos as $foto)
                                <label class="relative aspect-square rounded-lg overflow-hidden border border-slate-200 cursor-pointer group">
                                    <img src="{{ Storage::url($foto->path) }}" class="w-full h-full object-cover">
                                    <input type="checkbox" name="hapus_foto_ids[]" value="{{ $foto->id }}"
                                           class="absolute top-1 right-1 w-4 h-4 accent-red-600">
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-slate-400 mb-2">Centang foto untuk menghapusnya.</p>
                    @endif

                    <input type="file" id="fotos" name="fotos[]" multiple
                           x-ref="input" @change="onPick($event)"
                           accept="image/jpg,image/jpeg,image/png,image/webp"
                           class="w-full text-sm text-slate-600
                                  file:mr-4 file:py-2 file:px-4
                                  file:rounded-xl file:border-0
                                  file:text-sm file:font-semibold
                                  file:bg-accent-50 file:text-accent-700
                                  hover:file:bg-accent-100 transition
                                  @error('fotos') ring-1 ring-red-400 rounded-xl @enderror
                                  @error('fotos.*') ring-1 ring-red-400 rounded-xl @enderror">
                    <p class="mt-1 text-xs text-slate-400">JPG / PNG / WebP, maks 10 MB per foto. Total foto (lama + baru) maksimal 5.</p>
                    @error('fotos')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    @error('fotos.*')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <div x-show="previews.length > 0" x-cloak class="mt-3 grid grid-cols-5 gap-2">
                        <template x-for="(src, i) in previews" :key="i">
                            <div class="relative aspect-square rounded-lg overflow-hidden border border-slate-200">
                                <img :src="src" class="w-full h-full object-cover">
                            </div>
                        </template>
                    </div>
                </div>

            </div>

            {{-- Varian Produk --}}
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mt-5">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-sm font-semibold text-navy-800">Varian Produk</label>
                    <button type="button" onclick="tambahGrupVarian()"
                            class="text-xs font-semibold text-accent-700 bg-accent-50 hover:bg-accent-100 px-3 py-1.5 rounded-lg transition">
                        + Tambah Grup Varian
                    </button>
                </div>
                <p class="text-xs text-slate-400 mb-4">Opsional — cth. grup "Topping" dengan pilihan Cokelat/Keju.</p>

                <div id="varian-groups"></div>
            </div>

            {{-- Tombol aksi --}}
            <div class="flex items-center gap-3 mt-5">
                <button type="submit"
                        class="flex-1 bg-accent-600 hover:bg-accent-700 text-white text-sm font-semibold py-3 px-6 rounded-xl shadow-sm shadow-accent-600-20 transition">
                    Simpan Perubahan
                </button>
                <a href="{{ route($prefix.'.produk.index') }}"
                   class="flex-1 text-center bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold py-3 px-6 rounded-xl transition">
                    Batal
                </a>
            </div>

        </form>
    </div>
</section>

@php
    $varianGroupsExisting = $produk->varianGroups->map(fn ($g) => [
        'nama'       => $g->nama,
        'wajib'      => (bool) $g->wajib,
        'maks_pilih' => $g->maks_pilih,
        'tipe_harga' => $g->tipe_harga,
        'varians'    => $g->varians->map(fn ($v) => [
            'nama'         => $v->nama,
            'tambah_harga' => (float) $v->tambah_harga,
            // Prefill kolom teks: "nama" atau "nama=harga"
            'subopsi'      => collect($v->subopsiNormalized())
                ->map(fn ($o) => $o['harga'] > 0 ? "{$o['nama']}={$o['harga']}" : $o['nama'])
                ->values(),
        ])->values(),
    ])->values();
@endphp
<script>
    window.__varianGroupsExisting = @json($varianGroupsExisting);

    document.addEventListener('alpine:init', () => {
        Alpine.data('fotoEditPicker', (sisaSlot) => ({
            previews: [],

            onPick(e) {
                const files = Array.from(e.target.files ?? []).slice(0, Math.max(0, sisaSlot));
                this.previews.forEach((src) => URL.revokeObjectURL(src));
                this.previews = files.map((f) => URL.createObjectURL(f));
            },
        }));
    });
</script>
@include('mitra.produk._varian-script')
@endsection
