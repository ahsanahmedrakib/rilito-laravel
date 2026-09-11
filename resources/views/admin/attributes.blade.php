@extends('layouts.admin')
@section('title', 'Attributes')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Attributes</h2>
    <p class="text-sm text-ink-400 mt-1">Manage product attributes and their values.</p>
    <form id="attribute-add-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 space-y-3">
        <div class="grid sm:grid-cols-3 gap-3">
            <input name="name" required placeholder="Attribute name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <select name="type" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                <option value="text">Text</option>
                <option value="select">Select</option>
                <option value="textarea">Textarea</option>
                <option value="number">Number</option>
                <option value="boolean">Boolean</option>
            </select>
            <input name="values" placeholder="Values (comma separated)" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div class="flex items-center gap-6">
            <label class="flex items-center gap-2 text-sm text-ink-600">
                <input type="checkbox" name="isRequired" value="1" class="rounded border-ink-300 text-brand-600 focus:ring-brand-500"> Required
            </label>
            <label class="flex items-center gap-2 text-sm text-ink-600">
                <input type="checkbox" name="isFilterable" value="1" class="rounded border-ink-300 text-brand-600 focus:ring-brand-500"> Filterable
            </label>
            <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Add Attribute</button>
        </div>
    </form>
    <div id="admin-attributes-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
