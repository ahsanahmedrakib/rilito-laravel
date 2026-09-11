@extends('layouts.admin')
@section('title', 'Manage Invoice')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Manage Invoice</h2>
    <form id="admin-invoice-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-6 space-y-5">
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="text-xs font-bold text-ink-500">Order ID *</label><input name="orderId" required class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Customer Name *</label><input name="customerName" required class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="text-xs font-bold text-ink-500">Email</label><input name="customerEmail" type="email" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Phone</label><input name="customerPhone" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        </div>
        <div><label class="text-xs font-bold text-ink-500">Address</label><input name="customerAddress" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        <div class="grid sm:grid-cols-4 gap-4">
            <div><label class="text-xs font-bold text-ink-500">Subtotal *</label><input name="subtotal" type="number" required class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Discount</label><input name="discount" type="number" value="0" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Shipping</label><input name="shipping" type="number" value="0" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">Total *</label><input name="total" type="number" required class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        </div>
        <div><label class="text-xs font-bold text-ink-500">Items (JSON array)</label><textarea name="items" rows="3" class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500 font-mono">[{"name":"Product","qty":1,"price":0}]</textarea></div>
        <div class="flex gap-3"><button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-8 py-3 hover:bg-ink-800 transition-colors">Save Invoice</button><a href="/admin/invoices" class="rounded-xl ring-1 ring-ink-200 text-sm font-bold px-6 py-3 hover:ring-brand-400">Cancel</a></div>
    </form>
</div>
@endsection
