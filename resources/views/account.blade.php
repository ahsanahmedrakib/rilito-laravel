<x-layouts.app title="My Account" pageId="account">
    @php
        $orders = session('customer_orders', []);
        $cities = \App\Support\Rilito::DELIVERY_CITIES;
    @endphp
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-12" data-account-page>
        <div class="flex items-center gap-5 mb-10">
            <span class="w-16 h-16 rounded-2xl bg-brand-100 text-brand-700 flex items-center justify-center font-display text-xl font-black">{{ strtoupper(substr($user['name'], 0, 1)) }}</span>
            <div>
                <p class="text-xs text-ink-400 font-bold uppercase tracking-wider">Welcome back</p>
                <h1 class="font-display text-3xl font-black tracking-tight">{{ $user['name'] }}</h1>
                <p class="text-sm text-ink-500">{{ $user['email'] }}</p>
            </div>
        </div>

        @if(session('success'))
        <div class="mb-8 rounded-2xl bg-emerald-50 ring-1 ring-emerald-200 text-emerald-700 text-sm font-semibold px-5 py-4">{{ session('success') }}</div>
        @endif

        <div class="grid md:grid-cols-2 gap-8">
            {{-- Profile form --}}
            <form id="profile-form" class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8 space-y-4">
                <h2 class="font-display font-black tracking-tight mb-4">Profile</h2>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Name</label>
                    <input name="name" value="{{ $user['name'] }}" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Phone</label>
                    <input name="phone" value="{{ $user['phone'] }}" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Address</label>
                    <input name="address" value="{{ $user['address'] }}" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">City</label>
                    <select name="city" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        @foreach($cities as $city)
                        <option value="{{ $city }}" {{ $user['city'] === $city ? 'selected' : '' }}>{{ $city }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="w-full rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold py-3.5 transition-colors">Save Changes</button>
                <div class="pt-1">
                    <a href="/logout" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="block w-full text-center rounded-xl ring-1 ring-ink-200 text-sm font-bold py-3.5 hover:ring-brand-400 transition-colors">Sign Out</a>
                </div>
                <form id="logout-form" method="POST" action="/logout" class="hidden">
                    @csrf
                </form>
            </form>

            {{-- Orders --}}
            <div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8">
                <h2 class="font-display font-black tracking-tight mb-4">Your Orders</h2>
                <div class="space-y-3" id="account-orders"></div>
                <a href="/track-order" class="mt-4 inline-block text-xs font-bold text-brand-600 uppercase tracking-wider hover:underline">Track an order →</a>
            </div>
        </div>
    </section>
</x-layouts.app>