@extends('layouts.admin')
@section('title', 'Administrators')
@section('content')
<div>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Administrators</h2>
            <p class="text-sm text-ink-400 mt-1">Manage admin users. Superadmins can do everything; admins cannot delete.</p>
        </div>
        <button id="admin-add-admin-btn" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-brand-600 transition-colors">+ Add Administrator</button>
    </div>
    <div id="admin-admins-list" class="mt-7 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
