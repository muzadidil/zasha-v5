@props(['icon' => null, 'image' => null, 'class' => 'w-5 h-5'])

@php
    // Fallback to cube when icon is null/empty
    $icon = filled($icon) ? $icon : 'heroicon-o-cube';
@endphp

@if(filled($image))
    {{-- Gambar dinamis diupload admin (auto-convert WebP) --}}
    <img src="{{ $image }}" alt="" class="{{ $class }} object-contain rounded-full" />
@elseif(str_starts_with($icon, 'heroicon'))
    {{-- Render as Blade Icons SVG component (available via Filament) --}}
    <x-dynamic-component :component="$icon" :class="$class" />
@else
    {{-- Emoji or any plain text icon --}}
    <span class="text-xl leading-none select-none">{{ $icon }}</span>
@endif
