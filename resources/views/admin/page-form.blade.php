@extends('layouts.admin')
@section('title', 'Manage Page')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Manage Page</h2>
    <form id="admin-page-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-6 space-y-5">
        <input type="hidden" name="id">
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="text-xs font-bold text-ink-500">Title *</label><input name="title" required class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Slug</label><input name="slug" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        </div>
        <div><label class="text-xs font-bold text-ink-500">Content (HTML)</label><textarea name="content" rows="10" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500 font-mono"></textarea></div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="text-xs font-bold text-ink-500">Meta Title</label><input name="metaTitle" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Status</label><select name="status" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="published">Published</option><option value="draft">Draft</option></select></div>
            <div><label class="text-xs font-bold text-ink-500">Sort Order</label><input name="sortOrder" type="number" value="0" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        </div>
        <div class="flex gap-3"><button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-8 py-3 hover:bg-ink-800 transition-colors">Save Page</button><a href="/admin/pages" class="rounded-xl ring-1 ring-ink-200 text-sm font-bold px-6 py-3 hover:ring-brand-400">Cancel</a></div>
    </form>
</div>
@endsection
