import { $, $$, fmt, price, esc } from './app';
import { validateSchema, v } from './validation';

const AUTH = 'Bearer ' + (window.__RILITO_ADMIN_TOKEN__ || '');
function csrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}
function headers() { return { 'X-CSRF-TOKEN': csrfToken(), 'Authorization': AUTH }; }

async function api(path, opts = {}) {
    const isForm = opts.body instanceof FormData;
    const hdrs = { ...headers(), ...(opts.headers || {}) };
    if (!isForm) hdrs['Content-Type'] = 'application/json';
    const res = await fetch(path, { ...opts, headers: hdrs });
    if (res.status === 401) {
        window.location.href = '/admin/login';
        throw new Error('Unauthorized');
    }
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || 'Request failed');
    return data;
}

function toast(msg, type = 'success') {
    const el = document.createElement('div');
    el.className = 'fixed bottom-6 right-6 z-[200] rounded-xl px-5 py-3 text-sm font-semibold shadow-xl text-white animate-fade-in ' + (type === 'success' ? 'bg-emerald-600' : 'bg-brand-600');
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .3s'; setTimeout(() => el.remove(), 350); }, 2800);
}

function statusBadge(status) {
    const tone = { 'Order Placed': 'bg-ink-100 text-ink-700', 'Confirmed': 'bg-blue-50 text-blue-700', 'Shipped': 'bg-amber-50 text-amber-700', 'Out for Delivery': 'bg-brand-50 text-brand-700', 'Delivered': 'bg-emerald-50 text-emerald-700', 'Cancelled': 'bg-brand-50 text-brand-700', 'pending': 'bg-amber-50 text-amber-700', 'approved': 'bg-emerald-50 text-emerald-700', 'rejected': 'bg-brand-50 text-brand-700' }[status] || 'bg-ink-100 text-ink-700';
    return `<span class="rounded-full ${tone} text-[11px] font-bold px-3 py-1">${esc(status)}</span>`;
}

