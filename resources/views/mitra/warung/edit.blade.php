@extends($layout ?? 'layouts.mitra')

@section('title', 'Edit Warung — Zasha Mitra')

@section('content')
<section class="min-h-screen pb-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-emerald-700 transition">Beranda</a>
            <span>/</span>
            <a href="{{ route($prefix.'.warung.index') }}" class="hover:text-emerald-700 transition">Kelola Warung</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Edit Warung</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700 mb-1">{{ $toko->nama_toko }}</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Edit Warung</h1>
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
        <form method="POST" action="{{ route($prefix.'.warung.update', $warung->id) }}">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-5">

                {{-- Nama --}}
                <div>
                    <label for="nama" class="block text-sm font-semibold text-navy-800 mb-1.5">
                        Nama Warung <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="nama" name="nama"
                           value="{{ old('nama', $warung->nama) }}"
                           placeholder="cth. Warung Bu Sri Cabang Timur"
                           maxlength="150"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('nama') border-red-400 @enderror">
                    @error('nama')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Lokasi (map picker, wajib) --}}
                <x-alamat-input
                    name="alamat"
                    label="Lokasi Warung"
                    lat-name="lat"
                    lng-name="lng"
                    :value="old('alamat', $warung->alamat)"
                    :lat="old('lat', $warung->lat)"
                    :lng="old('lng', $warung->lng)"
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
                               value="{{ old('jam_buka', $warung->jam_buka ? substr($warung->jam_buka, 0, 5) : null) }}"
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('jam_buka') border-red-400 @enderror">
                        @error('jam_buka')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="jam_tutup" class="block text-sm font-semibold text-navy-800 mb-1.5">Jam Tutup (opsional)</label>
                        <input type="time" id="jam_tutup" name="jam_tutup"
                               value="{{ old('jam_tutup', $warung->jam_tutup ? substr($warung->jam_tutup, 0, 5) : null) }}"
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition @error('jam_tutup') border-red-400 @enderror">
                        @error('jam_tutup')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="text-xs text-slate-400 -mt-3">Kosongkan keduanya jika warung buka 24 jam.</p>

                {{-- Status aktif --}}
                <div>
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $warung->is_aktif))
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-sm font-semibold text-navy-800">Warung Aktif</span>
                    </label>
                    <p class="mt-1 text-xs text-slate-400">Kalau dimatikan, warung ini tidak bisa dipilih sebagai asal produk baru.</p>
                </div>

            </div>

            {{-- Tombol aksi --}}
            <div class="flex items-center gap-3 mt-5">
                <button type="submit"
                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-3 px-6 rounded-xl shadow-sm shadow-emerald-600/20 transition">
                    Simpan Perubahan
                </button>
                <a href="{{ route($prefix.'.warung.index') }}"
                   class="flex-1 text-center bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold py-3 px-6 rounded-xl transition">
                    Batal
                </a>
            </div>

        </form>
    </div>
</section>
@endsection
