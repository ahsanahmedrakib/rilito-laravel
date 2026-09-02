<x-layouts.app title="Cart" pageId="cart">
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-12" data-cart-page>
        <div class="flex items-end justify-between mb-8">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-600">Your Bag</p>
                <h1 data-reveal="up" class="font-display text-3xl sm:text-4xl font-black tracking-tight mt-2">
                    Shopping Cart <span id="cart-count-label" class="text-ink-400 text-2xl">(0)</span>
                </h1>
            </div>
            <a href="/products" class="hidden sm:inline-flex text-xs font-bold uppercase tracking-wider text-ink-500 hover:text-brand-600">Continue Shopping →</a>
        </div>

        <div class="grid lg:grid-cols-3 gap-10">
            <div id="cart-items" class="lg:col-span-2 rounded-3xl bg-white ring-1 ring-ink-200/60 px-6 divide-y divide-ink-200/60 max-h-[70vh] overflow-y-auto"></div>

            <aside class="space-y-5">
                <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6">
                    <h2 class="font-display font-black tracking-tight mb-4">Apply Coupon</h2>
                    <div class="flex gap-2">
                        <input id="coupon-input" type="text" placeholder="RILITO10" class="flex-1 rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3 text-sm font-mono font-semibold uppercase outline-none focus:ring-2 focus:ring-brand-500">
                        <button id="apply-coupon-btn" class="rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-xs font-bold px-4 transition-colors">Apply</button>
                    </div>
                    <p id="coupon-message" class="hidden text-xs font-semibold mt-2"></p>
                </div>

                <div class="rounded-3xl bg-ink-950 text-white p-6">
                    <h2 class="font-display font-black tracking-tight mb-4">Order Summary</h2>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between"><dt class="text-white/60">Subtotal</dt><dd id="cart-subtotal" class="font-bold">৳0</dd></div>
                        <div class="flex justify-between"><dt class="text-white/60">Discount</dt><dd id="cart-discount" class="font-bold text-emerald-400">৳0</dd></div>
                        <div class="flex justify-between items-center border-t border-white/10 pt-3 text-base"><dt class="font-bold">Total</dt><dd id="cart-total" class="font-display text-xl font-black">৳0</dd></div>
                    </dl>
                    <a id="checkout-link" href="/checkout" class="mt-5 block rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-center text-sm font-bold py-3.5 transition-colors">Proceed to Checkout</a>
                    <p class="text-[11px] text-white/50 mt-3 text-center">Free delivery over ৳{{ number_format((int) ($siteData['freeShippingThreshold'] ?? 2000)) }} · 7-day easy exchange</p>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.app>