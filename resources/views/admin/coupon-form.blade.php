@extends('layouts.admin')
@section('title', 'Manage Coupon')
@section('content')
<div class="max-w-md">
    <a href="/admin/coupons" class="text-xs font-bold text-ink-400 hover:text-brand-600">← Back to coupons</a>
    <h2 class="font-display text-2xl font-black tracking-tight mt-4">Coupon</h2>

    <form id="admin-coupon-form" class="mt-6 space-y-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="code">Code</label>
            <input name="code" id="code" required placeholder="RILITO20" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm font-mono outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="type">Type</label>
            <select name="type" id="type" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                <option value="percent">Percent discount (%)</option>
                <option value="fixed">Fixed amount (৳)</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="value">Value</label>
            <input name="value" id="value" required type="number" min="1" placeholder="10 or 500" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <button type="submit" class="w-full rounded-xl bg-ink-950 text-white text-sm font-bold py-3.5 hover:bg-ink-800 transition-colors">Save Coupon</button>
    </form>
</div>
@endsection