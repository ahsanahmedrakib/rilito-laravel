@extends('layouts.admin')
@section('title', 'Inventory')
@section('content')
<div>
    <div class="flex items-center justify-between flex-wrap gap-3">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Inventory</h2>
            <p class="text-sm text-ink-400 mt-1">Monitor stock levels, restock, and review movement history.</p>
        </div>
        <div class="flex items-center gap-2 text-sm">
            <a href="/admin/products" class="rounded-xl ring-1 ring-ink-200 px-4 py-2.5 text-xs font-bold text-ink-600 hover:ring-brand-400">← Products</a>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-2" id="inventory-filters">
        <button data-filter="all" class="rounded-full px-4 py-2 text-xs font-bold ring-1 ring-ink-200 bg-white text-ink-600 hover:ring-brand-400">All</button>
        <button data-filter="low" class="rounded-full px-4 py-2 text-xs font-bold ring-1 ring-ink-200 bg-white text-amber-600 hover:ring-amber-300">Low Stock</button>
        <button data-filter="out" class="rounded-full px-4 py-2 text-xs font-bold ring-1 ring-ink-200 bg-white text-brand-600 hover:ring-brand-400">Out of Stock</button>
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl bg-white ring-1 ring-ink-200/60">
        <table class="w-full min-w-[900px] text-left">
            <thead class="border-b border-ink-200/60 text-[11px] font-bold uppercase tracking-wider text-ink-400">
                <tr>
                    <th class="py-3.5 px-4">Product</th>
                    <th class="py-3.5 px-4">SKU</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-4">Stock</th>
                    <th class="py-3.5 px-4">Alert At</th>
                    <th class="py-3.5 px-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="inventory-body">
                <tr><td colspan="6" class="py-16 text-center text-sm text-ink-400">Loading inventory…</td></tr>
            </tbody>
        </table>
    </div>

    {{-- Movement history --}}
    <div class="mt-8 rounded-2xl bg-white ring-1 ring-ink-200/60">
        <div class="flex items-center justify-between px-5 pt-5 pb-3">
            <p class="text-sm font-bold">Stock Movement History</p>
            <span class="text-xs text-ink-400">Latest 300 entries</span>
        </div>
        <div id="movement-log" class="divide-y divide-ink-200/60 max-h-[420px] overflow-y-auto">
            <p class="text-sm text-ink-400 px-5 py-6">Loading…</p>
        </div>
    </div>
</div>

{{-- Restock modal --}}
<div id="restock-modal" class="fixed inset-0 z-[120] hidden items-center justify-center p-4">
    <div class="absolute inset-0 bg-ink-950/40 backdrop-blur-[2px]" data-close-restock></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <h3 class="font-display font-black tracking-tight text-lg mb-1">Restock Product</h3>
        <p class="text-sm text-ink-400 mb-5" id="restock-product-name"></p>
        <div class="space-y-4">
            <div>
                <label class="text-xs font-bold text-ink-500 mb-1.5 block">Quantity to add</label>
                <input id="restock-qty" type="number" min="1" value="10" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="text-xs font-bold text-ink-500 mb-1.5 block">Note (optional)</label>
                <input id="restock-note" type="text" placeholder="e.g. New batch from supplier" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
        </div>
        <div class="mt-6 flex items-center justify-end gap-3">
            <button data-close-restock class="text-sm font-bold text-ink-400 hover:text-brand-600">Cancel</button>
            <button id="restock-confirm" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-2.5 hover:bg-ink-800">Restock</button>
        </div>
    </div>
</div>

{{-- Adjust modal --}}
<div id="adjust-modal" class="fixed inset-0 z-[120] hidden items-center justify-center p-4">
    <div class="absolute inset-0 bg-ink-950/40 backdrop-blur-[2px]" data-close-adjust></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <h3 class="font-display font-black tracking-tight text-lg mb-1">Adjust Stock</h3>
        <p class="text-sm text-ink-400 mb-5" id="adjust-product-name"></p>
        <div class="space-y-4">
            <div>
                <label class="text-xs font-bold text-ink-500 mb-1.5 block">Change amount (<span class="text-brand-600">negative</span> to remove)</label>
                <input id="adjust-delta" type="number" value="0" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="text-xs font-bold text-ink-500 mb-1.5 block">Note (optional)</label>
                <input id="adjust-note" type="text" placeholder="e.g. Damaged stock removed" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
        </div>
        <div class="mt-6 flex items-center justify-end gap-3">
            <button data-close-adjust class="text-sm font-bold text-ink-400 hover:text-brand-600">Cancel</button>
            <button id="adjust-confirm" class="rounded-xl bg-brand-600 text-white text-sm font-bold px-6 py-2.5 hover:bg-brand-700">Apply</button>
        </div>
    </div>
</div>
@endsection
