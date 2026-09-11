@extends('layouts.admin')
@section('title', 'Flash Sales')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Flash Sales</h2>
    <form id="flash-sale-add-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 space-y-3">
        <div class="grid sm:grid-cols-3 gap-3">
            <input name="name" required placeholder="Sale name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <select name="type" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="flash_sale">Flash Sale</option><option value="deal_of_day">Deal of the Day</option><option value="sale_of_day">Sale of the Day</option></select>
            <div></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div><label class="text-xs font-bold text-ink-500">Start Date</label><input name="startDate" type="datetime-local" required class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
            <div><label class="text-xs font-bold text-ink-500">End Date</label><input name="endDate" type="datetime-local" required class="mt-1 w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></div>
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Create Flash Sale</button>
    </form>
    <div id="admin-flash-sales-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
