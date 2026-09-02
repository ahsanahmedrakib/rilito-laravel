@extends('layouts.admin')
@section('title', 'Categories')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Categories</h2>
    <p class="text-sm text-ink-400 mt-1">Rename inline (press Enter to save), or add a new one.</p>

    <form id="category-add-form" class="mt-7 grid sm:grid-cols-4 gap-3 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4">
        <input name="name" required placeholder="Name (e.g. Shirts)" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <input name="slug" required placeholder="Slug (e.g. shirts)" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <input name="tagline" placeholder="Tagline" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold py-3 hover:bg-ink-800 transition-colors">Add Category</button>
    </form>

    <div id="admin-categories-list" class="mt-5 grid sm:grid-cols-2 gap-4">
        <p class="text-sm text-ink-400 py-6">Loading…</p>
    </div>
</div>
@endsection