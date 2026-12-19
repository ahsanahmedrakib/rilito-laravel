import { RilitoStore as S } from './store';
import { initHeroSlider, initScrollers, initGallery } from './sliders';
import { initProductPage } from './product';
import { initCartPage, initWishlistPage, initCheckoutPage } from './checkout';
import { initPages } from './pages';
import { initAdmin } from './admin';

/* ------------------------- helpers ------------------------- */
export function fmt(n) {
    return Number(n || 0).toLocaleString('en-IN');
}
export function price(n) {
    return '৳' + fmt(n);
}

export const $ = (sel, root = document) => root.querySelector(sel);
export const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

function esc(str = '') {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}
export { esc };

function bodyLock(lock) {
    document.body.style.overflow = lock ? 'hidden' : '';
}

export function imageWithFallback(imgEl) {
    if (!imgEl) return;
    imgEl.addEventListener('error', function () {
        this.style.background = '#ececec';
        this.classList.add('animate-pulse');
        this.remove();
    });
}

/* ------------------------- loading buttons ------------------------- */
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const btn = form.querySelector('button[type="submit"]:not(:disabled), input[type="submit"]:not(:disabled)');
    if (!btn) return;

    let requestStarted = false;
    const onStart = () => { requestStarted = true; };
    const cleanup = () => {
        document.removeEventListener('rilito:request-start', onStart);
        document.removeEventListener('rilito:request-done', cleanup);
        clearTimeout(noRequest);
        clearTimeout(safety);
        if (btn.isConnected) btn.disabled = false;
    };

    document.addEventListener('rilito:request-start', onStart);
    document.addEventListener('rilito:request-done', cleanup);
    const noRequest = setTimeout(() => { if (!requestStarted) cleanup(); }, 700);
    const safety = setTimeout(cleanup, 20000);

    btn.disabled = true;
}, true);

/* ------------------------- toaster ------------------------- */
function renderToasts() {
    let box = $('#rilito-toaster');
    if (!box) {
        box = document.createElement('div');
        box.id = 'rilito-toaster';
        box.className = 'fixed bottom-6 inset-x-0 z-[100] flex flex-col items-center gap-2 px-4 pointer-events-none';
        document.body.appendChild(box);
    }
    box.innerHTML = S.state.toasts
        .map((t) => {
            const icon = t.variant === 'error'
                ? '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>'
                : t.variant === 'info'
                ? '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>'
                : '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
            const tone = t.variant === 'error' ? 'bg-brand-600' : t.variant === 'info' ? 'bg-ink-800' : 'bg-ink-950';
            return `<div class="pointer-events-auto animate-scale-in inline-flex items-center gap-3 rounded-2xl ${tone} text-white px-4 py-3 shadow-2xl ring-1 ring-black/5 max-w-md w-full">
              ${icon}
              <div class="min-w-0">
                <p class="text-sm font-semibold truncate">${esc(t.title)}</p>
                ${t.description ? `<p class="text-xs text-white/70 truncate">${esc(t.description)}</p>` : ''}
              </div>
            </div>`;
        })
        .join('');
}

