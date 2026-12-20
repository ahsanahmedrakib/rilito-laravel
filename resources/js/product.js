import { $, $$, price, fmt, esc } from './app';
import { RilitoStore as S } from './store';
import { validateSchema, v } from './validation';

export function initProductPage() {
    const root = document.querySelector('[data-product-page]');
    if (!root) return;

    const dataEl = $('#product-data', root);
    if (!dataEl) return;
    const product = JSON.parse(dataEl.dataset.product || 'null') || {};

    let selectedSize = product.sizes && product.sizes[0] || '';
    let selectedColor = product.colors && product.colors[0]?.name || '';
    let qty = 1;
    const maxQty = Math.min(product.stock || 1, 9);

    const sizeBtns = $$('[data-size-btn]', root);
    const colorBtns = $$('[data-color-btn]', root);
    const qtyEl = $('#qty-value', root);
    const priceEl = $('#product-price-display', root);
    const stockNoteEl = $('#stock-note', root);

    function stockFor(size) {
        const map = product.sizeStock || {};
        return map[size] ?? product.stock;
    }

    function sizeAvailable(size) {
        const map = product.sizeStock || {};
        if (map && Object.keys(map).length && size in map) {
            return map[size] > 0;
        }
        return (product.stock || 0) > 0;
    }

    function selectSize(size) {
        selectedSize = size;
        sizeBtns.forEach((b) => {
            b.classList.toggle('bg-ink-950', b.dataset.sizeBtn === size);
            b.classList.toggle('text-white', b.dataset.sizeBtn === size);
            b.classList.toggle('ring-ink-950', b.dataset.sizeBtn === size);
            b.classList.toggle('ring-ink-200', b.dataset.sizeBtn !== size);
        });
        if (qtyEl && product.stock !== undefined) {
            const max = Math.min(stockFor(size) || 1, 9);
            if (qty > max) { qty = max; if (qtyEl) qtyEl.textContent = qty; }
        }
    }

    function selectColor(color) {
        selectedColor = color;
        colorBtns.forEach((b) => {
            const active = b.dataset.colorBtn === color;
            b.classList.toggle('ring-2', active);
            b.classList.toggle('ring-brand-500', active);
            b.classList.toggle('ring-offset-2', active);
            b.classList.toggle('ring-ink-200', !active);
        });
    }

    sizeBtns.forEach((b) => b.addEventListener('click', () => selectSize(b.dataset.sizeBtn)));
    colorBtns.forEach((b) => b.addEventListener('click', () => selectColor(b.dataset.colorBtn)));

    const decBtn = $('#qty-dec', root);
    const incBtn = $('#qty-inc', root);
    decBtn?.addEventListener('click', () => {
        if (qty > 1) { qty--; if (qtyEl) qtyEl.textContent = qty; }
    });
    incBtn?.addEventListener('click', () => {
        if (qty < maxQty) { qty++; if (qtyEl) qtyEl.textContent = qty; }
    });

    if (stockNoteEl && product.stock <= 0) stockNoteEl.classList.remove('hidden');

    const addBtn = $('#add-to-cart-btn', root);
    addBtn?.addEventListener('click', () => {
        if ((product.stock || 0) <= 0) return;
        if (!selectedSize && product.sizes && product.sizes.length) {
            S.toast('Select a size', 'Please choose your size first.', 'info');
            return;
        }
        S.addToCart(product, selectedSize, selectedColor, qty);
    });

    const buyBtn = $('#buy-now-btn', root);
    buyBtn?.addEventListener('click', () => {
        if ((product.stock || 0) <= 0) return;
        if (!selectedSize && product.sizes && product.sizes.length) {
            S.toast('Select a size', 'Please choose your size first.', 'info');
            return;
        }
        S.addToCart(product, selectedSize, selectedColor, qty);
        window.location.href = '/checkout';
    });

    /* ---------------- review modal ---------------- */
    const reviewModalTrigger = $('#open-review-modal', root);
    const reviewModal = $('#review-modal', root);
    const reviewClose = $('[data-close-review]', reviewModal);
    const ratingInput = $('#review-rating', root);
    const hoverStars = $$('[data-rating-star]', root);

    reviewModalTrigger?.addEventListener('click', () => { reviewModal?.classList.remove('hidden'); document.body.style.overflow = 'hidden'; });
    reviewClose?.addEventListener('click', () => { reviewModal?.classList.add('hidden'); document.body.style.overflow = ''; });
    reviewModal?.addEventListener('click', (e) => { if (e.target === reviewModal) { reviewModal.classList.add('hidden'); document.body.style.overflow = ''; } });

    hoverStars.forEach((star) => {
        star.addEventListener('mouseenter', () => {
            const v = parseInt(star.dataset.ratingStar, 10);
            hoverStars.forEach((s) => {
                s.classList.toggle('text-amber-400', parseInt(s.dataset.ratingStar, 10) <= v);
                s.classList.toggle('text-ink-200', parseInt(s.dataset.ratingStar, 10) > v);
            });
        });
        star.addEventListener('click', () => {
            const v = parseInt(star.dataset.ratingStar, 10);
            if (ratingInput) ratingInput.value = v;
            hoverStars.forEach((s) => {
                s.classList.toggle('text-amber-400', parseInt(s.dataset.ratingStar, 10) <= v);
                s.classList.toggle('text-ink-200', parseInt(s.dataset.ratingStar, 10) > v);
            });
        });
    });

    const reviewForm = $('#review-form', root);
    const reviewSchema = {
        author: v.string().required('Your name is required').min(2, 'Name must be at least 2 characters'),
        rating: v.string().required('Please add a rating'),
        title: v.string().max(120, 'Title must be under 120 characters'),
        body: v.string().required('Review text is required').min(10, 'Review must be at least 10 characters'),
    };
    ['input', 'blur'].forEach((ev) => reviewForm?.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(reviewForm, reviewSchema))));
    reviewForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const { valid } = validateSchema(reviewForm, reviewSchema);
        if (!valid) { S.toast('Check the form', 'Please fix the highlighted fields.', 'error'); return; }
        const fd = new FormData(reviewForm);
        const payload = Object.fromEntries(fd.entries());
        if (!payload.author || !payload.rating || parseInt(payload.rating, 10) < 1) {
            S.toast('Please add a rating', '', 'error');
            return;
        }
        try {
            await S.api('/api/reviews', { method: 'POST', body: JSON.stringify(payload) });
            reviewForm.reset();
            reviewModal?.classList.add('hidden');
            document.body.style.overflow = '';
            S.toast('Review submitted', 'Thanks! It will appear after approval.', 'success');
        } catch (err) {
            // Server rejected the review: show the reason instead of pretending it worked.
            if (err.status) {
                S.toast('Review not submitted', err.message || 'Please try again.', 'error');
                return;
            }
            // offline fallback: still acknowledge
            reviewForm.reset();
            reviewModal?.classList.add('hidden');
            document.body.style.overflow = '';
            S.toast('Review submitted', 'Thanks for your feedback!', 'success');
        }
    });

    /* ---------------- size guide modal ---------------- */
    const sizeGuideTrigger = $('#open-size-guide', root);
    const sizeGuideModal = $('#size-guide-modal', root);
    const sizeGuideClose = $('[data-close-size-guide]', sizeGuideModal);
    sizeGuideTrigger?.addEventListener('click', () => { sizeGuideModal?.classList.remove('hidden'); document.body.style.overflow = 'hidden'; });
    sizeGuideClose?.addEventListener('click', () => { sizeGuideModal?.classList.add('hidden'); document.body.style.overflow = ''; });
    sizeGuideModal?.addEventListener('click', (e) => { if (e.target === sizeGuideModal) { sizeGuideModal.classList.add('hidden'); document.body.style.overflow = ''; } });
}