function animateValue(el, to, prefix = '৳') {
    const from = 0, dur = 700, start = performance.now();
    function tick(now) {
        const p = Math.min(1, (now - start) / dur);
        el.textContent = prefix + Math.round(to * (1 - Math.pow(1 - p, 3))).toLocaleString('en-US');
        if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
}

/* ================= DASHBOARD ================= */
export function initDashboard() {
    const root = $('#admin-dashboard');
    if (!root) return;
    const chartEl = $('#sales-chart');

    if (chartEl) {
        import('https://esm.sh/echarts@5').then((echarts) => {
            const chart = echarts.init(chartEl);
            window.__CHART__ = chart;
            chart.setOption({
                grid: { left: 16, right: 16, top: 24, bottom: 8, containLabel: true },
                tooltip: { trigger: 'axis', valueFormatter: (v) => '৳' + Number(v).toLocaleString('en-US') },
                xAxis: { type: 'category', data: [], axisLine: { lineStyle: { color: '#e7e5e4' } }, axisLabel: { color: '#a8a29e', fontSize: 11 } },
                yAxis: { type: 'value', splitLine: { lineStyle: { color: '#f5f4f3' } }, axisLabel: { color: '#a8a29e', fontSize: 11 } },
                series: [{ type: 'line', data: [], smooth: true, symbol: 'none', lineStyle: { width: 3, color: '#c28b2c' }, areaStyle: { color: { type: 'linear', x: 0, y: 0, x2: 0, y2: 1, colorStops: [{ offset: 0, color: 'rgba(194,139,44,0.22)' }, { offset: 1, color: 'rgba(194,139,44,0)' }] } } }],
            });
            window.addEventListener('resize', () => chart.resize());
        }).catch(() => {});
    }

    api('/admin/api/dashboard').then((data) => {
        const stats = data.stats || {};
        $('#stat-orders') && ($('#stat-orders').textContent = Number(stats.orders || 0).toLocaleString('en-US'));
        $('#stat-revenue') && animateValue($('#stat-revenue'), Number(stats.revenue || 0), '৳');
        $('#stat-products') && ($('#stat-products').textContent = Number(stats.products || 0).toLocaleString('en-US'));
        $('#stat-coupons') && ($('#stat-coupons').textContent = Number(stats.coupons || 0).toLocaleString('en-US'));
        $('#stat-lowstock') && ($('#stat-lowstock').textContent = Number(stats.lowStock || 0).toLocaleString('en-US'));
        $('#stat-outofstock') && ($('#stat-outofstock').textContent = Number(stats.outOfStock || 0).toLocaleString('en-US'));

        const orders = data.recentOrders || [];
        const days = [], sales = [];
        for (let i = 6; i >= 0; i--) {
            const d = new Date(); d.setDate(d.getDate() - i);
            days.push(d.toLocaleDateString('en', { weekday: 'short', month: 'short', day: 'numeric' }));
            sales.push(orders.filter((o) => (o.date || '').slice(0, 10) === d.toISOString().slice(0, 10)).reduce((s, o) => s + Number(o.total || 0), 0));
        }
        if (window.__CHART__) window.__CHART__.setOption({ xAxis: { data: days }, series: [{ data: sales }] });

        const recent = $('#admin-recent');
        if (recent) recent.innerHTML = orders.length ? orders.map((o) => `
          <a href="/admin/orders" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-ink-50 rounded-xl transition-colors">
            <div class="min-w-0"><p class="font-mono font-bold text-xs">${esc(o.id)}</p><p class="text-xs text-ink-400 mt-0.5">${esc(o.name)} · ${esc((o.date || '').slice(0, 10))}</p></div>
            <div class="text-right shrink-0"><p class="font-bold text-sm">৳${fmt(o.total)}</p><span class="inline-block rounded-full bg-ink-100 text-ink-600 text-[10px] font-bold px-2 py-0.5 mt-1">${esc(o.status)}</span></div>
          </a>`).join('') : `<p class="text-sm text-ink-400 p-4">No orders yet.</p>`;

        const stock = $('#admin-stock');
        if (stock) stock.innerHTML = (data.stockAlerts || []).length ? (data.stockAlerts || []).map((p) => `
          <a href="/admin/inventory" class="flex items-center gap-3 px-4 py-3 hover:bg-ink-50 rounded-xl transition-colors">
            <img src="${esc((p.images && p.images[0]) || '')}" class="w-10 h-12 rounded-lg object-cover bg-ink-100" alt="">
            <div class="flex-1 min-w-0"><p class="text-sm font-semibold truncate">${esc(p.name)}</p><p class="text-xs text-ink-400 capitalize">${esc(p.category)}</p></div>
            <span class="text-xs font-bold ${Number(p.stock) <= 0 ? 'text-brand-600' : 'text-amber-600'}">${p.stock} left</span>
          </a>`).join('') : `<p class="text-sm text-ink-400 p-4">All stocked up.</p>`;

        const top = $('#admin-top-selling');
        if (top) top.innerHTML = (data.topSelling || []).length ? (data.topSelling || []).map((p, i) => `
          <a href="/admin/products/edit?id=${encodeURIComponent(p.id || p.pid)}" class="flex items-center gap-3 px-4 py-3 hover:bg-ink-50 rounded-xl transition-colors">
            <span class="w-6 text-center font-display font-black text-ink-300">${i + 1}</span>
            <img src="${esc((p.images && p.images[0]) || '')}" class="w-10 h-12 rounded-lg object-cover bg-ink-100" alt="">
            <div class="flex-1 min-w-0"><p class="text-sm font-semibold truncate">${esc(p.name)}</p><p class="text-xs text-ink-400">৳${fmt(p.salePrice ?? p.price)}</p></div>
            <span class="text-xs font-bold text-ink-600">${p.unitsSold} sold</span>
          </a>`).join('') : `<p class="text-sm text-ink-400 p-4">No sales yet.</p>`;
    }).catch(() => {});
}

/* ================= PRODUCTS ================= */
let adminProducts = [];
export function loadAdminProducts() {
    const tbody = $('#admin-products-body');
    if (!tbody) return;
    api('/admin/api/products').then((d) => {
        const rows = d.products || [];
        adminProducts = rows;
        tbody.innerHTML = rows.length ? rows.map((p) => `
          <tr data-row class="border-b border-ink-200/60 hover:bg-ink-50/50 transition-colors align-middle">
            <td class="py-3 px-4"><div class="flex items-center gap-3"><img src="${esc((p.images && p.images[0]) || '')}" class="w-11 h-14 rounded-lg object-cover bg-ink-100" alt=""><div class="min-w-0"><p class="font-semibold text-sm truncate max-w-[220px]">${esc(p.name)}</p><p class="text-xs text-ink-400 font-mono">${esc(p.sku)}</p></div></div></td>
            <td class="py-3 px-4 text-sm capitalize whitespace-nowrap">${esc(p.category)}</td>
            <td class="py-3 px-4 text-sm font-bold whitespace-nowrap">৳${fmt(p.salePrice ?? p.price)}${p.salePrice ? `<span class="text-ink-400 line-through text-xs ml-1">৳${fmt(p.price)}</span>` : ''}</td>
            <td class="py-3 px-4"><span class="${Number(p.stock) <= 5 ? 'text-brand-600 font-bold' : 'text-ink-500'} text-sm">${p.stock}</span></td>
            <td class="py-3 px-4 whitespace-nowrap">${p.rating ? `<span class="text-xs font-bold text-amber-500">★ ${p.rating}</span>` : '<span class="text-xs text-ink-300">—</span>'}</td>
            <td class="py-3 px-4"><button data-toggle-featured="${esc(p.id)}" data-on="${p.featured ? '1' : '0'}" class="rounded-full px-3 py-1.5 text-[11px] font-bold ${p.featured ? 'bg-brand-500 text-white' : 'bg-ink-100 text-ink-600'}">${p.featured ? '★ Featured' : '☆ Not Featured'}</button></td>
            <td class="py-3 px-4 text-right whitespace-nowrap">
              <a href="/admin/products/edit?id=${encodeURIComponent(p.id)}" class="inline-block rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</a>
              <button data-delete-product="${esc(p.id)}" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
            </td>
          </tr>`).join('') : `<tr><td colspan="7" class="py-16 text-center text-sm text-ink-400">No products yet. <a href="/admin/products/new" class="text-brand-600 font-bold">Add your first product →</a></td></tr>`;
    }).catch(() => {});
}

export function initAdminProducts() {
    loadAdminProducts();
    const table = $('#admin-products-table');
    if (!table) return;
    table.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-product]');
        if (del) {
            if (!confirm('Delete this product?')) return;
            try { await api('/admin/api/products/' + del.dataset.deleteProduct, { method: 'DELETE' }); del.closest('tr').remove(); toast('Product deleted'); } catch (err) { toast(err.message, 'err'); }
            return;
        }
        const featured = e.target.closest('[data-toggle-featured]');
        if (featured) {
            const id = featured.dataset.toggleFeatured;
            const next = featured.dataset.on !== '1';
            const p = adminProducts.find((x) => x.id === id || x.pid === id);
            try {
                await api('/admin/api/products/' + id, { method: 'POST', body: JSON.stringify({ ...(p || {}), featured: next ? 1 : 0 }) });
                featured.dataset.on = next ? '1' : '0';
                featured.classList.toggle('bg-brand-500', next); featured.classList.toggle('text-white', next);
                featured.classList.toggle('bg-ink-100', !next); featured.classList.toggle('text-ink-600', !next);
                featured.textContent = next ? '★ Featured' : '☆ Not Featured';
                toast(next ? 'Added to featured' : 'Removed from featured');
            } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= PRODUCT FORM ================= */
function slugify(str) {
    return (str || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}

export function initProductForm() {
    const form = $('#admin-product-form');
    if (!form) return;
    const id = new URLSearchParams(location.search).get('id');
    const nameInput = form.elements['name'];
    const slugInput = form.elements['slug'];
    const skuInput = form.elements['sku'];
    const categoryInput = form.elements['category'];

    const productSchema = {
        name: v.string().required('Name is required').min(2, 'Name must be at least 2 characters'),
        category: v.string().required('Category is required').min(2, 'Category must be at least 2 characters'),
        price: v.number().required('Price is required').minValue(0, 'Price must be 0 or more'),
        salePrice: v.number().minValue(0, 'Sale price must be 0 or more'),
        stock: v.number().required('Stock is required').minValue(0, 'Stock must be 0 or more'),
        lowStockThreshold: v.number().minValue(1, 'Threshold must be at least 1'),
        description: v.string().min(10, 'Description must be at least 10 characters'),
        sizeGuideImage: v.string().url('Enter a valid URL or leave blank'),
    };

    // real-time validation
    ['input', 'blur'].forEach((ev) => form.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(form, productSchema))));

    /* ---- image manager ---- */
    const imagesList = $('#images-list', form);
    const addImageBtn = $('#add-image-btn', form);
    if (!imagesList) return;

    let autoSlug = true; // auto-generate slug until a manual override is saved
    let autoSku = true;

    function syncSlug() {
        if (autoSlug) slugInput.value = slugify(nameInput.value);
    }
    function syncSku() {
        if (autoSku) {
            const cat = (categoryInput.value || '').trim();
            const prefix = 'RIL-' + (slugify(cat).replace(/-/g, '').slice(0, 4).toUpperCase() || 'GEN');
            skuInput.value = prefix + '-001';
        }
    }
    nameInput.addEventListener('input', syncSlug);
    categoryInput.addEventListener('input', syncSku);
    slugInput.addEventListener('input', () => { autoSlug = false; });
    skuInput.addEventListener('input', () => { autoSku = false; });

    function rowHtml(url) {
        return `
          <div class="rounded-xl ring-1 ring-ink-200 bg-white p-3" data-image-row>
            <div class="flex items-end gap-2">
              <div class="flex-1">
                <span class="text-[11px] font-bold text-ink-400">Image URL</span>
                <input type="url" data-image-url class="w-full rounded-lg bg-ink-50 ring-1 ring-ink-200 px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-brand-500" placeholder="https://…  (or upload below)">
              </div>
              <span class="text-[11px] font-bold text-ink-400 pb-2">or</span>
              <label class="shrink-0 rounded-lg bg-ink-950 text-white text-xs font-bold px-3 py-2 cursor-pointer hover:bg-ink-800">
                Upload
                <input type="file" accept="image/*" data-image-file class="hidden">
              </label>
              <button type="button" data-remove-image class="shrink-0 rounded-lg ring-1 ring-ink-200 px-2.5 py-2 text-xs font-bold text-ink-400 hover:text-brand-600 hover:ring-brand-400">✕</button>
            </div>
            <img data-image-preview class="mt-2 h-20 w-16 rounded-lg object-cover bg-ink-100 hidden" alt="">
            <p data-image-status class="text-[11px] text-ink-400 font-semibold mt-1"></p>
          </div>`;
    }

    function addImageRow(url = '') {
        const div = document.createElement('div');
        div.innerHTML = rowHtml(url).trim();
        const row = div.firstElementChild;
        imagesList.appendChild(row);
        const urlInput = row.querySelector('[data-image-url]');
        const fileInput = row.querySelector('[data-image-file]');
        const preview = row.querySelector('[data-image-preview]');
        const status = row.querySelector('[data-image-status]');

        if (url) { urlInput.value = url; showPreview(url); }

        function showPreview(src) {
            if (src) { preview.src = src; preview.classList.remove('hidden'); } else { preview.classList.add('hidden'); preview.removeAttribute('src'); }
        }

        // disable the other input when one is used
        urlInput.addEventListener('input', () => {
            if (urlInput.value.trim()) { fileInput.disabled = true; status.textContent = 'URL set — upload disabled.'; showPreview(urlInput.value.trim()); }
            else { fileInput.disabled = false; status.textContent = 'Choose a file or paste a URL.'; showPreview(''); }
        });
        fileInput.addEventListener('change', async () => {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) { status.textContent = 'File too large (max 5MB).'; return; }
            urlInput.disabled = true;
            status.textContent = 'Uploading…';
            const fd = new FormData();
            fd.append('image', file);
            try {
                const res = await api('/admin/api/products/upload', { method: 'POST', body: fd });
                urlInput.value = res.url;
                urlInput.disabled = false;
                fileInput.disabled = true;
                status.textContent = 'Uploaded — URL input disabled.';
                showPreview(res.url);
            } catch (err) {
                urlInput.disabled = false;
                fileInput.value = '';
                status.textContent = 'Upload failed: ' + err.message;
            }
        });

        row.querySelector('[data-remove-image]').addEventListener('click', () => row.remove());
    }

    $('#add-image-btn', form)?.addEventListener('click', () => addImageRow());
    addImageRow('');

    function gather() {
        const common = (single) => single.trim().split('\n').map(s => s.trim()).filter(Boolean);
        const images = Array.from(imagesList.querySelectorAll('[data-image-url]'))
            .map((i) => i.value.trim()).filter(Boolean);
        return {
            name: form.elements['name'].value,
            slug: form.elements['slug'].value,
            sku: form.elements['sku'].value,
            category: form.elements['category'].value,
            price: Number(form.elements['price'].value),
            salePrice: form.elements['salePrice'].value ? Number(form.elements['salePrice'].value) : null,
            stock: Number(form.elements['stock'].value || 0),
            lowStockThreshold: Number(form.elements['lowStockThreshold']?.value || 10),
            description: form.elements['description'].value,
            details: common(form.elements['details'].value),
            images,
            sizes: common(form.elements['sizes'].value),
            tags: common(form.elements['tags'].value),
            featured: form.elements['featured']?.checked === true,
            isNew: form.elements['isNew']?.checked === true,
            isBestSeller: form.elements['isBestSeller']?.checked === true,
            sizeGuideImage: form.elements['sizeGuideImage'].value || '',
        };
    }

    if (id) {
        api('/admin/api/products').then((d) => {
            const p = (d.products || []).find((x) => x.id === id || x.pid === id);
            if (!p) return toast('Product not found', 'err');
            form.elements['name'].value = p.name;
            form.elements['slug'].value = p.slug; autoSlug = false;
            form.elements['sku'].value = p.sku; autoSku = false;
            form.elements['category'].value = p.category;
            form.elements['price'].value = p.price;
            form.elements['salePrice'].value = p.salePrice ?? '';
            form.elements['stock'].value = p.stock;
            form.elements['lowStockThreshold'] && (form.elements['lowStockThreshold'].value = p.lowStockThreshold ?? 10);
            form.elements['description'].value = p.description || '';
            form.elements['details'].value = (p.details || []).join('\n');
            form.elements['sizes'].value = (p.sizes || []).join('\n');
            form.elements['tags'].value = (p.tags || []).join('\n');
            form.elements['sizeGuideImage'].value = p.sizeGuideImage || '';
            (p.images && p.images.length ? p.images : ['']).forEach((u) => addImageRow(u));
            if (form.elements['featured']) form.elements['featured'].checked = !!p.featured;
            if (form.elements['isNew']) form.elements['isNew'].checked = !!p.isNew;
            if (form.elements['isBestSeller']) form.elements['isBestSeller'].checked = !!p.isBestSeller;
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const { valid } = validateSchema(form, productSchema);
        if (!valid) { toast('Check the form', 'err'); return; }
        const btn = form.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
        try {
            const payload = gather();
            if (id) {
                await api('/admin/api/products/' + id, { method: 'POST', body: JSON.stringify(payload) });
            } else {
                await api('/admin/api/products', { method: 'POST', body: JSON.stringify(payload) });
            }
            toast('Product saved');
            setTimeout(() => { window.location.href = '/admin/products'; }, 700);
        } catch (err) { toast(err.message, 'err'); if (btn) { btn.disabled = false; btn.textContent = 'Save Product'; } }
    });
}

/* ================= CATEGORIES ================= */
export function loadAdminCategories() {
    const wrap = $('#admin-categories-list');
    if (!wrap) return;
    api('/admin/api/categories').then((d) => {
        const cats = d.categories || [];
        wrap.innerHTML = cats.length ? cats.map((c) => `
          <div data-row class="flex flex-col sm:flex-row sm:items-center gap-3 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <img src="${esc(c.image || '')}" class="w-14 h-14 rounded-xl object-cover bg-ink-100 shrink-0" alt="">
            <div class="flex-1 min-w-0">
              <p contenteditable="true" data-inline-edit="name" data-valid-url="/admin/api/categories/${esc(c.slug)}" class="font-bold outline-none focus:ring-1 focus:ring-brand-400 rounded px-1" spellcheck="false">${esc(c.name)}</p>
              <p contenteditable="true" data-inline-edit="tagline" data-valid-url="/admin/api/categories/${esc(c.slug)}" class="text-xs text-ink-400 outline-none focus:ring-1 focus:ring-brand-400 rounded px-1 mt-0.5" spellcheck="false">${esc(c.tagline || '')}</p>
              <p class="text-xs text-ink-300 mt-1">${c.count} product${c.count === 1 ? '' : 's'} · <span class="font-mono">${esc(c.slug)}</span> · Press Enter to save edits</p>
            </div>
            <a href="/products?category=${encodeURIComponent(c.slug)}" target="_blank" class="text-xs font-bold text-ink-400 hover:text-brand-600 shrink-0">View →</a>
            <button data-delete-category="${esc(c.slug)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400 shrink-0">Delete</button>
          </div>`).join('') : `<p class="text-sm text-ink-400 py-10 text-center">No categories yet.</p>`;
    }).catch(() => {});
}

export function initAdminCategories() {
    loadAdminCategories();
    const form = $('#category-add-form');
    const schema = {
        name: v.string().required('Name is required').min(2, 'Name must be at least 2 characters'),
        tagline: v.string().max(60, 'Tagline must be under 60 characters'),
    };
    ['input', 'blur'].forEach((ev) => form?.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(form, schema))));
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const { valid } = validateSchema(form, schema);
        if (!valid) return;
        const payload = { name: form.elements.name.value.trim(), slug: form.elements.slug.value.trim().toLowerCase().replace(/\s+/g, '-'), tagline: form.elements.tagline.value.trim() };
        try { await api('/admin/api/categories', { method: 'POST', body: JSON.stringify(payload) }); form.reset(); toast('Category added'); loadAdminCategories(); } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= COUPONS ================= */
