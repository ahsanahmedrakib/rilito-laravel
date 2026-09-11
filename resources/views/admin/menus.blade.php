@extends('layouts.admin')
@section('title', 'Menus')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Menus</h2>
    <form id="menu-add-form" class="mt-7 grid sm:grid-cols-3 gap-3 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4">
        <input name="name" required placeholder="Menu name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <input name="location" placeholder="Location (e.g. header, footer)" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold py-3 hover:bg-ink-800 transition-colors">Add Menu</button>
    </form>
    <div id="admin-menus-list" class="mt-5 space-y-4"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
