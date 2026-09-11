@extends('layouts.admin')
@section('title', 'Media Library')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Media Library</h2>
    <form id="media-upload-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 flex items-center gap-4">
        <input type="file" name="file" accept="image/*" required class="text-sm">
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">Upload</button>
    </form>
    <div id="admin-media-list" class="mt-5 grid sm:grid-cols-4 md:grid-cols-6 gap-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
