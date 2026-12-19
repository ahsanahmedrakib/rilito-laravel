@extends('layouts.admin')
@section('title', 'Products')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Products</h2>
            <p class="text-sm text-ink-400 mt-1">Manage your catalog.</p>
        </div>
        <button id="add-product-btn" type="button" class="inline-flex items-center gap-2 rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Add Product
        </button>
    </div>

    <div class="mt-7 overflow-x-auto rounded-2xl bg-white ring-1 ring-ink-200/60">
        <table id="admin-products-table" class="w-full min-w-[860px] text-left">
            <thead class="border-b border-ink-200/60 text-[11px] font-bold uppercase tracking-wider text-ink-400">
                <tr>
                    <th class="py-3.5 px-4">Product</th>
                    <th class="py-3.5 px-4">Category</th>
                    <th class="py-3.5 px-4">Price</th>
                    <th class="py-3.5 px-4">Stock</th>
                    <th class="py-3.5 px-4">Rating</th>
                    <th class="py-3.5 px-4">Featured</th>
                    <th class="py-3.5 px-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="admin-products-body">
                <tr><td colspan="7" class="py-16 text-center text-sm text-ink-400">Loading products…</td></tr>
            </tbody>
        </table>
    </div>

    {{-- Add / edit product modal --}}
    <div id="product-modal" class="hidden fixed inset-0 z-[110] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-ink-950/50 backdrop-blur-[2px]" data-close-product-modal></div>
        <div class="relative w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-3xl bg-white p-6 sm:p-8 animate-scale-in">
            <div class="flex items-center justify-between gap-4 mb-5">
                <h3 id="product-modal-title" class="font-display text-xl font-black tracking-tight">Add Product</h3>
                <button type="button" data-close-product-modal class="p-2 rounded-full hover:bg-ink-100" aria-label="Close">✕</button>
            </div>
            @include('admin.partials.product-form-fields')
        </div>
    </div>
</div>
@endsection
