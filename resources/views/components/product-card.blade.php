@props(['product', 'index' => 0])
@php
    $p = $product;
    $discount = !empty($p['salePrice']) && $p['salePrice'] < $p['price'] ? round((1 - $p['salePrice'] / $p['price']) * 100) : 0;
    $image = $p['images'][0] ?? '';
    $sale = $p['salePrice'] ?? $p['price'];
    $wishId = $p['slug'] ?? $p['id'];
    $firstSize = $p['sizes'][0] ?? '';
    $firstColor = $p['colors'][0]['name'] ?? '';
    $out = ($p['stock'] ?? 0) <= 0;
@endphp
<div class="group relative rounded-2xl bg-white ring-1 ring-ink-200/60 overflow-hidden hover:shadow-xl hover:shadow-ink-900/5 transition-shadow animate-fade-in">
    <button data-toggle-wishlist="{{ $wishId }}"
        class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-white/95 text-ink-400 ring-1 ring-ink-200 flex items-center justify-center shadow-sm hover:text-brand-500 transition-colors"
        aria-label="Toggle wishlist" aria-pressed="false">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
    </button>
    @if($discount)
        <span class="absolute top-3 left-3 z-10 rounded-full bg-brand-600 text-white text-[10px] font-bold px-2.5 py-1">-{{ $discount }}%</span>
    @endif
    @if(!empty($p['isNew']))
        <span class="absolute top-3 left-3 z-10 rounded-full bg-ink-950 text-white text-[10px] font-bold px-2.5 py-1">NEW</span>
    @endif
    @if($out)
        <span class="absolute top-3 left-3 z-10 rounded-full bg-ink-950/90 text-white text-[10px] font-bold px-2.5 py-1">OUT OF STOCK</span>
    @elseif(($p['stock'] ?? 0) <= ($p['lowStockThreshold'] ?? 10))
        <span class="absolute top-3 left-3 z-10 rounded-full bg-amber-500 text-white text-[10px] font-bold px-2.5 py-1">LOW STOCK</span>
    @endif
    <a href="/product/{{ $p['slug'] }}" class="block">
        <div class="aspect-[4/5] bg-ink-100 overflow-hidden">
            <img src="{{ $image }}" alt="{{ $p['name'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
        </div>
        <div class="p-4">
            <p class="text-[11px] text-ink-400 capitalize">{{ $p['category'] }}</p>
            <h3 class="font-semibold text-sm mt-0.5 line-clamp-1 group-hover:text-brand-600">{{ $p['name'] }}</h3>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xs font-bold text-amber-500">★</span>
                <span class="text-xs text-ink-400">{{ number_format($p['rating'] ?? 0, 1) }} ({{ $p['reviewCount'] ?? 0 }})</span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="font-bold">৳{{ number_format($sale) }}</span>
                @if($discount)
                    <span class="text-xs text-ink-400 line-through">৳{{ number_format($p['price']) }}</span>
                @endif
            </div>
        </div>
    </a>
    <div class="p-4 pt-0">
        @if($out)
            <div class="w-full rounded-lg bg-ink-100 text-ink-400 text-center text-xs font-semibold py-2.5">Unavailable</div>
        @else
            <button data-add-to-cart="{{ $p['id'] }}"
                data-product="{{ json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                data-size="{{ $firstSize }}" data-color="{{ $firstColor }}"
                class="w-full rounded-lg bg-ink-950 hover:bg-brand-600 text-white text-xs font-semibold py-2.5 transition-colors">
                Add to Cart
            </button>
        @endif
    </div>
</div>