/* ------------------------- cart drawer ------------------------- */
function cartDrawerMarkup() {
    const { cart, settings } = S.state;
    const threshold = (settings && settings.freeShippingThreshold) || 2000;
    const subtotal = S.cartSubtotal();
    const pct = Math.min(100, (subtotal / threshold) * 100);

    const rows = cart.length
        ? cart.map((i) => `
          <div class="flex gap-4 py-4" data-row="${esc(i.key)}">
            <div class="w-20 h-24 rounded-xl overflow-hidden bg-ink-100 shrink-0">
              <img src="${esc(i.image)}" alt="${esc(i.name)}" class="w-full h-full object-cover" loading="lazy" onerror="this.style.opacity=0">
            </div>
            <div class="flex-1 min-w-0 flex flex-col">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <a href="/product/${esc(i.slug)}" class="text-sm font-semibold leading-snug line-clamp-2 hover:text-brand-600">${esc(i.name)}</a>
                  <p class="text-xs text-ink-400 mt-0.5">${esc(i.size || 'One Size')}${i.color ? ' · ' + esc(i.color) : ''}</p>
                </div>
                <button class="text-ink-300 hover:text-brand-600 transition-colors" data-remove="${esc(i.key)}" aria-label="Remove">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
              </div>
              <div class="mt-auto flex items-center justify-between">
                <div class="flex items-center rounded-lg ring-1 ring-ink-200 bg-white">
                  <button data-dec="${esc(i.key)}" class="px-2.5 py-1 text-ink-500 hover:text-brand-600">−</button>
                  <span class="w-6 text-center text-xs font-semibold">${i.qty}</span>
                  <button data-inc="${esc(i.key)}" class="px-2.5 py-1 text-ink-500 hover:text-brand-600">+</button>
                </div>
                <span class="text-sm font-bold">${price(i.price * i.qty)}</span>
              </div>
            </div>
          </div>`).join('')
        : `<div class="py-16 text-center">
            <div class="w-14 h-14 mx-auto rounded-full bg-ink-100 flex items-center justify-center mb-3">
              <svg class="w-6 h-6 text-ink-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
            </div>
            <p class="text-sm text-ink-500">Your cart is empty</p>
            <a href="/products" class="inline-block mt-4 rounded-full bg-ink-950 text-white text-xs font-semibold px-6 py-3">Start Shopping</a>
          </div>`;

    return `
      <div class="fixed inset-0 z-[90]">
        <div class="absolute inset-0 bg-ink-950/40 backdrop-blur-[2px]" data-close-cart></div>
        <aside class="absolute right-0 top-0 h-full w-full max-w-md bg-cream shadow-2xl flex flex-col animate-fade-in">
          <header class="flex items-center justify-between px-6 py-5 border-b border-ink-200/60">
            <h2 class="font-display text-lg font-bold tracking-tight">Shopping Cart</h2>
            <button data-close-cart class="p-2 rounded-full hover:bg-ink-100" aria-label="Close">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
          </header>
          <div class="px-6 pt-4">
            <div class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
              <div class="flex items-center justify-between text-xs mb-2">
                <span class="text-ink-500 font-medium">Free delivery on orders over ${price(threshold)}</span>
                <span class="font-bold text-ink-700">${Math.round(pct)}%</span>
              </div>
              <div class="h-2 rounded-full bg-ink-100 overflow-hidden">
                <div class="h-full rounded-full bg-brand-500 transition-all duration-500" style="width:${pct}%"></div>
              </div>
            </div>
          </div>
          <div class="flex-1 overflow-y-auto px-6 divide-y divide-ink-200/60" id="cartDrawerItems">${rows}</div>
          <footer class="px-6 py-5 space-y-3 border-t border-ink-200/60 bg-white/60">
            <div class="flex items-center justify-between">
              <span class="text-sm text-ink-500 font-medium">Subtotal</span>
              <span class="text-lg font-bold">${price(subtotal)}</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <a href="/checkout" class="rounded-xl bg-ink-950 text-white text-center text-sm font-semibold py-3.5 hover:bg-ink-800 transition-colors">Checkout</a>
              <a href="/cart" class="rounded-xl bg-white ring-1 ring-ink-200 text-center text-sm font-semibold py-3.5 hover:ring-ink-300 transition-colors">View Cart</a>
            </div>
          </footer>
        </aside>
      </div>`;
}

function renderCartDrawer() {
    let el = $('#cart-drawer');
    if (!S.state.cartOpen) {
        if (el) el.remove();
        return;
    }
    if (!el) {
        el = document.createElement('div');
        el.id = 'cart-drawer';
        document.body.appendChild(el);
    }
    el.innerHTML = cartDrawerMarkup();
    bodyLock(true);
}

