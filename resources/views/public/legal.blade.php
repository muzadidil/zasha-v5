@extends($layout === 'mitra' ? 'layouts.mitra' : 'layouts.public')

@section('title', $judul . ' — Zasha' . ($layout === 'mitra' ? ' Mitra' : '.online'))
@section('description', $judul . ' — Zasha.online.')

@section('content')

<section class="pt-24 pb-10 bg-gradient-to-br from-navy-50 to-gold-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <h1 class="text-3xl sm:text-4xl font-extrabold text-navy-800 mb-3">{{ $judul }}</h1>
    @if ($updatedAt)
      <p class="text-sm text-slate-600">Terakhir diperbarui: {{ $updatedAt->translatedFormat('d M Y') }}</p>
    @endif
  </div>
</section>

<section class="py-12 sm:py-16">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 legal">
    {!! $html !!}
  </div>

  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 text-center">
    <a href="{{ route($layout === 'mitra' ? 'mitra.home' : 'landing') }}"
       class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700 hover:{{ $layout === 'mitra' ? 'text-emerald-600' : 'text-gold-600' }} transition">
      ← Kembali ke Beranda
    </a>
  </div>
</section>

@endsection
