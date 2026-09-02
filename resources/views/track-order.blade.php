<x-layouts.app title="Track Order" pageId="track-order">
    <section class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 pt-12" data-track-page>
        <div class="text-center">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-600">Track Your Order</p>
            <h1 data-reveal="up" class="font-display text-4xl font-black tracking-tight mt-3">Where is my parcel?</h1>
            <p class="text-ink-500 text-sm mt-3 max-w-md mx-auto">Enter your order ID (e.g. <span class="font-mono font-semibold">RIL-ABC123</span>) to see live delivery status.</p>
        </div>

        <form id="track-form" class="mt-8 flex flex-col sm:flex-row gap-3">
            <input id="track-input" name="track-input" type="text" placeholder="RIL-XXXXXXXX" autocomplete="off"
                class="flex-1 rounded-xl bg-white ring-1 ring-ink-200 px-5 py-4 text-sm font-mono font-semibold uppercase outline-none focus:ring-2 focus:ring-brand-500">
            <button type="submit" class="rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold px-8 py-4 transition-colors">Track Order</button>
        </form>

        <div id="track-spinner" class="hidden mt-8 text-center">
            <div class="w-10 h-10 mx-auto rounded-full border-4 border-ink-100 border-t-brand-600 animate-spin"></div>
        </div>

        <div id="track-result" class="mt-8 hidden"></div>

        <div id="recent-orders" class="mt-8"></div>

        <div class="mt-10 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6 text-sm text-ink-600">
            <p class="font-bold text-ink-950 mb-2">Need help?</p>
            <p>Message us on <a href="{{ \App\Support\Rilito::WHATSAPP_URL }}" target="_blank" rel="noopener" class="text-brand-600 font-semibold hover:underline">WhatsApp</a> or call <a href="tel:{{ \App\Support\Rilito::HOTLINE }}" class="text-brand-600 font-semibold hover:underline">{{ \App\Support\Rilito::HOTLINE }}</a> with your order ID and we'll track it for you.</p>
        </div>
    </section>
</x-layouts.app>