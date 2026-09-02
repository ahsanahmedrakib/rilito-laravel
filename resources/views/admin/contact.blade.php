@extends('layouts.admin')
@section('title', 'Contact Queries')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Contact Queries</h2>
            <p class="text-sm text-ink-400 mt-1">Messages sent from the storefront contact page.</p>
        </div>
        <select id="read-filter" class="rounded-xl bg-white ring-1 ring-ink-200 px-4 py-2.5 text-sm font-semibold outline-none focus:ring-2 focus:ring-brand-500">
            <option value="">All</option>
            <option value="unread">Unread</option>
            <option value="read">Read</option>
        </select>
    </div>

    <div id="admin-contact-list" class="mt-7 space-y-4 max-w-3xl">
        <p class="text-sm text-ink-400 py-6">Loading…</p>
    </div>
</div>
@endsection