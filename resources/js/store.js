/* Global client store: cart, wishlist, orders, toasts — localStorage-backed
   with API sync. Provides the "static fallback" so the storefront keeps
   working even if the Laravel API is unreachable. */
window.RilitoStore = (() => {
    const LS = {
        cart: 'rilito-cart',
        wishlist: 'rilito-wishlist',
        orders: 'rilito-orders',
        favorites: 'rilito-favorites-v2',
    };

    function read(key, fallback) {
        try {
            const raw = localStorage.getItem(key);
            if (!raw) return fallback;
            return JSON.parse(raw);
        } catch (e) {
            return fallback;
        }
    }

    function write(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
        } catch (e) {}
    }

    const state = {
        cart: read(LS.cart, []),
        wishlist: read(LS.wishlist, []),
        orders: read(LS.orders, []),
        toasts: [],
        cartOpen: false,
        searchOpen: false,
        mobileOpen: false,
        user: null,
        settings: null,
        products: [],
    };

    function emit() {
        document.dispatchEvent(new CustomEvent('rilito:store', { detail: state }));
    }

    /* ---------------- Toast ---------------- */
    function toast(title, description = '', variant = 'success') {
        const id = Date.now() + Math.random();
        state.toasts.push({ id, title, description, variant });
        if (state.toasts.length > 4) state.toasts.shift();
        emit();
        setTimeout(() => {
            state.toasts = state.toasts.filter((t) => t.id !== id);
            emit();
        }, 3200);
    }

    /* ---------------- Cart ---------------- */
    function cartItemKey(product, size, color) {
        return `${product.id}__${size || ''}__${color || ''}`;
    }

    // The persisted cart/wishlist APIs require a signed-in customer; calling
    // them as a guest only produces 401s (and duplicate-looking requests).
    function isAuthed() {
        return window.__RILITO_AUTHED__ === true;
    }

    let cartPushTimer = null;
    function pushCart() {
        if (!isAuthed()) return;
        clearTimeout(cartPushTimer);
        cartPushTimer = setTimeout(() => {
            api('/api/cart', { method: 'PUT', body: JSON.stringify({ items: state.cart }) }).catch(() => {});
        }, 250);
    }

    async function syncCartFromServer() {
        if (!isAuthed()) return;
        try {
            const d = await api('/api/cart');
            const server = d.items || [];
            if (!server.length) return;
            const merged = [...state.cart];
            server.forEach((s) => {
                const existing = merged.find((i) => i.key === s.key);
                if (existing) {
                    existing.qty = Math.max(existing.qty, s.qty);
                } else {
                    merged.push(s);
                }
            });
            state.cart = merged;
            write(LS.cart, state.cart);
            emit();
        } catch (e) {}
    }

    function productById(id) {
        return state.products.find((p) => p.id === id || p.pid === id) || null;
    }

    function addToCart(product, size, color, qty = 1) {
        if (!product || product.stock <= 0) {
            toast('Unavailable', 'This item is currently out of stock.', 'error');
            return;
        }
        const key = cartItemKey(product, size || '', color || '');
        const existing = state.cart.find((i) => i.key === key);
        const q = Math.max(1, parseInt(qty || 1, 10));
        if (existing) {
            existing.qty = Math.min(existing.qty + q, product.stock || 99, 99);
        } else {
            state.cart.push({
                key,
                productId: product.id || product.pid,
                slug: product.slug,
                name: product.name,
                image: (product.images && product.images[0]) || '',
                price: product.salePrice ?? product.price,
                size: size || '',
                color: color || '',
                qty: q,
            });
        }
        write(LS.cart, state.cart);
        pushCart();
        emit();
        toast('Added to cart', `${product.name} · ৳${formatNumber(product.salePrice ?? product.price)}`, 'success');
    }

    function updateQty(key, qty) {
        const item = state.cart.find((i) => i.key === key);
        if (!item) return;
        const max = 99;
        item.qty = Math.min(Math.max(1, qty), max);
        write(LS.cart, state.cart);
        pushCart();
        emit();
    }

    function removeFromCart(key) {
        state.cart = state.cart.filter((i) => i.key !== key);
        write(LS.cart, state.cart);
        pushCart();
        emit();
    }

    function clearCart() {
        state.cart = [];
        write(LS.cart, state.cart);
        clearTimeout(cartPushTimer);
        if (isAuthed()) api('/api/cart', { method: 'DELETE' }).catch(() => {});
        emit();
    }

    function cartCount() {
        return state.cart.reduce((s, i) => s + i.qty, 0);
    }

    function cartSubtotal() {
        return state.cart.reduce((s, i) => s + i.price * i.qty, 0);
    }

    /* ---------------- Wishlist ---------------- */
    function productIdFor(slug) {
        const product = state.products.find((p) => p.slug === slug || p.pid === slug || p.id === slug);
        return product ? (product.pid || product.id) : slug;
    }

    function toggleWishlist(slug) {
        const idx = state.wishlist.indexOf(slug);
        const productId = productIdFor(slug);
        if (idx >= 0) {
            state.wishlist.splice(idx, 1);
            if (isAuthed()) api('/api/wishlist/' + encodeURIComponent(productId), { method: 'DELETE' }).catch(() => {});
            toast('Removed from wishlist', '', 'info');
        } else {
            state.wishlist.push(slug);
            if (isAuthed()) api('/api/wishlist', { method: 'POST', body: JSON.stringify({ productId }) }).catch(() => {});
            toast('Added to wishlist', '', 'success');
        }
        write(LS.wishlist, state.wishlist);
        emit();
    }

    async function syncWishlistFromServer() {
        if (!isAuthed()) return;
        try {
            const d = await api('/api/wishlist');
            let changed = false;
            (d.wishlist || []).forEach((w) => {
                if (w.productId && !state.wishlist.includes(w.productId)) {
                    state.wishlist.push(w.productId);
                    changed = true;
                }
            });
            if (changed) {
                write(LS.wishlist, state.wishlist);
                emit();
            }
        } catch (e) {}
    }

    function inWishlist(slug) {
        return state.wishlist.includes(slug);
    }

    /* ---------------- Orders ---------------- */
    function addOrder(order) {
        state.orders.unshift(order);
        if (state.orders.length > 20) state.orders.length = 20;
        write(LS.orders, state.orders);
        emit();
    }

    function findOrder(id) {
        return state.orders.find((o) => o.id === id) || null;
    }

    /* ---------------- API helpers with fallback ---------------- */
    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    async function api(path, options = {}) {
        const headers = { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken(), ...(options.headers || {}) };
        if (options.body && !(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }
        document.dispatchEvent(new CustomEvent('rilito:request-start'));
        try {
            const res = await fetch(path, { ...options, headers });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                const err = new Error(data.error || firstError || data.message || 'Request failed');
                err.status = res.status;
                err.data = data;
                throw err;
            }
            return data;
        } finally {
            document.dispatchEvent(new CustomEvent('rilito:request-done'));
        }
    }

    function formatNumber(n) {
        return Number(n).toLocaleString('en-IN');
    }

    function formatPrice(n) {
        return '৳' + formatNumber(n);
    }

    /* ---------------- init from server blob ---------------- */
    function hydrateFromServer(blob) {
        if (!blob) return;
        if (blob.products) {
            state.products = blob.products;
            // normalize pid/id
            state.products.forEach((p) => {
                if (p.pid && !p.id) p.id = p.pid;
            });
        }
        emit();
    }

    return {
        state,
        emit,
        toast,
        addToCart,
        updateQty,
        removeFromCart,
        clearCart,
        cartCount,
        cartSubtotal,
        toggleWishlist,
        inWishlist,
        syncWishlistFromServer,
        addOrder,
        findOrder,
        api,
        read,
        write,
        productById,
        formatNumber,
        formatPrice,
        hydrateFromServer,
        setCartOpen: (v) => { state.cartOpen = v; emit(); },
        setSearchOpen: (v) => { state.searchOpen = v; emit(); },
        setMobileOpen: (v) => { state.mobileOpen = v; emit(); },
    };

    syncWishlistFromServer();
    syncCartFromServer();
})();

export const RilitoStore = window.RilitoStore;