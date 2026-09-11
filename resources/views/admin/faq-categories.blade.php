@extends('layouts.admin')
@section('title', 'FAQ Categories')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">FAQ Categories</h2>
    <form id="faq-cat-add-form" class="mt-7 grid sm:grid-cols-3 gap-3 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4">
        <input name="name" required placeholder="Category name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <input name="sortOrder" type="number" value="0" placeholder="Sort order" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold py-3 hover:bg-ink-800 transition-colors">Add Category</button>
    </form>
    <div id="admin-faq-cats-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
