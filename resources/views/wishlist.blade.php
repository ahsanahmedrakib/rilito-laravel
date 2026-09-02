<x-layouts.app title="Wishlist" pageId="wishlist">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12" data-wishlist-page>
        <div class="flex items-end justify-between mb-8">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-600">Saved For Later</p>
                <h1 data-reveal="up" class="font-display text-3xl sm:text-4xl font-black tracking-tight mt-2">Your Wishlist</h1>
            </div>
            <a href="/products" class="hidden sm:inline-flex text-xs font-bold uppercase tracking-wider text-ink-500 hover:text-brand-600">Shop More →</a>
        </div>
        <div id="wishlist-grid" class="grid grid-cols-2 md:grid-cols-4 gap-4 gap-y-8"></div>
    </section>
</x-layouts.app>