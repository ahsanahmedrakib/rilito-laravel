@extends('layouts.admin')
@section('title', 'Products')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Products</h2>
            <p class="text-sm text-ink-400 mt-1">Manage your catalog.</p>
        </div>
        <a href="/admin/products/new" class="inline-flex items-center gap-2 rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Add Product
        </a>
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
</div>
@endsection