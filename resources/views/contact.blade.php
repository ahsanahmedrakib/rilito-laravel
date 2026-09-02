<x-layouts.app title="Contact" pageId="contact">
    @php $subjects = \App\Support\Rilito::CONTACT_SUBJECTS; @endphp
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
        <div class="text-center mb-10" data-reveal="fade">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-600">We're Here For You</p>
            <h1 class="font-display text-4xl sm:text-5xl font-black tracking-tight mt-3">Get In Touch</h1>
            <p class="text-ink-500 text-sm mt-3 max-w-md mx-auto">Order questions, size advice or a style consult — a human replies, usually within the hour.</p>
        </div>

        <div class="grid lg:grid-cols-2 gap-10">
            {{-- Form --}}
            <form data-reveal="left" id="contact-form" class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8 space-y-4">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-bold text-ink-500 mb-1.5 block">Your Name</label>
                        <input name="name" required placeholder="Full name" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-ink-500 mb-1.5 block">Phone</label>
                        <input name="phone" type="tel" placeholder="01XXXXXXXXX" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Email</label>
                    <input name="email" type="email" required placeholder="you@example.com" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Subject</label>
                    <select name="subject" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        @foreach($subjects as $subject)
                        <option value="{{ $subject }}">{{ $subject }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Message</label>
                    <textarea name="message" required rows="5" placeholder="How can we help?" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500 resize-none"></textarea>
                </div>
                <button type="submit" class="w-full rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold py-3.5 transition-colors">Send Message</button>
            </form>

            {{-- Channels --}}
            <div data-reveal="right" data-reveal-delay="0.1" class="space-y-5">
                <a href="tel:{{ \App\Support\Rilito::HOTLINE }}" class="flex items-center gap-5 rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 hover:ring-brand-400 transition-shadow">
                    <span class="w-12 h-12 rounded-2xl bg-ink-950 text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.57.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.57 1 1 0 0 1-.25 1.02Z"/></svg>
                    </span>
                    <div>
                        <p class="text-xs text-ink-400 font-bold uppercase tracking-wider">Hotline · 9am – 11pm</p>
                        <p class="font-display text-xl font-black">{{ \App\Support\Rilito::HOTLINE }}</p>
                    </div>
                </a>
                <a href="{{ \App\Support\Rilito::WHATSAPP_URL }}" target="_blank" rel="noopener" class="flex items-center gap-5 rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 hover:ring-brand-400 transition-shadow">
                    <span class="w-12 h-12 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.511-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.884 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                    </span>
                    <div>
                        <p class="text-xs text-ink-400 font-bold uppercase tracking-wider">WhatsApp</p>
                        <p class="font-display text-xl font-black">Chat us instantly</p>
                    </div>
                </a>
                <a href="{{ \App\Support\Rilito::FACEBOOK_URL }}" target="_blank" rel="noopener" class="flex items-center gap-5 rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 hover:ring-brand-400 transition-shadow">
                    <span class="w-12 h-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M13.5 21v-7.5h2.52l.38-2.93h-2.9V8.71c0-.85.24-1.43 1.45-1.43h1.55V4.62c-.27-.04-1.2-.12-2.28-.12-2.25 0-3.8 1.38-3.8 3.9v2.17H7.9v2.93h2.52V21h3.08Z"/></svg>
                    </span>
                    <div>
                        <p class="text-xs text-ink-400 font-bold uppercase tracking-wider">Facebook</p>
                        <p class="font-display text-xl font-black">Message our page</p>
                    </div>
                </a>
                <div class="rounded-3xl bg-ink-950 text-white p-6">
                    <p class="text-xs text-white/60 font-bold uppercase tracking-wider">Store</p>
                    <p class="text-sm mt-2">{{ \App\Support\Rilito::STORE_ADDRESS }}</p>
                    <p class="text-sm mt-1 text-white/70">{{ \App\Support\Rilito::SUPPORT_EMAIL }}</p>
                    <div class="flex gap-2 mt-4">
                        <a href="{{ \App\Support\Rilito::YOUTUBE_URL }}" target="_blank" rel="noopener" class="rounded-full bg-white/10 w-9 h-9 flex items-center justify-center hover:bg-white/20" aria-label="YouTube">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M21.582 6.186a2.506 2.506 0 0 0-1.768-1.768C18.254 4 12 4 12 4s-6.254 0-7.814.418a2.506 2.506 0 0 0-1.768 1.768A26.04 26.04 0 0 0 2 12a26.04 26.04 0 0 0 .418 5.814 2.506 2.506 0 0 0 1.768 1.768C5.746 20 12 20 12 20s6.254 0 7.814-.418a2.506 2.506 0 0 0 1.768-1.768A26.04 26.04 0 0 0 22 12a26.04 26.04 0 0 0-.418-5.814ZM10 15V9l5.197 3L10 15Z"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>