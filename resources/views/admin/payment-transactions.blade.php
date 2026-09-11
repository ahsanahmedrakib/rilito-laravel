@extends('layouts.admin')
@section('title', 'Payment Transactions')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Payment Transactions</h2>
    <p class="text-sm text-ink-400 mt-1">View all payment transactions.</p>
    <div id="admin-transactions-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
