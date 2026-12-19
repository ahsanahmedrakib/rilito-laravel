@extends('layouts.admin')
@section('title', 'Hero Slides')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Hero Slides</h2>
            <p class="text-sm text-ink-400 mt-1">Slides for the homepage banner.</p>
        </div>
        <button id="add-hero-btn" type="button" class="inline-flex items-center gap-2 rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Add Slide
        </button>
    </div>

    <div id="admin-hero-list" class="mt-7 space-y-4 max-w-3xl">
        <p class="text-sm text-ink-400 py-6">Loading…</p>
    </div>
</div>
@endsection