export function loadAdminCoupons() {
    const wrap = $('#admin-coupon-list');
    if (!wrap) return;
    api('/admin/api/coupons').then((d) => {
        const coupons = d.coupons || [];
        wrap.innerHTML = coupons.length ? coupons.map((c) => `
          <div data-row class="flex flex-col sm:flex-row sm:items-center gap-3 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0">
              <p class="font-mono font-black text-sm">${esc(c.code)}</p>
              <p class="text-xs text-ink-400 mt-0.5">${c.type === 'percent' ? c.value + '% off' : '৳' + fmt(c.value) + ' off'}</p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
              <button data-toggle-switch="/admin/api/coupons/${esc(c.code)}" data-on="${c.active ? '1' : '0'}" class="relative w-11 h-6 rounded-full ${c.active ? 'bg-brand-500' : 'bg-ink-200'} transition-colors" aria-label="Toggle">
                <span class="toggle-knob absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow ${c.active ? 'translate-x-5' : ''} transition-transform"></span>
              </button>
              <a href="/admin/coupons/edit?code=${encodeURIComponent(c.code)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</a>
              <button data-delete-coupon="${esc(c.code)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
            </div>
          </div>`).join('') : `<p class="text-sm text-ink-400 py-10 text-center">No coupons yet.</p>`;
    }).catch(() => {});
}

