@extends('layouts.admin')
@section('title', 'Manage Hero Slide')
@section('content')
<div class="max-w-2xl">
    <a href="/admin/hero-slides" class="text-xs font-bold text-ink-400 hover:text-brand-600">← Back to hero slides</a>
    <h2 class="font-display text-2xl font-black tracking-tight mt-4">Hero Slide</h2>

    <form id="admin-hero-slide-form" class="mt-6 space-y-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <input name="id" type="hidden">
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="image">Image URL</label>
            <input name="image" id="image" required placeholder="https://…" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="eyebrow">Eyebrow</label>
            <input name="eyebrow" id="eyebrow" placeholder="New Drop" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="title">Title</label>
            <input name="title" id="title" required placeholder="Shop the new season" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="subtitle">Subtitle</label>
            <input name="subtitle" id="subtitle" placeholder="A short supporting line…" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="ctaLabel">Button Text</label>
                <input name="ctaLabel" id="ctaLabel" placeholder="Shop Now" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="ctaHref">Button Link</label>
                <input name="ctaHref" id="ctaHref" placeholder="/products" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="order">Order</label>
                <input name="order" id="order" type="number" min="1" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div class="flex items-end pb-2">
                <label class="flex items-center gap-3 text-sm font-bold cursor-pointer">
                    <input name="active" type="checkbox" class="w-4 h-4 accent-brand-600"> Active
                </label>
            </div>
        </div>
        <button type="submit" class="w-full rounded-xl bg-ink-950 text-white text-sm font-bold py-3.5 hover:bg-ink-800 transition-colors">Save Slide</button>
    </form>
</div>
@endsection