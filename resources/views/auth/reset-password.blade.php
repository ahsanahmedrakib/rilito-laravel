<x-layouts.app title="Reset Password" pageId="reset-password">
    <section class="max-w-md mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-10">
        <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-8">
            <h1 class="font-display text-2xl font-black tracking-tight">Choose a new password</h1>
            <p class="text-sm text-ink-500 mt-1 mb-6">Set a new password for your Rilito account.</p>

            @if($errors->any())
            <div class="mb-5 rounded-xl bg-brand-50 ring-1 ring-brand-100 text-brand-700 text-xs font-semibold px-4 py-3">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="/reset-password" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Email</label>
                    <input type="email" name="email" value="{{ old('email', $email) }}" required class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">New password</label>
                    <input type="password" name="password" required class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Confirm new password</label>
                    <input type="password" name="password_confirmation" required class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <button type="submit" class="w-full rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold py-3.5 transition-colors">Reset password</button>
            </form>
        </div>
    </section>
</x-layouts.app>
