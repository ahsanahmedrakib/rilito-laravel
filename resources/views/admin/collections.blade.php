@extends('layouts.admin')
@section('title', 'Collections')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Collections</h2>
    <p class="text-sm text-ink-400 mt-1">Manage product collections.</p>
    <form id="collection-add-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 space-y-3">
        <div class="grid sm:grid-cols-2 gap-3">
            <input name="name" required placeholder="Collection name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <input name="slug" placeholder="Slug (auto)" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <textarea name="description" rows="2" placeholder="Description" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Add Collection</button>
    </form>
    <div id="admin-collections-list" class="mt-5 grid sm:grid-cols-2 gap-4"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
