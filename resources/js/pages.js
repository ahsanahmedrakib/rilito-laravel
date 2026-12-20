import { $, $$, fmt, price, esc } from './app';
import { RilitoStore as S } from './store';
import { bindForm, normalizeBdPhone, validateSchema, v } from './validation';

const PAYMENT_LABELS = {
    cod: 'Cash on Delivery', qr: 'bKash / Nagad / QR', manual: 'Manual Payment',
    bkash: 'bKash', sslcommerz: 'SSLCommerz',
};

function paymentLabel(type) {
    return (window.__PAYMENT_LABELS__ || {})[type] || PAYMENT_LABELS[type] || type || 'Payment';
}

/* ---------------- Order success page ---------------- */
export function initOrderPage() {
    const root = document.querySelector('[data-order-page]');
    if (!root) return;
    const idEl = $('#order-id-node', root);
    if (!idEl) return;
    const orderId = idEl.dataset.orderId;

    const paymentResult = new URLSearchParams(window.location.search).get('payment');
    if (paymentResult === 'failed') S.toast('Payment failed', 'You can retry the payment from this page.', 'error');
    if (paymentResult === 'success') S.toast('Payment successful', 'Your payment has been received.', 'success');

    root.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-repay-method]');
        if (!btn) return;
        const original = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Redirecting…';
        try {
            const res = await S.api('/api/orders/' + encodeURIComponent(btn.dataset.orderId) + '/pay', {
                method: 'POST',
                body: JSON.stringify({ method: btn.dataset.repayMethod }),
            });
            window.location.href = res.redirectUrl;
        } catch (err) {
            S.toast('Payment could not start', err.message, 'error');
            btn.disabled = false;
            btn.textContent = original;
        }
    });

    function renderOrder(order) {
        $('#order-title', root) && ($('#order-title', root).textContent = 'Order Confirmed');
        $('#order-hero', root) && ($('#order-hero', root).innerHTML = `
          <div class="w-16 h-16 mx-auto rounded-full bg-brand-50 ring-1 ring-brand-100 flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
          </div>
          <h1 class="text-3xl font-bold tracking-tight">Thank you, ${esc(order.name)}!</h1>
          <p class="text-ink-500 mt-2">Your order <span class="font-mono font-bold text-ink-950">${esc(order.id)}</span> has been placed successfully.</p>`);

        // status timeline
        const steps = window.__ORDER_STATUS_STEPS__ || ['Order Placed', 'Confirmed', 'Shipped', 'Out for Delivery', 'Delivered'];
        const idx = steps.indexOf(order.status);
        const current = idx >= 0 ? idx : 0;
        $('#order-timeline', root) && ($('#order-timeline', root).innerHTML = `
          <div class="flex">
            ${steps.map((s, i) => {
                const done = i <= current;
                return `<div class="flex-1 text-center">
                  <div class="flex items-center">
                    <div class="h-2 flex-1 rounded-full ${i <= current ? 'bg-brand-500' : 'bg-ink-100'}${i === 0 ? ' ml-auto' : ''}"></div>
                    ${i > 0 ? `<div class="h-2 flex-1 rounded-full ${i <= current ? 'bg-brand-500' : 'bg-ink-100'}"></div>` : ''}
                  </div>
                  <div class="w-9 h-9 mx-auto mt-2 rounded-full ${done ? 'bg-brand-600 text-white' : 'bg-ink-100 text-ink-400'} flex items-center justify-center text-xs font-bold ring-4 ring-cream">
                    ${i + 1}
                  </div>
                  <p class="text-[11px] font-semibold mt-2 ${done ? 'text-ink-950' : 'text-ink-400'}">${esc(s)}</p>
                </div>`;
            }).join('')}
          </div>`);

        // items
        $('#order-items', root) && ($('#order-items', root).innerHTML = order.items.map((i) => `
          <div class="flex items-center gap-4 py-4">
            <img src="${esc(i.image)}" class="w-14 h-16 rounded-lg object-cover bg-ink-100" alt="">
            <div class="flex-1 min-w-0">
              <a href="/product/${esc(i.slug)}" class="text-sm font-semibold hover:text-brand-600">${esc(i.name)}</a>
              <p class="text-xs text-ink-400 mt-0.5">${esc(i.size || 'One Size')} × ${i.qty}</p>
            </div>
            <span class="text-sm font-semibold">${price(i.price * i.qty)}</span>
          </div>`).join(''));

        // payment retry box
        const payStatus = String(order.paymentStatus || '').toLowerCase();
        const payBox = $('#order-payment', root);
        if (payBox) {
            const hasMethods = !!$('[data-repay-method]', root);
            payBox.classList.toggle('hidden', !hasMethods || payStatus === 'paid' || payStatus === 'awaiting_verification');
            const note = $('#order-payment-note', root);
            if (note) note.textContent = payStatus === 'failed' ? 'Your last payment did not complete. Retry it below.' : 'Complete your payment to confirm this order.';
            const badge = $('#order-payment-badge', root);
            if (badge) {
                const labels = { paid: 'Paid', failed: 'Payment failed', awaiting_verification: 'Awaiting verification', pending: 'Unpaid' };
                const styles = {
                    paid: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100',
                    failed: 'bg-red-50 text-red-700 ring-1 ring-red-100',
                    awaiting_verification: 'bg-amber-50 text-amber-700 ring-1 ring-amber-100',
                };
                badge.textContent = labels[payStatus] || 'Unpaid';
                badge.className = 'rounded-full text-xs font-bold px-4 py-1.5 ' + (styles[payStatus] || 'bg-brand-50 text-brand-700 ring-1 ring-brand-100');
            }
        }

        // delivery details
        $('#order-details', root) && ($('#order-details', root).innerHTML = `
          <dl class="space-y-3 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-ink-400">Name</dt><dd class="font-semibold text-right">${esc(order.name)}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-400">Phone</dt><dd class="font-semibold">${esc(order.phone)}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-400">Address</dt><dd class="font-semibold text-right">${esc(order.address)}, ${esc(order.city)}${order.area ? ', ' + esc(order.area) : ''}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-400">Payment</dt><dd class="font-semibold">${esc(paymentLabel(order.payment))}</dd></div>
            ${order.paymentStatus ? `<div class="flex justify-between gap-4"><dt class="text-ink-400">Payment status</dt><dd class="font-semibold capitalize">${esc(String(order.paymentStatus).replace(/_/g, ' '))}</dd></div>` : ''}
            ${order.payment === 'qr' && order.transactionId ? `<div class="flex justify-between gap-4"><dt class="text-ink-400">Txn ID</dt><dd class="font-semibold font-mono">${esc(order.transactionId)}</dd></div>` : ''}
          </dl>`);

        // totals
        $('#order-totals', root) && ($('#order-totals', root).innerHTML = `
          <div class="space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-ink-400">Subtotal</span><span class="font-semibold">${price(order.subtotal)}</span></div>
            ${order.discount ? `<div class="flex justify-between"><span class="text-ink-400">Discount</span><span class="font-semibold text-emerald-600">−${price(order.discount)}</span></div>` : ''}
            <div class="flex justify-between"><span class="text-ink-400">Shipping</span><span class="font-semibold">${order.shipping === 0 ? 'Free' : price(order.shipping)}</span></div>
            <div class="flex justify-between pt-2 border-t border-ink-200/60 text-base"><span class="font-bold">Total</span><span class="font-bold">${price(order.total)}</span></div>
          </div>`);

        $('#order-skeleton', root) && ($('#order-skeleton', root).classList.add('hidden'));
        $('#order-content', root) && ($('#order-content', root).classList.remove('hidden'));
        $('#order-not-found', root) && ($('#order-not-found', root).classList.add('hidden'));
    }

    async function load() {
        $('#order-skeleton', root) && ($('#order-skeleton', root).classList.remove('hidden'));
        try {
            const res = await S.api('/api/orders?id=' + encodeURIComponent(orderId));
            renderOrder(res.order);
            S.addOrder(res.order);
        } catch (err) {
            const local = S.findOrder(orderId);
            if (local) { renderOrder(local); return; }
            $('#order-skeleton', root) && ($('#order-skeleton', root).classList.add('hidden'));
            $('#order-not-found', root) && ($('#order-not-found', root).classList.remove('hidden'));
            $('#order-title', root) && ($('#order-title', root).textContent = 'Order not found');
        }
    }
    load();
}

