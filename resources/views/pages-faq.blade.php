<x-layouts.app title="FAQ" pageId="faq">
    <section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
        <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-600">Help Center</p>
        <h1 data-reveal="up" class="font-display text-4xl sm:text-5xl font-black tracking-tight mt-3">Frequently Asked Questions</h1>
        <p class="text-ink-500 text-sm mt-4">Quick answers to the questions we hear most. Still stuck? <a href="/contact" class="text-brand-600 font-semibold hover:underline">Contact us</a> or call <a href="tel:{{ \App\Support\Rilito::HOTLINE }}" class="font-semibold hover:underline">{{ \App\Support\Rilito::HOTLINE }}</a>.</p>

        <div class="mt-10 space-y-3">
            @foreach($faqs as $faq)
            <div data-faq-item class="rounded-2xl bg-white ring-1 ring-ink-200/60 overflow-hidden">
                <button data-faq-toggle class="w-full flex items-center justify-between gap-4 p-5 text-left">
                    <span class="font-bold text-sm">{{ $faq['question'] }}</span>
                    <svg class="w-5 h-5 shrink-0 text-ink-400 transition-transform duration-300 group-[.open]:rotate-45" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                </button>
                <div data-faq-panel style="max-height: 0px" class="transition-all duration-300 overflow-hidden">
                    <p class="px-5 pb-5 text-sm text-ink-600 leading-[1.8]">{{ $faq['answer'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </section>
</x-layouts.app>