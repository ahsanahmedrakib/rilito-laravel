import { $, $$, fmt, price, esc } from './app';
import { RilitoStore as S } from './store';
import { normalizeBdPhone, validateSchema, v } from './validation';

export function initCartPage() {
    const root = document.querySelector('[data-cart-page]');
    if (!root) return;

    const couponInput = $('#coupon-input', root);
    const applyBtn = $('#apply-coupon-btn', root);
    const couponMsg = $('#coupon-message', root);

    let appliedDiscount = 0;
    let appliedCode = '';

    function render() {
        const itemsWrap = $('#cart-items', root);
        const { cart } = S.state;
        if (itemsWrap) {
            if (!cart.length) {
                itemsWrap.innerHTML = `<div class="py-20 text-center">
                  <p class="text-ink-400 text-sm mb-4">Your cart is empty.</p>
                  <a href="/products" class="rounded-full bg-ink-950 text-white text-sm font-semibold px-8 py-3.5">Start Shopping</a></div>`;
            } else {
                itemsWrap.innerHTML = cart.map((i) => `
                  <div class="flex flex-col sm:flex-row gap-4 py-5 border-b border-ink-200/60 last:border-0" data-row="${esc(i.key)}">
                    <div class="w-24 h-28 rounded-xl overflow-hidden bg-ink-100 shrink-0">
                      <a href="/product/${esc(i.slug)}"><img src="${esc(i.image)}" alt="${esc(i.name)}" class="w-full h-full object-cover" loading="lazy"></a>
                    </div>
                    <div class="flex-1 min-w-0">
                      <div class="flex items-start justify-between gap-3">
                        <div>
                          <a href="/product/${esc(i.slug)}" class="font-semibold leading-snug hover:text-brand-600">${esc(i.name)}</a>
                          <p class="text-sm text-ink-400 mt-1">${esc(i.size || 'One Size')}${i.color ? ' · ' + esc(i.color) : ''}</p>
                        </div>
                        <button data-remove-cart="${esc(i.key)}" class="text-ink-300 hover:text-brand-600 shrink-0" aria-label="Remove">
                          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                        </button>
                      </div>
                      <div class="mt-3 flex items-center justify-between">
                        <div class="flex items-center rounded-xl ring-1 ring-ink-200 bg-white">
                          <button data-dec-cart="${esc(i.key)}" class="px-3 py-2 text-ink-500 hover:text-brand-600">−</button>
                          <span class="w-8 text-center text-sm font-semibold">${i.qty}</span>
                          <button data-inc-cart="${esc(i.key)}" class="px-3 py-2 text-ink-500 hover:text-brand-600">+</button>
                        </div>
                        <span class="font-bold">${price(i.price * i.qty)}</span>
                      </div>
                    </div>
                  </div>`).join('');
            }
        }

        const countEl = $('#cart-count-label', root);
        if (countEl) countEl.textContent = `(${S.cartCount()})`;

        const subtotal = S.cartSubtotal();
        $('#cart-subtotal', root) && ($('#cart-subtotal', root).textContent = price(subtotal));
        $('#cart-discount', root) && ($('#cart-discount', root).textContent = '−' + price(appliedDiscount));
        $('#cart-total', root) && ($('#cart-total', root).textContent = price(subtotal - appliedDiscount));
        $('#checkout-link', root) && ($('#checkout-link', root).classList.toggle('pointer-events-none opacity-50', !S.state.cart.length));
    }

    root.addEventListener('click', (e) => {
        const inc = e.target.closest('[data-inc-cart]');
        if (inc) { const i = S.state.cart.find((x) => x.key === inc.dataset.incCart); i && S.updateQty(i.key, i.qty + 1); return; }
        const dec = e.target.closest('[data-dec-cart]');
        if (dec) { const i = S.state.cart.find((x) => x.key === dec.dataset.decCart); i && S.updateQty(i.key, i.qty - 1); return; }
        const rm = e.target.closest('[data-remove-cart]');
        if (rm) { S.removeFromCart(rm.dataset.removeCart); return; }
    });

    applyBtn?.addEventListener('click', () => {
        const code = (couponInput.value || '').trim();
        const coupons = window.__RILITO_COUPONS__ || [];
        let disc = 0;
        const matched = coupons.find((c) => c.code.toUpperCase() === code.toUpperCase() && c.active);
        if (matched) {
            if (matched.type === 'percent') {
                disc = Math.round(S.cartSubtotal() * (matched.value / 100));
            } else {
                disc = Math.min(Number(matched.value), S.cartSubtotal());
            }
        }
        if (disc > 0) {
            appliedDiscount = disc;
            appliedCode = code.toUpperCase();
            couponMsg && (couponMsg.textContent = `Coupon ${appliedCode} applied — you saved ${price(disc)}!`);
            couponMsg && couponMsg.classList.remove('text-brand-600', 'text-ink-400');
            couponMsg && (couponMsg.classList.remove('hidden'));
        } else {
            appliedDiscount = 0;
            appliedCode = '';
            couponMsg && (couponMsg.textContent = 'Invalid or inactive coupon code.');
            couponMsg && couponMsg.classList.add('text-brand-600');
            couponMsg && (couponMsg.classList.remove('hidden'));
        }
        sessionStorage.setItem('rilito-coupon', JSON.stringify({ code: appliedCode, discount: appliedDiscount }));
        render();
        S.toast(appliedCode ? 'Coupon applied' : 'Coupon not valid', appliedCode ? `Saved ${price(appliedDiscount)}` : '', appliedCode ? 'success' : 'error');
    });

    document.addEventListener('rilito:store', render);
    render();
}