/* ---------------- Track order page ---------------- */
export function initTrackOrder() {
    const root = document.querySelector('[data-track-page]');
    if (!root) return;

    const form = $('#track-form', root);
    const input = $('#track-input', root);
    const result = $('#track-result', root);
    const spinner = $('#track-spinner', root);
    const recentWrap = $('#recent-orders', root);

    function renderRecent() {
        if (!recentWrap) return;
        const orders = S.state.orders;
        if (!orders.length) return;
        recentWrap.innerHTML = `
          <div class="flex flex-wrap gap-2">
          ${orders.map((o) => `<button class="text-xs rounded-full bg-white ring-1 ring-ink-200 px-4 py-2 font-mono font-semibold hover:ring-brand-400" data-track-chip="${esc(o.id)}">${esc(o.id)}</button>`).join('')}
          </div>`;
    }

    function renderOrder(order) {
        const steps = window.__ORDER_STATUS_STEPS__ || ['Order Placed', 'Confirmed', 'Shipped', 'Out for Delivery', 'Delivered'];
        const idx = steps.indexOf(order.status);
        const current = idx >= 0 ? idx : 0;
        result.innerHTML = `
          <div class="animate-fade-in rounded-3xl bg-white ring-1 ring-ink-200/60 p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
              <div>
                <h2 class="text-xl font-bold tracking-tight">${esc(order.id)}</h2>
                <p class="text-sm text-ink-400 mt-0.5">Placed ${esc(order.date.split('T')[0])}</p>
              </div>
              <span class="rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-100 text-xs font-bold px-4 py-1.5">${esc(order.status)}</span>
            </div>
            <div class="flex">
              ${steps.map((s, i) => {
                const done = i <= current;
                return `<div class="flex-1 text-center">
                  <div class="flex items-center">
                    <div class="h-2 flex-1 rounded-full ${i <= current ? 'bg-brand-500' : 'bg-ink-100'}"></div>
                  </div>
                  <div class="w-9 h-9 mx-auto -mt-5 rounded-full ${done ? 'bg-brand-600 text-white' : 'bg-ink-100 text-ink-400'} flex items-center justify-center text-xs font-bold ring-4 ring-cream">${i + 1}</div>
                  <p class="text-[11px] font-semibold mt-2 ${done ? 'text-ink-950' : 'text-ink-400'}">${esc(s)}</p>
                </div>`;
              }).join('')}
            </div>
            ${order.tracking ? `
              <div class="mt-6 rounded-2xl bg-ink-950 text-white p-5">
                <p class="text-xs text-white/60 uppercase tracking-wider font-bold">Courier Tracking</p>
                <div class="mt-2 space-y-1 text-sm">
                  ${order.tracking.courier ? `<p><span class="text-white/60">Courier:</span> ${esc(order.tracking.courier)}</p>` : ''}
                  ${order.tracking.trackingId ? `<p><span class="text-white/60">Tracking ID:</span> <span class="font-mono font-bold">${esc(order.tracking.trackingId)}</span></p>` : ''}
                  ${order.tracking.note ? `<p>${esc(order.tracking.note)}</p>` : ''}
                </div>
              </div>` : ''}
            <div class="mt-6 grid grid-cols-2 gap-3">
              <div class="rounded-xl bg-ink-50 p-4"><p class="text-xs text-ink-400">Total</p><p class="text-lg font-bold mt-1">${price(order.total)}</p></div>
              <div class="rounded-xl bg-ink-50 p-4"><p class="text-xs text-ink-400">Payment</p><p class="text-sm font-semibold mt-1">${esc(paymentLabel(order.payment))}</p></div>
            </div>
          </div>`;
    }

    async function lookup(id) {
        if (!id) return;
        result.classList.add('hidden');
        spinner.classList.remove('hidden');
        try {
            const res = await S.api('/api/orders?id=' + encodeURIComponent(id));
            S.addOrder(res.order);
            renderOrder(res.order);
            renderRecent();
        } catch (err) {
            result.classList.remove('hidden');
            result.innerHTML = `<div class="rounded-3xl bg-white ring-1 ring-ink-200/60 p-10 text-center">
              <p class="text-ink-500">We couldn't find an order with ID <span class="font-mono font-semibold">${esc(id)}</span>.</p>
              <p class="text-xs text-ink-400 mt-2">Check the ID from your confirmation email or SMS.</p></div>`;
        } finally {
            spinner.classList.add('hidden');
        }
    }

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        const id = (input.value || '').trim();
        const vres = validateSchema(form, {
            'track-input': v.string().required('Enter an order ID').min(6, 'Order ID looks too short').regex(/^[a-z0-9-]+$/i, 'Order ID contains invalid characters'),
        });
        if (!vres.valid) return;
        lookup(id);
    });

    // live validation
    input?.addEventListener('input', () => {
        validateSchema(form, {
            'track-input': v.string().required('Enter an order ID').regex(/^[a-z0-9-]+$/i, 'Order ID contains invalid characters'),
        });
    });

    root?.addEventListener('click', (e) => {
        const chip = e.target.closest('[data-track-chip]');
        if (chip) { input.value = chip.dataset.trackChip; lookup(chip.dataset.trackChip); }
    });

    renderRecent();
}

