import { $$, $, fmt, price } from './app';

/* ---------------- Hero slider (fade + autoplay + pagination) ---------------- */
export function initHeroSlider(root = document) {
    const el = $('[data-hero-slider]', root);
    if (!el) return;
    const slides = $$('[data-hero-slide]', el);
    if (!slides.length) return;
    const autoplay = el.dataset.autoplay !== 'false';
    const interval = parseInt(el.dataset.autoplaySpeed || '6000', 10);
    let current = 0;
    let timer = null;

    const dotsWrap = $('[data-hero-dots]', el) || document.createElement('div');
    if (!$('[data-hero-dots]', el)) {
        dotsWrap.dataset.heroDots = '';
        dotsWrap.className = 'absolute bottom-6 left-1/2 -translate-x-1/2 flex items-center gap-2 z-10';
        el.appendChild(dotsWrap);
    }
    dotsWrap.innerHTML = slides.map((_, i) => `<button class="swiper-pagination-bullet${i === 0 ? ' swiper-pagination-bullet-active' : ''}" data-dot="${i}" aria-label="Go to slide ${i + 1}"></button>`).join('');

    function show(index, immediate = false) {
        current = (index + slides.length) % slides.length;
        slides.forEach((s, i) => {
            const active = i === current;
            s.style.transition = immediate ? 'none' : 'opacity 0.8s ease, transform 0.8s ease';
            s.style.opacity = active ? '1' : '0';
            s.style.transform = active ? 'translateY(0)' : 'translateY(10px)';
            s.style.pointerEvents = active ? 'auto' : 'none';
            s.style.zIndex = active ? '2' : '1';
        });
        slides[current].setAttribute('aria-hidden', 'false');
        $$('[data-dot]', dotsWrap).forEach((d, i) => {
            d.classList.toggle('swiper-pagination-bullet-active', i === current);
        });
    }

    function next() { show(current + 1); }
    function prev() { show(current - 1); }

    function start() {
        if (!autoplay) return;
        stop();
        timer = setInterval(next, interval);
    }
    function stop() { if (timer) clearInterval(timer); timer = null; }

    dotsWrap.addEventListener('click', (e) => {
        const dot = e.target.closest('[data-dot]');
        if (!dot) return;
        show(parseInt(dot.dataset.dot, 10));
        start();
    });

    const prevBtn = $('[data-hero-prev]', el);
    const nextBtn = $('[data-hero-next]', el);
    if (prevBtn) prevBtn.addEventListener('click', () => { prev(); start(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { next(); start(); });

    el.addEventListener('mouseenter', stop);
    el.addEventListener('mouseleave', start);

    // precache first image while showing skeleton
    const firstImg = $('img', slides[0]);
    if (firstImg) {
        firstImg.addEventListener('load', () => {
            slides[0].classList.remove('rilito-skeleton');
        }, { once: true });
    }

    show(0, true);
    start();
}

/* ---------------- Generic horizontal product scroller ---------------- */
export function initScrollers(root = document) {
    $$('[data-scroller]', root).forEach((wrap) => {
        const track = $('[data-scroller-track]', wrap);
        if (!track) return;

        const prevBtn = $('[data-scroller-prev]', wrap);
        const nextBtn = $('[data-scroller-next]', wrap);

        function scrollBy(dir) {
            const amount = (track.clientWidth || 600) * 0.85;
            track.scrollBy({ left: dir * amount, behavior: 'smooth' });
        }

        if (prevBtn) prevBtn.addEventListener('click', () => scrollBy(-1));
        if (nextBtn) nextBtn.addEventListener('click', () => scrollBy(1));

        // native touch/passive scroll; helper to update arrow states
        const updateArrows = () => {
            const max = track.scrollWidth - track.clientWidth;
            if (prevBtn) prevBtn.disabled = track.scrollLeft <= 2;
            if (nextBtn) nextBtn.disabled = track.scrollLeft >= max - 2;
        };
        track.addEventListener('scroll', updateArrows, { passive: true });
        window.addEventListener('resize', updateArrows);
        updateArrows();
    });
}

/* ---------------- Product gallery (main + thumbs) ---------------- */
export function initGallery(root = document) {
    const main = $('[data-gallery-main]', root);
    const thumbs = $$('[data-gallery-thumb]', root);
    const info = $('[data-gallery-sizes]', root);
    if (!main || !info) return;
    const images = JSON.parse(info.dataset.gallerySizes || '[]');

    function setImage(src, index) {
        const img = main.querySelector('img');
        if (img) img.src = src;
        thumbs.forEach((t, i) => {
            t.classList.toggle('ring-brand-500', index === i);
            t.classList.toggle('ring-ink-200', index !== i);
        });
    }

    thumbs.forEach((t, i) => {
        t.addEventListener('click', () => {
            const src = t.dataset.thumb || images[i] || '';
            if (src) setImage(src, i);
        });
    });

    // prev/next arrows
    let idx = 0;
    const nextBtn = $('[data-gallery-next]', root);
    const prevBtn = $('[data-gallery-prev]', root);
    const n = images.length;
    function step(dir) {
        if (!n) return;
        idx = (idx + dir + n) % n;
        setImage(images[idx], idx);
    }
    if (nextBtn) nextBtn.addEventListener('click', () => step(1));
    if (prevBtn) prevBtn.addEventListener('click', () => step(-1));
}