<x-layouts.app title="Checkout" pageId="checkout">
    @php $cities = \App\Support\Rilito::DELIVERY_CITIES; @endphp
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-12" data-checkout-page>
        <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-600">Almost There</p>
        <h1 data-reveal="up" class="font-display text-3xl sm:text-4xl font-black tracking-tight mt-2 mb-8">Checkout</h1>

        <form id="checkout-form" class="grid lg:grid-cols-3 gap-10">
            <div class="lg:col-span-2 space-y-8">
                {{-- Delivery --}}
                <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8">
                    <h2 class="font-display font-black tracking-tight mb-6">Delivery Information</h2>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Full Name</label>
                            <input name="name" required placeholder="Your full name" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Phone Number</label>
                            <input id="checkout-phone" name="phone" required type="tel" placeholder="01XXXXXXXXX" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                            <p id="checkout-phone-error" class="hidden text-xs text-brand-600 font-semibold mt-1"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Email (optional)</label>
                            <input name="email" type="email" placeholder="you@example.com" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Full Address</label>
                            <textarea name="address" required rows="2" placeholder="House, road, area, landmark…" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500 resize-none"></textarea>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">City</label>
                            <select name="city" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                                @foreach($cities as $city)
                                <option value="{{ $city }}">{{ $city }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Area / Thana</label>
                            <input name="area" placeholder="e.g. Dhanmondi" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                    </div>
                </div>

                {{-- Payment --}}
                <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8">
                    <h2 class="font-display font-black tracking-tight mb-2">Payment Method</h2>
                    <p class="text-xs text-ink-400 mb-6">Pick how you'd like to pay for this order.</p>
                    <input type="hidden" id="payment-method-input" name="payment" value="cod">
                    <div class="grid sm:grid-cols-2 gap-4">
                        <button type="button" data-payment-option="cod" class="text-left rounded-2xl ring-2 ring-brand-500 bg-white p-5 transition-all">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-sm">Cash on Delivery</span>
                                <svg class="w-5 h-5 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                            </div>
                            <p class="text-xs text-ink-400 mt-1.5">Pay in cash when the parcel arrives. Inspect before you pay.</p>
                        </button>
                        <button type="button" data-payment-option="qr" class="text-left rounded-2xl ring-1 ring-ink-200 bg-white p-5 transition-all">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-sm">bKash / Nagad / QR</span>
                                <svg class="w-5 h-5 text-ink-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                            </div>
                            <p class="text-xs text-ink-400 mt-1.5">Pay in advance via our payment number and share the transaction ID.</p>
                        </button>
                        @foreach(($paymentMethods ?? []) as $method)
                        @if(!in_array($method['type'], ['cod', 'qr'], true))
                        <button type="button" data-payment-option="{{ $method['type'] }}" class="text-left rounded-2xl ring-1 ring-ink-200 bg-white p-5 transition-all">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-sm">{{ $method['name'] }}</span>
                                <svg class="w-5 h-5 text-ink-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                            </div>
                            <p class="text-xs text-ink-400 mt-1.5">{{ $method['online'] ? 'Secure online payment - you will be redirected to the gateway.' : 'Pay using this method and share the reference with us.' }}</p>
                        </button>
                        @endif
                        @endforeach
                    </div>
                    <div id="payment-qr-block" class="hidden mt-5 rounded-2xl bg-cream ring-1 ring-ink-200/60 p-5 text-sm">
                        <div class="flex flex-col sm:flex-row items-center gap-5">
                            @if(!empty($siteData['qrImage']))
                            <img src="{{ $siteData['qrImage'] }}" alt="QR code" class="w-40 h-40 rounded-2xl object-cover ring-1 ring-ink-200 bg-white p-1">
                            @endif
                            <div class="flex-1">
                                <p class="text-xs text-ink-400">Send to</p>
                                <p class="font-display text-xl font-black text-brand-600 font-mono">{{ $siteData['paymentNumber'] ?? '01611-773755' }}</p>
                                <p class="text-xs text-ink-500 mt-1">{{ $siteData['paymentNote'] ?? 'Send to this number and keep the transaction ID.' }}</p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Transaction ID (required for QR / mobile banking)</label>
                            <input id="transaction-id-input" name="transactionId" type="text" placeholder="e.g. 9HX7M2Y5BQ" class="w-full rounded-xl bg-white ring-1 ring-ink-200 px-4 py-3 text-sm font-mono uppercase outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Summary --}}
            <aside class="space-y-5">
                <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6">
                    <h2 class="font-display font-black tracking-tight mb-2">Order Summary</h2>
                    <div id="checkout-items" class="divide-y divide-ink-200/60"></div>
                    <dl class="space-y-2.5 text-sm mt-4 pt-4 border-t border-ink-200/60">
                        <div class="flex justify-between"><dt class="text-ink-400">Subtotal</dt><dd id="summary-subtotal" class="font-bold">৳0</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-400">Discount</dt><dd id="summary-discount" class="font-bold text-emerald-600">−৳0</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-400">Shipping</dt><dd id="summary-shipping" class="font-bold">—</dd></div>
                        <div class="flex justify-between items-center pt-2 border-t border-ink-200/60 text-base"><dt class="font-bold">Total</dt><dd id="summary-total" class="font-display text-xl font-black">৳0</dd></div>
                    </dl>
                </div>
                <button id="place-order-btn" type="submit" class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold py-4 transition-colors shadow-lg shadow-brand-600/20">Place Order</button>
                <p class="text-[11px] text-ink-400 text-center">By placing your order you agree to our <a href="/pages/terms" class="underline">terms</a> and <a href="/pages/returns" class="underline">exchange policy</a>.</p>
            </aside>
        </form>
    </section>
</x-layouts.app>