@props([
    'title' => null,
    'pageId' => null,
])
@php
    $site = app(\App\Services\SiteService::class)::settings();
    $cats = [];
    $couponsData = [];
    $productsForJs = [];
    try {
        $cats = app(\App\Http\Controllers\StoreController::class)->categoriesData();
        $couponsData = app(\App\Http\Controllers\StoreController::class)->couponsData();
    } catch (\Throwable $e) {}
    try {
        $productsForJs = \App\Models\Product::where('deleted', false)->orderBy('id')->get()
            ->map(fn ($p) => $p->toProductArray())->values()->all();
    } catch (\Throwable $e) {}

    $marquee = $site['marqueeTexts'] ?? [];
    $newsletter = $site['newsletter'] ?? [];
    $hotline = \App\Support\Rilito::HOTLINE;
    $whatsapp = \App\Support\Rilito::WHATSAPP_URL;
    $fb = \App\Support\Rilito::FACEBOOK_URL;
    $ig = \App\Support\Rilito::INSTAGRAM_URL;
    $tiktok = \App\Support\Rilito::TIKTOK_URL;
    $youtube = \App\Support\Rilito::YOUTUBE_URL;
    $shippingFee = (int) ($site['shippingFee'] ?? 100);
    $freeThreshold = (int) ($site['freeShippingThreshold'] ?? 2000);
    $trending = \App\Support\Rilito::TRENDING_SEARCHES;
    $statusSteps = \App\Support\Rilito::ORDER_STATUS_STEPS;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $metaDescription ?? 'Rilito — stylish clothing, tees, panjabi & more. Cash on Delivery across Bangladesh.' }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title . ' — ' : '' }}Rilito</title>
    <link rel="icon" type="image/png" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='50' fill='%23e11d2e'/%3E%3Ctext x='50' y='68' font-size='52' font-family='Arial' font-weight='900' text-anchor='middle' fill='white'%3ER%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen text-ink-950 antialiased" data-page="{{ $pageId }}">

    <script>
        window.__RILITO_HOTLINE__ = {{ \Illuminate\Support\Js::from($hotline) }};
        window.__RILITO_WHATSAPP__ = {{ \Illuminate\Support\Js::from($whatsapp) }};
        window.__RILITO_FB__ = {{ \Illuminate\Support\Js::from($fb) }};
        window.__RILITO_IG__ = {{ \Illuminate\Support\Js::from($ig) }};
        window.__RILITO_TIKTOK__ = {{ \Illuminate\Support\Js::from($tiktok) }};
        window.__RILITO_YOUTUBE__ = {{ \Illuminate\Support\Js::from($youtube) }};
        window.__RILITO_TRENDING__ = {{ \Illuminate\Support\Js::from($trending) }};
        window.__RILITO_CATEGORIES__ = {{ \Illuminate\Support\Js::from($cats) }};
        window.__RILITO_COUPONS__ = {{ \Illuminate\Support\Js::from($couponsData) }};
        window.__RILITO_SETTINGS__ = {{ \Illuminate\Support\Js::from($site) }};
        window.__RILITO_PRODUCTS__ = {{ \Illuminate\Support\Js::from($productsForJs) }};
        window.__ORDER_STATUS_STEPS__ = {{ \Illuminate\Support\Js::from($statusSteps) }};
        window.__RILITO_AUTHED__ = {{ \Illuminate\Support\Facades\Auth::guard('customer')->check() ? 'true' : 'false' }};
        window.__RILITO_SHIPPING_FEE__ = {{ $shippingFee }};
        window.__RILITO_FREE_SHIPPING__ = {{ $freeThreshold }};
    </script>

    {{-- Top marquee bar --}}
    @if($marquee)
    <div class="bg-ink-950 text-cream text-[11px] font-semibold tracking-[0.14em] overflow-hidden">
        <div class="flex w-max animate-marquee py-2.5">
            @for($i = 0; $i < 2; $i++)
                @foreach($marquee as $item)
                    <span class="shrink-0 px-8 flex items-center gap-8 uppercase">
                        {{ $item }}
                        <svg class="w-1.5 h-1.5 fill-brand-500" viewBox="0 0 8 8"><circle cx="4" cy="4" r="4"/></svg>
                    </span>
                @endforeach
            @endfor
        </div>
    </div>
    @endif

    {{-- Header --}}
    <header id="site-header" class="sticky top-0 z-50 bg-cream/85 backdrop-blur-md border-b border-ink-200/60 transition-shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3 h-16 lg:h-20">
                {{-- Mobile menu --}}
                <button data-open-mobile class="lg:hidden p-2 -ml-2 rounded-full hover:bg-ink-100" aria-label="Open menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                {{-- Logo --}}
                <a href="/" class="flex items-center gap-2 shrink-0">
                    <span class="w-9 h-9 rounded-xl bg-brand-600 text-white font-display font-black text-lg flex items-center justify-center tracking-tight animate-logo-breathe">R</span>
                    <span class="font-display font-black text-xl tracking-tight hidden sm:block">RILITO</span>
                </a>

                {{-- Desktop nav --}}
                <nav class="hidden lg:flex items-center gap-7 ml-8 text-sm font-semibold">
                    <a href="/products" class="hover:text-brand-600 transition-colors">Shop</a>
                    <button id="categories-toggle" class="flex items-center gap-1.5 hover:text-brand-600 transition-colors">
                        Categories
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                    </button>
                    <a href="/blog" class="hover:text-brand-600 transition-colors">Blog</a>
                    <a href="/track-order" class="hover:text-brand-600 transition-colors">Track Order</a>
                    <a href="/contact" class="hover:text-brand-600 transition-colors">Contact</a>
                </nav>

                <div class="flex-1"></div>

                {{-- Right icons --}}
                <div class="flex items-center gap-1 sm:gap-2">
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="hidden sm:flex p-2 rounded-full hover:bg-[#25D366]/10 text-[#25D366]" aria-label="WhatsApp">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.511-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.884 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                    </a>
                    <button data-open-search class="p-2 rounded-full hover:bg-ink-100" aria-label="Search">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                    </button>
                    <a href="{{ \Illuminate\Support\Facades\Auth::guard('customer')->check() ? '/account' : '/login' }}" class="p-2 rounded-full hover:bg-ink-100" aria-label="Account">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                    </a>
                    <a href="/wishlist" class="relative p-2 rounded-full hover:bg-ink-100" aria-label="Wishlist">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                        <span id="wishlist-badge" class="hidden absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-brand-600 text-white text-[10px] font-bold flex items-center justify-center">0</span>
                    </a>
                    <button data-open-cart class="relative p-2 rounded-full hover:bg-ink-100" aria-label="Open cart">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
                        <span id="cart-badge" class="hidden absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-ink-950 text-white text-[10px] font-bold flex items-center justify-center">0</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Categories dropdown --}}
        @if(count($cats))
        <div id="categories-panel" class="hidden absolute inset-x-0 top-full bg-cream border-b border-ink-200/60 shadow-lg shadow-ink-900/5">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 md:grid-cols-4 gap-px bg-ink-200/60">
                @foreach($cats as $c)
                <a href="/category/{{ $c['slug'] }}" class="flex flex-col gap-3 p-6 bg-cream hover:bg-white transition-colors">
                    <div class="aspect-[4/3] rounded-xl overflow-hidden bg-ink-100">
                        <img src="{{ $c['image'] }}" alt="{{ $c['name'] }}" class="w-full h-full object-cover hover:scale-105 transition-transform duration-500" loading="lazy">
                    </div>
                    <div>
                        <p class="font-semibold">{{ $c['name'] }}</p>
                        <p class="text-xs text-ink-400 mt-0.5">{{ $c['tagline'] }}</p>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </header>

    <main>
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="mt-24 bg-white border-t border-ink-200/60">
        {{-- Newsletter --}}
        @if($newsletter)
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 border-b border-ink-200/60">
            <div class="max-w-xl mx-auto text-center">
                <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-brand-600">{{ $newsletter['title'] ?? 'Get 10% Off Your First Order' }}</span>
                <h2 class="font-display text-3xl font-black tracking-tight mt-3">{{ $newsletter['subtitle'] ?? '' }}</h2>
                <form id="newsletter-form" class="mt-7 flex flex-col sm:flex-row gap-3 max-w-md mx-auto">
                    <input type="email" placeholder="{{ $newsletter['placeholder'] ?? 'Enter your email address' }}" required class="flex-1 rounded-xl ring-1 ring-ink-200 bg-cream px-5 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                    <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-8 py-3.5 hover:bg-ink-800 transition-colors">{{ $newsletter['buttonLabel'] ?? 'Subscribe' }}</button>
                </form>
                <p class="text-xs text-ink-400 mt-4">{{ $newsletter['codeIntro'] ?? 'Use code' }} <span class="font-mono font-bold text-ink-950">{{ $newsletter['codeValue'] ?? 'RILITO10' }}</span> {{ $newsletter['codeOutro'] ?? 'at checkout' }}</p>
            </div>
        </div>
        @endif

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-10">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-10 py-14">
                <div class="col-span-2 md:col-span-1">
                    <div class="flex items-center gap-2">
                        <span class="w-9 h-9 rounded-xl bg-brand-600 text-white font-display font-black text-lg flex items-center justify-center tracking-tight">R</span>
                        <span class="font-display font-black text-xl tracking-tight">RILITO</span>
                    </div>
                    <p class="text-sm text-ink-500 mt-4 leading-relaxed">Clothing designed for the way you actually live — sharp fits, honest fabric and delivery that shows up when we say it will.</p>
                    <div class="flex gap-3 mt-6">
                        <a href="{{ $fb }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-ink-100 text-[#1877F2] hover:bg-[#1877F2]/10 flex items-center justify-center transition-colors" aria-label="Facebook">
                            <svg class="w-[18px] h-[18px]" fill="currentColor" viewBox="0 0 24 24"><path d="M13.5 21v-7.5h2.52l.38-2.93h-2.9V8.71c0-.85.24-1.43 1.45-1.43h1.55V4.62c-.27-.04-1.2-.12-2.28-.12-2.25 0-3.8 1.38-3.8 3.9v2.17H7.9v2.93h2.52V21h3.08Z"/></svg>
                        </a>
                        <a href="{{ $ig }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-ink-100 text-[#E4405F] hover:bg-[#E4405F]/10 flex items-center justify-center transition-colors" aria-label="Instagram">
                            <svg class="w-[18px] h-[18px]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.16.05 1.8.25 2.22.41.56.22.95.48 1.37.9.42.42.68.81.9 1.37.16.42.36 1.06.41 2.22.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.16-.25 1.8-.41 2.22-.22.56-.48.95-.9 1.37-.42.42-.81.68-1.37.9-.42.16-1.06.36-2.22.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.16-.05-1.8-.25-2.22-.41a3.7 3.7 0 0 1-1.37-.9 3.7 3.7 0 0 1-.9-1.37c-.16-.42-.36-1.06-.41-2.22C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.16.25-1.8.41-2.22.22-.56.48-.95.9-1.37.42-.42.81-.68 1.37-.9.42-.16 1.06-.36 2.22-.41C8.42 2.17 8.8 2.16 12 2.16Zm0 3.68A6.16 6.16 0 1 0 18.16 12 6.16 6.16 0 0 0 12 5.84Zm0 10.16A4 4 0 1 1 16 12a4 4 0 0 1-4 4Zm6.4-10.4a1.44 1.44 0 1 1-1.44-1.44 1.44 1.44 0 0 1 1.44 1.44Z"/></svg>
                        </a>
                        <a href="{{ $tiktok }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-ink-100 text-[#000000] hover:bg-black/5 flex items-center justify-center transition-colors" aria-label="TikTok">
                            <svg class="w-[16px] h-[16px]" fill="currentColor" viewBox="0 0 24 24"><path d="M21 8.01a5.76 5.76 0 0 1-3.33-1.03A5.76 5.76 0 0 1 15.48 4h-3.02v12.1a2.9 2.9 0 1 1-2.9-2.9c.3 0 .58.05.85.14v-3.08a6.04 6.04 0 0 0-.85-.06 6 6 0 1 0 6 6V9.1a8.65 8.65 0 0 0 4.44 1.24V8.4c.16-.12.33-.24.5-.39Z"/></svg>
                        </a>
                    </div>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-ink-400">Shop</p>
                    <ul class="mt-4 space-y-3 text-sm text-ink-600">
                        <li><a href="/products" class="hover:text-brand-600">All Products</a></li>
                        @foreach(array_slice($cats, 0, 4) as $c)
                        <li><a href="/category/{{ $c['slug'] }}" class="hover:text-brand-600">{{ $c['name'] }}</a></li>
                        @endforeach
                        <li><a href="/wishlist" class="hover:text-brand-600">Wishlist</a></li>
                    </ul>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-ink-400">Support</p>
                    <ul class="mt-4 space-y-3 text-sm text-ink-600">
                        <li><a href="/track-order" class="hover:text-brand-600">Track Order</a></li>
                        <li><a href="/pages/delivery" class="hover:text-brand-600">Delivery & Shipping</a></li>
                        <li><a href="/pages/returns" class="hover:text-brand-600">Returns & Exchange</a></li>
                        <li><a href="/pages/faq" class="hover:text-brand-600">FAQ</a></li>
                        <li><a href="/contact" class="hover:text-brand-600">Contact Us</a></li>
                    </ul>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-ink-400">Company</p>
                    <ul class="mt-4 space-y-3 text-sm text-ink-600">
                        <li><a href="/pages/about" class="hover:text-brand-600">About Us</a></li>
                        <li><a href="/blog" class="hover:text-brand-600">Blog</a></li>
                        <li><a href="/pages/privacy" class="hover:text-brand-600">Privacy Policy</a></li>
                        <li><a href="/pages/terms" class="hover:text-brand-600">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-ink-200/60 py-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-ink-400">© {{ date('Y') }} Rilito. All rights reserved.</p>
                <div class="flex items-center gap-3 text-xs text-ink-500">
                    <a href="tel:{{ $hotline }}" class="flex items-center gap-2 font-semibold hover:text-brand-600">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.57.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.57 1 1 0 0 1-.25 1.02Z"/></svg>
                        {{ $hotline }}
                    </a>
                    <span class="hidden sm:block">·</span>
                    <span>Free delivery over ৳{{ number_format($freeThreshold) }}</span>
                </div>
            </div>
        </div>
    </footer>

    @include('partials.chat-widget')

    @stack('scripts')
</body>
</html>