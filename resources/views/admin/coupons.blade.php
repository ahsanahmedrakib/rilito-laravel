@extends('layouts.admin')
@section('title', 'Coupons')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Coupons</h2>
    <p class="text-sm text-ink-400 mt-1">Discount codes customers can apply at checkout.</p>

    <form id="coupon-add-form" class="mt-7 grid sm:grid-cols-4 gap-3 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 max-w-2xl">
        <input name="code" required placeholder="CODE" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm font-mono outline-none focus:ring-2 focus:ring-brand-500">
        <select name="type" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <option value="percent">Percent %</option>
            <option value="fixed">Fixed ৳</option>
        </select>
        <input name="value" required type="number" min="1" placeholder="Value" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold py-3 hover:bg-ink-800 transition-colors">Create</button>
    </form>

    <div id="admin-coupon-list" class="mt-5 max-w-2xl space-y-4">
        <p class="text-sm text-ink-400 py-6">Loading…</p>
    </div>
</div>
@endsection