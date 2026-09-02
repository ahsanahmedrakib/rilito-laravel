@extends('layouts.admin')
@section('title', 'Track Order')
@section('content')
<div id="admin-track">
    <h2 class="font-display text-2xl font-black tracking-tight">Track Order</h2>
    <p class="text-sm text-ink-400 mt-1">Pick an order to update its status and courier tracking.</p>

    <div class="mt-7 max-w-md">
        <label class="block text-xs font-bold text-ink-600 mb-1.5" for="track-order-select">Order</label>
        <select id="track-order-select" class="w-full rounded-xl bg-white ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <option value="">Select an order…</option>
        </select>
    </div>

    <div id="track-order-info" class="hidden mt-7 max-w-2xl rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p data-f-id class="font-mono text-xs font-bold">—</p>
                <p data-f-name class="text-sm text-ink-500 mt-1">—</p>
            </div>
            <span data-f-status></span>
        </div>
        <div class="mt-6 flex gap-2">
            @foreach($orderStatusSteps as $index => $step)
                <div class="flex-1">
                    <div data-step-{{ $index }} class="h-2 rounded-full bg-ink-100"></div>
                    <p class="text-[10px] font-bold text-ink-400 mt-1.5 truncate">{{ $step }}</p>
                </div>
            @endforeach
        </div>

        <form id="track-update-form" class="mt-7 space-y-4">
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="status">Status</label>
                <select name="status" id="status" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                    @foreach($orderStatusSteps as $step)
                        <option value="{{ $step }}">{{ $step }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5" for="courier">Courier</label>
                    <input name="courier" id="courier" placeholder="e.g. Pathao, Sundarban" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5" for="trackingId">Tracking ID</label>
                    <input name="trackingId" id="trackingId" placeholder="Courier tracking number" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="note">Note</label>
                <textarea name="note" id="note" rows="2" placeholder="Optional note for the customer" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
            </div>
            <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Save Update</button>
        </form>
    </div>
</div>

<script>
    window.__ORDER_STATUS_STEPS__ = @json($orderStatusSteps);
</script>
@endsection