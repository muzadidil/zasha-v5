@props([
    'platform' => 'web',   // 'web' | 'playstore' | 'ios'
    'class'    => 'w-6 h-6',
])

{{--
| Glyph platform untuk komponen download-aplikasi.
|   - web       → globe (line icon, currentColor)
|   - playstore → segitiga Google Play
|   - ios       → logo Apple
| playstore + ios pakai fill="currentColor" (warna ikut text-* parent).
--}}

@switch($platform)
    @case('playstore')
        <svg viewBox="0 0 24 24" fill="currentColor" {{ $attributes->merge(['class' => $class]) }} aria-hidden="true">
            <path d="M3.6 2.3a1 1 0 0 0-.6.94v17.52a1 1 0 0 0 .6.94l9.86-9.7L3.6 2.3Zm11.27 11.1 2.49 2.45-9.1 5.26 6.61-7.71Zm3.84-3.78 2.9 1.67c.66.38.66 1.34 0 1.72l-2.9 1.67-2.74-2.53 2.74-2.53ZM6.36 2.6l9.1 5.26-2.49 2.45L6.36 2.6Z"/>
        </svg>
        @break

    @case('ios')
        <svg viewBox="0 0 24 24" fill="currentColor" {{ $attributes->merge(['class' => $class]) }} aria-hidden="true">
            <path d="M16.37 1.43c.09.94-.29 1.86-.92 2.55-.66.72-1.74 1.28-2.78 1.2-.11-.92.34-1.87.94-2.5.67-.71 1.83-1.25 2.76-1.25ZM19.6 17.1c-.5 1.15-.74 1.66-1.38 2.68-.9 1.4-2.16 3.14-3.73 3.16-1.39.01-1.75-.91-3.64-.9-1.89.01-2.28.92-3.67.9-1.57-.02-2.77-1.6-3.67-3-2.5-3.92-2.77-8.52-1.22-10.97 1.1-1.74 2.84-2.76 4.47-2.76 1.66 0 2.71 1.01 4.08 1.01 1.33 0 2.14-1.01 4.08-1.01 1.45 0 3 .79 4.1 2.16-3.6 1.97-3.01 7.1.29 8.73Z"/>
        </svg>
        @break

    @default
        <x-zicon name="globe" :class="$class" stroke="1.8" />
@endswitch
