@extends('layouts.admin')
@section('title', 'Coupons')
@section('content')
<div>
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-display text-2xl font-black tracking-tight">Coupons</h2>
            <p class="text-sm text-ink-400 mt-1">Discount codes customers can apply at checkout.</p>
        </div>
        <button id="add-coupon-btn" type="button" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">+ Add Coupon</button>
    </div>

    <div id="admin-coupon-list" class="mt-7 max-w-3xl space-y-4">
        <p class="text-sm text-ink-400 py-6">Loading…</p>
    </div>
</div>
@endsection