/* ------------------------- mobile menu ------------------------- */
function renderMobileMenu() {
    const open = S.state.mobileOpen;
    let el = $('#mobile-menu');
    if (!open) {
        if (el) el.remove();
        if (!S.state.cartOpen && !S.state.searchOpen) bodyLock(false);
        return;
    }
    if (!el) {
        el = document.createElement('div');
        el.id = 'mobile-menu';
        document.body.appendChild(el);
    }
    const categories = window.__RILITO_CATEGORIES__ || [];
    const catHtml = categories.map((c) => `
        <a href="/category/${esc(c.slug)}" class="flex items-center justify-between py-3 text-sm font-medium">
          <span>${esc(c.name)}</span>
          <svg class="w-4 h-4 text-ink-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
        </a>`).join('');

    el.innerHTML = `
      <div class="fixed inset-0 z-[92]">
        <div class="absolute inset-0 bg-ink-950/40 backdrop-blur-[2px]" data-close-mobile></div>
        <aside class="absolute left-0 top-0 h-full w-[85%] max-w-sm bg-cream shadow-2xl flex flex-col animate-fade-in">
          <header class="flex items-center justify-between px-5 py-4 border-b border-ink-200/60">
            <span class="font-display font-bold text-xl tracking-tight">Rilito</span>
            <button data-close-mobile class="p-2 rounded-full hover:bg-ink-100" aria-label="Close">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
          </header>
          <div class="flex-1 overflow-y-auto px-5 pb-6">
            <a href="/products" class="mt-5 block rounded-xl bg-ink-950 text-white text-sm font-bold py-4 px-5 text-center">Shop All Products</a>
            <div class="mt-6">
              <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400 mb-2">Categories</p>
              <nav class="divide-y divide-ink-200/60">${catHtml}</nav>
            </div>
            <div class="mt-6">
              <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400 mb-2">More</p>
              <nav class="divide-y divide-ink-200/60">
                <a href="/blog" class="block py-3 text-sm font-medium">Blog</a>
                <a href="/track-order" class="block py-3 text-sm font-medium">Track Order</a>
                <a href="/contact" class="block py-3 text-sm font-medium">Contact Us</a>
                <a href="/pages/about" class="block py-3 text-sm font-medium">About Us</a>
              </nav>
            </div>
            <div class="mt-6 flex gap-3">
              <a href="${esc(window.__RILITO_FB__ || '')}" target="_blank" rel="noopener" class="flex-1 rounded-xl bg-white ring-1 ring-ink-200 py-3 flex items-center justify-center" aria-label="Facebook">FB</a>
              <a href="${esc(window.__RILITO_IG__ || '')}" target="_blank" rel="noopener" class="flex-1 rounded-xl bg-white ring-1 ring-ink-200 py-3 flex items-center justify-center" aria-label="Instagram">IG</a>
              <a href="${esc(window.__RILITO_TIKTOK__ || '')}" target="_blank" rel="noopener" class="flex-1 rounded-xl bg-white ring-1 ring-ink-200 py-3 flex items-center justify-center" aria-label="TikTok">Tk</a>
            </div>
            <a href="tel:${esc(window.__RILITO_HOTLINE__ || '')}" class="mt-6 flex items-center justify-center gap-2 rounded-xl bg-brand-600 text-white text-sm font-semibold py-4">
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.57.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.57 1 1 0 0 1-.25 1.02Z"/></svg>
              Call ${esc(window.__RILITO_HOTLINE__ || '')}
            </a>
          </div>
        </aside>
      </div>`;
    bodyLock(true);
}

/* ------------------------- search overlay ------------------------- */
const TRENDING = window.__RILITO_TRENDING__ || [];

function searchOverlayMarkup() {
    const trendingChips = TRENDING.length ? `
      <div class="mt-3">
        <p class="text-xs font-semibold text-ink-400 uppercase tracking-wider">Trending</p>
        <div class="flex flex-wrap gap-2 mt-2">
          ${TRENDING.map((t) => `<button class="text-xs rounded-full bg-white ring-1 ring-ink-200 px-4 py-2 hover:ring-brand-400" data-search-chip="${esc(t)}">${esc(t)}</button>`).join('')}
        </div>
      </div>` : '';

    return `
      <div class="fixed inset-0 z-[95] bg-cream">
        <div class="max-w-2xl mx-auto px-5 pt-20 pb-10">
          <div class="flex items-center gap-4">
            <form action="/search" method="get" class="flex-1 flex items-center gap-3 rounded-2xl bg-white ring-1 ring-ink-200 px-5 py-4 focus-within:ring-2 focus-within:ring-brand-500">
              <svg class="w-5 h-5 text-ink-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
              <input id="search-input" type="text" name="q" autocomplete="off" placeholder="Search products…" class="flex-1 bg-transparent outline-none text-sm">
              <button type="submit" class="text-xs font-bold text-brand-600 uppercase">Search</button>
            </form>
            <button data-close-search class="p-3 rounded-full hover:bg-ink-100" aria-label="Close search">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <div id="search-results" class="mt-6">${trendingChips}</div>
        </div>
      </div>`;
}

