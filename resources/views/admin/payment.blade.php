@extends('layouts.admin')
@section('title', 'Payment & Shipping')
@section('content')
<div class="max-w-2xl">
    <h2 class="font-display text-2xl font-black tracking-tight">Payment & Shipping</h2>
    <p class="text-sm text-ink-400 mt-1">bKash details shown when customers choose to pay by wallet.</p>

    <form id="payment-form" class="mt-6 space-y-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="paymentNumber">bKash Number</label>
            <input name="paymentNumber" id="paymentNumber" placeholder="017XX-XXXXXX" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="qrImage">QR Code Image URL</label>
            <input name="qrImage" id="qrImage" placeholder="https://…/bkash-qr.png" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="paymentNote">Payment Note</label>
            <textarea name="paymentNote" id="paymentNote" rows="3" placeholder="Instructions shown under the QR code…" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="shippingFee">Shipping Fee (৳)</label>
                <input name="shippingFee" id="shippingFee" type="number" min="0" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="freeShippingThreshold">Free Shipping Over (৳)</label>
                <input name="freeShippingThreshold" id="freeShippingThreshold" type="number" min="0" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Save Settings</button>
    </form>
</div>
@endsection