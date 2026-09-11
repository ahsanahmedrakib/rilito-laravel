@extends('layouts.admin')
@section('title', 'Testimonials')
@section('content')
<div>
    <h2 class="font-display text-2xl font-black tracking-tight">Testimonials</h2>
    <form id="testimonial-add-form" class="mt-7 bg-white ring-1 ring-ink-200/60 rounded-2xl p-4 space-y-3">
        <div class="grid sm:grid-cols-3 gap-3">
            <input name="name" required placeholder="Customer name" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <input name="title" placeholder="Title/Role" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            <select name="rating" class="rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none"><option value="5">5 Stars</option><option value="4">4 Stars</option><option value="3">3 Stars</option><option value="2">2 Stars</option><option value="1">1 Star</option></select>
        </div>
        <textarea name="content" required rows="3" placeholder="Testimonial content" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Add Testimonial</button>
    </form>
    <div id="admin-testimonials-list" class="mt-5 space-y-3"><p class="text-sm text-ink-400 py-6">Loading…</p></div>
</div>
@endsection
