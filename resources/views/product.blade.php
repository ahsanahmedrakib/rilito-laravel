<x-layouts.app :title="$product['name']" pageId="product">
    @php
        $p = $product;
        $reviewList = $p['reviews'] ?? [];
        $discount = !empty($p['salePrice']) && $p['salePrice'] < $p['price'] ? round((1 - $p['salePrice'] / $p['price']) * 100) : 0;
        $out = ($p['stock'] ?? 0) <= 0;
    @endphp

    <div data-product-page>
        {{-- Product data for JS --}}
        <div id="product-data" class="hidden" data-product="{{ json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"></div>
        <div data-gallery-sizes class="hidden" data-gallery-sizes="{{ json_encode($p['images'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8">
            {{-- Breadcrumb --}}
            <nav class="text-xs text-ink-400 mb-6 flex items-center gap-2">
                <a href="/" class="hover:text-brand-600">Home</a> /
                <a href="/products" class="hover:text-brand-600">Shop</a> /
                <a href="/category/{{ $p['category'] }}" class="hover:text-brand-600 capitalize">{{ $p['category'] }}</a> /
                <span class="text-ink-700 font-semibold line-clamp-1">{{ $p['name'] }}</span>
            </nav>

            <div class="grid lg:grid-cols-2 gap-10 lg:gap-14">
                {{-- Gallery --}}
                <div data-reveal="left">
                    <div data-gallery-main class="relative aspect-[4/5] rounded-3xl overflow-hidden bg-ink-100 ring-1 ring-ink-200/60">
                        <img src="{{ $p['images'][0] ?? '' }}" alt="{{ $p['name'] }}" class="w-full h-full object-cover">
                        @if($discount)
                        <span class="absolute top-4 left-4 rounded-full bg-brand-600 text-white text-xs font-bold px-3 py-1.5">-{{ $discount }}%</span>
                        @endif
                        <button data-gallery-prev class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 shadow flex items-center justify-center hover:bg-white" aria-label="Previous image">‹</button>
                        <button data-gallery-next class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 shadow flex items-center justify-center hover:bg-white" aria-label="Next image">›</button>
                    </div>
                    @if(count($p['images']) > 1)
                    <div class="flex gap-3 mt-4 overflow-x-auto no-scrollbar">
                        @foreach($p['images'] as $i => $img)
                        <button data-gallery-thumb="{{ $img }}" class="shrink-0 w-20 h-24 rounded-xl overflow-hidden bg-ink-100 ring-2 {{ $i === 0 ? 'ring-brand-500' : 'ring-ink-200' }} hover:ring-brand-400 transition-all">
                            <img src="{{ $img }}" alt="" class="w-full h-full object-cover" loading="lazy">
                        </button>
                        @endforeach
                    </div>
                    @endif
                </div>

                {{-- Info --}}
                <div data-reveal="right" data-reveal-delay="0.08">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-ink-400">{{ $p['category'] }}</p>
                    <h1 class="font-display text-3xl sm:text-4xl font-black tracking-tight mt-2">{{ $p['name'] }}</h1>

                    <div class="flex items-center gap-3 mt-3 text-sm">
                        <span class="flex text-amber-400">
                            @for($i = 1; $i <= 5; $i++)
                            <svg class="w-4 h-4 {{ $i <= round($p['rating'] ?? 0) ? 'fill-current' : 'fill-ink-200' }}" viewBox="0 0 20 20"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z"/></svg>
                            @endfor
                        </span>
                        <a href="#reviews" class="text-ink-400 hover:text-brand-600 font-medium">{{ number_format($p['rating'] ?? 0, 1) }} · {{ $p['reviewCount'] }} reviews</a>
                    </div>

                    <div class="mt-5 flex items-baseline gap-3">
                        <span id="product-price-display" class="font-display text-3xl font-black">৳{{ number_format($p['salePrice'] ?? $p['price']) }}</span>
                        @if($discount)
                        <span class="text-lg text-ink-400 line-through">৳{{ number_format($p['price']) }}</span>
                        <span class="rounded-full bg-brand-50 text-brand-700 text-xs font-bold px-3 py-1">Save {{ $discount }}%</span>
                        @endif
                    </div>
                    <p class="text-xs text-ink-400 mt-1">SKU: <span class="font-mono">{{ $p['sku'] ?? '—' }}</span> · Incl. all taxes</p>

                    @php $lowStock = !$out && (($p['stock'] ?? 0) <= ($p['lowStockThreshold'] ?? 10)); @endphp
                    @if($lowStock)
                    <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-amber-50 ring-1 ring-amber-200 text-amber-700 text-xs font-bold px-3 py-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                        Hurry! Only {{ $p['stock'] }} left in stock
                    </p>
                    @endif

                    @if(count($p['sizes'] ?? []))
                    <div class="mt-7">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-bold">Size</p>
                            <button id="open-size-guide" type="button" class="text-xs font-semibold text-brand-600 hover:underline">Size Guide</button>
                        </div>
                        <div class="flex flex-wrap gap-2 mt-3">
                            @foreach($p['sizes'] as $sz)
                            <button data-size-btn="{{ $sz }}" type="button"
                                class="min-w-[52px] rounded-xl ring-1 ring-ink-200 bg-white px-4 py-2.5 text-sm font-semibold {{ $loop->first ? 'bg-ink-950 text-white ring-ink-950' : '' }} hover:ring-ink-400 transition-all">
                                {{ $sz }}
                            </button>
                            @endforeach
                        </div>
                        <p id="stock-note" class="hidden text-xs text-brand-600 font-semibold mt-2">This item is currently out of stock.</p>
                    </div>
                    @endif

                    @if(count($p['colors'] ?? []))
                    <div class="mt-6">
                        <p class="text-sm font-bold">Color: <span class="font-medium text-ink-500">{{ $p['colors'][0]['name'] }}</span></p>
                        <div class="flex gap-2.5 mt-3">
                            @foreach($p['colors'] as $c)
                            <button data-color-btn="{{ $c['name'] }}" type="button" aria-label="{{ $c['name'] }}" title="{{ $c['name'] }}"
                                class="w-9 h-9 rounded-full ring-2 ring-offset-2 {{ $loop->first ? 'ring-brand-500' : 'ring-ink-200' }} transition-all"
                                style="background: {{ $c['hex'] ?? '#ddd' }}"></button>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <div class="mt-7 flex items-center gap-3">
                        <div class="flex items-center rounded-xl ring-1 ring-ink-200 bg-white">
                            <button id="qty-dec" class="px-4 py-3 text-ink-500 hover:text-brand-600" aria-label="Decrease quantity">−</button>
                            <span id="qty-value" class="w-10 text-center font-bold text-sm">1</span>
                            <button id="qty-inc" class="px-4 py-3 text-ink-500 hover:text-brand-600" aria-label="Increase quantity">+</button>
                        </div>
                        @if($out)
                            <span class="flex-1 rounded-xl bg-ink-100 text-ink-400 text-center text-sm font-bold py-3.5">Out of Stock</span>
                        @else
                            <button id="add-to-cart-btn" class="flex-1 rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold py-3.5 transition-colors">Add to Cart</button>
                            <button id="buy-now-btn" class="rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold px-7 py-3.5 transition-colors">Buy Now</button>
                        @endif
                    </div>

                    <p class="mt-4 text-xs text-ink-500">Delivery by <span class="font-bold text-ink-950">1–3 working days</span> in Dhaka · Free over ৳{{ number_format((int) ($siteData['freeShippingThreshold'] ?? 2000)) }} · 7-day exchange</p>

                    <div class="mt-7 space-y-3 rounded-2xl bg-white ring-1 ring-ink-200/60 p-5 text-sm">
                        <div class="flex items-center gap-3"><svg class="w-5 h-5 text-brand-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>Cash on Delivery available nationwide</div>
                        <div class="flex items-center gap-3"><svg class="w-5 h-5 text-brand-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>7-day easy exchange on all orders</div>
                        <div class="flex items-center gap-3"><svg class="w-5 h-5 text-brand-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>Fast nationwide delivery & free over ৳2,000</div>
                    </div>
                </div>
            </div>

            {{-- Tabs --}}
            <div class="mt-16 border-t border-ink-200/60">
                <div class="flex gap-8 overflow-x-auto no-scrollbar">
                    @php $tabs = [['content'], ['details'], ['reviews']]; @endphp
                    <a href="#description" class="py-5 text-sm font-bold border-b-2 border-ink-950 whitespace-nowrap">Description</a>
                    <a href="#details" class="py-5 text-sm font-bold text-ink-400 hover:text-ink-950 whitespace-nowrap">Details</a>
                    <a href="#reviews" class="py-5 text-sm font-bold text-ink-400 hover:text-ink-950 whitespace-nowrap">Reviews ({{ $p['reviewCount'] ?? 0 }})</a>
                </div>

                <div id="description" class="py-10 max-w-3xl">
                    <h2 class="font-display text-2xl font-black tracking-tight mb-4">Description</h2>
                    <div class="prose-sm text-ink-600 leading-relaxed space-y-3 whitespace-pre-line">{{ $p['description'] }}</div>
                </div>

                @if(count($p['details'] ?? []))
                <div id="details" class="py-10 max-w-3xl border-t border-ink-200/60">
                    <h2 class="font-display text-2xl font-black tracking-tight mb-5">Details</h2>
                    <dl class="grid sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                        @foreach($p['details'] as $k => $v)
                        <div class="flex justify-between gap-4 py-2 border-b border-ink-200/40">
                            <dt class="text-ink-400">{{ $k }}</dt>
                            <dd class="font-semibold text-right">{{ $v }}</dd>
                        </div>
                        @endforeach
                    </dl>
                    @if(!empty($p['sizeGuideImage']))
                    <img src="{{ $p['sizeGuideImage'] }}" alt="Size guide" class="mt-6 rounded-2xl" loading="lazy">
                    @endif
                </div>
                @endif

                <div id="reviews" class="py-10 border-t border-ink-200/60">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
                        <h2 class="font-display text-2xl font-black tracking-tight">Customer Reviews</h2>
                        @if(!$out)
                        <button id="open-review-modal" class="rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold px-6 py-3 transition-colors">Write a Review</button>
                        @endif
                    </div>
                    <div class="grid lg:grid-cols-3 gap-8">
                        <div>
                            <div class="text-center lg:text-left">
                                <p class="font-display text-5xl font-black">{{ number_format($p['rating'] ?? 0, 1) }}</p>
                                <div class="flex justify-center lg:justify-start text-amber-400 gap-0.5 mt-2">
                                    @for($i = 1; $i <= 5; $i++)
                                    <svg class="w-4 h-4 {{ $i <= round($p['rating'] ?? 0) ? 'fill-current' : 'fill-ink-200' }}" viewBox="0 0 20 20"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z"/></svg>
                                    @endfor
                                </div>
                                <p class="text-xs text-ink-400 mt-2">{{ $p['reviewCount'] }} verified reviews</p>
                            </div>
                        </div>
                        <div class="lg:col-span-2 space-y-4">
                            @forelse($reviewList as $i => $r)
                            <article class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="w-10 h-10 rounded-full bg-ink-100 text-ink-700 flex items-center justify-center text-xs font-black">{{ strtoupper(substr($r['author'], 0, 1)) }}</span>
                                        <div>
                                            <p class="font-bold text-sm">{{ $r['author'] }}</p>
                                            <p class="text-xs text-ink-400">{{ $r['date'] }}</p>
                                        </div>
                                    </div>
                                    <div class="flex text-amber-400 gap-0.5">
                                        @for($s = 1; $s <= 5; $s++)
                                        <svg class="w-3.5 h-3.5 {{ $s <= $r['rating'] ? 'fill-current' : 'fill-ink-200' }}" viewBox="0 0 20 20"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z"/></svg>
                                        @endfor
                                    </div>
                                </div>
                                @if($r['title'])
                                <h3 class="font-bold text-sm mt-4">{{ $r['title'] }}</h3>
                                @endif
                                <p class="text-sm text-ink-600 mt-1.5 leading-relaxed">{{ $r['body'] }}</p>
                            </article>
                            @empty
                            <p class="text-sm text-ink-400 py-10 text-center">No reviews yet. Be the first to review this product!</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Related scroller --}}
        @if(count($relatedProducts))
        <section class="mt-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-end justify-between mb-8">
                <h2 class="font-display text-2xl font-black tracking-tight">You May Also Like</h2>
                <a href="/products" class="text-xs font-bold uppercase tracking-wider text-ink-500 hover:text-brand-600">View All →</a>
            </div>
            <div data-scroller class="relative">
                <div data-scroller-track class="flex gap-5 overflow-x-auto no-scrollbar px-4 sm:px-6 lg:px-8 max-w-none snap-x snap-mandatory pb-2">
                    @foreach($relatedProducts as $rp)
                    <div class="snap-start shrink-0 w-[240px] sm:w-[260px]">
                        <x-product-card :product="$rp" />
                    </div>
                    @endforeach
                </div>
                <div class="hidden lg:flex gap-3 absolute -top-14 right-8">
                    <button data-scroller-prev class="w-11 h-11 rounded-full bg-white ring-1 ring-ink-200 flex items-center justify-center hover:ring-brand-400" aria-label="Previous">‹</button>
                    <button data-scroller-next class="w-11 h-11 rounded-full bg-white ring-1 ring-ink-200 flex items-center justify-center hover:ring-brand-400" aria-label="Next">›</button>
                </div>
            </div>
        </section>
        @endif
    </div>

    {{-- Review modal --}}
    <div id="review-modal" class="hidden fixed inset-0 z-[96] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-ink-950/50 backdrop-blur-[2px]" data-close-review></div>
        <div class="relative w-full max-w-md rounded-3xl bg-cream p-8 animate-scale-in max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-display text-xl font-black tracking-tight">Write a Review</h3>
                <button data-close-review class="p-2 rounded-full hover:bg-ink-100" aria-label="Close">✕</button>
            </div>
            <form id="review-form" class="space-y-4">
                <input type="hidden" name="productId" value="{{ $p['id'] }}">
                <input type="hidden" id="review-rating" name="rating" value="5">
                <div>
                    <div class="flex gap-1 text-ink-200">
                        @for($i = 1; $i <= 5; $i++)
                        <button type="button" data-rating-star="{{ $i }}" class="star-rating {{ $i <= 5 ? 'text-amber-400' : '' }}" aria-label="{{ $i }} star">
                            <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z"/></svg>
                        </button>
                        @endfor
                    </div>
                </div>
                <input name="author" placeholder="Your name" required class="w-full rounded-xl bg-white ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                <input name="title" placeholder="Review title (optional)" class="w-full rounded-xl bg-white ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                <textarea name="body" placeholder="Share your experience…" rows="4" required class="w-full rounded-xl bg-white ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500 resize-none"></textarea>
                <button type="submit" class="w-full rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold py-3.5 transition-colors">Submit Review</button>
            </form>
        </div>
    </div>

    {{-- Size guide modal --}}
    @if(!empty($p['sizeGuideImage']) || preg_match('/sizes?/i', $p['description'] ?? ''))
    <div id="size-guide-modal" class="hidden fixed inset-0 z-[96] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-ink-950/50 backdrop-blur-[2px]" data-close-size-guide></div>
        <div class="relative w-full max-w-md rounded-3xl bg-cream p-8 animate-scale-in max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-display text-xl font-black tracking-tight">Size Guide</h3>
                <button data-close-size-guide class="p-2 rounded-full hover:bg-ink-100" aria-label="Close">✕</button>
            </div>
            @if(!empty($p['sizeGuideImage']))
            <img src="{{ $p['sizeGuideImage'] }}" alt="Size guide" class="rounded-2xl">
            @else
            <p class="text-sm text-ink-600">{{ $p['description'] }}</p>
            @endif
        </div>
    </div>
    @endif
</x-layouts.app>