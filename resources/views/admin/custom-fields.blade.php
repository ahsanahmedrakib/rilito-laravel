@extends('layouts.admin')
@section('title', 'Custom Fields')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Custom Fields</h2>
    <form id="custom-field-add-form" class="mt-7 grid sm:grid-cols-4 gap-3 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4">
        <input name="name" required placeholder="Field name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <select name="type" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="text">Text</option><option value="textarea">Textarea</option><option value="number">Number</option><option value="select">Select</option><option value="checkbox">Checkbox</option></select>
        <input name="sortOrder" type="number" value="0" placeholder="Sort order" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold py-3 hover:bg-ink-800 transition-colors">Add Field</button>
    </form>
    <div id="admin-custom-fields-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
