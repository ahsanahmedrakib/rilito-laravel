<x-layouts.app title="Home" pageId="home">
    @php
        $heroSlides = collect($siteData['heroSlides'] ?? [])->where('active', true)->values()->all();
        $values = $siteData['homeValues'] ?? [];
        $testimonials = $siteData['testimonials'] ?? [];
        $banner = $siteData['editorialBanner'] ?? [];
        $featured = collect($products)->where('featured', true)->take(8)->values()->all();
        $newArrivals = collect($products)->where('isNew', true)->take(10)->values()->all();
        if (!count($newArrivals)) { $newArrivals = array_slice($products, 0, 10); }
        $best = collect($products)->where('isBestSeller', true)->take(8)->values()->all();
    @endphp

    {{-- Hero slider --}}
    <section data-hero-slider data-autoplay="true" data-autoplay-speed="6000" class="relative overflow-hidden bg-ink-950 min-h-[420px] md:min-h-[560px] lg:min-h-[620px]">
        @foreach($heroSlides as $i => $slide)
            <div data-hero-slide class="absolute inset-0 {{ $i === 0 ? 'opacity-100 z-[2]' : 'opacity-0 z-[1]' }}" aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
                <img src="{{ $slide['image'] }}" alt="{{ $slide['title'] }}" class="absolute inset-0 w-full h-full object-cover" loading="{{ $i === 0 ? 'eager' : 'lazy' }}">
                <div class="absolute inset-0 bg-gradient-to-t from-ink-950/85 via-ink-950/35 to-ink-950/10"></div>
                <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-full flex items-end pb-20 lg:pb-24">
                    <div class="max-w-xl">
                        <p class="text-brand-400 text-xs font-bold uppercase tracking-[0.25em]">{{ $slide['eyebrow'] }}</p>
                        <h2 class="font-display text-4xl sm:text-5xl lg:text-6xl font-black tracking-tight text-white mt-3">{{ $slide['title'] }}</h2>
                        <p class="text-cream/80 text-sm sm:text-base mt-4 max-w-md">{{ $slide['subtitle'] }}</p>
                        <a href="{{ $slide['cta']['href'] ?? '/products' }}" class="mt-7 inline-flex rounded-full bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold px-8 py-4 transition-colors">
                            {{ $slide['cta']['label'] ?? 'Shop Now' }}
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
        <button data-hero-prev class="absolute left-4 top-1/2 -translate-y-1/2 z-10 w-11 h-11 rounded-full bg-white/10 backdrop-blur text-white flex items-center justify-center hover:bg-white/20 transition-colors" aria-label="Previous slide">‹</button>
        <button data-hero-next class="absolute right-4 top-1/2 -translate-y-1/2 z-10 w-11 h-11 rounded-full bg-white/10 backdrop-blur text-white flex items-center justify-center hover:bg-white/20 transition-colors" aria-label="Next slide">›</button>
    </section>

    {{-- Values strip --}}
    @if(count($values))
    <section class="border-b border-ink-200/60 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 lg:grid-cols-4 gap-8 py-10">
            @foreach($values as $v)
            <div data-reveal="fade" data-reveal-delay="{{ $loop->index * 0.08 }}" class="flex items-start gap-4">
                <span class="w-11 h-11 rounded-xl bg-ink-950 text-white flex items-center justify-center shrink-0">
                    @if($v['icon'] === 'truck')
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                    @elseif($v['icon'] === 'cash')
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg>
                    @elseif($v['icon'] === 'refresh')
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                    @else
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                    @endif
                </span>
                <div>
                    <p class="font-bold text-sm">{{ $v['title'] }}</p>
                    <p class="text-xs text-ink-400 mt-1 leading-relaxed">{{ $v['text'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- Categories --}}
    @if(count($categories))
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-20">
        <div class="flex items-end justify-between mb-8" data-reveal="up">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Shop by Category</p>
                <h2 class="font-display text-3xl font-black tracking-tight mt-2">Find Your Fit</h2>
            </div>
            <a href="/products" class="hidden sm:inline-flex text-xs font-bold uppercase tracking-wider text-ink-500 hover:text-brand-600">View All →</a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-5">
            @foreach($categories as $c)
            <a href="/category/{{ $c['slug'] }}" data-reveal="up" data-reveal-delay="{{ $loop->index * 0.08 }}" class="group relative overflow-hidden rounded-2xl aspect-[4/5]">
                <img src="{{ $c['image'] }}" alt="{{ $c['name'] }}" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-ink-950/80 via-ink-950/10 to-transparent"></div>
                <div class="absolute bottom-0 inset-x-0 p-5">
                    <h3 class="font-display font-black text-lg text-white">{{ $c['name'] }}</h3>
                    <p class="text-xs text-cream/70 mt-1">{{ $c['tagline'] }}</p>
                </div>
            </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- Featured products --}}
    @if(count($featured))
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24">
        <div class="flex items-end justify-between mb-8" data-reveal="up" data-reveal-delay="0">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Handpicked</p>
                <h2 class="font-display text-3xl font-black tracking-tight mt-2">Featured This Week</h2>
            </div>
            <a href="/products" class="hidden sm:inline-flex text-xs font-bold uppercase tracking-wider text-ink-500 hover:text-brand-600">Shop All →</a>
        </div>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4 gap-y-8" data-reveal="up" data-reveal-delay="0.1">
            @foreach($featured as $p)
                <x-product-card :product="$p" />
            @endforeach
        </div>
    </section>
    @endif

    {{-- New arrivals scroller --}}
    @if(count($newArrivals))
    <section class="mt-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-end justify-between mb-8" data-reveal="up">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Just Dropped</p>
                <h2 class="font-display text-3xl font-black tracking-tight mt-2">New Arrivals</h2>
            </div>
            <a href="/products" class="hidden sm:inline-flex text-xs font-bold uppercase tracking-wider text-ink-500 hover:text-brand-600">Shop All →</a>
        </div>
        <div data-scroller class="relative" data-reveal="up" data-reveal-delay="0.1">
            <div data-scroller-track class="flex gap-5 overflow-x-auto no-scrollbar px-4 sm:px-6 lg:px-8 max-w-none snap-x snap-mandatory pb-2">
                @foreach($newArrivals as $p)
                    <div class="snap-start shrink-0 w-[240px] sm:w-[260px]">
                        <x-product-card :product="$p" />
                    </div>
                @endforeach
            </div>
            <div class="hidden lg:flex gap-3 absolute -top-14 right-8">
                <button data-scroller-prev class="w-11 h-11 rounded-full bg-white ring-1 ring-ink-200 flex items-center justify-center hover:ring-brand-400 disabled:opacity-40" aria-label="Previous">‹</button>
                <button data-scroller-next class="w-11 h-11 rounded-full bg-white ring-1 ring-ink-200 flex items-center justify-center hover:ring-brand-400 disabled:opacity-40" aria-label="Next">›</button>
            </div>
        </div>
    </section>
    @endif

    {{-- Editorial banner --}}
    @if(!empty($banner['title']))
    <section data-reveal="up" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24">
        <div class="relative overflow-hidden rounded-3xl bg-ink-950">
            <img src="{{ $banner['image'] }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-60" loading="lazy">
            <div class="absolute inset-0 bg-gradient-to-r from-ink-950/90 via-ink-950/40 to-transparent"></div>
            <div class="relative p-10 sm:p-16 max-w-xl">
                <p class="text-brand-400 text-xs font-bold uppercase tracking-[0.25em]">{{ $banner['eyebrow'] }}</p>
                <h2 class="font-display text-4xl sm:text-5xl font-black tracking-tight text-white mt-4 whitespace-pre-line">{{ $banner['title'] }}</h2>
                <p class="text-cream/80 text-sm mt-5 leading-relaxed">{{ $banner['subtitle'] }}</p>
                @if(!empty($banner['primaryCta']))
                <a href="{{ $banner['primaryCta']['href'] ?? '/products' }}" class="mt-8 inline-flex rounded-full bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold px-8 py-4 transition-colors">{{ $banner['primaryCta']['label'] ?? 'Shop Now' }}</a>
                @endif
                @if(!empty($banner['secondaryCta']))
                <a href="{{ $banner['secondaryCta']['href'] ?? '/products' }}" class="mt-8 ml-3 inline-flex rounded-full ring-1 ring-white/40 hover:bg-white/10 text-white text-sm font-bold px-8 py-4 transition-colors">{{ $banner['secondaryCta']['label'] ?? 'More' }}</a>
                @endif
            </div>
        </div>
    </section>
    @endif

    {{-- Best sellers --}}
    @if(count($best))
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24">
        <div class="flex items-end justify-between mb-8" data-reveal="up">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Customer Favourites</p>
                <h2 class="font-display text-3xl font-black tracking-tight mt-2">Best Sellers</h2>
            </div>
            <a href="/products" class="hidden sm:inline-flex text-xs font-bold uppercase tracking-wider text-ink-500 hover:text-brand-600">Shop All →</a>
        </div>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4 gap-y-8" data-reveal="up" data-reveal-delay="0.1">
            @foreach($best as $p)
                <x-product-card :product="$p" />
            @endforeach
        </div>
    </section>
    @endif

    {{-- Testimonials --}}
    @if(count($testimonials))
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24">
        <div class="text-center mb-10" data-reveal="fade">
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Why They Stay</p>
            <h2 class="font-display text-3xl font-black tracking-tight mt-2">Rilito Reviews</h2>
        </div>
        <div class="grid md:grid-cols-3 gap-5">
            @foreach($testimonials as $t)
            <figure data-reveal="up" data-reveal-delay="{{ $loop->index * 0.1 }}" class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-8 flex flex-col">
                <div class="flex text-amber-400 gap-0.5 mb-4">
                    @for($i = 0; $i < 5; $i++)
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z"/></svg>
                    @endfor
                </div>
                <blockquote class="text-sm text-ink-600 leading-relaxed flex-1">“{{ $t['text'] }}”</blockquote>
                <figcaption class="flex items-center gap-3 mt-6">
                    <span class="w-10 h-10 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center text-xs font-black">{{ $t['initials'] }}</span>
                    <div>
                        <p class="text-sm font-bold">{{ $t['name'] }}</p>
                        <p class="text-xs text-ink-400">{{ $t['role'] }}</p>
                    </div>
                </figcaption>
            </figure>
            @endforeach
        </div>
    </section>
    @endif
</x-layouts.app>