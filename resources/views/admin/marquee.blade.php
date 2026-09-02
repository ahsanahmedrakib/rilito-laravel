@extends('layouts.admin')
@section('title', 'Marquee')
@section('content')
<div class="max-w-2xl">
    <h2 class="font-display text-2xl font-black tracking-tight">Marquee</h2>
    <p class="text-sm text-ink-400 mt-1">The scrolling announcement bar. One message per line.</p>

    <form id="marquee-form" class="mt-6 space-y-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="marqueeTexts">Messages</label>
            <textarea name="marqueeTexts" id="marqueeTexts" rows="6" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500" placeholder="Free delivery on orders over ৳2,000&#10;New arrivals every week&#10;COD available nationwide"></textarea>
            <p class="text-xs text-ink-400 mt-2">Tip: prefix a line with <code class="font-mono bg-ink-100 px-1 rounded">*</code> to highlight it in brand color.</p>
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Save Marquee</button>
    </form>
</div>
@endsection