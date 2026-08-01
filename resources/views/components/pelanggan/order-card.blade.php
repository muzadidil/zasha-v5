@props(['order'])

@php
  $isPending = $order->status === 'pending';
  $isDiambil = $order->status === 'diambil';
  $kategoriNama = $order->kategoriRef?->nama ?? $order->kategori;
  $titleText = $order->title ?? \Illuminate\Support\Str::limit($order->deskripsi, 60);
@endphp

<a href="{{ route('order.show', ['uuid' => $order->uuid]) }}"
   class="group block bg-white rounded-2xl p-4 sm:p-5 border border-slate-100 hover:border-navy-200 hover:shadow-md transition">
  <div class="flex items-start justify-between gap-3 mb-3">
    <div class="flex items-center gap-2 min-w-0">
      <div class="w-9 h-9 rounded-xl bg-navy-50 flex items-center justify-center flex-shrink-0">
        <x-cat-icon :icon="$order->kategoriRef?->icon" :image="$order->kategoriRef?->icon_image_url" class="w-5 h-5 text-navy-700"/>
      </div>
      <p class="text-xs font-bold text-navy-600 uppercase tracking-wide truncate">{{ $kategoriNama }}</p>
    </div>

    @if ($isPending)
      <span class="inline-flex items-center gap-1 bg-gold-50 text-gold-800 px-2 py-0.5 rounded-full text-[10px] font-semibold border border-gold-200 whitespace-nowrap">
        <span class="w-1.5 h-1.5 bg-gold-500 rounded-full animate-pulse"></span>
        Mencari Zasha
      </span>
    @elseif ($isDiambil)
      <span class="inline-flex items-center gap-1 bg-sky-50 text-sky-800 px-2 py-0.5 rounded-full text-[10px] font-semibold border border-sky-200 whitespace-nowrap">
        🤝 Diambil
      </span>
    @else
      <span class="inline-flex items-center bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full text-[10px] font-semibold whitespace-nowrap">
        {{ ucfirst($order->status) }}
      </span>
    @endif
  </div>

  <h4 class="font-bold text-navy-800 line-clamp-2 leading-snug">
    {{ $titleText }}
  </h4>

  <div class="flex items-center justify-between mt-4 pt-3 border-t border-slate-50">
    <span class="text-base sm:text-lg font-extrabold text-emerald-600">
      Rp {{ number_format((float) $order->budget, 0, ',', '.') }}
    </span>
    <span class="text-xs text-slate-400">{{ $order->created_at->diffForHumans() }}</span>
  </div>

  @if ($order->zasha)
    <div class="mt-2 text-xs text-slate-500 flex items-center gap-1">
      <span class="text-slate-300">→</span>
      <span class="truncate">{{ $order->zasha->nama }}</span>
      @if ($order->zasha->rating_avg)
        <span class="text-amber-500 ml-1">★ {{ number_format((float) $order->zasha->rating_avg, 1) }}</span>
      @endif
    </div>
  @endif
</a>