export function initAdminCoupons() {
    loadAdminCoupons();
    const form = $('#coupon-add-form');
    const schema = {
        code: v.string().required('Code is required').min(3, 'Code must be at least 3 characters').regex(/^[a-z0-9-]+$/i, 'Use only letters, numbers, dashes'),
        value: v.number().required('Value is required').minValue(1, 'Value must be at least 1'),
    };
    ['input', 'blur'].forEach((ev) => form?.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(form, schema))));
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const { valid } = validateSchema(form, schema);
        if (!valid) return;
        const payload = { code: form.elements.code.value.trim().toUpperCase(), type: form.elements.type.value, value: Number(form.elements.value.value), active: true };
        try { await api('/admin/api/coupons', { method: 'POST', body: JSON.stringify(payload) }); form.reset(); toast('Coupon created'); loadAdminCoupons(); } catch (err) { toast(err.message, 'err'); }
    });
}

export function initCouponForm() {
    const form = $('#admin-coupon-form');
    if (!form) return;
    const schema = {
        code: v.string().required('Code is required').min(3, 'Code must be at least 3 characters').regex(/^[a-z0-9-]+$/i, 'Use only letters, numbers, dashes'),
        value: v.number().required('Value is required').minValue(1, 'Value must be at least 1'),
    };
    ['input', 'blur'].forEach((ev) => form.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(form, schema))));
    const code = new URLSearchParams(location.search).get('code');
    if (code) {
        form.elements.code.value = code;
        api('/admin/api/coupons').then((d) => {
            const c = (d.coupons || []).find((x) => x.code === code);
            if (c) {
                form.elements.code.value = c.code;
                form.elements.type.value = c.type;
                form.elements.value.value = c.value;
                form.elements.createdAt && (form.elements.createdAt.value = c.createdAt || '');
            }
        });
    }
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const { valid } = validateSchema(form, schema);
        if (!valid) return;
        const payload = { code: form.elements.code.value.trim().toUpperCase(), type: form.elements.type.value, value: Number(form.elements.value.value) };
        try {
            if (code) await api('/admin/api/coupons/' + code, { method: 'POST', body: JSON.stringify(payload) });
            else await api('/admin/api/coupons', { method: 'POST', body: JSON.stringify(payload) });
            toast('Coupon saved');
            setTimeout(() => { window.location.href = '/admin/coupons'; }, 700);
        } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= ORDERS ================= */
export function loadAdminOrders() {
    const tbody = $('#admin-orders-body');
    if (!tbody) return;
    api('/admin/api/orders').then((d) => {
        const orders = d.orders || [];
        tbody.innerHTML = orders.length ? orders.map((o) => `
          <tr data-row="${esc(o.status)}" class="border-b border-ink-200/60 hover:bg-ink-50/50 transition-colors align-middle">
            <td class="py-3 px-4"><p class="font-mono font-bold text-xs">${esc(o.id)}</p><p class="text-xs text-ink-400 mt-0.5">${esc((o.date || '').slice(0, 16).replace('T', ' '))}</p></td>
            <td class="py-3 px-4"><p class="text-sm font-semibold">${esc(o.name)}</p><p class="text-xs text-ink-400 font-mono">${esc(o.phone)}</p></td>
            <td class="py-3 px-4 text-sm max-w-[200px] truncate">${esc(o.address)}, ${esc(o.city)}</td>
            <td class="py-3 px-4 text-sm">${o.items.length} item${o.items.length === 1 ? '' : 's'}</td>
            <td class="py-3 px-4 font-bold whitespace-nowrap">৳${fmt(o.total)}</td>
            <td class="py-3 px-4">${statusBadge(o.status)}</td>
            <td class="py-3 px-4"><select data-status-update="${esc(o.id)}" class="rounded-lg bg-white ring-1 ring-ink-200 px-2 py-1.5 text-xs font-semibold outline-none focus:ring-2 focus:ring-brand-500">
              ${(window.__ORDER_STATUS_STEPS__ || []).map((s) => `<option value="${esc(s)}" ${o.status === s ? 'selected' : ''}>${esc(s)}</option>`).join('')}
            </select></td>
          </tr>`).join('') : `<tr><td colspan="7" class="py-16 text-center text-sm text-ink-400">No orders yet.</td></tr>`;
    }).catch(() => {});
}