function searchProductsLocally(q) {
    const products = S.state.products || [];
    const tokens = q.toLowerCase().split(/\s+/).filter(Boolean);
    if (!tokens.length) return [];
    return products.filter((p) => {
        const hay = [p.name, p.description, ...(p.tags || []), p.category].join(' ').toLowerCase();
        return tokens.every((t) => hay.includes(t));
    }).slice(0, 6);
}

function renderSearchResults(q) {
    const box = $('#search-results');
    if (!box) return;
    const ql = q.trim().toLowerCase();
    const res = searchProductsLocally(ql);
    if (ql.length === 0) {
        box.innerHTML = TRENDING.length ? `
          <p class="text-xs font-semibold text-ink-400 uppercase tracking-wider">Trending</p>
          <div class="flex flex-wrap gap-2 mt-2">${TRENDING.map((t) => `<button class="text-xs rounded-full bg-white ring-1 ring-ink-200 px-4 py-2 hover:ring-brand-400" data-search-chip="${esc(t)}">${esc(t)}</button>`).join('')}</div>` : '';
        return;
    }
    if (!res.length) {
        box.innerHTML = `<p class="text-sm text-ink-400 mt-2">No results for "<span class="font-semibold text-ink-600">${esc(q)}</span>"</p>`;
        return;
    }
    box.innerHTML = `
      <p class="text-xs font-semibold text-ink-400 uppercase tracking-wider">Results</p>
      <div class="mt-2 divide-y divide-ink-200/60 bg-white rounded-2xl ring-1 ring-ink-200/60 overflow-hidden">
        ${res.map((p) => `
          <a href="/product/${esc(p.slug)}" class="flex items-center gap-4 p-3 hover:bg-ink-50 transition-colors">
            <img src="${esc((p.images && p.images[0]) || '')}" alt="" class="w-12 h-12 rounded-lg object-cover bg-ink-100" loading="lazy">
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold truncate">${esc(p.name)}</p>
              <p class="text-xs text-ink-400">${esc(p.category)}</p>
            </div>
            <span class="text-sm font-bold">${price(p.salePrice ?? p.price)}</span>
          </a>`).join('')}
      </div>
      <a href="/search?q=${encodeURIComponent(q)}" class="mt-3 inline-flex text-xs font-bold text-brand-600 uppercase tracking-wide">See all results →</a>`;
}

function renderSearchOverlay() {
    const open = S.state.searchOpen;
    let el = $('#search-overlay');
    if (!open) {
        if (el) el.remove();
        if (!S.state.cartOpen && !S.state.mobileOpen) bodyLock(false);
        return;
    }
    if (!el) {
        el = document.createElement('div');
        el.id = 'search-overlay';
        document.body.appendChild(el);
    }
    el.innerHTML = searchOverlayMarkup();
    bodyLock(true);
    const input = $('#search-input', el);
    if (input) {
        setTimeout(() => input.focus(), 30);
        input.value = '';
        input.addEventListener('input', () => renderSearchResults(input.value));
        renderSearchResults(input.value);
    }
}

