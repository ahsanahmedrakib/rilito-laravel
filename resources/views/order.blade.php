<x-layouts.app title="Order Status" pageId="order">
    <div data-order-page class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-10">
        <span id="order-id-node" data-order-id="{{ $orderId }}" class="hidden"></span>

        {{-- skeleton --}}
        <div id="order-skeleton" class="space-y-6">
            <div class="flex justify-center"><div class="rilito-skeleton w-16 h-16 rounded-full"></div></div>
            <div class="rilito-skeleton h-8 w-72 mx-auto"></div>
            <div class="rilito-skeleton h-4 w-56 mx-auto"></div>
            <div class="rilito-skeleton h-32 rounded-3xl"></div>
            <div class="rilito-skeleton h-64 rounded-3xl"></div>
        </div>

        {{-- success content --}}
        <div id="order-content" class="hidden">
            <div id="order-hero" class="text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-brand-50 ring-1 ring-brand-100 flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                </div>
                <h1 id="order-title" class="font-display text-3xl font-black tracking-tight">Checking your order…</h1>
                <p class="text-ink-500 mt-2"><span class="font-mono font-bold">{{ $orderId }}</span></p>
            </div>

            <div id="order-timeline" class="mt-10"></div>

            {{-- payment retry (shown when the order is not paid) --}}
            <div id="order-payment" class="hidden mt-8 rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="font-display font-black tracking-tight">Payment</h2>
                        <p id="order-payment-note" class="text-sm text-ink-500 mt-1"></p>
                    </div>
                    <span id="order-payment-badge" class="rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-100 text-xs font-bold px-4 py-1.5">Unpaid</span>
                </div>
                <div id="order-payment-buttons" class="mt-5 flex flex-wrap gap-3">
                    @foreach(($paymentMethods ?? []) as $method)
                    @if($method['online'])
                    <button type="button" data-repay-method="{{ $method['type'] }}" data-order-id="{{ $orderId }}" class="rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold px-6 py-3 transition-colors disabled:opacity-50 disabled:cursor-wait">Pay with {{ $method['name'] }}</button>
                    @endif
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-ink-400">Payment failed? Retry it here. In bKash test mode every 5th attempt fails on purpose, so you can test the retry flow.</p>
            </div>

            <div class="grid md:grid-cols-2 gap-6 mt-8">
                <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6">
                    <h2 class="font-display font-black tracking-tight mb-4">Items</h2>
                    <div id="order-items" class="divide-y divide-ink-200/60"></div>
                </div>
                <div class="space-y-6">
                    <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6">
                        <h2 class="font-display font-black tracking-tight mb-4">Delivery Details</h2>
                        <div id="order-details"></div>
                    </div>
                    <div class="rounded-3xl bg-ink-950 text-white p-6">
                        <h2 class="font-display font-black tracking-tight mb-4">Payment Summary</h2>
                        <div id="order-totals"></div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 mt-8">
                <a href="{{ \App\Support\Rilito::WHATSAPP_URL }}?text={{ urlencode('Order ' . $orderId . ' needs help') }}" target="_blank" rel="noopener" class="flex-1 rounded-xl bg-white ring-1 ring-ink-200 text-center text-sm font-bold py-3.5 hover:ring-brand-400 transition-colors">Need Help?</a>
                <a href="/products" class="flex-1 rounded-xl bg-ink-950 text-white text-center text-sm font-bold py-3.5 hover:bg-brand-600 transition-colors">Continue Shopping</a>
            </div>
        </div>

        {{-- not found --}}
        <div id="order-not-found" class="hidden py-24 text-center">
            <p class="text-ink-500">We couldn't find an order with ID <span class="font-mono font-semibold">{{ $orderId }}</span>.</p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center mt-8">
                <a href="/track-order" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-8 py-3.5 hover:bg-brand-600 transition-colors">Track a Different Order</a>
                <a href="/" class="rounded-xl bg-white ring-1 ring-ink-200 text-sm font-bold px-8 py-3.5 hover:ring-brand-400 transition-colors">Back Home</a>
            </div>
        </div>
    </div>
</x-layouts.app>