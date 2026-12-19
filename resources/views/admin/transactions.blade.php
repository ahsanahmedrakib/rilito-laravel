@extends('layouts.admin')
@section('title', 'Transactions')
@section('content')
<div>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Transactions</h2>
            <p class="text-sm text-ink-400 mt-1">Every payment attempt across cash, manual and online gateways.</p>
        </div>
        <a href="/admin/payment-methods" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">Payment Methods</a>
    </div>

    <div class="mt-7 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl bg-white p-5 ring-1 ring-ink-200/60">
            <p class="text-xs font-bold uppercase tracking-wider text-ink-400">Transactions</p>
            <p id="txn-stat-total" class="font-display text-3xl font-black mt-2">0</p>
        </div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-ink-200/60">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">Collected</p>
            <p id="txn-stat-collected" class="font-display text-3xl font-black mt-2">৳0</p>
        </div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-ink-200/60">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Pending</p>
            <p id="txn-stat-pending" class="font-display text-3xl font-black mt-2">0</p>
        </div>
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl bg-white ring-1 ring-ink-200/60">
        <table class="w-full min-w-[760px] text-left">
            <thead class="border-b border-ink-200/60 text-[11px] font-bold uppercase tracking-wider text-ink-400">
                <tr>
                    <th class="py-3.5 px-4">Transaction</th>
                    <th class="py-3.5 px-4">Order</th>
                    <th class="py-3.5 px-4">Method</th>
                    <th class="py-3.5 px-4">Amount</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-4">Date</th>
                </tr>
            </thead>
            <tbody id="admin-transactions-list">
                <tr><td colspan="6" class="py-16 text-center text-sm text-ink-400">Loading transactions…</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