/* ---------------- Account page ---------------- */
export function initAccount() {
    const root = document.querySelector('[data-account-page]');
    if (!root) return;

    const form = $('#profile-form', root);
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        try {
            const res = await S.api('/api/customer/profile', {
                method: 'POST',
                body: JSON.stringify({
                    name: fd.get('name') || '',
                    phone: fd.get('phone') || '',
                    address: fd.get('address') || '',
                    city: fd.get('city') || '',
                }),
            });
            S.toast('Profile updated', `Saved for ${res.user.name}.`, 'success');
        } catch (err) {
            S.toast('Could not save profile', err.message || 'Please sign in and try again.', 'error');
        }
    });

    const ordersWrap = $('#account-orders', root);
    const orderRow = (o) => `
          <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 px-5 py-4">
            <a href="/order/${esc(o.id)}" class="flex items-center justify-between gap-3 hover:opacity-80">
              <div class="min-w-0">
                <p class="font-mono font-bold text-sm">${esc(o.id)}</p>
                <p class="text-xs text-ink-400 mt-1">${esc(String(o.date || '').split('T')[0])} · ${o.items.length} item${o.items.length > 1 ? 's' : ''}</p>
              </div>
              <div class="text-right shrink-0">
                <span class="rounded-full bg-ink-100 text-ink-700 text-[11px] font-bold px-3 py-1">${esc(o.status)}</span>
                <p class="font-bold text-sm mt-1.5">${price(o.total)}</p>
              </div>
            </a>
            <div class="mt-3 flex flex-wrap gap-2">
              ${o.cancellable ? `<button data-cancel-order="${esc(o.id)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-[11px] font-bold text-brand-600 hover:ring-brand-400">Cancel order</button>` : ''}
              ${o.returnable ? `<button data-return-order="${esc(o.id)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-[11px] font-bold hover:ring-brand-400">Request return</button>` : ''}
              <a href="/order/${esc(o.id)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-[11px] font-bold hover:ring-brand-400">Details</a>
            </div>
          </div>`;

    async function loadOrders() {
        if (!ordersWrap) return;
        let orders = [];
        try {
            orders = (await S.api('/api/customer/orders')).orders || [];
        } catch (e) {
            orders = S.state.orders;
        }
        ordersWrap.innerHTML = orders.length
            ? orders.slice(0, 10).map(orderRow).join('')
            : `<p class="text-sm text-ink-400 py-6">No orders yet. <a href="/products" class="text-brand-600 font-semibold">Start shopping</a>.</p>`;
    }
    loadOrders();

    root.addEventListener('click', async (e) => {
        const cancel = e.target.closest('[data-cancel-order]');
        if (cancel) {
            if (!window.confirm('Cancel this order?')) return;
            try {
                await S.api('/api/customer/orders/' + cancel.dataset.cancelOrder + '/cancel', { method: 'POST' });
                S.toast('Order cancelled', '', 'success');
                loadOrders();
            } catch (err) {
                S.toast('Could not cancel', err.message, 'error');
            }
            return;
        }
        const ret = e.target.closest('[data-return-order]');
        if (ret) {
            $('#return-order-id').value = ret.dataset.returnOrder;
            $('#return-modal').classList.remove('hidden');
        }
    });

    $('#return-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = $('#return-order-id').value;
        const reason = $('#return-reason').value.trim();
        if (!reason) return;
        try {
            await S.api('/api/customer/orders/' + id + '/return', { method: 'POST', body: JSON.stringify({ reason }) });
            S.toast('Return requested', 'Our team will contact you shortly.', 'success');
            $('#return-modal').classList.add('hidden');
            $('#return-reason').value = '';
            loadOrders();
        } catch (err) {
            S.toast('Could not request return', err.message, 'error');
        }
    });
    root.querySelectorAll('[data-close-return]').forEach((el) => el.addEventListener('click', () => $('#return-modal').classList.add('hidden')));

    const wishWrap = $('#account-wishlist', root);
    if (wishWrap) {
        const renderWishlist = () => {
            const items = S.state.wishlist
                .map((id) => S.productById(id) || S.state.products.find((p) => p.slug === id))
                .filter(Boolean);
            wishWrap.innerHTML = items.length ? items.slice(0, 8).map((p) => `
              <div class="rounded-2xl ring-1 ring-ink-200 overflow-hidden">
                <a href="/product/${esc(p.slug)}"><img src="${esc((p.images && p.images[0]) || '')}" class="aspect-[4/5] w-full object-cover bg-ink-100" alt="${esc(p.name)}"></a>
                <div class="p-3">
                  <p class="text-sm font-semibold line-clamp-1">${esc(p.name)}</p>
                  <p class="text-xs font-bold mt-1">${price(p.salePrice ?? p.price)}</p>
                  <button data-remove-wish="${esc(p.slug || p.pid)}" class="mt-2 text-[11px] font-bold text-brand-600">Remove</button>
                </div>
              </div>`).join('') : `<p class="text-sm text-ink-400 col-span-full">Your wishlist is empty.</p>`;
        };
        renderWishlist();
        document.addEventListener('rilito:store', renderWishlist);
        wishWrap.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-remove-wish]');
            if (btn) S.toggleWishlist(btn.dataset.removeWish);
        });
    }

    $('#password-form', root)?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            await S.api('/api/customer/password', {
                method: 'POST',
                body: JSON.stringify({
                    currentPassword: fd.get('currentPassword'),
                    password: fd.get('password'),
                    password_confirmation: fd.get('password_confirmation'),
                }),
            });
            e.target.reset();
            S.toast('Password updated', '', 'success');
        } catch (err) {
            S.toast('Could not update password', err.message, 'error');
        }
    });

    /* ---- Address book ---- */
    const addrRoot = $('[data-address-book]', root);
    if (!addrRoot) return;
    const listEl = $('#address-list', addrRoot);
    const modal = $('#address-modal', root);
    const formEl = $('#address-form', root);
    let editingId = null;
    let addressCache = [];

    async function loadAddresses() {
        try {
            const d = await S.api('/api/addresses');
            renderAddresses(d.addresses || []);
        } catch (e) {
            renderAddresses([]);
        }
    }

    function renderAddresses(list) {
        addressCache = list;
        if (!listEl) return;
        listEl.innerHTML = list.length ? list.map((a) => `
          <div class="rounded-2xl bg-cream ring-1 ring-ink-200 p-5">
            <div class="flex items-start justify-between gap-3">
              <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-ink-950 text-white text-[10px] font-bold px-2.5 py-1 uppercase tracking-wide">${esc(a.label || 'Home')}</span>
                ${a.isDefault ? '<span class="ml-1 inline-flex rounded-full bg-brand-50 text-brand-700 text-[10px] font-bold px-2.5 py-1 uppercase tracking-wide">Default</span>' : ''}
                <p class="text-sm font-semibold mt-2.5">${esc(a.name)}</p>
                <p class="text-xs text-ink-400 mt-1">${esc(a.phone)}</p>
                <p class="text-xs text-ink-600 mt-1.5 leading-relaxed">${esc(a.address)}, ${esc(a.area ? a.area + ', ' : '')}${esc(a.city)}</p>
              </div>
              <div class="flex flex-col gap-2 shrink-0">
                <button data-edit-addr="${esc(a.id)}" class="text-xs font-bold text-ink-500 hover:text-brand-600">Edit</button>
                ${a.isDefault ? '' : `<button data-default-addr="${esc(a.id)}" class="text-xs font-bold text-ink-400 hover:text-emerald-600">Make default</button>`}
                <button data-del-addr="${esc(a.id)}" class="text-xs font-bold text-brand-600 hover:text-brand-700">Delete</button>
              </div>
            </div>
          </div>`).join('') : `<p class="text-sm text-ink-400 col-span-full py-8 text-center">No saved addresses yet. Add one for faster checkout.</p>`;
    }

    function addressFromId(id) {
        return addressCache.find((a) => String(a.id) === String(id)) || null;
    }

    function openModal(a = null) {
        editingId = a ? a.id : null;
        $('#address-modal-title').textContent = a ? 'Edit Address' : 'Add Address';
        $('#address-id', formEl).value = a ? a.id : '';
        $('#address-label', formEl).value = (a && a.label) || 'Home';
        $('#address-phone', formEl).value = (a && a.phone) || '';
        $('#address-text', formEl).value = (a && a.address) || '';
        $('#address-city', formEl).value = (a && a.city) || '';
        $('#address-area', formEl).value = (a && a.area) || '';
        $('#address-default', formEl).checked = !!(a && a.isDefault);
        modal?.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    $('#add-address-btn', addrRoot)?.addEventListener('click', () => openModal());

    root.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-address]')) {
            modal?.classList.add('hidden');
            document.body.style.overflow = '';
        } else {
            const edit = e.target.closest('[data-edit-addr]');
            if (edit) { openModal(addressFromId(edit.dataset.editAddr)); return; }
            const del = e.target.closest('[data-del-addr]');
            if (del) { deleteAddress(del.dataset.delAddr); return; }
            const def = e.target.closest('[data-default-addr]');
            if (def) { setDefault(def.dataset.defaultAddr); }
        }
    });

    formEl?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = {
            label: $('#address-label', formEl).value || 'Home',
            phone: $('#address-phone', formEl).value || '',
            address: $('#address-text', formEl).value,
            city: $('#address-city', formEl).value,
            area: $('#address-area', formEl).value || '',
            isDefault: $('#address-default', formEl).checked,
        };
        if (!payload.address) { S.toast('Address required', 'Please enter your full address.', 'error'); return; }
        try {
            if (editingId) {
                await S.api('/api/addresses/' + editingId, { method: 'POST', body: JSON.stringify(payload) });
            } else {
                await S.api('/api/addresses', { method: 'POST', body: JSON.stringify(payload) });
            }
            S.toast('Address saved', '', 'success');
            modal?.classList.add('hidden');
            document.body.style.overflow = '';
            loadAddresses();
        } catch (err) { S.toast('Could not save', err.message || 'Try again.', 'error'); }
    });

    async function deleteAddress(id) {
        if (!confirm('Delete this address?')) return;
        try {
            await S.api('/api/addresses/' + id, { method: 'DELETE' });
            loadAddresses();
        } catch (e) {}
    }

    async function setDefault(id) {
        try {
            await S.api('/api/addresses/' + id + '/default', { method: 'POST' });
            loadAddresses();
        } catch (e) {}
    }

    loadAddresses();
}

