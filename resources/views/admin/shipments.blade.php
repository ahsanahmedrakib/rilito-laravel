@extends('layouts.admin')
@section('title', 'Shipments')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Shipments</h2>
    <form id="shipment-add-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 space-y-3">
        <div class="grid sm:grid-cols-4 gap-3">
            <input name="orderId" required placeholder="Order ID" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <input name="trackingNumber" placeholder="Tracking number" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <input name="carrier" placeholder="Carrier (e.g. Pathao)" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <select name="status" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="pending">Pending</option><option value="processing">Processing</option><option value="shipped">Shipped</option><option value="in_transit">In Transit</option><option value="delivered">Delivered</option><option value="returned">Returned</option></select>
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div><label class="text-xs font-bold text-ink-500">Estimated Delivery</label><input name="estimatedDelivery" type="date" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <input name="notes" placeholder="Notes" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Create Shipment</button>
    </form>
    <div id="admin-shipments-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
