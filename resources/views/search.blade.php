<x-layouts.app title="Search" pageId="search">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
        <div class="max-w-xl">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-600">Search</p>
            <h1 data-reveal="up" class="font-display text-3xl sm:text-4xl font-black tracking-tight mt-2">
                @if($query)
                Results for “<span class="text-brand-600">{{ $query }}</span>”
                @else
                Search Rilito
                @endif
            </h1>
            <form action="/search" method="get" class="mt-6 flex items-center gap-3 rounded-2xl bg-white ring-1 ring-ink-200 px-5 py-4 focus-within:ring-2 focus-within:ring-brand-500">
                <svg class="w-5 h-5 text-ink-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                <input name="q" type="text" value="{{ $query }}" placeholder="Search products…" class="flex-1 bg-transparent outline-none text-sm">
                <button type="submit" class="text-xs font-bold text-brand-600 uppercase shrink-0">Search</button>
            </form>
        </div>

        @if($query)
        <p class="text-sm text-ink-500 mt-8 font-medium">{{ count($results) }} result{{ count($results) === 1 ? '' : 's' }} found</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 gap-y-8 mt-6">
            @forelse($results as $p)
                <x-product-card :product="$p" />
            @empty
                <div class="col-span-full py-20 text-center">
                    <p class="text-ink-400 mb-4">No products matched your search.</p>
                    <p class="text-xs text-ink-400 mb-6">Try “Oversized Tee”, “Panjabi” or “Cargo”.</p>
                    <a href="/products" class="rounded-full bg-ink-950 text-white text-sm font-semibold px-8 py-3.5">Browse All Products</a>
                </div>
            @endforelse
        </div>
        @else
        <div class="py-16 text-center">
            <p class="text-ink-400">Type something above to search the collection.</p>
        </div>
        @endif
    </section>
</x-layouts.app>