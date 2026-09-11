@extends('layouts.admin')
@section('title', 'Discounts')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Discounts</h2>
    <form id="discount-add-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 space-y-3">
        <div class="grid sm:grid-cols-4 gap-3">
            <input name="name" required placeholder="Discount name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <select name="type" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="percentage">Percentage</option><option value="fixed">Fixed</option></select>
            <input name="value" type="number" required placeholder="Value" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <input name="minPurchase" type="number" value="0" placeholder="Min purchase" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Add Discount</button>
    </form>
    <div id="admin-discounts-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
