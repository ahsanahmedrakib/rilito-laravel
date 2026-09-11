@extends('layouts.admin')
@section('title', 'Blog Posts')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div><h2 class="font-display text-2xl font-black tracking-tight">Blog Posts</h2><p class="text-sm text-ink-400 mt-1">Manage blog posts.</p></div>
        <a href="/admin/blog/posts/new" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">New Post</a>
    </div>
    <div id="admin-blog-posts-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
