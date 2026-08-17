@extends($layout ?? 'layouts.mitra')

@section('title', 'Edit Produk — Zasha Mitra')

@section('content')
<section class="min-h-screen pb-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-emerald-700 transition">Beranda</a>
            <span>/</span>
            <a href="{{ route($prefix.'.produk.index') }}" class="hover:text-emerald-700 transition">Produk Saya</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Edit Produk</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700 mb-1">{{ $toko->nama_toko }}</p>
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
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('nama') border-red-400 @enderror">
                    @error('nama')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Kategori --}}
                <div>
                    <label for="produk_kategori_id" class="block text-sm font-semibold text-navy-800 mb-1.5">Kategori</label>
                    <select id="produk_kategori_id" name="produk_kategori_id"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('produk_kategori_id') border-red-400 @enderror">
                        <option value="">— Pilih kategori —</option>
                        @foreach ($kategoris as $kategori)
                            <option value="{{ $kategori->id }}" @selected((string) old('produk_kategori_id', $produk->produk_kategori_id) === (string) $kategori->id)>{{ $kategori->nama }}</option>
                        @endforeach
                    </select>
                    @error('produk_kategori_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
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
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('harga') border-red-400 @enderror">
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
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('stok') border-red-400 @enderror">
                        @error('stok')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Satuan --}}
                <div>
                    <label for="satuan_produk_id" class="block text-sm font-semibold text-navy-800 mb-1.5">Satuan</label>
                    <select id="satuan_produk_id" name="satuan_produk_id"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('satuan_produk_id') border-red-400 @enderror">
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
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('berat') border-red-400 @enderror">
                        @error('berat')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="satuan_berat" class="block text-sm font-semibold text-navy-800 mb-1.5">Satuan Berat</label>
                        <select id="satuan_berat" name="satuan_berat"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('satuan_berat') border-red-400 @enderror">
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

                {{-- Warung Asal --}}
                @if ($warungs->isNotEmpty())
                    <div>
                        <label for="warung_id" class="block text-sm font-semibold text-navy-800 mb-1.5">Warung Asal (opsional)</label>
                        <select id="warung_id" name="warung_id"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('warung_id') border-red-400 @enderror">
                            <option value="">— Pakai lokasi toko —</option>
                            @foreach ($warungs as $warung)
                                <option value="{{ $warung->id }}" @selected((string) old('warung_id', $produk->warung_id) === (string) $warung->id)>{{ $warung->nama }}</option>
                            @endforeach
                        </select>
                        @error('warung_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                {{-- Harga Promo --}}
                <div>
                    <label class="flex items-center gap-2 mb-1.5 cursor-pointer select-none">
                        <input type="checkbox" name="is_promo" value="1" x-model="isPromo"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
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
                                   class="w-full pl-9 pr-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('harga_promo') border-red-400 @enderror">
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
                                   class="border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-sm text-slate-700">Ongkir Normal</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="radio" name="ongkir_mode" value="gratis" x-model="ongkirMode"
                                   class="border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-sm text-slate-700">Gratis Ongkir</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="radio" name="ongkir_mode" value="potongan" x-model="ongkirMode"
                                   class="border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-sm text-slate-700">Potongan Ongkir</span>
                        </label>
                    </div>
                    <div x-show="ongkirMode === 'potongan'" x-cloak class="mt-2">
                        <div class="relative">
                            <input type="number" id="ongkir_potongan_persen" name="ongkir_potongan_persen"
                                   value="{{ old('ongkir_potongan_persen', $produk->ongkir_potongan_persen) }}"
                                   placeholder="cth. 20"
                                   min="1" max="99"
                                   class="w-full pl-4 pr-9 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('ongkir_potongan_persen') border-red-400 @enderror">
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
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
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
                              class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition resize-none @error('deskripsi') border-red-400 @enderror">{{ old('deskripsi', $produk->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Foto --}}
                <div>
                    <label for="foto" class="block text-sm font-semibold text-navy-800 mb-1.5">Foto Produk</label>

                    {{-- Preview foto lama --}}
                    @if ($produk->foto)
                        <div class="mb-2 flex items-center gap-3">
                            <img src="{{ Storage::url($produk->foto) }}" alt="Foto saat ini"
                                 class="w-16 h-16 rounded-xl object-cover border border-slate-200">
                            <p class="text-xs text-slate-500">Foto saat ini. Upload baru untuk mengganti.</p>
                        </div>
                    @endif

                    <input type="file" id="foto" name="foto"
                           accept="image/jpg,image/jpeg,image/png,image/webp"
                           class="w-full text-sm text-slate-600
                                  file:mr-4 file:py-2 file:px-4
                                  file:rounded-xl file:border-0
                                  file:text-sm file:font-semibold
                                  file:bg-emerald-50 file:text-emerald-700
                                  hover:file:bg-emerald-100 transition
                                  @error('foto') ring-1 ring-red-400 rounded-xl @enderror">
                    <p class="mt-1 text-xs text-slate-400">JPG / PNG / WebP, maks 2 MB. Rasio 1:1 (kotak) disarankan. Kosongkan untuk mempertahankan foto lama.</p>
                    @error('foto')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Varian Produk --}}
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mt-5">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-sm font-semibold text-navy-800">Varian Produk</label>
                    <button type="button" onclick="tambahGrupVarian()"
                            class="text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-lg transition">
                        + Tambah Grup Varian
                    </button>
                </div>
                <p class="text-xs text-slate-400 mb-4">Opsional — cth. grup "Topping" dengan pilihan Cokelat/Keju.</p>

                <div id="varian-groups"></div>
            </div>

            {{-- Tombol aksi --}}
            <div class="flex items-center gap-3 mt-5">
                <button type="submit"
                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-3 px-6 rounded-xl shadow-sm shadow-emerald-600/20 transition">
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
</script>
@include('mitra.produk._varian-script')
@endsection
