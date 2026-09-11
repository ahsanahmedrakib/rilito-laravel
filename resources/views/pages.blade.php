<x-layouts.app :title="$page->title" pageId="page">
    <article class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
        <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-600">Rilito</p>
        <h1 data-reveal="up" class="font-display text-4xl sm:text-5xl font-black tracking-tight mt-3">{{ $page->title }}</h1>
        <div class="mt-10 prose prose-ink max-w-none text-[15px] leading-[1.85] text-ink-600">
            {!! $page->content !!}
        </div>
    </article>
</x-layouts.app>