/* ---------------- Contact page ---------------- */
export function initContact() {
    const form = $('#contact-form');
    if (!form) return;
    bindForm({
        form,
        schema: {
            name: v.string().required('Name is required').min(2, 'Name must be at least 2 characters'),
            phone: v.string().phoneBD('Enter a valid 11-digit Bangladeshi number'),
            email: v.email().required('Email is required').email('Enter a valid email'),
            message: v.string().required('Message is required').min(10, 'Message must be at least 10 characters'),
        },
        onSubmit: async (values) => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }
            try {
                await S.api('/api/contact', { method: 'POST', body: JSON.stringify(values) });
                form.reset();
                S.toast('Message sent', 'Our team will get back to you shortly.', 'success');
            } catch (err) {
                if (err.status) {
                    S.toast('Message not sent', err.message || 'Please try again.', 'error');
                } else {
                    form.reset();
                    S.toast('Message sent', 'We received your message.', 'success');
                }
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = 'Send Message'; }
            }
        },
    });
}

/* ---------------- Products page: filter / sort / pagination (client) ---------------- */
export function initProductsPage() {
    const root = document.querySelector('[data-products-page]');
    if (!root) return;
    const all = (window.__RILITO_PRODUCTS__ || []).slice();
    const PER_PAGE = 12;

    const state = {
        category: root.dataset.category || '',
        sort: 'featured',
        q: (root.dataset.query || '').trim(),
        min: 0,
        max: 5000,
        page: 1,
    };

    const grid = $('#products-grid', root);
    const countEl = $('#products-count', root);
    const pagerEl = $('#products-pager', root);

    function getSort(list) {
        const copy = list.slice();
        switch (state.sort) {
            case 'best-selling': return copy.sort((a, b) => (b.reviewCount || 0) - (a.reviewCount || 0));
            case 'new': return copy.sort((a, b) => (b.isNew ? 1 : 0) - (a.isNew ? 1 : 0));
            case 'price-asc': return copy.sort((a, b) => (a.salePrice ?? a.price) - (b.salePrice ?? b.price));
            case 'price-desc': return copy.sort((a, b) => (b.salePrice ?? b.price) - (a.salePrice ?? a.price));
            case 'rating': return copy.sort((a, b) => (b.rating || 0) - (a.rating || 0));
            default: return copy.sort((a, b) => (b.featured ? 1 : 0) - (a.featured ? 1 : 0) || a.id.localeCompare(b.id));
        }
    }

    function filtered() {
        let list = all.filter((p) => p.stock > 0 || (root.dataset.showUnavailable === 'true'));
        if (state.category) list = list.filter((p) => p.category === state.category);
        if (state.q) {
            const tokens = state.q.toLowerCase().split(/\s+/).filter(Boolean);
            list = list.filter((p) => {
                const hay = [p.name, p.description, ...(p.tags || []), p.category].join(' ').toLowerCase();
                return tokens.every((t) => hay.includes(t));
            });
        }
        const price = (p) => p.salePrice ?? p.price;
        list = list.filter((p) => price(p) >= state.min && price(p) <= state.max);
        return getSort(list);
    }

    function render() {
        const allSorted = filtered();
        const total = allSorted.length;
        const pages = Math.max(1, Math.ceil(total / PER_PAGE));
        if (state.page > pages) state.page = pages;
        const start = (state.page - 1) * PER_PAGE;
        const pageItems = allSorted.slice(start, start + PER_PAGE);

        if (countEl) countEl.textContent = `${total} product${total === 1 ? '' : 's'}`;
        grid.innerHTML = pageItems.length ? pageItems.map((p) => productCard(p)).join('') :
            `<div class="col-span-full py-24 text-center">
              <p class="text-ink-400 mb-4">No products match your filters.</p>
              <button class="rounded-full bg-ink-950 text-white text-sm font-semibold px-8 py-3.5" data-clear-filters>Clear Filters</button>
            </div>`;

        if (pagerEl && pages > 1) {
            pagerEl.innerHTML = `
              <div class="flex items-center justify-center gap-2 mt-10">
                <button data-page="${state.page - 1}" ${state.page <= 1 ? 'disabled' : ''} class="w-10 h-10 rounded-xl ring-1 ring-ink-200 bg-white flex items-center justify-center disabled:opacity-40" aria-label="Previous">‹</button>
                ${Array.from({ length: pages }, (_, i) => i + 1).map((p) => `
                  <button data-page="${p}" class="w-10 h-10 rounded-xl text-sm font-semibold flex items-center justify-center ${p === state.page ? 'bg-ink-950 text-white' : 'bg-white ring-1 ring-ink-200 hover:ring-ink-300'}">${p}</button>`).join('')}
                <button data-page="${state.page + 1}" ${state.page >= pages ? 'disabled' : ''} class="w-10 h-10 rounded-xl ring-1 ring-ink-200 bg-white flex items-center justify-center disabled:opacity-40" aria-label="Next">›</button>
              </div>`;
        } else if (pagerEl) {
            pagerEl.innerHTML = '';
        }
    }

    function productCard(p) {
        const wished = S.state.wishlist.includes(p.slug) || S.state.wishlist.includes(p.pid);
        const discount = p.salePrice ? Math.round((1 - p.salePrice / p.price) * 100) : 0;
        return `
        <div class="group relative rounded-2xl bg-white ring-1 ring-ink-200/60 overflow-hidden hover:shadow-xl hover:shadow-ink-900/5 transition-shadow animate-fade-in">
          <button data-toggle-wishlist="${esc(p.slug || p.pid)}" class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full ${wished ? 'bg-brand-50 text-brand-500 ring-1 ring-brand-200' : 'bg-white/95 text-ink-400 ring-1 ring-ink-200'} flex items-center justify-center shadow-sm hover:text-brand-500 transition-colors" aria-label="Toggle wishlist">
            <svg class="w-4 h-4" fill="${wished ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
          </button>
          ${discount ? `<span class="absolute top-3 left-3 z-10 rounded-full bg-brand-600 text-white text-[10px] font-bold px-2.5 py-1">-${discount}%</span>` : ''}
          <a href="/product/${esc(p.slug)}" class="block">
            <div class="aspect-[4/5] bg-ink-100 overflow-hidden">
              <img src="${esc((p.images && p.images[0]) || '')}" alt="${esc(p.name)}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
            </div>
            <div class="p-4">
              <p class="text-[11px] text-ink-400 capitalize">${esc(p.category)}</p>
              <h3 class="font-semibold text-sm mt-0.5 line-clamp-1 group-hover:text-brand-600">${esc(p.name)}</h3>
              <div class="mt-2 flex items-baseline gap-2">
                <span class="font-bold">${price(p.salePrice ?? p.price)}</span>
                ${p.salePrice ? `<span class="text-xs text-ink-400 line-through">${price(p.price)}</span>` : ''}
              </div>
            </div>
          </a>
          ${p.stock > 0 ? `
            <div class="p-4 pt-0">
              <button data-add-to-cart="${esc(p.id || p.pid)}" data-product='${esc(JSON.stringify(p)).replace(/'/g, '&#39;')}' data-size="${esc((p.sizes && p.sizes[0]) || '')}" data-color="${esc((p.colors && p.colors[0] && p.colors[0].name) || '')}" class="w-full rounded-lg bg-ink-950 hover:bg-brand-600 text-white text-xs font-semibold py-2.5 transition-colors">Add to Cart</button>
            </div>` : `
            <div class="p-4 pt-0"><div class="w-full rounded-lg bg-ink-100 text-ink-400 text-center text-xs font-semibold py-2.5">Unavailable</div></div>`}
        </div>`;
    }

    root.addEventListener('click', (e) => {
        const page = e.target.closest('[data-page]');
        if (page) { state.page = parseInt(page.dataset.page, 10); render(); window.scrollTo({ top: 0, behavior: 'smooth' }); return; }
        if (e.target.closest('[data-clear-filters]')) {
            state.category = ''; state.q = ''; state.min = 0; state.max = 5000; state.sort = 'featured'; state.page = 1;
            const form = $('#filter-form', root); form && form.reset();
            render();
        }
    });

    // wire sort
    $$('[data-sort-select]', root).forEach((sel) => {
        sel.value = state.sort;
        sel.addEventListener('change', () => {
            state.sort = sel.value;
            state.page = 1;
            render();
        });
    });

    // category filter links
    $$('[data-category-filter]', root).forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            state.category = link.dataset.categoryFilter;
            state.page = 1;
            render();
        });
    });

    // price range
    const range = $('#price-range', root);
    const priceLabel = $('#price-label', root);
    if (range) {
        range.value = state.max;
        const label = () => { priceLabel && (priceLabel.textContent = `৳0 — ${fmt(state.max)}`); };
        range.addEventListener('input', () => {
            state.max = parseInt(range.value, 10);
            state.page = 1;
            label();
            render();
        });
        label();
    }

    // search box
    $('#products-search', root)?.addEventListener('input', (e) => {
        state.q = e.target.value.trim();
        state.page = 1;
        render();
    });

    document.addEventListener('rilito:store', render);
    render();
}

