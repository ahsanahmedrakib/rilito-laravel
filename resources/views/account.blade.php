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

        {{-- Address book --}}
        <div class="mt-8 rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8" data-address-book>
            <div class="flex items-center justify-between mb-5">
                <h2 class="font-display font-black tracking-tight">Address Book</h2>
                <button id="add-address-btn" class="rounded-xl bg-ink-950 text-white text-xs font-bold px-4 py-2.5 hover:bg-brand-600 transition-colors">+ Add Address</button>
            </div>
            <div id="address-list" class="grid sm:grid-cols-2 gap-4">
                <p class="text-sm text-ink-400 col-span-full">Loading…</p>
            </div>
        </div>

        {{-- Address modal --}}
        <div id="address-modal" class="hidden fixed inset-0 z-[96] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-ink-950/50 backdrop-blur-[2px]" data-close-address></div>
            <div class="relative w-full max-w-md rounded-3xl bg-white p-8 animate-scale-in max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-6">
                    <h3 id="address-modal-title" class="font-display text-xl font-black tracking-tight">Add Address</h3>
                    <button data-close-address class="p-2 rounded-full hover:bg-ink-100" aria-label="Close">✕</button>
                </div>
                <form id="address-form" class="space-y-4">
                    <input type="hidden" id="address-id">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Label</label>
                            <select id="address-label" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-3 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                                <option>Home</option>
                                <option>Office</option>
                                <option>Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Phone</label>
                            <input id="address-phone" type="tel" value="{{ $user['phone'] }}" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-3 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-ink-500 mb-1.5 block">Full Address</label>
                        <textarea id="address-text" rows="2" placeholder="House, road, area, landmark…" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500 resize-none"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">City</label>
                            <select id="address-city" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-3 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                                @foreach($cities as $city)
                                <option value="{{ $city }}">{{ $city }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-ink-500 mb-1.5 block">Area / Thana</label>
                            <input id="address-area" type="text" placeholder="e.g. Dhanmondi" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-3 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                    </div>
                    <label class="flex items-center gap-2.5 text-sm font-semibold cursor-pointer pt-1">
                        <input id="address-default" type="checkbox" class="w-4 h-4 accent-brand-600"> Set as default
                    </label>
                    <button type="submit" class="w-full rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold py-3.5 transition-colors">Save Address</button>
                </form>
            </div>
        </div>
        {{-- Wishlist --}}
        <div class="mt-8 rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8">
            <div class="flex items-center justify-between mb-5">
                <h2 class="font-display font-black tracking-tight">Wishlist</h2>
                <a href="/wishlist" class="text-xs font-bold text-brand-600 uppercase tracking-wider hover:underline">View all →</a>
            </div>
            <div id="account-wishlist" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <p class="text-sm text-ink-400 col-span-full">Loading…</p>
            </div>
        </div>

        {{-- Password --}}
        <div class="mt-8 rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8">
            <h2 class="font-display font-black tracking-tight mb-5">Change Password</h2>
            <form id="password-form" class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Current password</label>
                    <input name="currentPassword" type="password" required class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">New password</label>
                    <input name="password" type="password" required class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="text-xs font-bold text-ink-500 mb-1.5 block">Confirm new password</label>
                    <input name="password_confirmation" type="password" required class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3.5 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold px-6 py-3.5 transition-colors">Update Password</button>
                </div>
            </form>
        </div>

        {{-- Return request modal --}}
        <div id="return-modal" class="hidden fixed inset-0 z-[96] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-ink-950/50 backdrop-blur-[2px]" data-close-return></div>
            <div class="relative w-full max-w-md rounded-3xl bg-white p-8 animate-scale-in">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="font-display text-xl font-black tracking-tight">Request a Return</h3>
                    <button data-close-return class="p-2 rounded-full hover:bg-ink-100" aria-label="Close">✕</button>
                </div>
                <form id="return-form" class="space-y-4">
                    <input type="hidden" id="return-order-id">
                    <div>
                        <label class="text-xs font-bold text-ink-500 mb-1.5 block">Why are you returning this order?</label>
                        <textarea id="return-reason" rows="3" required placeholder="Wrong size, damaged item, changed my mind…" class="w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500 resize-none"></textarea>
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-ink-950 hover:bg-brand-600 text-white text-sm font-bold py-3.5 transition-colors">Submit Return Request</button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.app>