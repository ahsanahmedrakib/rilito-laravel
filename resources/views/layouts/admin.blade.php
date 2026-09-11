@php
    $activeTitle = trim($__env->yieldContent('title'));
    $pageTitle = $activeTitle !== '' ? $activeTitle : ($pageTitle ?? 'Admin');
    $currentUrl = request()->url();
    $path = request()->path();
    $seg = request()->segment(2) ?? '';
    $isActive = fn (string $route) => str_ends_with($currentUrl, $route) || $path === trim($route, '/');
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
        <aside class="hidden lg:flex h-full w-64 shrink-0 flex-col bg-ink-950 text-white" id="admin-sidebar">
            <div class="flex items-center gap-2.5 px-6 h-16 border-b border-white/10">
                <span class="w-8 h-8 rounded-lg bg-brand-600 text-white font-display font-black flex items-center justify-center">R</span>
                <div>
                    <p class="font-display font-black tracking-tight leading-none">RILITO</p>
                    <p class="text-[10px] text-white/50 mt-0.5">Admin Console</p>
                </div>
            </div>
            <nav class="flex-1 overflow-y-auto py-4 px-3 text-sm" id="sidebar-nav">
                {{-- Dashboard --}}
                <div class="sidebar-item">
                    <a href="/admin" class="sidebar-link {{ $seg === '' ? 'bg-brand-600 text-white' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg></span>
                        <span class="sidebar-label">Dashboard</span>
                    </a>
                </div>

                {{-- E-Commerce --}}
                @php $ecommerceOpen = str_starts_with($path, 'admin/products') || str_starts_with($path, 'admin/categories') || str_starts_with($path, 'admin/product-prices') || str_starts_with($path, 'admin/product-inventory') || str_starts_with($path, 'admin/product-tags') || str_starts_with($path, 'admin/product-options') || str_starts_with($path, 'admin/brands') || str_starts_with($path, 'admin/collections') || str_starts_with($path, 'admin/attributes') || str_starts_with($path, 'admin/product-labels') || str_starts_with($path, 'admin/custom-fields') || str_starts_with($path, 'admin/spec-'); @endphp
                <div class="sidebar-item has-sub {{ $ecommerceOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg></span>
                        <span class="sidebar-label">E-Commerce</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/products" class="sidebar-link {{ $isActive('/admin/products') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/products')"><span class="sidebar-label">Products</span></a>
                        <a href="/admin/categories" class="sidebar-link {{ $isActive('/admin/categories') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/categories')"><span class="sidebar-label">Product Categories</span></a>
                        <a href="/admin/product-prices" class="sidebar-link {{ $isActive('/admin/product-prices') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/product-prices')"><span class="sidebar-label">Product Prices</span></a>
                        <a href="/admin/product-inventory" class="sidebar-link {{ $isActive('/admin/product-inventory') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/product-inventory')"><span class="sidebar-label">Product Inventory</span></a>
                        <a href="/admin/product-tags" class="sidebar-link {{ $isActive('/admin/product-tags') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/product-tags')"><span class="sidebar-label">Product Tags</span></a>
                        <a href="/admin/product-options" class="sidebar-link {{ $isActive('/admin/product-options') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/product-options')"><span class="sidebar-label">Product Options</span></a>
                        <a href="/admin/brands" class="sidebar-link {{ $isActive('/admin/brands') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/brands')"><span class="sidebar-label">Brands</span></a>
                        <a href="/admin/collections" class="sidebar-link {{ $isActive('/admin/collections') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/collections')"><span class="sidebar-label">Collections</span></a>
                        <a href="/admin/attributes" class="sidebar-link {{ $isActive('/admin/attributes') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/attributes')"><span class="sidebar-label">Attributes</span></a>
                        <a href="/admin/product-labels" class="sidebar-link {{ $isActive('/admin/product-labels') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/product-labels')"><span class="sidebar-label">Product Labels</span></a>
                        <a href="/admin/custom-fields" class="sidebar-link {{ $isActive('/admin/custom-fields') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/custom-fields')"><span class="sidebar-label">Custom Fields</span></a>
                        <div class="sidebar-item has-sub {{ str_starts_with($path, 'admin/spec-') ? 'open' : '' }}">
                            <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                                <span class="sidebar-label">Product Specification</span>
                                <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                            </a>
                            <div class="sidebar-submenu">
                                <a href="/admin/spec-groups" class="sidebar-link {{ $isActive('/admin/spec-groups') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/spec-groups')"><span class="sidebar-label">Groups</span></a>
                                <a href="/admin/spec-attributes" class="sidebar-link {{ $isActive('/admin/spec-attributes') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/spec-attributes')"><span class="sidebar-label">Attributes</span></a>
                                <a href="/admin/spec-tables" class="sidebar-link {{ $isActive('/admin/spec-tables') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/spec-tables')"><span class="sidebar-label">Tables</span></a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Orders --}}
                @php $ordersOpen = str_starts_with($path, 'admin/orders') || str_starts_with($path, 'admin/incomplete-orders') || str_starts_with($path, 'admin/order-returns') || str_starts_with($path, 'admin/shipments') || str_starts_with($path, 'admin/invoices'); @endphp
                <div class="sidebar-item has-sub {{ $ordersOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z"/></svg></span>
                        <span class="sidebar-label">Orders</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/orders" class="sidebar-link {{ $isActive('/admin/orders') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/orders')"><span class="sidebar-label">All Orders</span></a>
                        <a href="/admin/incomplete-orders" class="sidebar-link {{ $isActive('/admin/incomplete-orders') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/incomplete-orders')"><span class="sidebar-label">Incomplete Orders</span></a>
                        <a href="/admin/orders/track" class="sidebar-link {{ $isActive('/admin/orders/track') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/orders/track')"><span class="sidebar-label">Track Orders</span></a>
                        <a href="/admin/order-returns" class="sidebar-link {{ $isActive('/admin/order-returns') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/order-returns')"><span class="sidebar-label">Order Returns</span></a>
                        <a href="/admin/shipments" class="sidebar-link {{ $isActive('/admin/shipments') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/shipments')"><span class="sidebar-label">Shipments</span></a>
                        <a href="/admin/invoices" class="sidebar-link {{ $isActive('/admin/invoices') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/invoices')"><span class="sidebar-label">Invoices</span></a>
                    </div>
                </div>

                {{-- Customers --}}
                @php $customersOpen = str_starts_with($path, 'admin/users') || str_starts_with($path, 'admin/customers') || str_starts_with($path, 'admin/reviews'); @endphp
                <div class="sidebar-item has-sub {{ $customersOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg></span>
                        <span class="sidebar-label">Customers</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/users" class="sidebar-link {{ $isActive('/admin/users') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/users')"><span class="sidebar-label">All Customers</span></a>
                        <a href="/admin/reviews" class="sidebar-link {{ $isActive('/admin/reviews') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/reviews')"><span class="sidebar-label">Reviews</span></a>
                    </div>
                </div>

                {{-- CMS --}}
                @php $cmsOpen = str_starts_with($path, 'admin/pages') || str_starts_with($path, 'admin/blog') || str_starts_with($path, 'admin/faqs') || str_starts_with($path, 'admin/faq-categories') || str_starts_with($path, 'admin/testimonials') || str_starts_with($path, 'admin/contact'); @endphp
                <div class="sidebar-item has-sub {{ $cmsOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z"/></svg></span>
                        <span class="sidebar-label">CMS</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/pages" class="sidebar-link {{ $isActive('/admin/pages') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/pages')"><span class="sidebar-label">Pages</span></a>
                        <div class="sidebar-item has-sub {{ str_starts_with($path, 'admin/blog') ? 'open' : '' }}">
                            <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')" class="{{ str_starts_with($path, 'admin/blog') ? 'bg-white/10 text-white' : '' }}">
                                <span class="sidebar-label">Blog</span>
                                <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                            </a>
                            <div class="sidebar-submenu">
                                <a href="/admin/blog/posts" class="sidebar-link {{ $isActive('/admin/blog/posts') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/blog/posts')"><span class="sidebar-label">Posts</span></a>
                                <a href="/admin/blog/categories" class="sidebar-link {{ $isActive('/admin/blog/categories') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/blog/categories')"><span class="sidebar-label">Categories</span></a>
                                <a href="/admin/blog/tags" class="sidebar-link {{ $isActive('/admin/blog/tags') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/blog/tags')"><span class="sidebar-label">Tags</span></a>
                            </div>
                        </div>
                        <div class="sidebar-item has-sub {{ str_starts_with($path, 'admin/faqs') || str_starts_with($path, 'admin/faq-categories') ? 'open' : '' }}">
                            <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')" class="{{ str_starts_with($path, 'admin/faqs') || str_starts_with($path, 'admin/faq-categories') ? 'bg-white/10 text-white' : '' }}">
                                <span class="sidebar-label">FAQs</span>
                                <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                            </a>
                            <div class="sidebar-submenu">
                                <a href="/admin/faqs" class="sidebar-link {{ $isActive('/admin/faqs') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/faqs')"><span class="sidebar-label">FAQs</span></a>
                                <a href="/admin/faq-categories" class="sidebar-link {{ $isActive('/admin/faq-categories') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/faq-categories')"><span class="sidebar-label">Categories</span></a>
                            </div>
                        </div>
                        <a href="/admin/testimonials" class="sidebar-link {{ $isActive('/admin/testimonials') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/testimonials')"><span class="sidebar-label">Testimonials</span></a>
                        <div class="sidebar-item has-sub {{ str_starts_with($path, 'admin/contact') ? 'open' : '' }}">
                            <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')" class="{{ str_starts_with($path, 'admin/contact') ? 'bg-white/10 text-white' : '' }}">
                                <span class="sidebar-label">Contact</span>
                                <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                            </a>
                            <div class="sidebar-submenu">
                                <a href="/admin/contact" class="sidebar-link {{ $isActive('/admin/contact') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/contact')"><span class="sidebar-label">Messages</span></a>
                                <a href="/admin/contacts/custom-fields" class="sidebar-link {{ $isActive('/admin/contacts/custom-fields') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/contacts/custom-fields')"><span class="sidebar-label">Custom Fields</span></a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Marketing --}}
                @php $marketingOpen = str_starts_with($path, 'admin/hero-slides') || str_starts_with($path, 'admin/marquee') || str_starts_with($path, 'admin/ads') || str_starts_with($path, 'admin/coupons') || str_starts_with($path, 'admin/discounts') || str_starts_with($path, 'admin/flash-sales') || str_starts_with($path, 'admin/newsletter') || str_starts_with($path, 'admin/simple-sliders') || str_starts_with($path, 'admin/whatsapp'); @endphp
                <div class="sidebar-item has-sub {{ $marketingOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.122.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46"/></svg></span>
                        <span class="sidebar-label">Marketing</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/hero-slides" class="sidebar-link {{ $isActive('/admin/hero-slides') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/hero-slides')"><span class="sidebar-label">Hero Slides</span></a>
                        <a href="/admin/marquee" class="sidebar-link {{ $isActive('/admin/marquee') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/marquee')"><span class="sidebar-label">Marquee</span></a>
                        <a href="/admin/ads" class="sidebar-link {{ $isActive('/admin/ads') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/ads')"><span class="sidebar-label">Ads</span></a>
                        <a href="/admin/coupons" class="sidebar-link {{ $isActive('/admin/coupons') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/coupons')"><span class="sidebar-label">Coupons</span></a>
                        <a href="/admin/discounts" class="sidebar-link {{ $isActive('/admin/discounts') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/discounts')"><span class="sidebar-label">Discounts</span></a>
                        <a href="/admin/flash-sales" class="sidebar-link {{ $isActive('/admin/flash-sales') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/flash-sales')"><span class="sidebar-label">Flash Sales</span></a>
                        <a href="/admin/newsletter" class="sidebar-link {{ $isActive('/admin/newsletter') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/newsletter')"><span class="sidebar-label">Newsletter</span></a>
                        <a href="/admin/simple-sliders" class="sidebar-link {{ $isActive('/admin/simple-sliders') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/simple-sliders')"><span class="sidebar-label">Simple Sliders</span></a>
                        <a href="/admin/whatsapp-floating-button" class="sidebar-link {{ $isActive('/admin/whatsapp-floating-button') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/whatsapp-floating-button')"><span class="sidebar-label">WhatsApp Button</span></a>
                    </div>
                </div>

                {{-- Content Manager --}}
                @php $contentManagerOpen = str_starts_with($path, 'admin/menus') || str_starts_with($path, 'admin/media'); @endphp
                <div class="sidebar-item has-sub {{ $contentManagerOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25a2.25 2.25 0 0 1-2.25-2.25v-2.25Z"/></svg></span>
                        <span class="sidebar-label">Content Manager</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/menus" class="sidebar-link {{ $isActive('/admin/menus') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/menus')"><span class="sidebar-label">Menus</span></a>
                        <a href="/admin/media" class="sidebar-link {{ $isActive('/admin/media') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/media')"><span class="sidebar-label">Media Library</span></a>
                    </div>
                </div>

                {{-- Locations --}}
                @php $locationsOpen = str_starts_with($path, 'admin/countries') || str_starts_with($path, 'admin/states') || str_starts_with($path, 'admin/cities') || str_starts_with($path, 'admin/locations'); @endphp
                <div class="sidebar-item has-sub {{ $locationsOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418"/></svg></span>
                        <span class="sidebar-label">Locations</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/countries" class="sidebar-link {{ $isActive('/admin/countries') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/countries')"><span class="sidebar-label">Countries</span></a>
                        <a href="/admin/states" class="sidebar-link {{ $isActive('/admin/states') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/states')"><span class="sidebar-label">States</span></a>
                        <a href="/admin/cities" class="sidebar-link {{ $isActive('/admin/cities') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/cities')"><span class="sidebar-label">Cities</span></a>
                        <a href="/admin/locations/bulk-import" class="sidebar-link {{ $isActive('/admin/locations/bulk-import') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/locations/bulk-import')"><span class="sidebar-label">Bulk Import</span></a>
                        <a href="/admin/locations/export" class="sidebar-link {{ $isActive('/admin/locations/export') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/locations/export')"><span class="sidebar-label">Export</span></a>
                    </div>
                </div>

                {{-- Payments --}}
                @php $paymentsOpen = str_starts_with($path, 'admin/payment') || str_starts_with($path, 'admin/transactions'); @endphp
                <div class="sidebar-item has-sub {{ $paymentsOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg></span>
                        <span class="sidebar-label">Payments</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/transactions" class="sidebar-link {{ $isActive('/admin/transactions') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/transactions')"><span class="sidebar-label">Transactions</span></a>
                        <a href="/admin/payment-methods" class="sidebar-link {{ $isActive('/admin/payment-methods') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/payment-methods')"><span class="sidebar-label">Payment Methods</span></a>
                        <a href="/admin/payment-transactions" class="sidebar-link {{ $isActive('/admin/payment-transactions') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/payment-transactions')"><span class="sidebar-label">Payment Logs</span></a>
                    </div>
                </div>

                {{-- Shipping --}}
                <div class="sidebar-item has-sub">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.139-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25m-2.25 0h-2.25m0 0v-.003c0-.276.112-.54.31-.732a1.5 1.5 0 0 1 1.09-.457h.003c.385 0 .753.157 1.02.438l.694.694a1.5 1.5 0 0 1 .438 1.02v.003c0 .385-.157.753-.438 1.02l-.694.694a1.5 1.5 0 0 1-1.02.438h-.003a1.5 1.5 0 0 1-1.09-.457 2.25 2.25 0 0 0-.31-.732V6.75m0 0V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875v10.5c0 .621.504 1.125 1.125 1.125h.75"/></svg></span>
                        <span class="sidebar-label">Shipping</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/steadfasts" class="sidebar-link {{ $isActive('/admin/steadfasts') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/steadfasts')"><span class="sidebar-label">Steadfast</span></a>
                    </div>
                </div>

                {{-- Communication --}}
                @php $communicationOpen = str_starts_with($path, 'admin/sms') || str_starts_with($path, 'admin/live-chat'); @endphp
                <div class="sidebar-item has-sub {{ $communicationOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg></span>
                        <span class="sidebar-label">Communication</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <div class="sidebar-item has-sub {{ str_starts_with($path, 'admin/sms') ? 'open' : '' }}">
                            <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')" class="{{ str_starts_with($path, 'admin/sms') ? 'bg-white/10 text-white' : '' }}">
                                <span class="sidebar-label">SMS</span>
                                <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                            </a>
                            <div class="sidebar-submenu">
                                <a href="/admin/sms/gateways" class="sidebar-link {{ $isActive('/admin/sms/gateways') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/sms/gateways')"><span class="sidebar-label">Gateways</span></a>
                                <a href="/admin/sms/logs" class="sidebar-link {{ $isActive('/admin/sms/logs') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/sms/logs')"><span class="sidebar-label">Logs</span></a>
                            </div>
                        </div>
                        <a href="/admin/live-chat" class="sidebar-link {{ $isActive('/admin/live-chat') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/live-chat')"><span class="sidebar-label">Live Chat</span></a>
                    </div>
                </div>

                {{-- System --}}
                @php $systemOpen = str_starts_with($path, 'admin/reports') || str_starts_with($path, 'admin/settings') || str_starts_with($path, 'admin/theme') || str_starts_with($path, 'admin/languages') || str_starts_with($path, 'admin/admins') || str_starts_with($path, 'admin/deleted') || str_starts_with($path, 'admin/plugins') || str_starts_with($path, 'admin/tools'); @endphp
                <div class="sidebar-item has-sub {{ $systemOpen ? 'open' : '' }}">
                    <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')">
                        <span class="sidebar-icon"><svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg></span>
                        <span class="sidebar-label">System</span>
                        <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                    </a>
                    <div class="sidebar-submenu">
                        <a href="/admin/reports" class="sidebar-link {{ $isActive('/admin/reports') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/reports')"><span class="sidebar-label">Sales Reports</span></a>
                        <a href="/admin/settings" class="sidebar-link {{ $isActive('/admin/settings') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/settings')"><span class="sidebar-label">General Settings</span></a>
                        <div class="sidebar-item has-sub {{ str_starts_with($path, 'admin/theme') ? 'open' : '' }}">
                            <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')" class="{{ str_starts_with($path, 'admin/theme') ? 'bg-white/10 text-white' : '' }}">
                                <span class="sidebar-label">Appearance</span>
                                <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                            </a>
                            <div class="sidebar-submenu">
                                <a href="/admin/theme/all" class="sidebar-link {{ $isActive('/admin/theme/all') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/theme/all')"><span class="sidebar-label">Themes</span></a>
                                <a href="/admin/theme/options" class="sidebar-link {{ $isActive('/admin/theme/options') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/theme/options')"><span class="sidebar-label">Theme Options</span></a>
                                <a href="/admin/theme/custom-css" class="sidebar-link {{ $isActive('/admin/theme/custom-css') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/theme/custom-css')"><span class="sidebar-label">Custom CSS</span></a>
                                <a href="/admin/theme/custom-js" class="sidebar-link {{ $isActive('/admin/theme/custom-js') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/theme/custom-js')"><span class="sidebar-label">Custom JS</span></a>
                                <a href="/admin/theme/custom-html" class="sidebar-link {{ $isActive('/admin/theme/custom-html') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/theme/custom-html')"><span class="sidebar-label">Custom HTML</span></a>
                                <a href="/admin/theme/robots-txt" class="sidebar-link {{ $isActive('/admin/theme/robots-txt') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/theme/robots-txt')"><span class="sidebar-label">Robots.txt</span></a>
                            </div>
                        </div>
                        <a href="/admin/languages" class="sidebar-link {{ $isActive('/admin/languages') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/languages')"><span class="sidebar-label">Languages</span></a>
                        <a href="/admin/admins" class="sidebar-link {{ $isActive('/admin/admins') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/admins')"><span class="sidebar-label">Administrators</span></a>
                        <a href="/admin/deleted" class="sidebar-link {{ $isActive('/admin/deleted') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/deleted')"><span class="sidebar-label">Deleted Items</span></a>
                        <div class="sidebar-item has-sub {{ str_starts_with($path, 'admin/plugins') ? 'open' : '' }}">
                            <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')" class="{{ str_starts_with($path, 'admin/plugins') ? 'bg-white/10 text-white' : '' }}">
                                <span class="sidebar-label">Plugins</span>
                                <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                            </a>
                            <div class="sidebar-submenu">
                                <a href="/admin/plugins/installed" class="sidebar-link {{ $isActive('/admin/plugins/installed') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/plugins/installed')"><span class="sidebar-label">Installed</span></a>
                                <a href="/admin/plugins/new" class="sidebar-link {{ $isActive('/admin/plugins/new') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/plugins/new')"><span class="sidebar-label">New</span></a>
                            </div>
                        </div>
                        <div class="sidebar-item has-sub {{ str_starts_with($path, 'admin/tools') || str_starts_with($path, 'admin/barcode-generator') ? 'open' : '' }}">
                            <a href="javascript:;" onclick="this.parentElement.classList.toggle('open')" class="{{ str_starts_with($path, 'admin/tools') || str_starts_with($path, 'admin/barcode-generator') ? 'bg-white/10 text-white' : '' }}">
                                <span class="sidebar-label">Tools</span>
                                <span class="sidebar-chevron"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg></span>
                            </a>
                            <div class="sidebar-submenu">
                                <a href="/admin/tools/qr-barcode-generator" class="sidebar-link {{ $isActive('/admin/tools/qr-barcode-generator') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/tools/qr-barcode-generator')"><span class="sidebar-label">QR/Barcode Generator</span></a>
                                <a href="/admin/barcode-generator/templates" class="sidebar-link {{ $isActive('/admin/barcode-generator/templates') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/barcode-generator/templates')"><span class="sidebar-label">Barcode Templates</span></a>
                                <a href="/admin/tools/data-synchronize" class="sidebar-link {{ $isActive('/admin/tools/data-synchronize') ? 'bg-brand-600 text-white' : '' }}" onclick="navigateTo('/admin/tools/data-synchronize')"><span class="sidebar-label">Data Synchronize</span></a>
                            </div>
                        </div>
                    </div>
                </div>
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
    {{-- Mobile nav --}}
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-ink-200/60 flex overflow-x-auto no-scrollbar">
        @php
            $mobileNav = [
                ['/admin', 'Home'],
                ['/admin/products', 'Products'],
                ['/admin/orders', 'Orders'],
                ['/admin/users', 'Customers'],
                ['/admin/inventory', 'Stock'],
                ['/admin/settings', 'Settings'],
            ];
        @endphp
        @foreach($mobileNav as [$href, $label])
        <a href="{{ $href }}" class="flex-1 min-w-[64px] flex flex-col items-center gap-1 py-2.5 text-[10px] font-bold {{ $currentUrl === $href ? 'text-brand-600' : 'text-ink-400' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>
    @stack('scripts')
</body>
</html>