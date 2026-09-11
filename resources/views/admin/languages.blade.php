@extends('layouts.admin')
@section('title', 'Languages')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Languages</h2>
    <p class="text-sm text-ink-400 mt-1">Manage store languages.</p>
    <form id="language-add-form" class="mt-7 grid sm:grid-cols-4 gap-3 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4">
        <input name="name" required placeholder="Language name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <input name="code" required placeholder="Code (e.g. en)" maxlength="2" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        <label class="flex items-center gap-2 text-sm text-ink-600 px-4">
            <input type="checkbox" name="isDefault" value="1" class="rounded border-ink-300 text-brand-600 focus:ring-brand-500"> Default
        </label>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold py-3 hover:bg-ink-800 transition-colors">Add Language</button>
    </form>
    <div id="admin-languages-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
