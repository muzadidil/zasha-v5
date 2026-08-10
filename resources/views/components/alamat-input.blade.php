@props([
    'name'        => 'alamat',
    'label'       => 'Alamat',
    'value'       => null,
    'latName'     => 'lokasi_lat',
    'lngName'     => 'lokasi_lng',
    'lat'         => null,
    'lng'         => null,
    'required'    => false,
    'placeholder' => 'Ketik nama tempat atau alamat...',
])

@php
    $resolvedValue = $value ?? old($name);
    $resolvedLat   = $lat   ?? old($latName);
    $resolvedLng   = $lng   ?? old($lngName);
    $inputId       = 'alamat-autocomplete-' . $name;
@endphp

<div x-data="alamatInput({
        name: @js($name),
        initialAddress: @js($resolvedValue),
        initialLat: @js($resolvedLat),
        initialLng: @js($resolvedLng),
     })"
     x-init="init"
     {{ $attributes->merge(['class' => 'space-y-2']) }}>

    <label for="{{ $inputId }}" class="block text-sm font-semibold text-navy-800">
        {{ $label }}@if ($required)<span class="text-red-500">&nbsp;*</span>@endif
    </label>

    <div class="relative">
        <input
            type="text"
            id="{{ $inputId }}"
            name="{{ $name }}"
            x-model="address"
            @@input.debounce.300ms="fetchPredictions"
            @@focus="if (predictions.length) showPredictions = true"
            @@click.outside="showPredictions = false"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            {{ $required ? 'required' : '' }}
            class="w-full px-4 py-3 pr-12 border border-slate-200 rounded-xl focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition text-sm"
        >

        {{-- Hidden lat/lng (form submit) --}}
        <input type="hidden" name="{{ $latName }}" :value="lat">
        <input type="hidden" name="{{ $lngName }}" :value="lng">

        {{-- Map picker button --}}
        <button
            type="button"
            @@click="openMap"
            class="absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 rounded-lg bg-navy-50 hover:bg-navy-100 flex items-center justify-center text-navy-700 transition"
            title="Pilih dari peta"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </button>

        {{-- Loading spinner (di kiri tombol map) --}}
        <div x-show="loading" class="absolute right-14 top-1/2 -translate-y-1/2" style="display: none;">
            <svg class="animate-spin h-4 w-4 text-navy-600" fill="none" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
                <path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
        </div>

        {{-- Autocomplete dropdown --}}
        <div x-show="showPredictions && predictions.length > 0"
             x-transition.opacity
             style="display: none;"
             class="absolute z-30 mt-1 w-full bg-white border border-slate-200 rounded-xl shadow-lg max-h-72 overflow-y-auto">
            <template x-for="pred in predictions" :key="pred.place_id">
                <button
                    type="button"
                    @@click="selectPrediction(pred)"
                    class="w-full text-left px-4 py-3 hover:bg-navy-50 transition border-b border-slate-50 last:border-b-0"
                >
                    <p class="text-sm font-semibold text-navy-800" x-text="pred.structured_formatting?.main_text || pred.description"></p>
                    <p class="text-xs text-slate-500" x-text="pred.structured_formatting?.secondary_text || ''"></p>
                </button>
            </template>
        </div>
    </div>

    {{-- Coordinates preview --}}
    <p x-show="lat && lng" class="text-xs text-slate-500" style="display: none;">
        📍 <span x-text="`${parseFloat(lat).toFixed(5)}, ${parseFloat(lng).toFixed(5)}`"></span>
    </p>

    {{-- MAP MODAL
         Tinggi modal di-cap di min(90vh, 700px) — sebelumnya pakai h-[90vh]
         polos bikin di laptop kecil (e.g. 768px height) footer ke-cut karena
         modal terlalu tinggi. 700px cap bikin tetap nyaman di laptop, 90vh
         tetep responsive di layar yang lebih kecil dari itu.

         Struktur flexbox: header & footer flex-shrink-0, map flex-1 dengan
         min-height:0 supaya flex-1 bisa shrink di bawah content-height-nya
         (default min-height: auto pada flex item bikin map ngeluarin parent). --}}
    <div x-show="mapOpen"
         x-transition.opacity
         @@keydown.escape.window="closeMap"
         class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4"
         style="display: none;">
        <div class="bg-white rounded-2xl w-full max-w-3xl flex flex-col overflow-hidden"
             style="height: min(90vh, 700px);">

            {{-- HEADER (fixed height) --}}
            <div class="flex-shrink-0 flex items-center justify-between p-4 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-navy-800">Pilih Lokasi</h3>
                    <p class="text-xs text-slate-500">Geser peta atau tap untuk pin lokasi</p>
                </div>
                <button type="button" @@click="closeMap" class="p-2 hover:bg-slate-100 rounded-lg" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- MAP + search dalam modal — samakan alur dengan Flutter
                 (GooglePickupMapPickerScreen: cari + peta 1 layar). Search box
                 ini TERPISAH dari field utama di luar modal (state sendiri:
                 mapQuery/mapPredictions) supaya tidak bentrok — field utama
                 tetap berfungsi normal kalau modal tidak pernah dibuka. --}}
            <div class="relative flex-1 min-h-0">
                {{-- data-map-container="{name}" sebagai selector unik per
                     instance (JS pakai document.querySelector). min-height: 0
                     wajib untuk flex-1 sizing di parent height-bound. --}}
                <div id="map-container-{{ $name }}"
                     data-map-container="{{ $name }}"
                     class="absolute inset-0 w-full h-full bg-slate-100"></div>

                {{-- Search box mengambang di atas peta --}}
                <div class="absolute top-3 left-3 right-3 z-10">
                    <div class="relative">
                        <input
                            type="text"
                            x-model="mapQuery"
                            @@input.debounce.300ms="fetchMapPredictions"
                            @@focus="if (mapPredictions.length) showMapPredictions = true"
                            @@click.outside="showMapPredictions = false"
                            placeholder="Cari alamat di peta..."
                            autocomplete="off"
                            class="w-full px-4 py-2.5 pr-10 bg-white border border-slate-200 rounded-xl shadow-md focus:border-navy-500 focus:ring-2 focus:ring-navy-100 outline-none transition text-sm"
                        >
                        <div x-show="mapLoading" class="absolute right-3 top-1/2 -translate-y-1/2" style="display: none;">
                            <svg class="animate-spin h-4 w-4 text-navy-600" fill="none" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
                                <path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                        </div>
                    </div>

                    <div x-show="showMapPredictions && mapPredictions.length > 0"
                         x-transition.opacity
                         style="display: none;"
                         class="mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-56 overflow-y-auto">
                        <template x-for="pred in mapPredictions" :key="pred.place_id">
                            <button
                                type="button"
                                @@click="selectMapPrediction(pred)"
                                class="w-full text-left px-4 py-3 hover:bg-navy-50 transition border-b border-slate-50 last:border-b-0"
                            >
                                <p class="text-sm font-semibold text-navy-800" x-text="pred.structured_formatting?.main_text || pred.description"></p>
                                <p class="text-xs text-slate-500" x-text="pred.structured_formatting?.secondary_text || ''"></p>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- FOOTER (fixed height) — alamat preview pakai line-clamp-2
                 supaya alamat panjang gak push tombol keluar viewport. --}}
            <div class="flex-shrink-0 p-4 border-t border-slate-100 bg-slate-50">
                <p class="text-xs text-slate-500 mb-1">Alamat dari peta:</p>
                <p class="text-sm font-semibold text-navy-800 mb-3 min-h-[1.25rem] line-clamp-2"
                   x-text="pickedAddress || 'Belum ada lokasi dipilih'"></p>
                <div class="flex gap-2">
                    <button type="button" @@click="closeMap"
                            class="flex-1 px-4 py-2.5 border border-slate-200 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition">
                        Batal
                    </button>
                    <button type="button" @@click="confirmMapPick"
                            :disabled="pickedLat == null || pickedLng == null"
                            class="flex-1 px-4 py-2.5 bg-navy-700 text-white rounded-xl font-semibold hover:bg-navy-800 disabled:opacity-50 disabled:cursor-not-allowed transition">
                        Pakai Lokasi Ini
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Inject Google Maps key + alamat-input.js sekali per page, walaupun
     component dipakai beberapa kali. --}}
@once
    @push('head')
        <script>window.GOOGLE_MAPS_KEY = @json(config('services.google_maps.key'));</script>
    @endpush

    @push('scripts')
        <script>
        {!! file_get_contents(resource_path('js/alamat-input.js')) !!}
        </script>
    @endpush
@endonce
