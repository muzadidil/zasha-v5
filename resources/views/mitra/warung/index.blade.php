@extends($layout ?? 'layouts.mitra')

@section('title', 'Kelola Warung — ' . ($prefix === 'seller' ? 'Zasha Seller' : 'Zasha Mitra'))
@section('page-title', 'Kelola Warung')
@section('page-subtitle', 'Lokasi fisik tempat kurir mengambil produkmu')

@section('content')
<section class="min-h-screen pb-12">
    <div class="{{ $layout === 'layouts.seller' ? '' : 'max-w-6xl mx-auto' }} px-4 sm:px-6 lg:px-8 pt-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 mb-5">
            <a href="{{ route($prefix.'.beranda') }}" class="hover:text-accent-700 transition">Beranda</a>
            <span>/</span>
            <span class="text-slate-700 font-semibold">Kelola Warung</span>
        </nav>

        {{-- Header --}}
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-accent-700 mb-1">Toko Jastip</p>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Kelola Warung</h1>
        </div>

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

        @if (session('info'))
            <div class="flex items-start gap-3 bg-sky-50 border-l-4 border-sky-500 rounded-xl p-4 mb-5 text-sky-800 text-sm">
                <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20A10 10 0 0012 2z"/></svg>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        {{-- Kondisi: belum punya toko --}}
        @if (! $toko)
            <div class="bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-8 text-center">
                <div class="w-14 h-14 bg-slate-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <x-zicon name="map-pin" class="w-7 h-7 text-slate-400"/>
                </div>
                <h2 class="text-base font-bold text-slate-900 mb-1">Belum punya toko</h2>
                <p class="text-sm text-slate-500">Anda belum punya toko jastip. Hubungi admin untuk mendapatkan toko.</p>
            </div>

        {{-- Kondisi: punya toko tapi belum diizinkan --}}
        @elseif (! $toko->boleh_kelola_produk)
            <div class="bg-white rounded-xl ring-1 ring-amber-200 shadow-sm p-8 text-center">
                <div class="w-14 h-14 bg-amber-50 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-amber-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                </div>
                <h2 class="text-base font-bold text-slate-900 mb-1">Belum diizinkan</h2>
                <p class="text-sm text-slate-500">Toko <strong>{{ $toko->nama_toko }}</strong> belum diizinkan mengelola warung. Hubungi admin untuk mengaktifkan fitur ini.</p>
            </div>

        {{-- Kondisi: punya toko + diizinkan → tampilkan warung --}}
        @else
            {{-- Info toko + tombol tambah --}}
            <div class="flex items-center justify-between bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-4 mb-5">
                <div>
                    <p class="text-xs text-slate-500 mb-0.5">Toko</p>
                    <p class="text-sm font-bold text-slate-900">{{ $toko->nama_toko }}</p>
                    <p class="text-xs text-slate-400 mt-0.5">{{ $warungs->count() }} / {{ $max }} warung</p>
                </div>
                <a href="{{ route($prefix.'.warung.create') }}"
                   class="inline-flex items-center gap-1.5 bg-accent-600 hover:bg-accent-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm transition">
                    <x-zicon name="plus" class="w-4 h-4"/>
                    Tambah Warung
                </a>
            </div>

            {{-- Daftar warung --}}
            @if ($warungs->isEmpty())
                <div class="bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-10 text-center">
                    <p class="text-sm text-slate-400">Belum ada warung. Klik <strong>Tambah Warung</strong> untuk mulai.</p>
                </div>
            @else
                <div x-data="{
                        q: '',
                        names: {{ Js::from($warungs->pluck('nama')->map(fn ($n) => mb_strtolower($n))->all()) }},
                        get visibleCount() {
                            if (this.q === '') return this.names.length;
                            const needle = this.q.toLowerCase();
                            return this.names.filter((n) => n.includes(needle)).length;
                        },
                        matches(nama) {
                            return this.q === '' || nama.toLowerCase().includes(this.q.toLowerCase());
                        },
                     }">
                {{-- Search box — filter client-side by nama, cukup untuk skala
                     puluhan-ratusan warung per toko (tidak perlu roundtrip server). --}}
                <div class="relative mb-4">
                    <x-zicon name="magnifying-glass" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"/>
                    <input type="text" x-model="q"
                           placeholder="Cari nama warung..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                </div>

                {{-- Pesan "tidak ditemukan" — muncul kalau semua baris ke-filter --}}
                <div x-show="visibleCount === 0" x-cloak
                     class="bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-8 text-center mb-3">
                    <p class="text-sm text-slate-400">Tidak ada warung dengan nama <strong x-text="q"></strong>.</p>
                </div>

                {{-- Tabel data (desktop) --}}
                <div class="hidden md:block bg-white rounded-xl ring-1 ring-slate-200 shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th class="text-left font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Warung</th>
                                <th class="text-left font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Jam Operasional</th>
                                <th class="text-left font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Status</th>
                                <th class="text-left font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Peran Saya</th>
                                <th class="text-right font-semibold text-slate-500 text-xs uppercase tracking-wide px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($warungs as $warung)
                                <tr x-show="matches({{ Js::from(mb_strtolower($warung->nama)) }})"
                                    class="hover:bg-slate-50/60 transition">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $warung->nama }}</p>
                                        @if ($warung->alamat)
                                            <p class="text-xs text-slate-500 truncate max-w-xs">{{ $warung->alamat }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">
                                        @if ($warung->jam_buka && $warung->jam_tutup)
                                            {{ substr($warung->jam_buka, 0, 5) }} – {{ substr($warung->jam_tutup, 0, 5) }}
                                        @else
                                            <span class="text-slate-400">Buka 24 jam</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($warung->is_aktif)
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-accent-700 bg-accent-50 px-2 py-0.5 rounded-full">
                                                <span class="w-1.5 h-1.5 bg-accent-500 rounded-full"></span>Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span>Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @include('mitra.warung.partials.role-badge', ['role' => $warung->pivot->role])
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-2">
                                            @if ($warung->pivot->role === 'owner')
                                                <button type="button"
                                                        @@click="$dispatch('open-warung-modal', { id: {{ $warung->id }}, nama: {{ Js::from($warung->nama) }}, kontributor: {{ Js::from($kontributorPerWarung[$warung->id] ?? []) }} })"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-navy-50 hover:bg-navy-100 text-navy-700 transition"
                                                        title="Undang / pindahkan kepemilikan">
                                                    <x-zicon name="user-plus" class="w-4 h-4"/>
                                                </button>
                                            @endif
                                            @if (in_array($warung->pivot->role, ['owner', 'kontributor'], true))
                                                <a href="{{ route($prefix.'.warung.edit', $warung->id) }}"
                                                   class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                                   title="Edit warung">
                                                    <x-zicon name="pencil" class="w-4 h-4"/>
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route($prefix.'.warung.destroy', $warung->id) }}"
                                                  onsubmit="return confirm('Keluar dari warung \'{{ addslashes($warung->nama) }}\'? Tindakan ini tidak bisa dibatalkan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition"
                                                        title="Keluar dari warung">
                                                    <x-zicon name="trash" class="w-4 h-4"/>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Card list (mobile) --}}
                <div class="md:hidden space-y-3">
                    @foreach ($warungs as $warung)
                        <div x-show="matches({{ Js::from(mb_strtolower($warung->nama)) }})"
                             class="bg-white rounded-xl ring-1 ring-slate-200 shadow-sm p-4 flex items-center gap-4">
                            <div class="w-12 h-12 rounded-lg bg-accent-50 shrink-0 flex items-center justify-center">
                                <x-zicon name="map-pin" class="w-6 h-6 text-accent-600"/>
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-slate-900 truncate">{{ $warung->nama }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    @if ($warung->jam_buka && $warung->jam_tutup)
                                        {{ substr($warung->jam_buka, 0, 5) }} – {{ substr($warung->jam_tutup, 0, 5) }}
                                    @else
                                        Buka 24 jam
                                    @endif
                                </p>
                                <div class="mt-1.5 flex items-center gap-1.5">
                                    @if ($warung->is_aktif)
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-accent-700 bg-accent-50 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 bg-accent-500 rounded-full"></span>Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span>Nonaktif
                                        </span>
                                    @endif
                                    @include('mitra.warung.partials.role-badge', ['role' => $warung->pivot->role])
                                </div>
                            </div>

                            <div class="shrink-0 flex items-center gap-2">
                                @if ($warung->pivot->role === 'owner')
                                    <button type="button"
                                            @@click="$dispatch('open-warung-modal', { id: {{ $warung->id }}, nama: {{ Js::from($warung->nama) }}, kontributor: {{ Js::from($kontributorPerWarung[$warung->id] ?? []) }} })"
                                            class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-navy-50 hover:bg-navy-100 text-navy-700 transition"
                                            title="Undang / pindahkan kepemilikan">
                                        <x-zicon name="user-plus" class="w-4 h-4"/>
                                    </button>
                                @endif
                                @if (in_array($warung->pivot->role, ['owner', 'kontributor'], true))
                                    <a href="{{ route($prefix.'.warung.edit', $warung->id) }}"
                                       class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                       title="Edit warung">
                                        <x-zicon name="pencil" class="w-4 h-4"/>
                                    </a>
                                @endif
                                <form method="POST" action="{{ route($prefix.'.warung.destroy', $warung->id) }}"
                                      onsubmit="return confirm('Keluar dari warung \'{{ addslashes($warung->nama) }}\'? Tindakan ini tidak bisa dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition"
                                            title="Keluar dari warung">
                                        <x-zicon name="trash" class="w-4 h-4"/>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
                </div>
            @endif
        @endif

    </div>

    {{-- ================================================================
         Modal undang kontributor / transfer kepemilikan — dipicu tombol
         "user-plus" di baris warung dengan role owner (lihat @@click di
         atas). x-data terpisah dari wrapper search tabel (baris 86) biar
         tidak mengganggu state yang sudah ada, komunikasi lewat window
         event `open-warung-modal`.
         ================================================================ --}}
    <div x-data="warungOwnerModal()" @@open-warung-modal.window="open($event.detail)">
        <div x-show="show" x-cloak
             class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4"
             @@keydown.escape.window="show = false">
            <div class="bg-white rounded-2xl w-full max-w-md p-6" @@click.outside="show = false">
                <div class="flex items-center justify-between mb-1">
                    <h3 class="font-bold text-navy-800">Kelola Kontributor</h3>
                    <button type="button" @@click="show = false" class="p-1.5 hover:bg-slate-100 rounded-lg">
                        <x-zicon name="x-mark" class="w-4 h-4 text-slate-500"/>
                    </button>
                </div>
                <p class="text-xs text-slate-500 mb-5" x-text="'Warung: ' + nama"></p>

                {{-- Undang kontributor baru --}}
                <div class="mb-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mb-2">Undang Kontributor</p>
                    <form method="POST" :action="inviteUrl(warungId)" class="flex gap-2">
                        @csrf
                        <input type="text" name="hp" placeholder="Nomor HP mitra, mis. 0812xxxxxxxx" required
                               class="flex-1 px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-accent-500 focus:ring-2 focus:ring-accent-100 outline-none transition">
                        <button type="submit"
                                class="shrink-0 bg-navy-700 hover:bg-navy-800 text-white text-xs font-semibold px-4 rounded-xl transition">
                            Undang
                        </button>
                    </form>
                    <p class="text-xs text-slate-400 mt-1.5">
                        Kontributor bisa ikut edit data warung ini (nama, lokasi, jam), tapi tidak bisa mengundang/memindahkan kepemilikan.
                    </p>
                </div>

                {{-- Pindahkan kepemilikan — dropdown dari kontributor existing
                     (bukan input ID mentah, mitra tidak perlu tahu angka ID). --}}
                <div class="pt-4 border-t border-slate-100">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400 mb-2">Pindahkan Kepemilikan</p>
                    <template x-if="kontributor.length === 0">
                        <p class="text-xs text-slate-400 py-2">Belum ada kontributor — undang dulu di atas sebelum bisa transfer.</p>
                    </template>
                    <template x-if="kontributor.length > 0">
                        <form method="POST" :action="transferUrl(warungId)"
                              onsubmit="return confirm('Yakin pindahkan kepemilikan warung ini? Kamu akan jadi kontributor biasa setelahnya.')"
                              class="flex gap-2">
                            @csrf
                            <select name="toko_id" required
                                    class="flex-1 px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-red-400 focus:ring-2 focus:ring-red-100 outline-none transition">
                                <template x-for="k in kontributor" :key="k.id">
                                    <option :value="k.id" x-text="k.nama"></option>
                                </template>
                            </select>
                            <button type="submit"
                                    class="shrink-0 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold px-4 rounded-xl transition">
                                Transfer
                            </button>
                        </form>
                    </template>
                    <p class="text-xs text-slate-400 mt-1.5">
                        Setelah transfer, kamu jadi kontributor biasa — bukan owner lagi.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
function warungOwnerModal() {
    return {
        show: false,
        warungId: null,
        nama: '',
        kontributor: [],
        open(detail) {
            this.warungId = detail.id;
            this.nama = detail.nama;
            this.kontributor = detail.kontributor || [];
            this.show = true;
        },

        // Route Laravel domain-aware (mitra.zasha.online tanpa prefix /mitra
        // di production) — sama pola dengan create.blade.php (lihat komentar
        // di sana), placeholder diganti id sungguhan di JS.
        inviteUrlTemplate: '{{ route($prefix.'.warung.invite', ['id' => '999999999']) }}',
        transferUrlTemplate: '{{ route($prefix.'.warung.transfer-owner', ['id' => '999999999']) }}',
        inviteUrl(id) {
            return this.inviteUrlTemplate.replace('999999999', id);
        },
        transferUrl(id) {
            return this.transferUrlTemplate.replace('999999999', id);
        },
    };
}
</script>
@endpush
@endsection
