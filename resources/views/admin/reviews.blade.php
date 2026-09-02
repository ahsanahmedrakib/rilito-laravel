@extends('layouts.admin')
@section('title', 'Reviews')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Reviews</h2>
            <p class="text-sm text-ink-400 mt-1">Approve or remove customer reviews.</p>
        </div>
        <select id="review-status-select" class="rounded-xl bg-white ring-1 ring-ink-200 px-4 py-2.5 text-sm font-semibold outline-none focus:ring-2 focus:ring-brand-500">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
        </select>
    </div>

    <div id="admin-reviews-list" class="mt-7 grid sm:grid-cols-2 gap-4">
        <p class="text-sm text-ink-400 py-6 col-span-2 text-center">Loading…</p>
    </div>
</div>
@endsection