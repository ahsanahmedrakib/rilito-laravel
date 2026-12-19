@extends('layouts.admin')
@section('title', 'Payment Methods')
@section('content')
<div>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Payment Methods</h2>
            <p class="text-sm text-ink-400 mt-1">Enable cash, manual and online gateways such as bKash or SSLCommerz, and store their credentials.</p>
        </div>
        <a href="/admin/transactions" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">View Transactions</a>
    </div>

    <div id="admin-payment-methods" data-init="initAdminPaymentMethods" class="mt-7">
        <p class="text-sm text-ink-400 py-6">Loading payment methods…</p>
    </div>
</div>
@endsection
