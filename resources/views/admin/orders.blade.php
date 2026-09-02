@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Orders</h2>
            <p class="text-sm text-ink-400 mt-1">Update order statuses as they progress.</p>
        </div>
        <select id="order-status-select" class="rounded-xl bg-white ring-1 ring-ink-200 px-4 py-2.5 text-sm font-semibold outline-none focus:ring-2 focus:ring-brand-500">
            <option value="all">All orders</option>
            @foreach($orderStatusSteps as $step)
                <option value="{{ $step }}">{{ $step }}</option>
            @endforeach
        </select>
    </div>

    <div class="mt-7 overflow-x-auto rounded-2xl bg-white ring-1 ring-ink-200/60">
        <table id="admin-orders-table" class="w-full min-w-[900px] text-left">
            <thead class="border-b border-ink-200/60 text-[11px] font-bold uppercase tracking-wider text-ink-400">
                <tr>
                    <th class="py-3.5 px-4">Order</th>
                    <th class="py-3.5 px-4">Customer</th>
                    <th class="py-3.5 px-4">Address</th>
                    <th class="py-3.5 px-4">Items</th>
                    <th class="py-3.5 px-4">Total</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-4">Update</th>
                </tr>
            </thead>
            <tbody id="admin-orders-body">
                <tr><td colspan="7" class="py-16 text-center text-sm text-ink-400">Loading orders…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    window.__ORDER_STATUS_STEPS__ = @json($orderStatusSteps);
</script>
@endsection