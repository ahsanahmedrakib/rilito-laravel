@extends('layouts.admin')
@section('title', 'Product Labels')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Product Labels</h2>
    <form id="label-add-form" class="mt-7 grid sm:grid-cols-5 gap-3 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4">
        <input name="name" required placeholder="Label name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <select name="type" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="badge">Badge</option><option value="tag">Tag</option><option value="label">Label</option></select>
        <input name="color" type="color" value="#e11d2e" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-2 py-2 h-[46px]">
        <input name="bgColor" type="color" value="#fef2f2" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-2 py-2 h-[46px]">
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold py-3 hover:bg-ink-800 transition-colors">Add Label</button>
    </form>
    <div id="admin-labels-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