/* ---------------- Newsletter subscribe ---------------- */
export function initNewsletter() {
    const form = $('#newsletter-form');
    if (!form) return;
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        form.reset();
        S.toast('Subscribed!', 'Use code RILITO10 at checkout for 10% off.', 'success');
    });
}

/* ---------------- FAQ accordion + header category dropdown ---------------- */
export function initMisc() {
    // FAQ accordion
    $$('[data-faq-item]').forEach((item) => {
        const btn = $('[data-faq-toggle]', item);
        const panel = $('[data-faq-panel]', item);
        btn?.addEventListener('click', () => {
            const open = item.classList.contains('open');
            $$('[data-faq-item]').forEach((i) => { i.classList.remove('open'); });
            if (!open) {
                item.classList.add('open');
                panel && (panel.style.maxHeight = panel.scrollHeight + 'px');
            } else {
                panel && (panel.style.maxHeight = '0px');
            }
        });
    });

    // Header category dropdown (hover)
    const catToggle = $('#categories-toggle');
    const catPanel = $('#categories-panel');
    let catTimer = null;
    function closeCat() { catPanel && catPanel.classList.add('hidden'); }
    function openCat() { catPanel && catPanel.classList.remove('hidden'); }
    if (catToggle && catPanel) {
        catToggle.addEventListener('mouseenter', () => { clearTimeout(catTimer); openCat(); });
        catToggle.addEventListener('mouseleave', () => { catTimer = setTimeout(closeCat, 200); });
        catPanel.addEventListener('mouseenter', () => { clearTimeout(catTimer); openCat(); });
        catPanel.addEventListener('mouseleave', () => { catTimer = setTimeout(closeCat, 200); });
    }

    // Login / Register password visibility
    $$('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = $('#' + btn.dataset.togglePassword);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('text-brand-600', show);
        });
    });
}

