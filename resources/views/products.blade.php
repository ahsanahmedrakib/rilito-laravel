<x-layouts.app title="Shop" pageId="products">
    @php
        $maxPrice = collect($products)->map(fn ($p) => $p['salePrice'] ?? $p['price'])->max() ?: 5000;
    @endphp

    <section data-reveal="up" class="bg-ink-950 text-center py-16">
        <p class="text-brand-400 text-xs font-bold uppercase tracking-[0.25em]">Rilito Collection</p>
        <h1 class="font-display text-4xl sm:text-5xl font-black tracking-tight text-white mt-3">Shop All Products</h1>
        <p class="text-cream/70 text-sm mt-3">Fits you'll reach for first. Casual crews to sharp occasionwear.</p>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-10" data-products-page data-category="">
        <div class="flex flex-col lg:flex-row gap-10">
            {{-- Sidebar filters --}}
            <aside class="lg:w-64 shrink-0">
                <form id="filter-form" class="space-y-7 lg:sticky lg:top-28">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400 mb-3">Search</p>
                        <input id="products-search" type="search" placeholder="Search products…"
                            class="w-full rounded-xl bg-white ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400 mb-3">Categories</p>
                        <ul class="space-y-2 text-sm">
                            <li><a href="#" data-category-filter="" class="hover:text-brand-600 font-medium">All Products</a></li>
                            @foreach($categories as $c)
                            <li><a href="#" data-category-filter="{{ $c['slug'] }}" class="hover:text-brand-600 capitalize">{{ $c['name'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400 mb-1">Max Price</p>
                        <input id="price-range" type="range" min="0" max="{{ max(5000, $maxPrice) }}" value="{{ max(5000, $maxPrice) }}" class="w-full accent-brand-600">
                        <p id="price-label" class="text-xs text-ink-500 mt-1 font-semibold"></p>
                    </div>
                    <button data-clear-filters type="button" class="w-full rounded-xl ring-1 ring-ink-200 bg-white text-sm font-semibold py-3 hover:ring-brand-400">Clear All</button>
                </form>
            </aside>

            {{-- Results --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-4 mb-6">
                    <p id="products-count" class="text-sm text-ink-500 font-medium"></p>
                    <select data-sort-select class="rounded-xl bg-white ring-1 ring-ink-200 px-4 py-2.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        <option value="featured">Featured</option>
                        <option value="best-selling">Best Selling</option>
                        <option value="new">Newest</option>
                        <option value="rating">Top Rated</option>
                        <option value="price-asc">Price: Low to High</option>
                        <option value="price-desc">Price: High to Low</option>
                    </select>
                </div>
                <div id="products-grid" class="grid grid-cols-2 md:grid-cols-3 gap-4 gap-y-8"></div>
                <div id="products-pager"></div>
            </div>
        </div>
    </section>
</x-layouts.app>