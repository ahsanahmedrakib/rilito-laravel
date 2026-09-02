@extends('layouts.admin')
@section('title', 'Deleted Items')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Deleted Items</h2>
    <p class="text-sm text-ink-400 mt-1">Soft-deleted products. Restore them or remove forever.</p>

    <div id="admin-deleted-list" class="mt-7 space-y-4 max-w-3xl">
        <p class="text-sm text-ink-400 py-6">Loading…</p>
    </div>
</div>
@endsection