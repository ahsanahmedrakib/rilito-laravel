@extends('layouts.admin')
@section('title', 'Ads')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Ads</h2>
    <form id="ad-add-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 space-y-3">
        <div class="grid sm:grid-cols-3 gap-3">
            <input name="title" required placeholder="Ad title" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <select name="position" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="sidebar">Sidebar</option><option value="header">Header</option><option value="footer">Footer</option><option value="popup">Popup</option><option value="in_content">In Content</option></select>
            <input name="url" placeholder="Click URL" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
            <input name="image" placeholder="Image URL" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <input name="content" placeholder="Ad content/HTML" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Add Ad</button>
    </form>
    <div id="admin-ads-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
