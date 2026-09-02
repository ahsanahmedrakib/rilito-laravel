<x-layouts.app title="Blog" pageId="blog">
    <section class="bg-ink-950 text-center py-16">
        <p class="text-brand-400 text-xs font-bold uppercase tracking-[0.25em]">Rilito Journal</p>
        <h1 data-reveal="up" class="font-display text-4xl sm:text-5xl font-black tracking-tight text-white mt-3">The Journal</h1>
        <p class="text-cream/70 text-sm mt-3">Style guides, fabric rules and the stories behind the fits.</p>
    </section>

    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 mt-12">
        @if(count($posts))
        <div class="space-y-8">
            @foreach($posts as $post)
            <article class="group grid md:grid-cols-5 gap-6 md:gap-8 rounded-3xl bg-white ring-1 ring-ink-200/60 overflow-hidden hover:shadow-lg hover:shadow-ink-900/5 transition-shadow">
                <a href="/blog/{{ $post['slug'] }}" class="md:col-span-2 block aspect-[4/3] md:aspect-auto overflow-hidden bg-ink-100">
                    <img src="{{ $post['image'] }}" alt="{{ $post['title'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                </a>
                <div class="md:col-span-3 p-6 md:p-8 flex flex-col justify-center">
                    <div class="flex items-center gap-3 text-xs text-ink-400">
                        <span class="rounded-full bg-brand-50 text-brand-700 font-bold px-3 py-1">{{ $post['category'] ?? 'Journal' }}</span>
                        <span>{{ $post['date'] }}</span>
                        <span>· {{ $post['readTime'] ?? '4 min read' }}</span>
                    </div>
                    <h2 class="font-display text-2xl font-black tracking-tight mt-3 group-hover:text-brand-600 transition-colors">
                        <a href="/blog/{{ $post['slug'] }}">{{ $post['title'] }}</a>
                    </h2>
                    <p class="text-sm text-ink-500 mt-3 leading-relaxed">{{ $post['excerpt'] }}</p>
                    <div class="mt-5 flex items-center justify-between">
                        <span class="text-xs text-ink-400 font-medium">{{ $post['author'] ?? 'Rilito Style Desk' }}</span>
                        <a href="/blog/{{ $post['slug'] }}" class="text-xs font-bold text-brand-600 uppercase tracking-wider">Read →</a>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
        @else
        <p class="text-sm text-ink-400 py-20 text-center">Journal entries coming soon.</p>
        @endif
    </section>
</x-layouts.app>