export function initWishlistPage() {
    const root = document.querySelector('[data-wishlist-page]');
    if (!root) return;
    const render = () => {
        const wrap = $('#wishlist-grid', root);
        if (!wrap) return;
        const products = S.state.products.filter((p) => S.state.wishlist.includes(p.slug) || S.state.wishlist.includes(p.pid));
        if (!products.length) {
            wrap.innerHTML = `<div class="col-span-full py-24 text-center">
              <p class="text-ink-400 mb-5">Your wishlist is empty.</p>
              <a href="/products" class="rounded-full bg-ink-950 text-white text-sm font-semibold px-8 py-3.5">Explore Products</a></div>`;
            return;
        }
        wrap.innerHTML = products.map((p) => `
          <div class="group relative rounded-2xl bg-white ring-1 ring-ink-200/60 overflow-hidden hover:shadow-lg hover:shadow-ink-900/5 transition-shadow animate-fade-in">
            <button class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-white/95 text-brand-500 ring-1 ring-ink-200 flex items-center justify-center shadow-sm" data-wish-remove="${esc(p.slug || p.pid)}" aria-label="Remove from wishlist">
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 0 1-.383-.218 25.18 25.18 0 0 1-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0 1 12 5.052 5.5 5.5 0 0 1 16.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 0 1-4.244 3.17 15.247 15.247 0 0 1-.383.219l-.022.012-.007.004-.003.001a.752.752 0 0 1-.704 0l-.003-.001Z"/></svg>
            </button>
            <a href="/product/${esc(p.slug)}" class="block">
              <div class="aspect-[4/5] bg-ink-100 overflow-hidden">
                <img src="${esc((p.images && p.images[0]) || '')}" alt="${esc(p.name)}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
              </div>
              <div class="p-4">
                <p class="text-xs text-ink-400 capitalize">${esc(p.category)}</p>
                <h3 class="font-semibold text-sm mt-0.5 line-clamp-1">${esc(p.name)}</h3>
                <div class="mt-2 flex items-baseline gap-2">
                  <span class="font-bold">${price(p.salePrice ?? p.price)}</span>
                  ${p.salePrice ? `<span class="text-xs text-ink-400 line-through">${price(p.price)}</span>` : ''}
                </div>
              </div>
            </a>
          </div>`).join('');
    };
    root.addEventListener('click', (e) => {
        const rm = e.target.closest('[data-wish-remove]');
        if (rm) { S.toggleWishlist(rm.dataset.wishRemove); render(); }
    });
    document.addEventListener('rilito:store', render);
    render();
}