/* ------------------------- header ------------------------- */
function initHeader() {
    const header = $('#site-header');
    if (!header) return;
    const onScroll = () => {
        header.classList.toggle('shadow-md', window.scrollY > 4);
        header.classList.toggle('bg-white/90', window.scrollY > 4);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

/* ------------------------- scroll reveal ------------------------- */
function initReveal() {
    const els = $$('[data-reveal]');
    if (!els.length) return;
    if (typeof IntersectionObserver === 'undefined') {
        els.forEach((el) => el.classList.add('is-revealed'));
        return;
    }
    const io = new IntersectionObserver((entries, obs) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            const delay = parseFloat(el.dataset.revealDelay || '0');
            if (delay) el.style.animationDelay = delay + 's';
            el.classList.add('is-revealed');
            obs.unobserve(el);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
    els.forEach((el) => io.observe(el));
}

/* ------------------------- global render on store change ------------------------- */
function render() {
    const cartBadge = $('#cart-badge');
    if (cartBadge) {
        const count = S.cartCount();
        cartBadge.textContent = count;
        cartBadge.classList.toggle('hidden', count === 0);
    }
    const wishBadge = $('#wishlist-badge');
    if (wishBadge) {
        const count = S.state.wishlist.length;
        wishBadge.textContent = count;
        wishBadge.classList.toggle('hidden', count === 0);
    }
    renderCartDrawer();
    renderMobileMenu();
    renderSearchOverlay();
    renderToasts();
}

/* Re-render UI whenever the store changes */
document.addEventListener('rilito:store', render);

/* ------------------------- event delegation ------------------------- */
document.addEventListener('click', (e) => {
    const t = e.target;
    // close buttons
    if (t.closest('[data-close-cart]')) { S.setCartOpen(false); return; }
    if (t.closest('[data-close-mobile]')) { S.setMobileOpen(false); return; }
    if (t.closest('[data-close-search]')) { S.setSearchOpen(false); return; }

    // openers
    if (t.closest('[data-open-cart]')) { S.setCartOpen(true); return; }
    if (t.closest('[data-open-search]')) { S.setSearchOpen(true); return; }
    if (t.closest('[data-open-mobile]')) { S.setMobileOpen(true); return; }

    // cart drawer actions
    const inc = t.closest('[data-inc]');
    if (inc) { S.updateQty(inc.dataset.inc, S.state.cart.find((i) => i.key === inc.dataset.inc)?.qty + 1 || 1); return; }
    const dec = t.closest('[data-dec]');
    if (dec) { S.updateQty(dec.dataset.dec, S.state.cart.find((i) => i.key === dec.dataset.dec)?.qty - 1 || 1); return; }
    const rm = t.closest('[data-remove]');
    if (rm) { S.removeFromCart(rm.dataset.remove); return; }

    // search chips
    const chip = t.closest('[data-search-chip]');
    if (chip) {
        window.location.href = '/search?q=' + encodeURIComponent(chip.dataset.searchChip);
        return;
    }

    // add to cart buttons
    const addBtn = t.closest('[data-add-to-cart]');
    if (addBtn) {
        const key = addBtn.dataset.addToCart;
        const product = S.productById(key) || JSON.parse(addBtn.dataset.product || 'null');
        if (product) {
            S.addToCart(product, addBtn.dataset.size || (product.sizes && product.sizes[0]) || '', addBtn.dataset.color || (product.colors && product.colors[0]?.name) || '', addBtn.dataset.qty || 1);
        }
        return;
    }

    // wishlist toggles
    const wish = t.closest('[data-toggle-wishlist]');
    if (wish) {
        e.preventDefault();
        S.toggleWishlist(wish.dataset.toggleWishlist);
        return;
    }
});

/* ------------------------- doc ready init ------------------------- */
document.addEventListener('DOMContentLoaded', () => {
    initHeader();
    render();
    if (window.__RILITO_PRODUCTS__) S.hydrateFromServer({ products: window.__RILITO_PRODUCTS__ });
    initHeroSlider();
    initScrollers();
    initGallery();
    initProductPage();
    initCartPage();
    initWishlistPage();
    initCheckoutPage();
    initPages();
    initReveal();
    initAdmin();

    // wire wishlist heart state
    document.querySelectorAll('[data-toggle-wishlist]').forEach((btn) => {
        const slug = btn.dataset.toggleWishlist;
        const sync = () => {
            const active = S.inWishlist(slug);
            btn.classList.toggle('text-brand-500', active);
            btn.classList.toggle('bg-white', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        };
        sync();
    });
});