@extends('layouts.admin')
@section('title', 'Customers')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Customers</h2>
    <p class="text-sm text-ink-400 mt-1">Accounts registered on your store.</p>

    <div class="mt-7 overflow-x-auto rounded-2xl bg-white ring-1 ring-ink-200/60">
        <table id="admin-users-table" class="w-full min-w-[820px] text-left">
            <thead class="border-b border-ink-200/60 text-[11px] font-bold uppercase tracking-wider text-ink-400">
                <tr>
                    <th class="py-3.5 px-4">Customer</th>
                    <th class="py-3.5 px-4">Email</th>
                    <th class="py-3.5 px-4">Phone</th>
                    <th class="py-3.5 px-4">Address</th>
                    <th class="py-3.5 px-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="admin-users-body">
                <tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">Loading customers…</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection