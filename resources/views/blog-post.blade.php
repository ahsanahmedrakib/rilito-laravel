<x-layouts.app :title="$post['title']" pageId="blog-post">
    <article class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-10">
        <nav class="text-xs text-ink-400 mb-6 flex items-center gap-2">
            <a href="/" class="hover:text-brand-600">Home</a> /
            <a href="/blog" class="hover:text-brand-600">Journal</a> /
            <span class="text-ink-700 font-semibold line-clamp-1">{{ $post['title'] }}</span>
        </nav>

        <div class="flex items-center gap-3 text-xs text-ink-400">
            <span class="rounded-full bg-brand-50 text-brand-700 font-bold px-3 py-1">{{ $post['category'] ?? 'Journal' }}</span>
            <span>{{ $post['date'] }} · {{ $post['readTime'] ?? '4 min read' }}</span>
        </div>
        <h1 data-reveal="up" class="font-display text-3xl sm:text-5xl font-black tracking-tight mt-4 leading-tight">{{ $post['title'] }}</h1>
        <p class="text-ink-400 text-sm mt-4">{{ $post['author'] ?? 'Rilito Style Desk' }}</p>

        <div class="mt-8 aspect-[16/9] rounded-3xl overflow-hidden bg-ink-100">
            <img src="{{ $post['image'] }}" alt="{{ $post['title'] }}" class="w-full h-full object-cover" loading="lazy">
        </div>

        <div class="prose max-w-none mt-10 text-ink-600 leading-relaxed space-y-6">
            @foreach($post['content'] as $para)
            <p class="text-[15px] leading-[1.85]">{{ $para }}</p>
            @endforeach
        </div>
    </article>

    @if(count($more))
    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <h2 class="font-display text-2xl font-black tracking-tight mb-6">More Reads</h2>
        <div class="grid md:grid-cols-3 gap-5">
            @foreach($more as $m)
            <a href="/blog/{{ $m['slug'] }}" class="group rounded-2xl bg-white ring-1 ring-ink-200/60 overflow-hidden hover:shadow-lg transition-shadow">
                <div class="aspect-[4/3] bg-ink-100 overflow-hidden">
                    <img src="{{ $m['image'] }}" alt="{{ $m['title'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                </div>
                <div class="p-5">
                    <p class="text-[11px] text-ink-400">{{ $m['date'] }}</p>
                    <h3 class="font-bold text-sm mt-1.5 group-hover:text-brand-600 line-clamp-2">{{ $m['title'] }}</h3>
                </div>
            </a>
            @endforeach
        </div>
    </section>
    @endif
</x-layouts.app>