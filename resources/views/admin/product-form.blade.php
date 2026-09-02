@extends('layouts.admin')
@section('title', 'Manage Product')
@section('content')
<div class="max-w-3xl">
    <a href="/admin/products" class="text-xs font-bold text-ink-400 hover:text-brand-600">← Back to products</a>
    <h2 class="font-display text-2xl font-black tracking-tight mt-4">Product</h2>

    <form id="admin-product-form" class="mt-6 space-y-5 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="sku">SKU <span class="font-normal text-ink-400">(auto)</span></label>
                <input name="sku" id="sku" readonly placeholder="Auto-generated" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm font-mono outline-none focus:ring-2 focus:ring-brand-500 text-ink-400">
                <p class="text-xs text-ink-300 mt-1">Generated automatically from category.</p>
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="name">Name *</label>
                <input name="name" id="name" required placeholder="Classic Oxford Shirt" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="category">Category *</label>
                <input name="category" id="category" required placeholder="shirts" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="slug">Slug <span class="font-normal text-ink-400">(auto)</span></label>
            <input name="slug" id="slug" readonly placeholder="Auto-generated from name" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500 text-ink-400">
            <p class="text-xs text-ink-300 mt-1">Generated automatically from the product name.</p>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="price">Price (৳) *</label>
                <input name="price" id="price" required type="number" min="0" placeholder="1490" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="salePrice">Sale Price (৳)</label>
                <input name="salePrice" id="salePrice" type="number" min="0" placeholder="1190" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="stock">Stock *</label>
                <input name="stock" id="stock" type="number" min="0" placeholder="25" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="lowStockThreshold">Low-stock alert at</label>
                <input name="lowStockThreshold" id="lowStockThreshold" type="number" min="1" placeholder="10" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                <p class="text-xs text-ink-300 mt-1">Alert when stock drops to this.</p>
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="description">Description</label>
            <textarea name="description" id="description" rows="4" placeholder="Short description shown on the product page…" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="details">Details <span class="font-normal text-ink-400">(one point per line)</span></label>
            <textarea name="details" id="details" rows="4" placeholder="100% premium cotton&#10;Regular fit&#10;Machine washable" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-2">Product Images <span class="font-normal text-ink-400">(upload or URL)</span></label>
                <div id="images-list" class="space-y-3"></div>
                <button type="button" id="add-image-btn" class="mt-3 rounded-xl ring-1 ring-dashed ring-ink-300 px-4 py-2.5 text-xs font-bold text-ink-500 hover:ring-brand-400 hover:text-brand-600">+ Add image</button>
                <p class="text-xs text-ink-300 mt-2">Enter a URL to enable, or upload a file (the other gets disabled automatically).</p>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5" for="sizes">Sizes <span class="font-normal text-ink-400">(one per line)</span></label>
                    <textarea name="sizes" id="sizes" rows="2" placeholder="S&#10;M&#10;L" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5" for="tags">Tags <span class="font-normal text-ink-400">(one per line)</span></label>
                    <textarea name="tags" id="tags" rows="2" placeholder="casual&#10;office" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                </div>
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="sizeGuideImage">Size Guide Image URL</label>
            <input name="sizeGuideImage" id="sizeGuideImage" placeholder="https://…/size-guide.png" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-xs text-ink-500">
            Rating and review count are computed automatically from approved customer reviews.
        </div>
        <div class="flex flex-wrap gap-6 pt-1 text-sm font-bold">
            <label class="flex items-center gap-2.5 cursor-pointer"><input name="featured" value="1" type="checkbox" class="w-4 h-4 accent-brand-600"> Featured</label>
            <label class="flex items-center gap-2.5 cursor-pointer"><input name="isNew" value="1" type="checkbox" class="w-4 h-4 accent-brand-600"> New arrival</label>
            <label class="flex items-center gap-2.5 cursor-pointer"><input name="isBestSeller" value="1" type="checkbox" class="w-4 h-4 accent-brand-600"> Best seller</label>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-8 py-3 hover:bg-ink-800 transition-colors">Save Product</button>
            <a href="/admin/products" class="text-sm font-bold text-ink-400 hover:text-brand-600">Cancel</a>
        </div>
    </form>
</div>
@endsection