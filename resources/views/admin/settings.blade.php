@extends('layouts.admin')
@section('title', 'Settings')
@section('content')
<div class="max-w-3xl">
    <h2 class="font-display text-2xl font-black tracking-tight">Settings</h2>
    <div class="mt-6 flex gap-1 border-b border-ink-200">
        <button type="button" data-tab="general" class="settings-tab px-4 py-2.5 text-sm font-bold border-b-2 border-ink-950 text-ink-950">General</button>
        <button type="button" data-tab="store" class="settings-tab px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-ink-400 hover:text-ink-600">Store</button>
        <button type="button" data-tab="payment" class="settings-tab px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-ink-400 hover:text-ink-600">Payment</button>
        <button type="button" data-tab="shipping" class="settings-tab px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-ink-400 hover:text-ink-600">Shipping</button>
        <button type="button" data-tab="email" class="settings-tab px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-ink-400 hover:text-ink-600">Email</button>
    </div>
    <form id="admin-settings-form" class="mt-6 space-y-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-6">
        <div id="tab-general" class="settings-panel space-y-4">
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5">Site Name</label>
                <input name="site_name" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5">Site Description</label>
                <textarea name="site_description" rows="2" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">Site Logo URL</label>
                    <input name="site_logo" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">Favicon URL</label>
                    <input name="favicon" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5">Meta Title</label>
                <input name="meta_title" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5">Meta Description</label>
                <textarea name="meta_description" rows="2" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
            </div>
        </div>
        <div id="tab-store" class="settings-panel hidden space-y-4">
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">Store Name</label>
                    <input name="store_name" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">Store Email</label>
                    <input name="store_email" type="email" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">Store Phone</label>
                    <input name="store_phone" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">Currency</label>
                    <input name="currency" value="BDT" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5">Store Address</label>
                <textarea name="store_address" rows="2" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5">Timezone</label>
                <input name="timezone" value="Asia/Dhaka" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
        </div>
        <div id="tab-payment" class="settings-panel hidden space-y-4">
            <div class="flex items-center gap-6">
                <label class="flex items-center gap-2 text-sm text-ink-600">
                    <input type="checkbox" name="cod_enabled" value="1" class="rounded border-ink-300 text-brand-600 focus:ring-brand-500"> Cash on Delivery
                </label>
                <label class="flex items-center gap-2 text-sm text-ink-600">
                    <input type="checkbox" name="sslcommerz_enabled" value="1" class="rounded border-ink-300 text-brand-600 focus:ring-brand-500"> SSLCommerz
                </label>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">SSLCommerz Store ID</label>
                    <input name="sslcommerz_store_id" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">SSLCommerz Store Password</label>
                    <input name="sslcommerz_store_password" type="password" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>
        </div>
        <div id="tab-shipping" class="settings-panel hidden space-y-4">
            <label class="flex items-center gap-2 text-sm text-ink-600">
                <input type="checkbox" name="free_shipping_enabled" value="1" class="rounded border-ink-300 text-brand-600 focus:ring-brand-500"> Free Shipping
            </label>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">Free Shipping Minimum Amount</label>
                    <input name="free_shipping_min_amount" type="number" min="0" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">Shipping Cost</label>
                    <input name="shipping_cost" type="number" min="0" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5">Shipping Info</label>
                <textarea name="shipping_info" rows="3" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500"></textarea>
            </div>
        </div>
        <div id="tab-email" class="settings-panel hidden space-y-4">
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">From Address</label>
                    <input name="mail_from_address" type="email" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink-600 mb-1.5">From Name</label>
                    <input name="mail_from_name" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-ink-600 mb-1.5">Mail Subject Prefix</label>
                <input name="mail_subject_prefix" class="w-full rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500">
            </div>
        </div>
        <button type="submit" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-6 py-3 hover:bg-ink-800 transition-colors">Save Settings</button>
    </form>
</div>
@endsection
