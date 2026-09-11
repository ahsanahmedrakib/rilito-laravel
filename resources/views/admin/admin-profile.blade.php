@extends('layouts.admin')
@section('title', 'Admin Profile')
@section('content')
<div class="max-w-xl">
    <h2 class="font-display text-2xl font-black tracking-tight">Admin Profile</h2>
    <form id="admin-profile-form" class="mt-7 space-y-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5">Name</label>
            <input name="name" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5">Email</label>
            <input name="email" type="email" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Update Profile</button>
    </form>
    <h3 class="font-display text-lg font-bold mt-8">Change Password</h3>
    <form id="admin-password-form" class="mt-4 space-y-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5">Current Password</label>
            <input name="current_password" type="password" required class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5">New Password</label>
            <input name="new_password" type="password" required minlength="8" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5">Confirm New Password</label>
            <input name="new_password_confirmation" type="password" required minlength="8" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Change Password</button>
    </form>
</div>
@endsection
