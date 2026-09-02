<x-layouts.app title="Register" pageId="register">
    <section class="max-w-md mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-10">
        <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-8">
            <div class="text-center mb-8">
                <span class="w-14 h-14 mx-auto rounded-2xl bg-brand-600 text-white font-display font-black text-2xl flex items-center justify-center tracking-tight">R</span>
                <h1 data-reveal="up" class="font-display text-2xl font-black tracking-tight mt-4">Create your account</h1>
                <p class="text-sm text-ink-500 mt-1">Join for faster checkout and first dibs on drops.</p>
            </div>

            @if($errors->any())
            <div class="mb-5 rounded-xl bg-brand-50 ring-1 ring-brand-100 text-brand-700 text-xs font-semibold px-4 py-3">{{ $errors->first() }}</div>
            @endif

            <form id="register-form" method="POST" action="/register" class="space-y-4">
                @csrf
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Full Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required autofocus class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Phone</label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="01XXXXXXXXX" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Password</label>
                    <div class="relative">
                        <input type="password" name="password" required id="register-password" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 pr-12 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        <button type="button" data-toggle-password="register-password" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-400 hover:text-brand-600" aria-label="Toggle password">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Confirm Password</label>
                    <input type="password" name="password_confirmation" required class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <button type="submit" class="w-full rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold py-3.5 transition-colors">Create Account</button>
            </form>

            <p class="text-sm text-ink-500 mt-6 text-center">Already have an account? <a href="/login" class="text-brand-600 font-bold hover:underline">Sign in</a></p>
        </div>
    </section>
</x-layouts.app>