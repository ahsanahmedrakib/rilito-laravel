@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
    <div id="admin-dashboard">
        <h2 class="font-display text-2xl font-black tracking-tight">Overview</h2>
        <p class="text-sm text-ink-400 mt-1">A snapshot of your store right now.</p>

        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4 mt-7">
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Orders</p>
                <p id="stat-orders" class="font-display text-3xl font-black mt-2">0</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Revenue</p>
                <p id="stat-revenue" class="font-display text-3xl font-black mt-2">৳0</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Products</p>
                <p id="stat-products" class="font-display text-3xl font-black mt-2">0</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Active Coupons</p>
                <p id="stat-coupons" class="font-display text-3xl font-black mt-2">0</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Low Stock</p>
                <p id="stat-lowstock" class="font-display text-3xl font-black mt-2">0</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-brand-600">Out of Stock</p>
                <p id="stat-outofstock" class="font-display text-3xl font-black mt-2">0</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">Paid Revenue</p>
                <p id="stat-paid-revenue" class="font-display text-3xl font-black mt-2">৳0</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Customers</p>
                <p id="stat-customers" class="font-display text-3xl font-black mt-2">0</p>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-5 mt-5">
            <div class="lg:col-span-2 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-bold">Revenue &amp; Orders (last 14 days)</p>
                    <span id="chart-revenue-total" class="text-xs font-bold text-ink-400"></span>
                </div>
                <div id="sales-chart" class="h-72 w-full mt-2"></div>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
                <p class="text-sm font-bold mb-4">Orders by Status</p>
                <div id="status-chart" class="h-72 w-full"></div>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-5 mt-5">
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60">
                <div class="flex items-center justify-between px-5 pt-5 pb-3">
                    <p class="text-sm font-bold">Recent Orders</p>
                    <a href="/admin/orders" class="text-xs font-bold text-brand-600">View all →</a>
                </div>
                <div id="admin-recent" class="divide-y divide-ink-200/60">
                    <p class="text-sm text-ink-400 px-5 py-6">Loading…</p>
                </div>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60">
                <div class="flex items-center justify-between px-5 pt-5 pb-3">
                    <p class="text-sm font-bold">Low Stock Alerts</p>
                    <a href="/admin/inventory" class="text-xs font-bold text-brand-600">View inventory →</a>
                </div>
                <div id="admin-stock" class="divide-y divide-ink-200/60">
                    <p class="text-sm text-ink-400 px-5 py-6">Loading…</p>
                </div>
            </div>
        </div>

        <div class="mt-5 rounded-2xl bg-white ring-1 ring-ink-200/60">
            <div class="flex items-center justify-between px-5 pt-5 pb-3">
                <p class="text-sm font-bold">Top Selling Products</p>
                <a href="/admin/products" class="text-xs font-bold text-brand-600">View products →</a>
            </div>
            <div id="admin-top-selling" class="divide-y divide-ink-200/60">
                <p class="text-sm text-ink-400 px-5 py-6">Loading…</p>
            </div>
        </div>
    </div>
@endsection