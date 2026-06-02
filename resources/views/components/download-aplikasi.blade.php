@props([
    'type'   => 'pelanggan',   // 'pelanggan' | 'mitra' — menentukan baris AppRelease yang dibaca
    'accent' => 'navy',        // 'navy' (pelanggan) | 'emerald' (mitra) — warna aksen kartu
])

{{--
| Komponen BERSAMA "Download Aplikasi" — dipakai di beranda pelanggan & mitra.
|
| Sumber data: tabel app_releases (model AppRelease), difilter app_type=$type,
| di-key by platform. rescue() membungkus query supaya kalau tabel belum
| ter-migrate / error → degrade jadi koleksi kosong (semua kartu "Segera
| hadir") tanpa mematikan halaman.
|
| Aturan link per platform:
|   - web              → download file APK: Storage::disk('public')->url(file_path)
|   - playstore / ios  → link store: url
|
| Aturan kartu:
|   - link ADA   → kartu jadi link (web: download APK; store: buka url _blank).
|   - link KOSONG→ kartu disabled + badge "Segera hadir" (tidak bisa diklik).
|
| Urutan platform tetap: Web · Play Store · App Store.
--}}

@php
    $releases = rescue(
        fn () => \App\Models\AppRelease::where('app_type', $type)->get()->keyBy('platform'),
        collect(),
        false, // jangan report ke log — degrade diam-diam
    );

    $platforms = [
        'web'       => ['label' => 'Web App',    'desc' => 'Langsung di browser'],
        'playstore' => ['label' => 'Play Store', 'desc' => 'Untuk Android'],
        'ios'       => ['label' => 'App Store',  'desc' => 'Untuk iPhone'],
    ];

    $isEmerald  = $accent === 'emerald';
    $accentText = $isEmerald ? 'text-emerald-700' : 'text-navy-700';
    $accentRing = $isEmerald ? 'hover:border-emerald-300' : 'hover:border-navy-300';
    $iconWrap   = $isEmerald ? 'bg-emerald-50' : 'bg-navy-50';
    $heading    = $isEmerald ? 'text-emerald-800' : 'text-navy-800';
@endphp

<div>
    <div class="mb-3">
        <h2 class="text-sm font-bold {{ $heading }} uppercase tracking-wider">Download Aplikasi</h2>
        <p class="text-xs text-slate-500 mt-0.5">Pasang aplikasi Zasha biar makin gampang & cepat.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        @foreach ($platforms as $key => $meta)
            @php
                $rel = $releases[$key] ?? null;

                // Web → download APK dari disk public. Store → url.
                $link = null;
                if ($rel) {
                    $link = $key === 'web'
                        ? (filled($rel->file_path) ? \Illuminate\Support\Facades\Storage::disk('public')->url($rel->file_path) : null)
                        : (filled($rel->url) ? $rel->url : null);
                }
                $hasLink = filled($link);
            @endphp

            @if ($hasLink)
                {{-- Kartu AKTIF — link download (web: APK, store: url) --}}
                <a href="{{ $link }}" @if ($key === 'web') download @else target="_blank" rel="noopener noreferrer" @endif
                   class="group flex flex-col bg-white rounded-2xl shadow-sm border border-slate-100 {{ $accentRing }} hover:shadow-md p-4 transition">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-11 h-11 rounded-2xl {{ $iconWrap }} flex items-center justify-center group-hover:scale-105 transition flex-shrink-0">
                            <x-app-platform-icon :platform="$key" class="w-6 h-6 {{ $accentText }}" />
                        </div>
                        <x-zicon name="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:{{ $accentText }} transition" stroke="2.5" />
                    </div>
                    <p class="text-sm font-extrabold {{ $heading }} leading-tight">{{ $meta['label'] }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $meta['desc'] }}</p>

                    <div class="mt-3 pt-3 border-t border-slate-100">
                        <p class="text-xs font-bold {{ $accentText }}">
                            {{ filled($rel->version) ? 'v' . $rel->version : 'Versi terbaru' }}
                        </p>
                        <p class="text-[10px] text-slate-400 mt-0.5">
                            Terakhir update: {{ $rel->updated_at?->translatedFormat('d M Y, H:i') ?? '—' }}
                        </p>
                    </div>
                </a>
            @else
                {{-- Kartu DISABLED — belum ada url, tampilkan "Segera hadir" --}}
                <div class="flex flex-col bg-slate-50 rounded-2xl border border-dashed border-slate-200 p-4 cursor-not-allowed select-none"
                     aria-disabled="true">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-11 h-11 rounded-2xl bg-slate-100 flex items-center justify-center flex-shrink-0">
                            <x-app-platform-icon :platform="$key" class="w-6 h-6 text-slate-400" />
                        </div>
                    </div>
                    <p class="text-sm font-extrabold text-slate-500 leading-tight">{{ $meta['label'] }}</p>
                    <p class="text-xs text-slate-400 mt-0.5">{{ $meta['desc'] }}</p>

                    <div class="mt-3 pt-3 border-t border-slate-200/70">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-200/70 text-slate-500 text-[10px] font-bold uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span>
                            Segera hadir
                        </span>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>