/* ---------------- Login / Register live validation ---------------- */
export function initAuthValidation() {
    const schemaLogin = {
        email: v.email().required('Email is required').email('Enter a valid email'),
        password: v.string().required('Password is required'),
    };
    const loginForm = document.querySelector('#login-form');
    if (loginForm) {
        ['input', 'blur'].forEach((ev) => loginForm.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(loginForm, schemaLogin, { only: el.name }))));
        loginForm.addEventListener('submit', (e) => {
            const { valid } = validateSchema(loginForm, schemaLogin);
            if (!valid) e.preventDefault();
        });
    }

    const registerForm = document.querySelector('#register-form');
    if (registerForm) {
        const schema = {
            name: v.string().required('Name is required').min(2, 'Name must be at least 2 characters'),
            email: v.email().required('Email is required').email('Enter a valid email'),
            phone: v.string().required('Phone is required').phoneBD('Enter a valid 11-digit Bangladeshi number'),
            password: v.string().required('Password is required').min(8, 'Password must be at least 8 characters'),
            password_confirmation: v.string().required('Confirm your password').matches('password', 'Passwords do not match'),
        };
        ['input', 'blur'].forEach((ev) => registerForm.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(registerForm, schema, { only: el.name }))));
        const phoneInput = registerForm.elements['phone'];
        phoneInput?.addEventListener('blur', () => {
            if (!phoneInput.value.trim()) return;
            const normalized = normalizeBdPhone(phoneInput.value);
            if (normalized !== phoneInput.value) {
                phoneInput.value = normalized;
                phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
        registerForm.addEventListener('submit', (e) => {
            if (phoneInput?.value.trim()) phoneInput.value = normalizeBdPhone(phoneInput.value);
            const emailInput = registerForm.elements['email'];
            if (emailInput) emailInput.value = emailInput.value.trim();
            const { valid } = validateSchema(registerForm, schema);
            if (!valid) e.preventDefault();
        });
    }
}

/* ---------------- app bootstrap for page-specific modules ---------------- */
export function initPages() {
    initOrderPage();
    initTrackOrder();
    initAccount();
    initContact();
    initProductsPage();
    initNewsletter();
    initMisc();
    initAuthValidation();
}