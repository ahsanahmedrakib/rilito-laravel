@extends('layouts.admin')
@section('title', 'Manage Blog Post')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Manage Blog Post</h2>
    <form id="admin-blog-post-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-6 space-y-5">
        <input type="hidden" name="id">
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="text-xs font-bold text-ink-500">Title *</label><input name="title" required class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Slug</label><input name="slug" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="text-xs font-bold text-ink-500">Author</label><input name="author" value="Admin" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Category ID</label><input name="categoryId" type="number" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        </div>
        <div><label class="text-xs font-bold text-ink-500">Image URL</label><input name="image" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        <div><label class="text-xs font-bold text-ink-500">Excerpt</label><textarea name="excerpt" rows="2" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea></div>
        <div><label class="text-xs font-bold text-ink-500">Content (HTML)</label><textarea name="content" rows="8" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500 font-mono"></textarea></div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="text-xs font-bold text-ink-500">Status</label><select name="status" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="published">Published</option><option value="draft">Draft</option></select></div>
            <div><label class="text-xs font-bold text-ink-500">Published At</label><input name="publishedAt" type="datetime-local" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div class="flex items-end"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="featured" class="rounded"> Featured Post</label></div>
        </div>
        <div class="flex gap-3"><button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-8 py-3 hover:bg-ink-800 transition-colors">Save Post</button><a href="/admin/blog/posts" class="rounded-xl ring-1 ring-ink-200 text-sm font-bold px-6 py-3 hover:ring-brand-400">Cancel</a></div>
    </form>
</div>
@endsection
