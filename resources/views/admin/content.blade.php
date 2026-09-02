@extends('layouts.admin')
@section('title', 'Content Manager')
@section('content')
<div class="max-w-3xl">
    <h2 class="font-display text-2xl font-black tracking-tight">Content Manager</h2>
    <p class="text-sm text-ink-400 mt-1">Edit site content as JSON. Values are loaded from your current settings.</p>

    <form id="content-form" class="mt-6 space-y-5 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="faqs">FAQs <span class="font-normal text-ink-400">— array of {question, answer}</span></label>
            <textarea name="faqs" id="faqs" rows="6" spellcheck="false" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm font-mono outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="homeValues">Home Values <span class="font-normal text-ink-400">— array of {icon: truck|cash|refresh|shield, title, text}</span></label>
            <textarea name="homeValues" id="homeValues" rows="6" spellcheck="false" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm font-mono outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="testimonials">Testimonials <span class="font-normal text-ink-400">— array of {quote, name, role}</span></label>
            <textarea name="testimonials" id="testimonials" rows="6" spellcheck="false" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm font-mono outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        </div>
        <div>
            <label class="block text-xs font-bold text-ink-600 mb-1.5" for="editorial">Editorial Banner <span class="font-normal text-ink-400">— object with {image, eyebrow, title, text, cta}</span></label>
            <textarea name="editorial" id="editorial" rows="6" spellcheck="false" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm font-mono outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-8 py-3 hover:bg-ink-800 transition-colors">Save Content</button>
    </form>
</div>
@endsection