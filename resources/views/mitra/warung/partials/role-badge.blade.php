{{-- Badge peran mitra di warung ini — owner/kontributor/anggota (Warung
     Master, 18 Agustus 2026). Dipakai index.blade.php desktop & mobile. --}}
@php
    $labels = [
        'owner'       => ['Owner', 'text-emerald-700 bg-emerald-50'],
        'kontributor' => ['Kontributor', 'text-navy-700 bg-navy-50'],
        'anggota'     => ['Anggota', 'text-slate-500 bg-slate-100'],
    ];
    [$label, $classes] = $labels[$role] ?? ['—', 'text-slate-400 bg-slate-50'];
@endphp
<span class="inline-flex items-center text-xs font-semibold px-2 py-0.5 rounded-full {{ $classes }}">
    {{ $label }}
</span>
