@extends('layouts.admin')
@section('title', 'Pages')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div><h2 class="font-display text-2xl font-black tracking-tight">Pages</h2><p class="text-sm text-ink-400 mt-1">Manage CMS pages.</p></div>
        <button id="add-page-btn" type="button" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">New Page</button>
    </div>
    <div id="admin-pages-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