export function initCheckoutPage() {
    const root = document.querySelector('[data-checkout-page]');
    if (!root) return;

    /* ---------------- summary ---------------- */
    function renderSummary() {
        const subtotal = S.cartSubtotal();
        const settings = S.state.settings || window.__RILITO_SETTINGS__ || {};
        const fee = Number(settings.shippingFee || 100);
        const threshold = Number(settings.freeShippingThreshold || 2000);
        const shipping = subtotal >= threshold || subtotal === 0 ? 0 : fee;

        // coupon from sessionStorage (applied on cart page)
        let discount = 0;
        let couponCode = '';
        try {
            const c = JSON.parse(sessionStorage.getItem('rilito-coupon') || 'null');
            if (c && c.discount) { discount = Number(c.discount); couponCode = c.code; }
        } catch (e) {}

        const total = Math.max(0, subtotal + shipping - discount);

        $('#checkout-items', root) && ($('#checkout-items', root).innerHTML = S.state.cart.map((i) => `
          <div class="flex items-center gap-3 py-3">
            <img src="${esc(i.image)}" class="w-14 h-16 rounded-lg object-cover bg-ink-100" alt="">
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium truncate">${esc(i.name)}</p>
              <p class="text-xs text-ink-400">${esc(i.size || 'One Size')} × ${i.qty}</p>
            </div>
            <span class="text-sm font-semibold">${price(i.price * i.qty)}</span>
          </div>`).join(''));

        $('#summary-subtotal', root) && ($('#summary-subtotal', root).textContent = price(subtotal));
        $('#summary-discount', root) && ($('#summary-discount', root).textContent = '−' + price(discount));
        $('#summary-shipping', root) && ($('#summary-shipping', root).textContent = shipping === 0 ? 'Free' : price(shipping));
        $('#summary-total', root) && ($('#summary-total', root).textContent = price(total));
    }

    /* ---------------- payment method ---------------- */
    const qrBlock = $('#payment-qr-block', root);
    $$('[data-payment-option]', root).forEach((opt) => {
        opt.addEventListener('click', () => {
            const val = opt.dataset.paymentOption;
            $$('[data-payment-option]', root).forEach((o) => {
                o.classList.toggle('ring-brand-500', o === opt);
                o.classList.toggle('bg-white', o === opt);
                o.classList.toggle('ring-ink-200', o !== opt);
            });
            const input = $('#payment-method-input', root);
            if (input) input.value = val;
            if (qrBlock) qrBlock.classList.toggle('hidden', val !== 'qr');
            const txnInput = $('#transaction-id-input', root);
            if (txnInput) txnInput.required = val === 'qr';
        });
    });

    /* ---------------- form ---------------- */
    const form = $('#checkout-form', root);

    const checkoutSchema = {
        name: v.string().required('Name is required').min(2, 'Name must be at least 2 characters'),
        phone: v.string().required('Phone is required').phoneBD('Enter a valid 11-digit Bangladeshi number'),
        email: v.email().email('Enter a valid email (optional)'),
        address: v.string().required('Address is required').min(5, 'Address must be at least 5 characters'),
        area: v.string().min(2, 'Area must be at least 2 characters'),
    };

    // live validation on relevant fields
    if (form) {
        ['input', 'blur'].forEach((ev) => form.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(form, checkoutSchema, { only: el.name }))));
        const phoneEl = $('#checkout-phone', root);
        phoneEl?.addEventListener('blur', () => {
            if (!phoneEl.value.trim()) return;
            const normalized = normalizeBdPhone(phoneEl.value);
            if (normalized !== phoneEl.value) {
                phoneEl.value = normalized;
                phoneEl.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    }

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const ph = $('#checkout-phone', root);
        if (ph?.value.trim()) ph.value = normalizeBdPhone(ph.value);
        const emailEl = form.elements['email'];
        if (emailEl) emailEl.value = emailEl.value.trim();
        const { valid } = validateSchema(form, checkoutSchema);
        if (!valid) { S.toast('Check the form', 'Please fix the highlighted fields.', 'error'); return; }
        const phoneError = $('#checkout-phone-error', root);
        if (ph && !/^01\d{9}$/.test(ph.value.trim())) {
            if (phoneError) {
                phoneError.textContent = 'Enter a valid 11-digit Bangladeshi number (01XXXXXXXXX).';
                phoneError.classList.remove('hidden');
            }
            ph.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        if (phoneError) {
            phoneError.textContent = '';
            phoneError.classList.add('hidden');
        }
        if (!S.state.cart.length) {
            S.toast('Cart is empty', 'Add items before checkout.', 'error');
            return;
        }

        // Validate stock availability before submitting
        const unavailable = S.state.cart.filter((i) => {
            const p = S.productById(i.productId);
            if (!p) return false;
            return Number(p.stock ?? 0) < Number(i.qty);
        });
        if (unavailable.length) {
            S.toast('Stock issue', `Not enough stock for "${unavailable[0].name}". Only ${unavailable[0].stock} left.`, 'error');
            return;
        }

        const fd = new FormData(form);
        const payload = Object.fromEntries(fd.entries());

        let couponCode = '';
        try {
            const c = JSON.parse(sessionStorage.getItem('rilito-coupon') || 'null');
            if (c && c.code) couponCode = c.code;
        } catch (err) {}

        const orderBody = {
            items: S.state.cart.map((i) => ({
                key: i.key, productId: i.productId, slug: i.slug, name: i.name,
                image: i.image, price: i.price, size: i.size, color: i.color, qty: i.qty,
            })),
            name: payload.name,
            phone: payload.phone,
            email: payload.email || '',
            address: payload.address,
            city: payload.city,
            area: payload.area || '',
            payment: payload.payment || 'cod',
            transactionId: payload.transactionId || '',
            couponCode,
        };

        const submitBtn = $('#place-order-btn', root);
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Placing order…'; }

        function complete(order) {
            S.addOrder(order);
            S.clearCart();
            sessionStorage.removeItem('rilito-coupon');
            window.location.href = '/order/' + encodeURIComponent(order.id);
        }

        try {
            const res = await S.api('/api/orders', { method: 'POST', body: JSON.stringify(orderBody) });
            if (res.paymentUrl) {
                S.addOrder(res.order);
                S.clearCart();
                sessionStorage.removeItem('rilito-coupon');
                window.location.href = res.paymentUrl;
                return;
            }
            if (res.paymentError) S.toast('Payment unavailable', res.paymentError, 'error');
            complete(res.order);
        } catch (err) {
            // Server rejected the order (validation, stock, coupon…): show it, do not fake success.
            if (err.status) {
                S.toast('Order not placed', err.message || 'Please check your details and try again.', 'error');
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Place Order'; }
                return;
            }
            // offline fallback: build order locally
            const settings = S.state.settings || {};
            const subtotal = S.cartSubtotal();
            const shipping = subtotal >= Number(settings.freeShippingThreshold || 2000) ? 0 : Number(settings.shippingFee || 100);
            let discount = 0;
            try {
                const c = JSON.parse(sessionStorage.getItem('rilito-coupon') || 'null');
                if (c && c.discount) discount = Number(c.discount);
            } catch (e) {}
            const localOrder = {
                id: 'RIL-' + Date.now().toString(36).toUpperCase().slice(-6) + Math.floor(Math.random() * 90 + 10),
                items: orderBody.items,
                subtotal,
                shipping,
                discount,
                total: Math.max(0, subtotal + shipping - discount),
                name: payload.name, phone: payload.phone, email: payload.email || '',
                address: payload.address, city: payload.city, area: payload.area || '',
                payment: payload.payment || 'cod', transactionId: payload.transactionId || '',
                status: 'Order Placed', date: new Date().toISOString(), tracking: null,
            };
            complete(localOrder);
        }
    });

    document.addEventListener('rilito:store', renderSummary);
    renderSummary();
}