export function initAdminOrders() {
    loadAdminOrders();
    const table = $('#admin-orders-table');
    const statusSel = $('#order-status-select');
    if (!table) return;

    table.addEventListener('click', async (e) => {
        const select = e.target.closest('[data-status-update]');
        if (select) {
            const orderId = select.dataset.statusUpdate;
            try { await api('/admin/api/orders/' + orderId, { method: 'POST', body: JSON.stringify({ status: select.value }) }); toast(`Order ${orderId} → ${select.value}`); } catch (err) { toast(err.message, 'err'); }
        }
    });

    statusSel?.addEventListener('change', () => {
        table.querySelectorAll('[data-row]').forEach((row) => {
            const showAll = statusSel.value === 'all';
            row.classList.toggle('hidden', !showAll && row.dataset.row !== statusSel.value);
        });
    });
}

/* ================= ADMIN TRACK ORDER ================= */
export function initAdminTrack() {
    const root = $('#admin-track');
    if (!root) return;
    const sel = $('#track-order-select');
    const info = $('#track-order-info');
    const form = $('#track-update-form');
    const steps = window.__ORDER_STATUS_STEPS__ || [];

    api('/admin/api/orders').then((d) => {
        const orders = d.orders || [];
        sel.innerHTML = `<option value="">Select an order…</option>` + orders.map((o) => `<option value="${esc(o.id)}">${esc(o.id)} · ${esc(o.name)}</option>`).join('');
    });

    async function showOrder(id) {
        try {
            const res = await api('/admin/api/orders?q=' + encodeURIComponent(id));
            const o = (res.orders || []).find((x) => x.id === id);
            if (!o) return;
            info.classList.remove('hidden');
            info.querySelector('[data-f-id]').textContent = o.id;
            info.querySelector('[data-f-name]').textContent = o.name + ' · ' + o.phone;
            info.querySelector('[data-f-status]').innerHTML = statusBadge(o.status);
            form.elements.status.value = o.status || 'Order Placed';
            form.elements.courier.value = o.tracking?.courier || '';
            form.elements.trackingId.value = o.tracking?.trackingId || '';
            form.elements.note.value = o.tracking?.note || '';
            steps.forEach((s, i) => {
                const dot = info.querySelector(`[data-step-${i}]`);
                if (dot) {
                    const done = steps.indexOf(o.status) >= i;
                    dot.className = 'w-full h-2 rounded-full ' + (done ? 'bg-brand-500' : 'bg-ink-100');
                }
            });
            // timely check: since admin API has no ?q, use full list
        } catch (err) { toast(err.message, 'err'); }
    }

    sel.addEventListener('change', () => { if (sel.value) showOrder(sel.value); });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = sel.value;
        if (!id) return;
        const payload = { status: form.elements.status.value, tracking: { courier: form.elements.courier.value.trim(), trackingId: form.elements.trackingId.value.trim(), note: form.elements.note.value.trim() } };
        try { await api('/admin/api/orders/' + id, { method: 'POST', body: JSON.stringify(payload) }); toast('Order updated'); showOrder(id); } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= USERS ================= */
export function loadAdminUsers() {
    const tbody = $('#admin-users-body');
    if (!tbody) return;
    api('/admin/api/users').then((d) => {
        const users = d.users || [];
        tbody.innerHTML = users.length ? users.map((u) => `
          <tr data-row class="border-b border-ink-200/60 hover:bg-ink-50/50 transition-colors align-middle">
            <td class="py-3 px-4 text-sm"><p class="font-semibold">${esc(u.name)}</p><p class="text-xs text-ink-400">${esc((u.createdAt || '').slice(0, 10))}</p></td>
            <td class="py-3 px-4 text-sm">${esc(u.email)}</td>
            <td class="py-3 px-4 text-sm font-mono whitespace-nowrap">${esc(u.phone)}</td>
            <td class="py-3 px-4 text-sm max-w-[200px] truncate">${esc(u.address)}, ${esc(u.city)}</td>
            <td class="py-3 px-4 text-right"><button data-delete-user="${u.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button></td>
          </tr>`).join('') : `<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No customers yet.</td></tr>`;
    }).catch(() => {});
}

export function initAdminUsers() {
    loadAdminUsers();
    const table = $('#admin-users-table');
    table?.addEventListener('click', async (e) => {
        const el = e.target.closest('[data-delete-user]');
        if (!el) return;
        if (!confirm('Delete this customer?')) return;
        try { await api('/admin/api/users/' + el.dataset.deleteUser, { method: 'DELETE' }); el.closest('tr').remove(); toast('Customer deleted'); } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= REVIEWS ================= */
export function loadAdminReviews() {
    const wrap = $('#admin-reviews-list');
    if (!wrap) return;
    api('/admin/api/reviews?status=' + encodeURIComponent($('#review-status-select')?.value || '')).then((d) => {
        const reviews = d.reviews || [];
        wrap.innerHTML = reviews.length ? reviews.map((r) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-full bg-ink-100 text-ink-700 flex items-center justify-center text-xs font-black">${esc((r.author || '?').slice(0, 1).toUpperCase())}</span>
                <div><p class="font-bold text-sm">${esc(r.author)}</p><p class="text-xs text-ink-400">${esc(r.productName)} · ${esc(r.date)}</p></div>
              </div>
              <div class="flex items-center gap-2">
                ${r.status !== 'approved' ? `<button data-approve-review="${esc(r.id)}" class="rounded-full bg-emerald-50 text-emerald-700 px-3 py-1.5 text-[11px] font-bold hover:bg-emerald-100">Approve</button>` : ''}
                ${r.status !== 'approved' ? `<span data-review-badge class="rounded-full bg-amber-50 text-amber-700 px-3 py-1.5 text-[11px] font-bold">${esc(r.status)}</span>` : ''}
                <button data-delete-review="${esc(r.id)}" class="rounded-full bg-ink-100 text-ink-600 px-3 py-1.5 text-[11px] font-bold hover:text-brand-600">Delete</button>
              </div>
            </div>
            <div class="mt-3 flex text-amber-400 gap-0.5">
              ${[1,2,3,4,5].map((s) => `<svg class="w-3.5 h-3.5 ${s <= r.rating ? 'fill-current' : 'fill-ink-200'}" viewBox="0 0 20 20"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z"/></svg>`).join('')}
              ${r.verified ? '<span class="ml-2 rounded-full bg-sky-50 text-sky-700 px-2 py-0.5 text-[10px] font-bold">Verified</span>' : ''}
            </div>
            ${r.title ? `<h3 class="font-bold text-sm mt-2">${esc(r.title)}</h3>` : ''}
            <p class="text-sm text-ink-600 mt-1">${esc(r.body)}</p>
          </div>`).join('') : `<p class="text-sm text-ink-400 py-12 text-center">No reviews in this filter.</p>`;
    }).catch(() => {});
}

export function initAdminReviews() {
    loadAdminReviews();
    $('#review-status-select')?.addEventListener('change', loadAdminReviews);
    const wrap = $('#admin-reviews-list');
    wrap?.addEventListener('click', async (e) => {
        const approve = e.target.closest('[data-approve-review]');
        if (approve) {
            const id = approve.dataset.approveReview;
            try { await api('/admin/api/reviews/' + id, { method: 'POST', body: JSON.stringify({ status: 'approved' }) }); approve.closest('[data-row]').remove(); toast('Review approved'); } catch (err) { toast(err.message, 'err'); }
            return;
        }
        const del = e.target.closest('[data-delete-review]');
        if (del) {
            if (!confirm('Delete this review?')) return;
            try { await api('/admin/api/reviews/' + del.dataset.deleteReview, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= CONTACT ================= */
export function loadAdminContact() {
    const wrap = $('#admin-contact-list');
    if (!wrap) return;
    api('/admin/api/contact?read=' + encodeURIComponent($('#read-filter')?.value || '')).then((d) => {
        const queries = d.queries || [];
        wrap.innerHTML = queries.length ? queries.map((q) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5 ${q.read ? '' : 'bg-brand-50/40'}">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div><p class="font-bold text-sm">${esc(q.name)}</p><p class="text-xs text-ink-400">${esc(q.email)} · ${esc(q.phone)}</p></div>
              <div class="flex items-center gap-2">
                <span class="rounded-full bg-ink-100 text-ink-600 px-3 py-1 text-[11px] font-bold">${esc(q.subject)}</span>
                ${q.read ? '' : `<button data-mark-read="${q.id}" class="rounded-full bg-emerald-50 text-emerald-700 px-3 py-1.5 text-[11px] font-bold hover:bg-emerald-100">Mark Read</button>`}
              </div>
            </div>
            <p class="text-sm text-ink-600 mt-3 leading-relaxed">${esc(q.message)}</p>
            <p class="text-[11px] text-ink-300 mt-2">${esc((q.createdAt || q.date || '').slice(0, 16).replace('T', ' '))}</p>
          </div>`).join('') : `<p class="text-sm text-ink-400 py-12 text-center">No messages in this filter.</p>`;
    }).catch(() => {});
}

export function initAdminContact() {
    loadAdminContact();
    $('#read-filter')?.addEventListener('change', loadAdminContact);
    const wrap = $('#admin-contact-list');
    wrap?.addEventListener('click', async (e) => {
        const read = e.target.closest('[data-mark-read]');
        if (read) {
            const id = read.dataset.markRead;
            try { await api('/admin/api/contact/' + id, { method: 'POST', body: JSON.stringify({ read: 1 }) }); read.closest('[data-row]').classList.remove('bg-brand-50/40'); read.remove(); toast('Marked as read'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= DELETED ITEMS ================= */
export function loadAdminDeleted() {
    const wrap = $('#admin-deleted-list');
    if (!wrap) return;
    api('/admin/api/products?deleted=1').then((d) => {
        const products = d.products || [];
        wrap.innerHTML = products.length ? products.map((p) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <img src="${esc((p.images && p.images[0]) || '')}" class="w-12 h-14 rounded-lg object-cover bg-ink-100" alt="">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(p.name)}</p><p class="text-xs text-ink-400 font-mono">${esc(p.sku)}</p></div>
            <button data-restore-product="${esc(p.id)}" class="rounded-lg bg-emerald-50 text-emerald-700 px-4 py-2 text-xs font-bold hover:bg-emerald-100">Restore</button>
            <button data-perma-delete="${esc(p.pid || p.id)}" class="rounded-lg ring-1 ring-ink-200 px-4 py-2 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete Forever</button>
          </div>`).join('') : `<p class="text-sm text-ink-400 py-12 text-center">Nothing in the bin.</p>`;
    }).catch(() => {});
}

export function initAdminDeleted() {
    loadAdminDeleted();
    const wrap = $('#admin-deleted-list');
    wrap?.addEventListener('click', async (e) => {
        const restore = e.target.closest('[data-restore-product]');
        if (restore) {
            try { await api('/admin/api/products/' + restore.dataset.restoreProduct + '/restore', { method: 'POST' }); toast('Product restored'); restore.closest('[data-row]').remove(); } catch (err) { toast(err.message, 'err'); }
            return;
        }
        const perm = e.target.closest('[data-perma-delete]');
        if (perm) {
            if (!confirm('Permanently delete this product? This cannot be undone.')) return;
            try { await api('/admin/api/products/' + perm.dataset.permaDelete + '?permanent=1', { method: 'DELETE' }); perm.closest('[data-row]').remove(); toast('Deleted forever'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= HERO SLIDES ================= */
export function loadAdminHero() {
    const wrap = $('#admin-hero-list');
    if (!wrap) return;
    api('/admin/api/settings').then((d) => {
        const slides = (d.settings && d.settings.heroSlides) || [];
        wrap.innerHTML = slides.length ? slides.map((s, i) => `
          <div data-row class="flex flex-col sm:flex-row sm:items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <img src="${esc(s.image)}" class="w-24 h-16 rounded-xl object-cover bg-ink-100 shrink-0" alt="">
            <div class="flex-1 min-w-0">
              <p class="font-semibold text-sm">${esc(s.title)}</p>
              <p class="text-xs text-ink-400 mt-0.5">${esc(s.eyebrow)} · ${s.active ? 'Active' : 'Inactive'} · order ${s.order}</p>
            </div>
            <a href="/admin/hero-slides/edit?id=${encodeURIComponent(s.id)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400 shrink-0">Edit</a>
            <button data-delete-hero="${esc(s.id)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400 shrink-0">Delete</button>
          </div>`).join('') : `<p class="text-sm text-ink-400 py-12 text-center">No slides. <a href="/admin/hero-slides/new" class="text-brand-600 font-bold">Add one →</a></p>`;
    }).catch(() => {});
}

export function initAdminHero() {
    loadAdminHero();
    const wrap = $('#admin-hero-list');
    wrap?.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-hero]');
        if (!del) return;
        if (!confirm('Delete this slide?')) return;
        try {
            const current = await api('/admin/api/settings');
            const slides = (current.settings && current.settings.heroSlides) || [];
            await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ heroSlides: slides.filter((s) => s.id !== del.dataset.deleteHero) }) });
            del.closest('[data-row]').remove();
            toast('Slide deleted');
        } catch (err) { toast(err.message, 'err'); }
    });
}

export function initHeroSlideForm() {
    const form = $('#admin-hero-slide-form');
    if (!form) return;
    const id = new URLSearchParams(location.search).get('id');

    if (id) {
        api('/admin/api/settings').then((d) => {
            const slides = (d.settings && d.settings.heroSlides) || [];
            const s = slides.find((x) => x.id === id);
            if (!s) return toast('Slide not found', 'err');
            form.elements.id.value = s.id;
            form.elements.image.value = s.image || '';
            form.elements.eyebrow.value = s.eyebrow || '';
            form.elements.title.value = s.title || '';
            form.elements.subtitle.value = s.subtitle || '';
            form.elements.ctaHref.value = s.cta?.href || '';
            form.elements.ctaLabel.value = s.cta?.label || '';
            form.elements.order.value = s.order || 1;
            form.elements.active.checked = !!s.active;
        });
    } else {
        const slideId = 'slide-' + Date.now().toString(36);
        form.elements.id.value = slideId;
        form.elements.order.value = 1;
        form.elements.active.checked = true;
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const heroSchema = {
            title: v.string().required('Title is required').min(2, 'Title must be at least 2 characters'),
            ctaHref: v.string().url('Enter a valid URL (e.g. /products or https://…)'),
            order: v.number().required('Order is required').minValue(1, 'Order must be at least 1'),
        };
        ['input', 'blur'].forEach((ev) => form.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(form, heroSchema))));
        const { valid } = validateSchema(form, heroSchema);
        if (!valid) return;
        const f = form.elements;
        const slide = {
            id: f.id.value.trim() || ('slide-' + Date.now().toString(36)),
            image: f.image.value.trim(),
            eyebrow: f.eyebrow.value.trim(),
            title: f.title.value.trim(),
            subtitle: f.subtitle.value.trim(),
            cta: { href: f.ctaHref.value.trim() || '/products', label: f.ctaLabel.value.trim() || 'Shop Now' },
            order: Number(f.order.value || 1),
            active: f.active.checked,
        };
        try {
            const current = await api('/admin/api/settings');
            const slides = (current.settings && current.settings.heroSlides) || [];
            const idx = slides.findIndex((x) => x.id === slide.id);
            if (idx >= 0) slides[idx] = slide; else slides.push(slide);
            await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ heroSlides: slides }) });
            toast('Slide saved');
            setTimeout(() => { window.location.href = '/admin/hero-slides'; }, 700);
        } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= SETTINGS FORMS (marquee / payment / content) ================= */
export function initSettingsForms() {
    // marquee
    const marqueeForm = $('#marquee-form');
    if (marqueeForm) {
        api('/admin/api/settings').then((d) => {
            const texts = (d.settings && d.settings.marqueeTexts) || [];
            marqueeForm.elements.marqueeTexts.value = texts.join('\n');
        });
        marqueeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const marqueeSchema = { marqueeTexts: v.string().required('Enter at least one marquee line') };
            const { valid } = validateSchema(marqueeForm, marqueeSchema);
            if (!valid) return;
            const texts = marqueeForm.elements.marqueeTexts.value.split('\n').map((x) => x.trim()).filter(Boolean);
            try { await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ marqueeTexts: texts }) }); toast('Marquee saved'); } catch (err) { toast(err.message, 'err'); }
        });
    }

    // payment & shipping
    const payForm = $('#payment-form');
    if (payForm) {
        api('/admin/api/settings').then((d) => {
            const s = d.settings || {};
            payForm.elements.paymentNumber.value = s.paymentNumber || '';
            payForm.elements.paymentNote.value = s.paymentNote || '';
            payForm.elements.qrImage.value = s.qrImage || '';
            payForm.elements.shippingFee.value = s.shippingFee ?? 100;
            payForm.elements.freeShippingThreshold.value = s.freeShippingThreshold ?? 2000;
        });
        payForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const paySchema = {
                paymentNumber: v.string().required('Payment number is required').min(6, 'Payment number looks too short'),
                qrImage: v.string().url('Enter a valid URL or leave blank'),
                shippingFee: v.number().required('Shipping fee is required').minValue(0, 'Fee must be 0 or more'),
                freeShippingThreshold: v.number().required('Threshold is required').minValue(0, 'Threshold must be 0 or more'),
            };
            ['input', 'blur'].forEach((ev) => payForm.querySelectorAll('[name]').forEach((el) => el.addEventListener(ev, () => validateSchema(payForm, paySchema))));
            const { valid } = validateSchema(payForm, paySchema);
            if (!valid) return;
            const f = payForm.elements;
            try {
                await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({
                    paymentNumber: f.paymentNumber.value.trim(),
                    paymentNote: f.paymentNote.value.trim(),
                    qrImage: f.qrImage.value.trim(),
                    shippingFee: Number(f.shippingFee.value),
                    freeShippingThreshold: Number(f.freeShippingThreshold.value),
                })});
                toast('Payment & shipping saved');
            } catch (err) { toast(err.message, 'err'); }
        });
    }

    // content manager — a single JSON textarea covering everything
    const contentForm = $('#content-form');
    if (contentForm) {
        api('/admin/api/settings').then((d) => {
            const s = d.settings || {};
            contentForm.elements.faqs.value = JSON.stringify(s.faqs || [], null, 2);
            contentForm.elements.homeValues.value = JSON.stringify(s.homeValues || [], null, 2);
            contentForm.elements.testimonials.value = JSON.stringify(s.testimonials || [], null, 2);
            contentForm.elements.editorial.value = JSON.stringify(s.editorialBanner || {}, null, 2);
        });
        contentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const f = contentForm.elements;
            function parse(id) { try { return JSON.parse(f[id].value || '[]'); } catch (err) { toast('Invalid JSON in ' + id, 'err'); throw err; } }
            try {
                const faqs = parse('faqs');
                const homeValues = parse('homeValues');
                const testimonials = parse('testimonials');
                const editorialBanner = parse('editorial');
                await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ faqs, homeValues, testimonials, editorialBanner }) });
                toast('Content saved');
            } catch (err) { toast(err.message, 'err'); }
        });
    }
}

/* ================= INLINE EDITABLE + TOGGLES (shared) ================= */
export function initInlineEditable() {
    $$('[data-inline-edit]').forEach((el) => {
        el.addEventListener('keydown', async (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const field = el.dataset.inlineEdit;
            const endpoint = el.dataset.validUrl;
            try { await api(endpoint, { method: 'POST', body: JSON.stringify({ [field]: el.textContent.trim() }) }); toast('Saved'); el.blur(); } catch (err) { toast(err.message, 'err'); }
        });
    });
}

export function initToggles() {
    $$('[data-toggle-switch]').forEach((el) => {
        el.addEventListener('click', async () => {
            const endpoint = el.dataset.toggleSwitch;
            const on = el.dataset.on === '1';
            try {
                await api(endpoint, { method: 'POST', body: JSON.stringify({ active: on ? 0 : 1 }) });
                el.dataset.on = on ? '0' : '1';
                el.classList.toggle('bg-brand-500', !on); el.classList.toggle('bg-ink-200', on);
                const knob = el.querySelector('.toggle-knob'); if (knob) knob.classList.toggle('translate-x-5', !on);
                toast(on ? 'Deactivated' : 'Activated');
            } catch (err) { toast(err.message, 'err'); }
        });
    });
}

/* ================= INVENTORY ================= */
export function initAdminInventory() {
    const root = $('#inventory-body');
    if (!root) return;

    let filter = 'all';
    let products = [];

    function stockBadge(p) {
        if (Number(p.stock) <= 0) return '<span class="rounded-full bg-brand-50 text-brand-700 text-[11px] font-bold px-3 py-1">Out of stock</span>';
        if (Number(p.stock) <= Number(p.lowStockThreshold ?? 10)) return '<span class="rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold px-3 py-1">Low stock</span>';
        return '<span class="rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold px-3 py-1">In stock</span>';
    }

    function render() {
        const filtered = products.filter((p) => {
            if (filter === 'low') return Number(p.stock) > 0 && Number(p.stock) <= Number(p.lowStockThreshold ?? 10);
            if (filter === 'out') return Number(p.stock) <= 0;
            return true;
        });
        root.innerHTML = filtered.length ? filtered.map((p) => `
          <tr class="border-b border-ink-200/60 hover:bg-ink-50/50 transition-colors align-middle">
            <td class="py-3 px-4"><div class="flex items-center gap-3"><img src="${esc((p.images && p.images[0]) || '')}" class="w-11 h-14 rounded-lg object-cover bg-ink-100" alt=""><div class="min-w-0"><p class="font-semibold text-sm truncate max-w-[220px]">${esc(p.name)}</p><a href="/product/${esc(p.slug)}" target="_blank" class="text-xs text-brand-600 hover:underline">View</a></div></div></td>
            <td class="py-3 px-4 text-xs font-mono text-ink-400">${esc(p.sku)}</td>
            <td class="py-3 px-4">${stockBadge(p)}</td>
            <td class="py-3 px-4"><span class="font-bold text-sm">${p.stock}</span></td>
            <td class="py-3 px-4 text-sm text-ink-500">${p.lowStockThreshold ?? 10}</td>
            <td class="py-3 px-4 text-right whitespace-nowrap">
              <button data-restock="${esc(p.id || p.pid)}" class="rounded-lg bg-ink-950 text-white px-3 py-1.5 text-xs font-bold hover:bg-ink-800">Restock</button>
              <button data-adjust="${esc(p.id || p.pid)}" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Adjust</button>
            </td>
          </tr>`).join('') : `<tr><td colspan="6" class="py-16 text-center text-sm text-ink-400">No products in this view.</td></tr>`;
    }

    function load() {
        api('/admin/api/inventory?filter=' + filter).then((d) => {
            products = d.products || [];
            render();
        }).catch(() => {});
    }

    $('#inventory-filters', root.parentElement)?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-filter]');
        if (!btn) return;
        filter = btn.dataset.filter;
        $('#inventory-filters').querySelectorAll('[data-filter]').forEach((b) => {
            b.classList.toggle('bg-ink-950', b === btn);
            b.classList.toggle('text-white', b === btn);
            b.classList.toggle('bg-white', b !== btn);
        });
        load();
    });

    // Restock modal
    const restockModal = $('#restock-modal');
    let restockId = '';
    document.addEventListener('click', (e) => {
        const r = e.target.closest('[data-restock]');
        if (r) {
            restockId = r.dataset.restock;
            const p = products.find((x) => (x.id || x.pid) == restockId);
            $('#restock-product-name') && ($('#restock-product-name').textContent = p ? `${p.name} — currently ${p.stock} in stock` : '');
            $('#restock-qty').value = 10;
            $('#restock-note').value = '';
            restockModal?.classList.remove('hidden');
            restockModal?.classList.add('flex');
            return;
        }
        if (e.target.closest('[data-close-restock]')) {
            restockModal?.classList.add('hidden');
            restockModal?.classList.remove('flex');
        }
    });
    $('#restock-confirm')?.addEventListener('click', async () => {
        const qty = Number($('#restock-qty').value);
        if (!qty || qty < 1) { toast('Enter a valid quantity', 'err'); return; }
        try {
            await api('/admin/api/inventory/' + restockId + '/restock', { method: 'POST', body: JSON.stringify({ quantity: qty, note: $('#restock-note').value }) });
            toast('Stock restocked');
            restockModal?.classList.add('hidden');
            restockModal?.classList.remove('flex');
            load();
            loadMovementLog();
        } catch (err) { toast(err.message, 'err'); }
    });

    // Adjust modal
    const adjustModal = $('#adjust-modal');
    let adjustId = '';
    document.addEventListener('click', (e) => {
        const a = e.target.closest('[data-adjust]');
        if (a) {
            adjustId = a.dataset.adjust;
            const p = products.find((x) => (x.id || x.pid) == adjustId);
            $('#adjust-product-name') && ($('#adjust-product-name').textContent = p ? `${p.name} — currently ${p.stock} in stock` : '');
            $('#adjust-delta').value = 0;
            $('#adjust-note').value = '';
            adjustModal?.classList.remove('hidden');
            adjustModal?.classList.add('flex');
            return;
        }
        if (e.target.closest('[data-close-adjust]')) {
            adjustModal?.classList.add('hidden');
            adjustModal?.classList.remove('flex');
        }
    });
    $('#adjust-confirm')?.addEventListener('click', async () => {
        const delta = Number($('#adjust-delta').value);
        if (!delta || delta === 0) { toast('Enter a non-zero change', 'err'); return; }
        try {
            await api('/admin/api/inventory/' + adjustId + '/adjust', { method: 'POST', body: JSON.stringify({ delta, note: $('#adjust-note').value }) });
            toast('Stock adjusted');
            adjustModal?.classList.add('hidden');
            adjustModal?.classList.remove('flex');
            load();
            loadMovementLog();
        } catch (err) { toast(err.message, 'err'); }
    });

    // Movement log
    window.loadMovementLog = loadMovementLog;
    async function loadMovementLog() {
        const wrap = $('#movement-log');
        if (!wrap) return;
        api('/admin/api/stock-movements').then((d) => {
            const moves = d.movements || [];
            wrap.innerHTML = moves.length ? moves.map((m) => `
              <div class="flex items-center justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                  <p class="text-sm font-semibold truncate">${esc(m.productName || 'Product')}</p>
                  <p class="text-xs text-ink-400">${esc(m.note || typeLabel(m.type))} · ${esc((m.date || '').slice(0, 16).replace('T', ' '))}</p>
                </div>
                <div class="text-right shrink-0">
                  <span class="text-sm font-bold ${Number(m.quantity) < 0 ? 'text-brand-600' : 'text-emerald-600'}">${Number(m.quantity) > 0 ? '+' : ''}${m.quantity}</span>
                  <p class="text-[11px] text-ink-300">${m.before} → ${m.after}</p>
                </div>
              </div>`).join('') : `<p class="text-sm text-ink-400 px-5 py-6">No stock movements recorded yet.</p>`;
        }).catch(() => {});
    }
    function typeLabel(t) {
        return { sale: 'Sold', restock: 'Restocked', adjustment: 'Adjusted', cancellation: 'Restocked (cancellation)' }[t] || t;
    }

    load();
    loadMovementLog();
}

/* ================= LAUNCH ================= */
export function initAdmin() {
    initDashboard();
    initAdminProducts();
    initProductForm();
    initAdminCategories();
    initAdminCoupons();
    initCouponForm();
    initAdminOrders();
    initAdminTrack();
    initAdminUsers();
    initAdminReviews();
    initAdminContact();
    initAdminDeleted();
    initAdminInventory();
    initAdminHero();
    initHeroSlideForm();
    initSettingsForms();
    initInlineEditable();
    initToggles();
}