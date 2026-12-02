@props(['product', 'size' => 'size-11'])
@php $tone = $product->category?->color ?? 'slate'; $icon = $product->type === 'service' ? 'wrench' : ($product->category?->icon ?? 'package'); @endphp
@if ($product->imageUrl())
    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" class="{{ $size }} shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10">
@else
    <span class="tone-{{ $tone }} tile {{ $size }}"><x-icon :name="$icon" class="size-1/2" /></span>
@endif
