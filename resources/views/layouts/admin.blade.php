@php
    $activeTitle = trim($__env->yieldContent('title'));
    $pageTitle = $activeTitle !== '' ? $activeTitle : ($pageTitle ?? 'Admin');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $pageTitle ?? 'Admin') — Rilito Admin</title>
    <link rel="icon" type="image/png" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='50' fill='%23e11d2e'/%3E%3Ctext x='50' y='68' font-size='52' font-family='Arial' font-weight='900' text-anchor='middle' fill='white'%3ER%3C/text%3E%3C/svg%3E">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-cream text-ink-950 antialiased">
    <div class="flex h-screen overflow-hidden">
        {{-- Sidebar --}}
        <aside class="hidden lg:flex h-full w-64 shrink-0 flex-col bg-ink-950 text-white">
            <div class="flex items-center gap-2.5 px-6 h-16 border-b border-white/10">
                <span class="w-8 h-8 rounded-lg bg-brand-600 text-white font-display font-black flex items-center justify-center">R</span>
                <div>
                    <p class="font-display font-black tracking-tight leading-none">RILITO</p>
                    <p class="text-[10px] text-white/50 mt-0.5">Admin Console</p>
                </div>
            </div>
            <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-sm">
                @php
                    $nav = [
                        ['/admin', 'Dashboard', 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z'],
                        ['/admin/products', 'Products', 'M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z'],
                        ['/admin/inventory', 'Inventory', 'M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z'],
                        ['/admin/categories', 'Categories', 'M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z'],
                        ['/admin/orders', 'Orders', 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z'],
                        ['/admin/orders/track', 'Track Orders', 'M9 3.75H6.912a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H15M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859M12 3v8.25m0 0-3-3m3 3 3-3'],
                        ['/admin/coupons', 'Coupons', 'M21 11.25v8.25a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 1 0 9.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1 1 14.625 7.5H12m0 0V21m-8.625-9.75h18c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125h-18c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z'],
                        ['/admin/users', 'Customers', 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
                        ['/admin/reviews', 'Reviews', 'M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.061.513A3.995 3.995 0 0 0 2.25 6.741v4.018Z'],
                        ['/admin/contact', 'Contact', 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75'],
                        ['/admin/deleted', 'Deleted Items', 'M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916'],
                    ];
                    $nav2 = [
                        ['/admin/hero-slides', 'Hero Slides', 'M2.25 15.75 5.25 12l3.75 4.5 5.25-7.5 4.5 6.75H21M4.5 21h15a2.25 2.25 0 0 0 2.25-2.25V5.25A2.25 2.25 0 0 0 19.5 3h-15a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 4.5 21Z'],
                        ['/admin/marquee', 'Marquee', 'M3.75 7.5h16.5M3.75 12h16.5M3.75 16.5h16.5'],
                        ['/admin/payment', 'Payment & Shipping', 'M2.25 8.25h19.5v7.5H2.25v-7.5Zm7.5 7.5h4.5'],
                        ['/admin/content', 'Content Manager', 'M16.862 4.487l1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125'],
                    ];
                    $active = $pageTitle ?? '';
                @endphp
                <p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-[0.18em] text-white/40">Store</p>
                @foreach($nav as [$href, $label, $icon])
                <a href="{{ $href }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->url() === $href ? 'bg-brand-600 text-white' : 'text-white/70 hover:bg-white/10 hover:text-white' }} transition-colors">
                    <svg class="w-4.5 h-4.5 w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    {{ $label }}
                </a>
                @endforeach
                <p class="px-3 pt-5 pb-1 text-[10px] font-bold uppercase tracking-[0.18em] text-white/40">Appearance</p>
                @foreach($nav2 as [$href, $label, $icon])
                <a href="{{ $href }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->url() === $href ? 'bg-brand-600 text-white' : 'text-white/70 hover:bg-white/10 hover:text-white' }} transition-colors">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    {{ $label }}
                </a>
                @endforeach
            </nav>
            <div class="p-4 border-t border-white/10">
                <a href="{{ route('admin.logout') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-white/70 hover:bg-white/10 hover:text-white text-sm transition-colors">
                    <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                    Sign Out
                </a>
            </div>
        </aside>

        {{-- Main --}}
        <div class="flex-1 min-w-0 flex flex-col h-full overflow-hidden">
            <header class="shrink-0 sticky top-0 z-40 bg-cream/85 backdrop-blur-md border-b border-ink-200/60">
                <div class="flex items-center justify-between px-4 sm:px-6 lg:px-8 h-16">
                    <div class="flex items-center gap-3">
                        <a href="/" class="lg:hidden w-9 h-9 rounded-lg bg-brand-600 text-white font-display font-black flex items-center justify-center">R</a>
                        <h1 class="font-display text-lg font-black tracking-tight">{{ $pageTitle }}</h1>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="/" target="_blank" class="hidden sm:inline-flex text-xs font-bold uppercase tracking-wider text-ink-500 hover:text-brand-600">View Store →</a>
                        <span class="text-xs text-ink-400 hidden sm:block">{{ Auth::guard('admin')->user()?->name }}</span>
                    </div>
                </div>
            </header>
            <main class="admin-scroll flex-1 px-4 sm:px-6 lg:px-8 py-8 pb-28 lg:pb-10">
                @yield('content')
            </main>
        </div>
    </div>
    {{-- Mobile nav (simple row of the main links) --}}
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-ink-200/60 flex overflow-x-auto no-scrollbar">
        @foreach(array_slice(array_merge($nav, $nav2), 0, 8) as [$href, $label, $icon])
        <a href="{{ $href }}" class="flex-1 min-w-[76px] flex flex-col items-center gap-1 py-2.5 text-[10px] font-bold {{ request()->url() === $href ? 'text-brand-600' : 'text-ink-400' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
            {{ $label }}
        </a>
        @endforeach
    </div>
    @stack('scripts')
</body>
</html>