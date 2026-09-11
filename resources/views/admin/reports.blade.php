@extends('layouts.admin')
@section('title', 'Sales Reports')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Sales Reports</h2>
    <p class="text-sm text-ink-400 mt-1">Last 30 days overview.</p>
    <div id="admin-reports-stats" class="mt-5 grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-4"><p class="text-xs font-bold text-ink-400 uppercase">Total Orders</p><p class="font-display text-2xl font-black mt-1" id="rpt-orders">—</p></div>
        <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-4"><p class="text-xs font-bold text-ink-400 uppercase">Revenue</p><p class="font-display text-2xl font-black mt-1" id="rpt-revenue">—</p></div>
        <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-4"><p class="text-xs font-bold text-ink-400 uppercase">Avg Order</p><p class="font-display text-2xl font-black mt-1" id="rpt-avg">—</p></div>
        <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-4"><p class="text-xs font-bold text-ink-400 uppercase">Customers</p><p class="font-display text-2xl font-black mt-1" id="rpt-customers">—</p></div>
    </div>
    <div class="mt-6 grid sm:grid-cols-2 gap-6">
        <div class="bg-white ring-1 ring-ink-200/60 rounded-2xl p-5">
            <h3 class="font-bold text-sm mb-3">Order Status</h3>
            <div id="rpt-status" class="space-y-2"></div>
        </div>
        <div class="bg-white ring-1 ring-ink-200/60 rounded-2xl p-5">
            <h3 class="font-bold text-sm mb-3">Top Products</h3>
            <div id="rpt-top" class="space-y-2"></div>
        </div>
    </div>
    <div class="mt-6 bg-white ring-1 ring-ink-200/60 rounded-2xl p-5">
        <h3 class="font-bold text-sm mb-3">Recent Orders</h3>
        <div id="rpt-recent" class="space-y-2"></div>
    </div>
</div>
@endsection
