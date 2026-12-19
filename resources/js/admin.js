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
    document.dispatchEvent(new CustomEvent('rilito:request-start'));
    try {
        const res = await fetch(path, { ...opts, headers: hdrs });
        if (res.status === 401) {
            window.location.href = '/admin/login';
            throw new Error('Unauthorized');
        }
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            throw new Error(data.error || firstError || data.message || 'Request failed');
        }
        return data;
    } finally {
        document.dispatchEvent(new CustomEvent('rilito:request-done'));
    }
}

function toast(msg, type = 'success') {
    const el = document.createElement('div');
    el.className = 'fixed bottom-6 right-6 z-[200] rounded-xl px-5 py-3 text-sm font-semibold shadow-xl text-white animate-fade-in ' + (type === 'success' ? 'bg-emerald-600' : 'bg-brand-600');
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .3s'; setTimeout(() => el.remove(), 350); }, 2800);
}

/* ================= MODALS ================= */
function modalFieldMarkup(field) {
    const id = 'mf-' + Math.random().toString(36).slice(2);
    const base = 'w-full rounded-xl bg-cream ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500';
    const label = `<label class="text-xs font-bold text-ink-500 mb-1.5 block" for="${id}">${esc(field.label || field.name)}</label>`;

    if (field.type === 'select') {
        const options = (field.options || []).map((o) => `<option value="${esc(o.value)}" ${String(field.value ?? '') === String(o.value) ? 'selected' : ''}>${esc(o.label)}</option>`).join('');
        return `<div>${label}<select id="${id}" name="${field.name}" class="${base}">${options}</select></div>`;
    }
    if (field.type === 'textarea') {
        return `<div>${label}<textarea id="${id}" name="${field.name}" rows="3" class="${base}">${esc(field.value || '')}</textarea></div>`;
    }
    if (field.type === 'checkbox') {
        return `<label class="flex items-center gap-3 text-sm font-semibold"><input type="checkbox" name="${field.name}" ${field.value ? 'checked' : ''} class="rounded"> ${esc(field.label || field.name)}</label>`;
    }

    return `<div>${label}<input id="${id}" name="${field.name}" type="${field.type || 'text'}" value="${esc(field.value ?? '')}" placeholder="${esc(field.placeholder || '')}" ${field.required ? 'required' : ''} class="${base}"></div>`;
}

let activeAdminModal = null;

function openAdminModal({ title, description = '', fields = [], submitLabel = 'Save', danger = false }) {
    return new Promise((resolve) => {
        if (activeAdminModal) activeAdminModal.dismiss();

        const overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 z-[120] flex items-center justify-center p-4';
        overlay.innerHTML = `
          <div class="absolute inset-0 bg-ink-950/50 backdrop-blur-[2px]" data-modal-close></div>
          <div class="relative w-full max-w-lg rounded-3xl bg-white p-6 sm:p-8 shadow-2xl max-h-[90vh] overflow-y-auto animate-scale-in">
            <div class="flex items-start justify-between gap-4 mb-5">
              <div>
                <h3 class="font-display text-xl font-black tracking-tight">${esc(title)}</h3>
                ${description ? `<p class="text-sm text-ink-500 mt-1">${esc(description)}</p>` : ''}
              </div>
              <button type="button" data-modal-close class="p-2 rounded-full hover:bg-ink-100 shrink-0" aria-label="Close">✕</button>
            </div>
            <form class="space-y-4">
              ${fields.map(modalFieldMarkup).join('')}
              <div class="flex gap-3 pt-2">
                <button type="button" data-modal-close class="flex-1 rounded-xl ring-1 ring-ink-200 text-sm font-bold py-3 hover:ring-ink-300">Cancel</button>
                <button type="submit" class="flex-1 rounded-xl ${danger ? 'bg-brand-600 hover:bg-brand-700' : 'bg-ink-950 hover:bg-brand-600'} text-white text-sm font-bold py-3 transition-colors">${esc(submitLabel)}</button>
              </div>
            </form>
          </div>`;

        document.body.appendChild(overlay);
        const form = overlay.querySelector('form');

        const onKey = (e) => {
            if (e.key === 'Escape') close(null);
        };
        const close = (result) => {
            document.removeEventListener('keydown', onKey);
            overlay.remove();
            if (activeAdminModal && activeAdminModal.overlay === overlay) activeAdminModal = null;
            resolve(result);
        };
        activeAdminModal = { overlay, dismiss: () => close(null) };

        overlay.addEventListener('click', (e) => {
            if (e.target.closest('[data-modal-close]')) close(null);
        });
        document.addEventListener('keydown', onKey);
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const values = {};
            fields.forEach((field) => {
                const el = form.elements[field.name];
                if (!el) return;
                values[field.name] = field.type === 'checkbox' ? el.checked : el.value;
            });
            close(values);
        });
        form.querySelector('input, select, textarea')?.focus();
    });
}

async function modalText(label, value = '', options = {}) {
    const result = await openAdminModal({
        title: options.title || label.replace(/:$/, ''),
        fields: [{ name: 'value', label, type: options.type || 'text', value, options: options.options, required: options.required }],
        submitLabel: options.submitLabel || 'Save',
    });

    return result ? result.value : null;
}

async function modalConfirm(message, options = {}) {
    const result = await openAdminModal({
        title: options.title || 'Please confirm',
        description: message,
        fields: [],
        submitLabel: options.submitLabel || 'Delete',
        danger: true,
    });

    return result !== null;
}

/**
 * Move an existing inline "add" form into a modal, opened by a button that
 * takes its place. The form keeps its original submit handlers.
 */
function modalizeForm(form, { title, triggerLabel = 'Add' } = {}) {
    if (!form || form.closest('[data-auto-modal]')) return;

    const modal = document.createElement('div');
    modal.dataset.autoModal = '';
    modal.className = 'hidden fixed inset-0 z-[110] flex items-center justify-center p-4';
    modal.innerHTML = `
      <div class="absolute inset-0 bg-ink-950/50 backdrop-blur-[2px]" data-auto-modal-close></div>
      <div class="relative w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-white p-6 sm:p-8 animate-scale-in">
        <div class="flex items-center justify-between gap-4 mb-5">
          <h3 class="font-display text-xl font-black tracking-tight">${esc(title)}</h3>
          <button type="button" data-auto-modal-close class="p-2 rounded-full hover:bg-ink-100" aria-label="Close">✕</button>
        </div>
        <div data-auto-modal-body></div>
      </div>`;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors';
    trigger.textContent = triggerLabel;

    form.parentNode.insertBefore(trigger, form);
    modal.querySelector('[data-auto-modal-body]').appendChild(form);
    document.body.appendChild(modal);

    trigger.addEventListener('click', () => modal.classList.remove('hidden'));
    modal.addEventListener('click', (e) => {
        if (e.target.closest('[data-auto-modal-close]')) modal.classList.add('hidden');
    });
}

function modalizeInlineForms() {
    [
        ['#ad-add-form', 'Add Ad'],
        ['#attribute-add-form', 'Add Attribute'],
        ['#blog-cat-add-form', 'Add Blog Category'],
        ['#blog-tag-add-form', 'Add Blog Tag'],
        ['#brand-add-form', 'Add Brand'],
        ['#category-add-form', 'Add Category'],
        ['#city-add-form', 'Add City'],
        ['#collection-add-form', 'Add Collection'],
        ['#country-add-form', 'Add Country'],
        ['#custom-field-add-form', 'Add Custom Field'],
        ['#discount-add-form', 'Add Discount'],
        ['#faq-add-form', 'Add FAQ'],
        ['#faq-cat-add-form', 'Add FAQ Category'],
        ['#flash-sale-add-form', 'Add Flash Sale'],
        ['#label-add-form', 'Add Label'],
        ['#language-add-form', 'Add Language'],
        ['#menu-add-form', 'Add Menu'],
        ['#return-add-form', 'Add Return'],
        ['#shipment-add-form', 'Add Shipment'],
        ['#state-add-form', 'Add State'],
        ['#testimonial-add-form', 'Add Testimonial'],
        ['#widget-add-form', 'Add Widget'],
    ].forEach(([selector, title]) => {
        const form = $(selector);
        if (form) modalizeForm(form, { title, triggerLabel: '+ ' + title.replace(/^Add /, '') });
    });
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
    const salesEl = $('#sales-chart');
    const statusEl = $('#status-chart');

    let chartsReady = Promise.resolve(false);
    if (salesEl || statusEl) {
        chartsReady = import('https://esm.sh/echarts@5').then((echarts) => {
            const salesChart = salesEl ? echarts.init(salesEl) : null;
            const statusChart = statusEl ? echarts.init(statusEl) : null;
            window.__SALES_CHART__ = salesChart;
            window.__STATUS_CHART__ = statusChart;
            window.addEventListener('resize', () => {
                salesChart && salesChart.resize();
                statusChart && statusChart.resize();
            });
            return true;
        }).catch(() => false);
    }

    api('/admin/api/dashboard').then((data) => {
        const stats = data.stats || {};
        $('#stat-orders') && ($('#stat-orders').textContent = Number(stats.orders || 0).toLocaleString('en-US'));
        $('#stat-revenue') && animateValue($('#stat-revenue'), Number(stats.revenue || 0), '৳');
        $('#stat-paid-revenue') && animateValue($('#stat-paid-revenue'), Number(stats.paidRevenue || 0), '৳');
        $('#stat-products') && ($('#stat-products').textContent = Number(stats.products || 0).toLocaleString('en-US'));
        $('#stat-coupons') && ($('#stat-coupons').textContent = Number(stats.coupons || 0).toLocaleString('en-US'));
        $('#stat-customers') && ($('#stat-customers').textContent = Number(stats.customers || 0).toLocaleString('en-US'));
        $('#stat-lowstock') && ($('#stat-lowstock').textContent = Number(stats.lowStock || 0).toLocaleString('en-US'));
        $('#stat-outofstock') && ($('#stat-outofstock').textContent = Number(stats.outOfStock || 0).toLocaleString('en-US'));

        const byDay = data.salesByDay || [];
        const days = byDay.map((d) => d.label);
        const sales = byDay.map((d) => Number(d.revenue || 0));
        const dayOrders = byDay.map((d) => Number(d.orders || 0));
        const totalRevenue = sales.reduce((s, v) => s + v, 0);
        const totalOrders = dayOrders.reduce((s, v) => s + v, 0);
        const totalEl = $('#chart-revenue-total');
        if (totalEl) totalEl.textContent = `৳${fmt(totalRevenue)} · ${totalOrders} orders`;

        Promise.resolve(chartsReady).then((ready) => {
            if (!ready) return;

            if (window.__SALES_CHART__) {
                window.__SALES_CHART__.setOption({
                    grid: { left: 16, right: 16, top: 36, bottom: 8, containLabel: true },
                    tooltip: { trigger: 'axis' },
                    legend: { top: 0, right: 0, itemWidth: 10, itemHeight: 10, textStyle: { fontSize: 11, color: '#78716c' } },
                    xAxis: { type: 'category', data: days, axisLine: { lineStyle: { color: '#e7e5e4' } }, axisLabel: { color: '#a8a29e', fontSize: 11 } },
                    yAxis: [
                        { type: 'value', splitLine: { lineStyle: { color: '#f5f4f3' } }, axisLabel: { color: '#a8a29e', fontSize: 11, formatter: (v) => '৳' + Number(v).toLocaleString('en-US') } },
                        { type: 'value', splitLine: { show: false }, axisLabel: { color: '#a8a29e', fontSize: 11 } },
                    ],
                    series: [
                        {
                            name: 'Revenue', type: 'line', data: sales, smooth: true, symbol: 'none',
                            lineStyle: { width: 3, color: '#c28b2c' },
                            areaStyle: { color: { type: 'linear', x: 0, y: 0, x2: 0, y2: 1, colorStops: [{ offset: 0, color: 'rgba(194,139,44,0.22)' }, { offset: 1, color: 'rgba(194,139,44,0)' }] } },
                        },
                        {
                            name: 'Orders', type: 'bar', yAxisIndex: 1, data: dayOrders, barWidth: 10,
                            itemStyle: { color: 'rgba(17,19,24,0.18)', borderRadius: [4, 4, 0, 0] },
                        },
                    ],
                });
            }

            if (window.__STATUS_CHART__) {
                const statuses = Object.entries(data.statusCounts || {}).map(([name, value]) => ({ name, value: Number(value) }));
                window.__STATUS_CHART__.setOption({
                    tooltip: { trigger: 'item' },
                    legend: { bottom: 0, itemWidth: 10, itemHeight: 10, textStyle: { fontSize: 11, color: '#78716c' } },
                    color: ['#c28b2c', '#111318', '#0a7d47', '#dc2626', '#7c3aed', '#0891b2', '#f59e0b'],
                    series: [{
                        type: 'pie', radius: ['48%', '72%'], center: ['50%', '44%'], avoidLabelOverlap: true,
                        itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 2 },
                        label: { show: false }, emphasis: { label: { show: true, fontWeight: 'bold' } },
                        data: statuses.length ? statuses : [{ name: 'No orders', value: 1 }],
                    }],
                });
            }
        });

        const orders = data.recentOrders || [];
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
            <td class="py-3 px-4"><div class="flex items-center gap-3"><img src="${esc((p.images && p.images[0]) || '')}" class="w-11 h-14 rounded-lg object-cover bg-ink-100" alt=""><div class="min-w-0"><p class="font-semibold text-sm truncate max-w-55">${esc(p.name)}</p><p class="text-xs text-ink-400 font-mono">${esc(p.sku)}</p></div></div></td>
            <td class="py-3 px-4 text-sm capitalize whitespace-nowrap">${esc(p.category)}</td>
            <td class="py-3 px-4 text-sm font-bold whitespace-nowrap">৳${fmt(p.salePrice ?? p.price)}${p.salePrice ? `<span class="text-ink-400 line-through text-xs ml-1">৳${fmt(p.price)}</span>` : ''}</td>
            <td class="py-3 px-4"><span class="${Number(p.stock) <= 5 ? 'text-brand-600 font-bold' : 'text-ink-500'} text-sm">${p.stock}</span></td>
            <td class="py-3 px-4 whitespace-nowrap">${p.rating ? `<span class="text-xs font-bold text-amber-500">★ ${p.rating}</span>` : '<span class="text-xs text-ink-300">—</span>'}</td>
            <td class="py-3 px-4"><button data-toggle-featured="${esc(p.id)}" data-on="${p.featured ? '1' : '0'}" class="rounded-full px-3 py-1.5 text-[11px] font-bold ${p.featured ? 'bg-brand-500 text-white' : 'bg-ink-100 text-ink-600'}">${p.featured ? '★ Featured' : '☆ Not Featured'}</button></td>
            <td class="py-3 px-4 text-right whitespace-nowrap">
              <button data-edit-product="${esc(p.id)}" class="inline-block rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
              <button data-delete-product="${esc(p.id)}" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
            </td>
          </tr>`).join('') : `<tr><td colspan="7" class="py-16 text-center text-sm text-ink-400">No products yet. <button type="button" data-edit-product="" class="text-brand-600 font-bold">Add your first product →</button></td></tr>`;
    }).catch(() => {});
}

export function initAdminProducts() {
    loadAdminProducts();
    const table = $('#admin-products-table');
    if (!table) return;
    table.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-product]');
        if (del) {
            if (!await modalConfirm('Delete this product?')) return;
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
    const modal = document.getElementById('product-modal');
    let id = form.dataset.id || new URLSearchParams(location.search).get('id');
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

    async function loadProduct(productId) {
        try {
            const d = await api('/admin/api/products');
            const p = (d.products || []).find((x) => String(x.id) === String(productId) || String(x.pid) === String(productId));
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
            imagesList.innerHTML = '';
            (p.images && p.images.length ? p.images : ['']).forEach((u) => addImageRow(u));
            if (form.elements['featured']) form.elements['featured'].checked = !!p.featured;
            if (form.elements['isNew']) form.elements['isNew'].checked = !!p.isNew;
            if (form.elements['isBestSeller']) form.elements['isBestSeller'].checked = !!p.isBestSeller;
        } catch (err) {
            toast(err.message, 'err');
        }
    }

    if (id) loadProduct(id);

    if (modal) {
        const title = $('#product-modal-title');
        const openModal = (productId = '') => {
            id = productId;
            form.dataset.id = productId;
            form.reset();
            imagesList.innerHTML = '';
            addImageRow('');
            autoSlug = true;
            autoSku = true;
            if (title) title.textContent = productId ? 'Edit Product' : 'Add Product';
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            if (productId) loadProduct(productId);
        };
        const closeModal = () => {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        };
        $('#add-product-btn')?.addEventListener('click', () => openModal());
        document.addEventListener('click', (e) => {
            const edit = e.target.closest('[data-edit-product]');
            if (edit) { e.preventDefault(); openModal(edit.dataset.editProduct); return; }
            if (e.target.closest('[data-close-product-modal]')) closeModal();
        });
    }

    form.querySelector('[data-close-product-modal]')?.addEventListener('click', () => {
        if (!modal) window.location.href = '/admin/products';
    });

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
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
                loadAdminProducts();
            } else {
                setTimeout(() => { window.location.href = '/admin/products'; }, 700);
            }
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
let adminCoupons = [];
export function loadAdminCoupons() {
    const wrap = $('#admin-coupon-list');
    if (!wrap) return;
    api('/admin/api/coupons').then((d) => {
        const coupons = d.coupons || [];
        adminCoupons = coupons;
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
              <button data-edit-coupon="${esc(c.code)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
              <button data-delete-coupon="${esc(c.code)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
            </div>
          </div>`).join('') : `<p class="text-sm text-ink-400 py-10 text-center">No coupons yet.</p>`;
    }).catch(() => {});
}

export function initAdminCoupons() {
    loadAdminCoupons();

    const openCouponModal = async (existing = null) => {
        const values = await openAdminModal({
            title: existing ? 'Edit Coupon' : 'Add Coupon',
            fields: [
                { name: 'code', label: 'Code', value: existing?.code || '', required: true },
                { name: 'type', label: 'Type', type: 'select', value: existing?.type || 'percent', options: [{ value: 'percent', label: 'Percent discount (%)' }, { value: 'fixed', label: 'Fixed amount (৳)' }] },
                { name: 'value', label: 'Value', type: 'number', value: existing?.value ?? '', required: true },
                { name: 'active', label: 'Active', type: 'checkbox', value: existing ? existing.active !== false : true },
            ],
            submitLabel: existing ? 'Save' : 'Create',
        });
        if (!values) return;

        const payload = { code: values.code.trim().toUpperCase(), type: values.type, value: Number(values.value), active: values.active };
        try {
            if (existing) {
                await api('/admin/api/coupons/' + existing.code, { method: 'POST', body: JSON.stringify(payload) });
            } else {
                await api('/admin/api/coupons', { method: 'POST', body: JSON.stringify(payload) });
            }
            toast('Coupon saved');
            loadAdminCoupons();
        } catch (err) { toast(err.message, 'err'); }
    };

    $('#add-coupon-btn')?.addEventListener('click', () => openCouponModal());
    $('#admin-coupon-list')?.addEventListener('click', (e) => {
        const edit = e.target.closest('[data-edit-coupon]');
        if (!edit) return;
        const coupon = adminCoupons.find((c) => c.code === edit.dataset.editCoupon);
        if (coupon) openCouponModal(coupon);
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
            <td class="py-3 px-4 text-sm max-w-50 truncate">${esc(o.address)}, ${esc(o.city)}</td>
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
let adminUsersCache = [];
export function loadAdminUsers() {
    const tbody = $('#admin-users-body');
    if (!tbody) return;
    api('/admin/api/users').then((d) => {
        const users = d.users || [];
        adminUsersCache = users;
        tbody.innerHTML = users.length ? users.map((u) => `
          <tr data-row class="border-b border-ink-200/60 hover:bg-ink-50/50 transition-colors align-middle">
            <td class="py-3 px-4 text-sm"><p class="font-semibold">${esc(u.name)}</p><p class="text-xs text-ink-400">${esc((u.createdAt || '').slice(0, 10))}</p></td>
            <td class="py-3 px-4 text-sm">${esc(u.email)}</td>
            <td class="py-3 px-4 text-sm font-mono whitespace-nowrap">${esc(u.phone)}</td>
            <td class="py-3 px-4 text-sm max-w-50 truncate">${esc(u.address)}, ${esc(u.city)}</td>
            <td class="py-3 px-4 text-right whitespace-nowrap">
              <button data-edit-user="${u.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
              <button data-reset-user-password="${u.id}" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Reset Password</button>
              <button data-delete-user="${u.id}" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
            </td>
          </tr>`).join('') : `<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No customers yet.</td></tr>`;
    }).catch(() => {});
}

export function initAdminUsers() {
    loadAdminUsers();
    const table = $('#admin-users-table');
    table?.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-user]');
        if (del) {
            if (!await modalConfirm('Delete this customer? Their account and addresses will be removed.')) return;
            try { await api('/admin/api/users/' + del.dataset.deleteUser, { method: 'DELETE' }); toast('Customer deleted'); loadAdminUsers(); } catch (err) { toast(err.message, 'err'); }
            return;
        }

        const edit = e.target.closest('[data-edit-user]');
        if (edit) {
            const user = adminUsersCache.find((x) => String(x.id) === edit.dataset.editUser);
            if (!user) return;
            const values = await openAdminModal({
                title: 'Edit Customer',
                fields: [
                    { name: 'name', label: 'Name', value: user.name, required: true },
                    { name: 'email', label: 'Email', type: 'email', value: user.email, required: true },
                    { name: 'phone', label: 'Phone', value: user.phone },
                    { name: 'address', label: 'Address', value: user.address },
                    { name: 'city', label: 'City', value: user.city },
                ],
                submitLabel: 'Save',
            });
            if (!values) return;
            try { await api('/admin/api/users/' + user.id, { method: 'POST', body: JSON.stringify(values) }); toast('Customer updated'); loadAdminUsers(); } catch (err) { toast(err.message, 'err'); }
            return;
        }

        const reset = e.target.closest('[data-reset-user-password]');
        if (reset) {
            const values = await openAdminModal({
                title: 'Reset Customer Password',
                description: 'Set a new password for this customer (e.g. after a support request).',
                fields: [
                    { name: 'password', label: 'New password', type: 'password', required: true },
                    { name: 'password_confirmation', label: 'Confirm password', type: 'password', required: true },
                ],
                submitLabel: 'Reset Password',
            });
            if (!values) return;
            try { await api('/admin/api/users/' + reset.dataset.resetUserPassword, { method: 'POST', body: JSON.stringify(values) }); toast('Password reset'); } catch (err) { toast(err.message, 'err'); }
        }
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
            if (!await modalConfirm('Delete this review?')) return;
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
            if (!await modalConfirm('Permanently delete this product? This cannot be undone.')) return;
            try { await api('/admin/api/products/' + perm.dataset.permaDelete + '?permanent=1', { method: 'DELETE' }); perm.closest('[data-row]').remove(); toast('Deleted forever'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= HERO SLIDES ================= */
let adminHeroSlides = [];
export function loadAdminHero() {
    const wrap = $('#admin-hero-list');
    if (!wrap) return;
    api('/admin/api/settings').then((d) => {
        const slides = (d.settings && d.settings.heroSlides) || [];
        adminHeroSlides = slides;
        wrap.innerHTML = slides.length ? slides.map((s, i) => `
          <div data-row class="flex flex-col sm:flex-row sm:items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <img src="${esc(s.image)}" class="w-24 h-16 rounded-xl object-cover bg-ink-100 shrink-0" alt="">
            <div class="flex-1 min-w-0">
              <p class="font-semibold text-sm">${esc(s.title)}</p>
              <p class="text-xs text-ink-400 mt-0.5">${esc(s.eyebrow)} · ${s.active ? 'Active' : 'Inactive'} · order ${s.order}</p>
            </div>
            <button data-edit-hero="${esc(s.id)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400 shrink-0">Edit</button>
            <button data-delete-hero="${esc(s.id)}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400 shrink-0">Delete</button>
          </div>`).join('') : `<p class="text-sm text-ink-400 py-12 text-center">No slides yet. Use “Add Slide” to create one.</p>`;
    }).catch(() => {});
}

export function initAdminHero() {
    loadAdminHero();
    const wrap = $('#admin-hero-list');

    const openHeroModal = async (existing = null) => {
        const values = await openAdminModal({
            title: existing ? 'Edit Hero Slide' : 'Add Hero Slide',
            fields: [
                { name: 'image', label: 'Image URL', value: existing?.image || '', required: true },
                { name: 'eyebrow', label: 'Eyebrow', value: existing?.eyebrow || '' },
                { name: 'title', label: 'Title', value: existing?.title || '', required: true },
                { name: 'subtitle', label: 'Subtitle', value: existing?.subtitle || '' },
                { name: 'ctaLabel', label: 'Button text', value: existing?.cta?.label || '' },
                { name: 'ctaHref', label: 'Button link', value: existing?.cta?.href || '' },
                { name: 'order', label: 'Order', type: 'number', value: existing?.order ?? 1 },
                { name: 'active', label: 'Active', type: 'checkbox', value: existing ? existing.active !== false : true },
            ],
            submitLabel: existing ? 'Save' : 'Create',
        });
        if (!values) return;

        const slide = {
            id: existing?.id || 'slide-' + Date.now().toString(36),
            image: values.image.trim(),
            eyebrow: values.eyebrow.trim(),
            title: values.title.trim(),
            subtitle: values.subtitle.trim(),
            cta: { href: values.ctaHref.trim() || '/products', label: values.ctaLabel.trim() || 'Shop Now' },
            order: Number(values.order || 1),
            active: values.active,
        };

        try {
            const current = await api('/admin/api/settings');
            const slides = (current.settings && current.settings.heroSlides) || [];
            const idx = slides.findIndex((x) => x.id === slide.id);
            if (idx >= 0) slides[idx] = slide; else slides.push(slide);
            await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ heroSlides: slides }) });
            toast('Slide saved');
            loadAdminHero();
        } catch (err) { toast(err.message, 'err'); }
    };

    $('#add-hero-btn')?.addEventListener('click', () => openHeroModal());

    wrap?.addEventListener('click', async (e) => {
        const edit = e.target.closest('[data-edit-hero]');
        if (edit) {
            const slide = adminHeroSlides.find((s) => s.id === edit.dataset.editHero);
            if (slide) openHeroModal(slide);
            return;
        }
        const del = e.target.closest('[data-delete-hero]');
        if (!del) return;
        if (!await modalConfirm('Delete this slide?')) return;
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
            <td class="py-3 px-4"><div class="flex items-center gap-3"><img src="${esc((p.images && p.images[0]) || '')}" class="w-11 h-14 rounded-lg object-cover bg-ink-100" alt=""><div class="min-w-0"><p class="font-semibold text-sm truncate max-w-55">${esc(p.name)}</p><a href="/product/${esc(p.slug)}" target="_blank" class="text-xs text-brand-600 hover:underline">View</a></div></div></td>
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

/* ================= BRANDS ================= */
export function initAdminBrands() {
    const wrap = $('#admin-brands-list');
    if (!wrap) return;
    api('/admin/api/brands').then((d) => {
        const brands = d.brands || [];
        wrap.innerHTML = brands.length ? brands.map((b) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <img src="${esc(b.logo || '')}" class="w-12 h-12 rounded-xl object-cover bg-ink-100" alt="">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(b.name)}</p><p class="text-xs text-ink-400 font-mono">${esc(b.slug)}</p></div>
            ${b.featured ? '<span class="rounded-full bg-brand-50 text-brand-700 text-[11px] font-bold px-3 py-1">Featured</span>' : ''}
            <button data-delete-brand="${b.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No brands yet.</p>';
    }).catch(() => {});
    const form = $('#brand-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = { name: form.elements.name.value.trim(), slug: form.elements.slug.value.trim() || undefined, logo: form.elements.logo.value.trim() || undefined };
        try { await api('/admin/api/brands', { method: 'POST', body: JSON.stringify(payload) }); form.reset(); toast('Brand added'); initAdminBrands(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-brand]');
        if (del && await modalConfirm('Delete this brand?')) {
            try { await api('/admin/api/brands/' + del.dataset.deleteBrand, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Brand deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= BLOG ================= */
export function initAdminBlogPosts() {
    const wrap = $('#admin-blog-posts-list');
    if (!wrap) return;
    api('/admin/api/blog/posts').then((d) => {
        const posts = d.posts || [];
        wrap.innerHTML = posts.length ? posts.map((p) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <img src="${esc(p.image || '')}" class="w-14 h-14 rounded-xl object-cover bg-ink-100" alt="">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(p.title)}</p><p class="text-xs text-ink-400">${esc(p.author)} · ${esc(p.categoryName || 'Uncategorized')} · ${(p.views || 0)} views</p></div>
            <span class="rounded-full ${p.status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'} text-[11px] font-bold px-3 py-1">${esc(p.status)}</span>
            <a href="/admin/blog/posts/edit?id=${p.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</a>
            <button data-delete-post="${p.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No blog posts yet.</p>';
    }).catch(() => {});
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-post]');
        if (del && await modalConfirm('Delete this post?')) {
            try { await api('/admin/api/blog/posts/' + del.dataset.deletePost, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Post deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

export function initBlogPostForm() {
    const form = $('#admin-blog-post-form');
    if (!form) return;
    const id = new URLSearchParams(location.search).get('id');
    if (id) {
        api('/admin/api/blog/posts').then((d) => {
            const p = (d.posts || []).find((x) => String(x.id) === id);
            if (!p) return toast('Post not found', 'err');
            form.elements.title.value = p.title;
            form.elements.slug.value = p.slug;
            form.elements.author.value = p.author || '';
            form.elements.categoryId.value = p.categoryId || '';
            form.elements.image.value = p.image || '';
            form.elements.excerpt.value = p.excerpt || '';
            form.elements.content.value = p.content || '';
            form.elements.status.value = p.status || 'published';
            if (form.elements.featured) form.elements.featured.checked = !!p.featured;
        });
    }
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = { title: form.elements.title.value.trim(), slug: form.elements.slug.value.trim() || undefined, author: form.elements.author.value.trim(), categoryId: form.elements.categoryId.value ? Number(form.elements.categoryId.value) : null, image: form.elements.image.value.trim(), excerpt: form.elements.excerpt.value.trim(), content: form.elements.content.value, status: form.elements.status.value, featured: form.elements.featured?.checked || false, publishedAt: new Date().toISOString() };
        try {
            if (id) await api('/admin/api/blog/posts/' + id, { method: 'POST', body: JSON.stringify(payload) });
            else await api('/admin/api/blog/posts', { method: 'POST', body: JSON.stringify(payload) });
            toast('Post saved'); setTimeout(() => { window.location.href = '/admin/blog/posts'; }, 700);
        } catch (err) { toast(err.message, 'err'); }
    });
}

export function initAdminBlogCategories() {
    const wrap = $('#admin-blog-cats-list');
    if (!wrap) return;
    api('/admin/api/blog/categories').then((d) => {
        const cats = d.categories || [];
        wrap.innerHTML = cats.length ? cats.map((c) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(c.name)}</p><p class="text-xs text-ink-400 font-mono">${esc(c.slug)} · ${c.postCount} posts</p></div>
            <button data-delete-cat="${c.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No blog categories yet.</p>';
    }).catch(() => {});
    const form = $('#blog-cat-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/blog/categories', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), slug: form.elements.slug.value.trim() || undefined }) }); form.reset(); toast('Category added'); initAdminBlogCategories(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-cat]');
        if (del && await modalConfirm('Delete this category?')) {
            try { await api('/admin/api/blog/categories/' + del.dataset.deleteCat, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= FAQS ================= */
export function initAdminFaqCategories() {
    const wrap = $('#admin-faq-cats-list');
    if (!wrap) return;
    api('/admin/api/faq-categories').then((d) => {
        const cats = d.categories || [];
        wrap.innerHTML = cats.length ? cats.map((c) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(c.name)}</p><p class="text-xs text-ink-400">${c.faqCount} FAQs · order ${c.sortOrder}</p></div>
            <button data-toggle-switch="/admin/api/faq-categories/${c.id}" data-on="${c.active ? '1' : '0'}" class="relative w-11 h-6 rounded-full ${c.active ? 'bg-brand-500' : 'bg-ink-200'} transition-colors"><span class="toggle-knob absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow ${c.active ? 'translate-x-5' : ''} transition-transform"></span></button>
            <button data-delete-cat="${c.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No FAQ categories yet.</p>';
    }).catch(() => {});
    const form = $('#faq-cat-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/faq-categories', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), sortOrder: Number(form.elements.sortOrder.value || 0) }) }); form.reset(); toast('Category added'); initAdminFaqCategories(); } catch (err) { toast(err.message, 'err'); }
    });
    initToggles();
}

export function initAdminFaqs() {
    const wrap = $('#admin-faqs-list');
    if (!wrap) return;
    api('/admin/api/faqs').then((d) => {
        const faqs = d.faqs || [];
        wrap.innerHTML = faqs.length ? faqs.map((f) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
            <div class="flex items-center justify-between gap-3">
              <div><p class="font-bold text-sm">${esc(f.question)}</p><p class="text-xs text-ink-400 mt-1">${esc(f.categoryName || 'Uncategorized')} · order ${f.sortOrder}</p></div>
              <div class="flex items-center gap-2">
                <button data-toggle-switch="/admin/api/faqs/${f.id}" data-on="${f.active ? '1' : '0'}" class="relative w-11 h-6 rounded-full ${f.active ? 'bg-brand-500' : 'bg-ink-200'} transition-colors"><span class="toggle-knob absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow ${f.active ? 'translate-x-5' : ''} transition-transform"></span></button>
                <button data-delete-faq="${f.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
              </div>
            </div>
            <p class="text-sm text-ink-600 mt-2">${esc(f.answer)}</p>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No FAQs yet.</p>';
    }).catch(() => {});
    const form = $('#faq-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/faqs', { method: 'POST', body: JSON.stringify({ question: form.elements.question.value.trim(), answer: form.elements.answer.value.trim(), categoryId: form.elements.categoryId.value ? Number(form.elements.categoryId.value) : null }) }); form.reset(); toast('FAQ added'); initAdminFaqs(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-faq]');
        if (del && await modalConfirm('Delete this FAQ?')) {
            try { await api('/admin/api/faqs/' + del.dataset.deleteFaq, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
    initToggles();
}

/* ================= TESTIMONIALS ================= */
export function initAdminTestimonials() {
    const wrap = $('#admin-testimonials-list');
    if (!wrap) return;
    api('/admin/api/testimonials').then((d) => {
        const items = d.testimonials || [];
        wrap.innerHTML = items.length ? items.map((t) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
            <div class="flex items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-full bg-ink-100 text-ink-700 flex items-center justify-center text-xs font-black">${esc((t.name || '?').slice(0,1).toUpperCase())}</span>
                <div><p class="font-bold text-sm">${esc(t.name)}</p><p class="text-xs text-ink-400">${esc(t.title || '')}</p></div>
              </div>
              <div class="flex items-center gap-2">
                <span class="text-amber-400 text-sm">${'★'.repeat(t.rating)}${'☆'.repeat(5-t.rating)}</span>
                <button data-delete-testimonial="${t.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
              </div>
            </div>
            <p class="text-sm text-ink-600 mt-3">${esc(t.content)}</p>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No testimonials yet.</p>';
    }).catch(() => {});
    const form = $('#testimonial-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/testimonials', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), title: form.elements.title.value.trim(), content: form.elements.content.value.trim(), rating: Number(form.elements.rating.value) }) }); form.reset(); toast('Testimonial added'); initAdminTestimonials(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-testimonial]');
        if (del && await modalConfirm('Delete this testimonial?')) {
            try { await api('/admin/api/testimonials/' + del.dataset.deleteTestimonial, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= NEWSLETTER ================= */
export function initAdminNewsletter() {
    const wrap = $('#admin-newsletter-list');
    if (!wrap) return;
    api('/admin/api/newsletter').then((d) => {
        const subs = d.subscribers || [];
        wrap.innerHTML = subs.length ? subs.map((s) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <span class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-black">✉</span>
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(s.email)}</p><p class="text-xs text-ink-400">${esc(s.name || 'No name')} · ${esc((s.subscribedAt || '').slice(0,10))}</p></div>
            <button data-delete-sub="${s.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No subscribers yet.</p>';
    }).catch(() => {});
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-sub]');
        if (del && await modalConfirm('Delete this subscriber?')) {
            try { await api('/admin/api/newsletter/' + del.dataset.deleteSub, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= FLASH SALES ================= */
export function initAdminFlashSales() {
    const wrap = $('#admin-flash-sales-list');
    if (!wrap) return;
    api('/admin/api/flash-sales').then((d) => {
        const sales = d.flashSales || [];
        wrap.innerHTML = sales.length ? sales.map((s) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg">⚡</span>
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(s.name)}</p><p class="text-xs text-ink-400">${esc(s.type)} · ${s.productCount} products · ${(s.startDate||'').slice(0,10)} → ${(s.endDate||'').slice(0,10)}</p></div>
            <button data-toggle-switch="/admin/api/flash-sales/${s.id}" data-on="${s.active ? '1' : '0'}" class="relative w-11 h-6 rounded-full ${s.active ? 'bg-brand-500' : 'bg-ink-200'} transition-colors"><span class="toggle-knob absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow ${s.active ? 'translate-x-5' : ''} transition-transform"></span></button>
            <button data-delete-sale="${s.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No flash sales yet.</p>';
    }).catch(() => {});
    const form = $('#flash-sale-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/flash-sales', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), type: form.elements.type.value, startDate: form.elements.startDate.value, endDate: form.elements.endDate.value }) }); form.reset(); toast('Flash sale created'); initAdminFlashSales(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-sale]');
        if (del && await modalConfirm('Delete this flash sale?')) {
            try { await api('/admin/api/flash-sales/' + del.dataset.deleteSale, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
    initToggles();
}

/* ================= PRODUCT LABELS ================= */
export function initAdminLabels() {
    const wrap = $('#admin-labels-list');
    if (!wrap) return;
    api('/admin/api/product-labels').then((d) => {
        const labels = d.labels || [];
        wrap.innerHTML = labels.length ? labels.map((l) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <span class="px-3 py-1.5 rounded-full text-[11px] font-bold" style="background:${esc(l.bgColor)};color:${esc(l.color)}">${esc(l.name)}</span>
            <div class="flex-1 min-w-0"><p class="text-xs text-ink-400">${esc(l.type)} · ${l.productCount} products</p></div>
            <button data-delete-label="${l.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No labels yet.</p>';
    }).catch(() => {});
    const form = $('#label-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/product-labels', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), type: form.elements.type.value, color: form.elements.color.value, bgColor: form.elements.bgColor.value }) }); form.reset(); toast('Label added'); initAdminLabels(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-label]');
        if (del && await modalConfirm('Delete this label?')) {
            try { await api('/admin/api/product-labels/' + del.dataset.deleteLabel, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= ORDER RETURNS ================= */
export function initAdminReturns() {
    const wrap = $('#admin-returns-list');
    if (!wrap) return;
    api('/admin/api/order-returns').then((d) => {
        const returns = d.returns || [];
        wrap.innerHTML = returns.length ? returns.map((r) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
            <div class="flex items-center justify-between gap-3">
              <div><p class="font-bold text-sm">${esc(r.orderOid)} · Return #${r.id}</p><p class="text-xs text-ink-400 mt-1">${esc((r.createdAt||'').slice(0,10))}</p></div>
              ${statusBadge(r.status)}
            </div>
            ${r.reason ? `<p class="text-sm text-ink-600 mt-2">Reason: ${esc(r.reason)}</p>` : ''}
            ${r.resolution ? `<p class="text-sm text-ink-500 mt-1">Resolution: ${esc(r.resolution)}</p>` : ''}
            ${r.refundAmount ? `<p class="text-sm font-bold mt-1">Refund: ৳${fmt(r.refundAmount)}</p>` : ''}
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No returns yet.</p>';
    }).catch(() => {});
    const form = $('#return-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/order-returns', { method: 'POST', body: JSON.stringify({ orderId: form.elements.orderId.value.trim(), reason: form.elements.reason.value.trim(), status: form.elements.status.value, refundAmount: Number(form.elements.refundAmount.value || 0) }) }); form.reset(); toast('Return created'); initAdminReturns(); } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= SHIPMENTS ================= */
export function initAdminShipments() {
    const wrap = $('#admin-shipments-list');
    if (!wrap) return;
    api('/admin/api/shipments').then((d) => {
        const ships = d.shipments || [];
        wrap.innerHTML = ships.length ? ships.map((s) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
            <div class="flex items-center justify-between gap-3">
              <div><p class="font-bold text-sm">${esc(s.orderOid)}</p><p class="text-xs text-ink-400 mt-1">${esc(s.carrier || 'No carrier')} · ${esc(s.trackingNumber || 'No tracking')}</p></div>
              ${statusBadge(s.status)}
            </div>
            ${s.estimatedDelivery ? `<p class="text-xs text-ink-500 mt-2">Est. delivery: ${esc(s.estimatedDelivery)}</p>` : ''}
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No shipments yet.</p>';
    }).catch(() => {});
    const form = $('#shipment-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/shipments', { method: 'POST', body: JSON.stringify({ orderId: form.elements.orderId.value.trim(), trackingNumber: form.elements.trackingNumber.value.trim(), carrier: form.elements.carrier.value.trim(), status: form.elements.status.value, estimatedDelivery: form.elements.estimatedDelivery.value || null, notes: form.elements.notes.value.trim() }) }); form.reset(); toast('Shipment created'); initAdminShipments(); } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= INVOICES ================= */
export function initAdminInvoices() {
    const wrap = $('#admin-invoices-list');
    if (!wrap) return;
    api('/admin/api/invoices').then((d) => {
        const invs = d.invoices || [];
        wrap.innerHTML = invs.length ? invs.map((i) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-mono font-bold text-sm">${esc(i.invoiceNumber)}</p><p class="text-xs text-ink-400">${esc(i.customerName)} · ${esc(i.orderOid)}</p></div>
            <p class="font-bold text-sm">৳${fmt(i.total)}</p>
            ${statusBadge(i.status)}
            <a href="/admin/invoices/edit?id=${i.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</a>
            <button data-delete-invoice="${i.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No invoices yet.</p>';
    }).catch(() => {});
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-invoice]');
        if (del && await modalConfirm('Delete this invoice?')) {
            try { await api('/admin/api/invoices/' + del.dataset.deleteInvoice, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

export function initInvoiceForm() {
    const form = $('#admin-invoice-form');
    if (!form) return;
    const id = new URLSearchParams(location.search).get('id');
    if (id) {
        api('/admin/api/invoices').then((d) => {
            const i = (d.invoices || []).find((x) => String(x.id) === id);
            if (!i) return toast('Invoice not found', 'err');
            form.elements.customerName.value = i.customerName;
            form.elements.customerEmail.value = i.customerEmail || '';
            form.elements.customerPhone.value = i.customerPhone || '';
            form.elements.subtotal.value = i.subtotal;
            form.elements.discount.value = i.discount;
            form.elements.shipping.value = i.shipping;
            form.elements.total.value = i.total;
            form.elements.status.value = i.status;
        });
    }
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = { orderId: form.elements.orderId.value.trim(), customerName: form.elements.customerName.value.trim(), customerEmail: form.elements.customerEmail.value.trim() || null, customerPhone: form.elements.customerPhone.value.trim() || null, customerAddress: form.elements.customerAddress?.value.trim() || null, subtotal: Number(form.elements.subtotal.value), discount: Number(form.elements.discount.value || 0), shipping: Number(form.elements.shipping.value || 0), total: Number(form.elements.total.value), items: [{ name: 'Order items', qty: 1, price: Number(form.elements.total.value) }], status: form.elements.status?.value || 'pending' };
        try {
            if (id) await api('/admin/api/invoices/' + id, { method: 'POST', body: JSON.stringify(payload) });
            else await api('/admin/api/invoices', { method: 'POST', body: JSON.stringify(payload) });
            toast('Invoice saved'); setTimeout(() => { window.location.href = '/admin/invoices'; }, 700);
        } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= PAGES ================= */
let adminPages = [];
export function initAdminPages() {
    const wrap = $('#admin-pages-list');
    if (!wrap) return;

    const render = (pages) => {
        adminPages = pages;
        wrap.innerHTML = pages.length ? pages.map((p) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(p.title)}</p><p class="text-xs text-ink-400 font-mono">${esc(p.slug)}</p></div>
            <span class="rounded-full ${p.status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'} text-[11px] font-bold px-3 py-1">${esc(p.status)}</span>
            <button data-edit-page="${p.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
            <button data-delete-page="${p.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No pages yet.</p>';
    };

    const load = () => api('/admin/api/pages').then((d) => render(d.pages || [])).catch(() => {});
    load();

    const openPageModal = async (existing = null) => {
        const values = await openAdminModal({
            title: existing ? 'Edit Page' : 'New Page',
            fields: [
                { name: 'title', label: 'Title', value: existing?.title || '', required: true },
                { name: 'slug', label: 'Slug', value: existing?.slug || '' },
                { name: 'content', label: 'Content (HTML)', type: 'textarea', value: existing?.content || '' },
                { name: 'metaTitle', label: 'Meta title', value: existing?.metaTitle || '' },
                { name: 'status', label: 'Status', type: 'select', value: existing?.status || 'published', options: [{ value: 'published', label: 'Published' }, { value: 'draft', label: 'Draft' }] },
                { name: 'sortOrder', label: 'Sort order', type: 'number', value: existing?.sortOrder ?? 0 },
            ],
            submitLabel: existing ? 'Save' : 'Create',
        });
        if (!values) return;

        const payload = { title: values.title.trim(), slug: values.slug.trim() || undefined, content: values.content || '', metaTitle: values.metaTitle || null, status: values.status || 'published', sortOrder: Number(values.sortOrder || 0) };
        try {
            if (existing) await api('/admin/api/pages/' + existing.id, { method: 'POST', body: JSON.stringify(payload) });
            else await api('/admin/api/pages', { method: 'POST', body: JSON.stringify(payload) });
            toast('Page saved');
            load();
        } catch (err) { toast(err.message, 'err'); }
    };

    $('#add-page-btn')?.addEventListener('click', () => openPageModal());

    wrap.addEventListener('click', async (e) => {
        const edit = e.target.closest('[data-edit-page]');
        if (edit) {
            const page = adminPages.find((p) => String(p.id) === edit.dataset.editPage);
            if (page) openPageModal(page);
            return;
        }
        const del = e.target.closest('[data-delete-page]');
        if (del && await modalConfirm('Delete this page?')) {
            try { await api('/admin/api/pages/' + del.dataset.deletePage, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

export function initPageForm() {
    const form = $('#admin-page-form');
    if (!form) return;
    const id = new URLSearchParams(location.search).get('id');
    if (id) {
        api('/admin/api/pages').then((d) => {
            const p = (d.pages || []).find((x) => String(x.id) === id);
            if (!p) return toast('Page not found', 'err');
            form.elements.title.value = p.title;
            form.elements.slug.value = p.slug;
        });
    }
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = { title: form.elements.title.value.trim(), slug: form.elements.slug.value.trim() || undefined, content: form.elements.content?.value || '', metaTitle: form.elements.metaTitle?.value || null, status: form.elements.status?.value || 'published', sortOrder: Number(form.elements.sortOrder?.value || 0) };
        try {
            if (id) await api('/admin/api/pages/' + id, { method: 'POST', body: JSON.stringify(payload) });
            else await api('/admin/api/pages', { method: 'POST', body: JSON.stringify(payload) });
            toast('Page saved'); setTimeout(() => { window.location.href = '/admin/pages'; }, 700);
        } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= LOCATIONS ================= */
export function initAdminCountries() {
    const wrap = $('#admin-countries-list');
    if (!wrap) return;
    api('/admin/api/countries').then((d) => {
        const items = d.countries || [];
        wrap.innerHTML = items.length ? items.map((c) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(c.name)}</p><p class="text-xs text-ink-400">${esc(c.code)} ${c.phoneCode ? '· +' + esc(c.phoneCode) : ''}</p></div>
            <button data-delete-item="${c.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No countries yet.</p>';
    }).catch(() => {});
    const form = $('#country-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/countries', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), code: form.elements.code.value.trim().toUpperCase(), phoneCode: form.elements.phoneCode.value.trim() || null }) }); form.reset(); toast('Country added'); initAdminCountries(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-item]');
        if (del && await modalConfirm('Delete?')) { try { await api('/admin/api/countries/' + del.dataset.deleteItem, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
}

export function initAdminStates() {
    const wrap = $('#admin-states-list');
    if (!wrap) return;
    api('/admin/api/states').then((d) => {
        const items = d.states || [];
        wrap.innerHTML = items.length ? items.map((s) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(s.name)}</p><p class="text-xs text-ink-400">${esc(s.countryName)} ${s.code ? '· ' + esc(s.code) : ''}</p></div>
            <button data-delete-item="${s.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No states yet.</p>';
    }).catch(() => {});
    const form = $('#state-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/states', { method: 'POST', body: JSON.stringify({ countryId: Number(form.elements.countryId.value), name: form.elements.name.value.trim(), code: form.elements.code.value.trim() || null }) }); form.reset(); toast('State added'); initAdminStates(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-item]');
        if (del && await modalConfirm('Delete?')) { try { await api('/admin/api/states/' + del.dataset.deleteItem, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
}

export function initAdminCities() {
    const wrap = $('#admin-cities-list');
    if (!wrap) return;
    api('/admin/api/cities').then((d) => {
        const items = d.cities || [];
        wrap.innerHTML = items.length ? items.map((c) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(c.name)}</p><p class="text-xs text-ink-400">${esc(c.stateName || '')} ${esc(c.countryName || '')} ${c.postalCode ? '· ' + esc(c.postalCode) : ''}</p></div>
            <button data-delete-item="${c.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No cities yet.</p>';
    }).catch(() => {});
    const form = $('#city-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/cities', { method: 'POST', body: JSON.stringify({ countryId: form.elements.countryId.value ? Number(form.elements.countryId.value) : null, stateId: form.elements.stateId.value ? Number(form.elements.stateId.value) : null, name: form.elements.name.value.trim(), postalCode: form.elements.postalCode.value.trim() || null }) }); form.reset(); toast('City added'); initAdminCities(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-item]');
        if (del && await modalConfirm('Delete?')) { try { await api('/admin/api/cities/' + del.dataset.deleteItem, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
}

/* ================= MEDIA ================= */
export function initAdminMedia() {
    const wrap = $('#admin-media-list');
    if (!wrap) return;
    api('/admin/api/media').then((d) => {
        const items = d.media || [];
        wrap.innerHTML = items.length ? items.map((m) => `
          <div data-row class="relative group rounded-xl bg-ink-100 overflow-hidden">
            <img src="${esc(m.url)}" class="w-full h-28 object-cover" alt="${esc(m.name)}">
            <div class="absolute bottom-0 inset-x-0 bg-linear-to-t from-black/60 to-transparent p-2">
              <p class="text-[10px] text-white truncate">${esc(m.name)}</p>
            </div>
            <button data-delete-media="${m.id}" class="absolute top-1 right-1 w-6 h-6 rounded-full bg-brand-600 text-white text-xs font-bold opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">✕</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center col-span-full">No media files yet.</p>';
    }).catch(() => {});
    const form = $('#media-upload-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const file = form.elements.file.files[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('file', file);
        try { await api('/admin/api/media', { method: 'POST', body: fd, headers: {} }); toast('Uploaded'); form.reset(); initAdminMedia(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-media]');
        if (del && await modalConfirm('Delete this file?')) {
            try { await api('/admin/api/media/' + del.dataset.deleteMedia, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); }
        }
    });
}

/* ================= MENUS ================= */
export function initAdminMenus() {
    const wrap = $('#admin-menus-list');
    if (!wrap) return;
    api('/admin/api/menus').then((d) => {
        const menus = d.menus || [];
        wrap.innerHTML = menus.length ? menus.map((m) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
            <div class="flex items-center justify-between gap-3">
              <div><p class="font-bold text-sm">${esc(m.name)}</p><p class="text-xs text-ink-400">${esc(m.location || 'No location')} · ${m.items.length} items</p></div>
              <button data-delete-menu="${m.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
            </div>
            <div class="mt-3 space-y-2">
              ${m.items.map((i) => `<div class="flex items-center gap-3 px-3 py-2 bg-ink-50 rounded-lg"><span class="text-sm font-semibold">${esc(i.label)}</span><span class="text-xs text-ink-400 font-mono">${esc(i.url || '#')}</span><button data-delete-menu-item="${i.id}" class="ml-auto text-xs font-bold text-ink-400 hover:text-brand-600">✕</button></div>`).join('')}
            </div>
            <form data-add-item="${m.id}" class="mt-3 flex gap-2">
              <input name="label" placeholder="Label" required class="flex-1 rounded-lg bg-ink-50 ring-1 ring-ink-200 px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-brand-500">
              <input name="url" placeholder="URL" class="flex-1 rounded-lg bg-ink-50 ring-1 ring-ink-200 px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-brand-500">
              <button type="submit" class="rounded-lg bg-ink-950 text-white text-xs font-bold px-3 py-2">Add</button>
            </form>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No menus yet.</p>';
    }).catch(() => {});
    const form = $('#menu-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/menus', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), location: form.elements.location.value.trim() || null }) }); form.reset(); toast('Menu created'); initAdminMenus(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-menu]');
        if (del && await modalConfirm('Delete this menu?')) { try { await api('/admin/api/menus/' + del.dataset.deleteMenu, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
        const delItem = e.target.closest('[data-delete-menu-item]');
        if (delItem) { try { await api('/admin/api/menu-items/' + delItem.dataset.deleteMenuItem, { method: 'DELETE' }); delItem.closest('div').remove(); toast('Item removed'); } catch (err) { toast(err.message, 'err'); } }
    });
    wrap.addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = e.target.closest('[data-add-item]');
        if (!f) return;
        const menuId = f.dataset.addItem;
        try { await api('/admin/api/menus/' + menuId + '/items', { method: 'POST', body: JSON.stringify({ label: f.elements.label.value.trim(), url: f.elements.url.value.trim() }) }); f.reset(); toast('Item added'); initAdminMenus(); } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= ADS ================= */
export function initAdminAds() {
    const wrap = $('#admin-ads-list');
    if (!wrap) return;
    api('/admin/api/ads').then((d) => {
        const items = d.ads || [];
        wrap.innerHTML = items.length ? items.map((a) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(a.title)}</p><p class="text-xs text-ink-400">${esc(a.position)} · ${a.impressions} views · ${a.clicks} clicks</p></div>
            <button data-toggle-switch="/admin/api/ads/${a.id}" data-on="${a.active ? '1' : '0'}" class="relative w-11 h-6 rounded-full ${a.active ? 'bg-brand-500' : 'bg-ink-200'} transition-colors"><span class="toggle-knob absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow ${a.active ? 'translate-x-5' : ''} transition-transform"></span></button>
            <button data-delete-ad="${a.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No ads yet.</p>';
    }).catch(() => {});
    const form = $('#ad-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/ads', { method: 'POST', body: JSON.stringify({ title: form.elements.title.value.trim(), position: form.elements.position.value, url: form.elements.url.value.trim() || null, image: form.elements.image.value.trim() || null, content: form.elements.content.value.trim() || null }) }); form.reset(); toast('Ad created'); initAdminAds(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-ad]');
        if (del && await modalConfirm('Delete this ad?')) { try { await api('/admin/api/ads/' + del.dataset.deleteAd, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
    initToggles();
}

/* ================= DISCOUNTS ================= */
export function initAdminDiscounts() {
    const wrap = $('#admin-discounts-list');
    if (!wrap) return;
    api('/admin/api/discounts').then((d) => {
        const items = d.discounts || [];
        wrap.innerHTML = items.length ? items.map((d) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(d.name)}</p><p class="text-xs text-ink-400">${esc(d.type)} · ${d.value}${d.type === 'percentage' ? '%' : '৳'} off · min ৳${fmt(d.minPurchase)}</p></div>
            <button data-toggle-switch="/admin/api/discounts/${d.id}" data-on="${d.active ? '1' : '0'}" class="relative w-11 h-6 rounded-full ${d.active ? 'bg-brand-500' : 'bg-ink-200'} transition-colors"><span class="toggle-knob absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow ${d.active ? 'translate-x-5' : ''} transition-transform"></span></button>
            <button data-delete-discount="${d.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No discounts yet.</p>';
    }).catch(() => {});
    const form = $('#discount-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/discounts', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), type: form.elements.type.value, value: Number(form.elements.value.value), minPurchase: Number(form.elements.minPurchase.value || 0) }) }); form.reset(); toast('Discount created'); initAdminDiscounts(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-discount]');
        if (del && await modalConfirm('Delete this discount?')) { try { await api('/admin/api/discounts/' + del.dataset.deleteDiscount, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
    initToggles();
}

/* ================= PAYMENT TRANSACTIONS ================= */
export function initAdminTransactions() {
    const wrap = $('#admin-transactions-list');
    if (!wrap) return;
    api('/admin/api/payment-transactions').then((d) => {
        const items = d.transactions || [];
        const collected = items.filter((t) => t.status === 'completed').reduce((sum, t) => sum + Number(t.amount || 0), 0);
        const pending = items.filter((t) => ['pending', 'initiated', 'awaiting_verification'].includes(t.status)).length;
        $('#txn-stat-total') && ($('#txn-stat-total').textContent = items.length);
        $('#txn-stat-collected') && ($('#txn-stat-collected').textContent = '৳' + fmt(collected));
        $('#txn-stat-pending') && ($('#txn-stat-pending').textContent = pending);
        wrap.innerHTML = items.length ? items.map((t) => `
          <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
            <td class="py-3 px-4 font-mono text-xs font-bold">${esc(t.transactionId)}</td>
            <td class="py-3 px-4 text-xs text-ink-500">${t.orderId ? '#' + esc(t.orderId) : '—'}</td>
            <td class="py-3 px-4 text-xs uppercase font-bold text-ink-500">${esc(t.paymentMethod || 'manual')}</td>
            <td class="py-3 px-4 text-sm font-bold">৳${fmt(t.amount)}</td>
            <td class="py-3 px-4">${statusBadge(t.status)}</td>
            <td class="py-3 px-4 text-xs text-ink-400">${esc((t.createdAt || '').slice(0, 16).replace('T', ' '))}</td>
          </tr>`).join('') : '<tr><td colspan="6" class="py-16 text-center text-sm text-ink-400">No transactions yet.</td></tr>';
    }).catch(() => {
        wrap.innerHTML = '<tr><td colspan="6" class="py-16 text-center text-sm text-ink-400">Failed to load transactions.</td></tr>';
    });
}

/* ================= CUSTOM FIELDS ================= */
export function initAdminCustomFields() {
    const wrap = $('#admin-custom-fields-list');
    if (!wrap) return;
    api('/admin/api/custom-fields').then((d) => {
        const items = d.customFields || [];
        wrap.innerHTML = items.length ? items.map((f) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(f.name)}</p><p class="text-xs text-ink-400">${esc(f.type)} ${f.required ? '· Required' : ''} · order ${f.sortOrder}</p></div>
            <button data-delete-field="${f.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No custom fields yet.</p>';
    }).catch(() => {});
    const form = $('#custom-field-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/custom-fields', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), type: form.elements.type.value, sortOrder: Number(form.elements.sortOrder.value || 0) }) }); form.reset(); toast('Field added'); initAdminCustomFields(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-field]');
        if (del && await modalConfirm('Delete this field?')) { try { await api('/admin/api/custom-fields/' + del.dataset.deleteField, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
}

/* ================= WIDGETS ================= */
export function initAdminWidgets() {
    const wrap = $('#admin-widgets-list');
    if (!wrap) return;
    api('/admin/api/widgets').then((d) => {
        const items = d.widgets || [];
        wrap.innerHTML = items.length ? items.map((w) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
            <div class="flex items-center justify-between gap-3">
              <div><p class="font-bold text-sm">${esc(w.name)}</p><p class="text-xs text-ink-400">${esc(w.type)} · ${esc(w.position)} · order ${w.sortOrder}</p></div>
              <button data-delete-widget="${w.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
            </div>
            ${w.content ? `<pre class="mt-2 text-xs text-ink-500 bg-ink-50 rounded-lg p-3 max-h-20 overflow-auto">${esc(w.content)}</pre>` : ''}
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No widgets yet.</p>';
    }).catch(() => {});
    const form = $('#widget-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/widgets', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), type: form.elements.type.value.trim() || 'text', position: form.elements.position.value.trim() || 'sidebar', content: form.elements.content.value.trim(), sortOrder: Number(form.elements.sortOrder.value || 0) }) }); form.reset(); toast('Widget added'); initAdminWidgets(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-widget]');
        if (del && await modalConfirm('Delete this widget?')) { try { await api('/admin/api/widgets/' + del.dataset.deleteWidget, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
}

/* ================= REPORTS ================= */
export function initAdminReports() {
    const root = $('#admin-reports-stats');
    if (!root) return;
    api('/admin/api/reports').then((d) => {
        const s = d.stats || {};
        $('#rpt-orders').textContent = Number(s.totalOrders || 0).toLocaleString('en-US');
        animateValue($('#rpt-revenue'), Number(s.totalRevenue || 0));
        $('#rpt-avg').textContent = '৳' + fmt(s.avgOrderValue || 0);
        $('#rpt-customers').textContent = Number(s.totalCustomers || 0).toLocaleString('en-US');
        const sc = d.statusCounts || {};
        const statusWrap = $('#rpt-status');
        if (statusWrap) statusWrap.innerHTML = Object.entries(sc).map(([k, v]) => `<div class="flex items-center justify-between"><span class="text-sm">${statusBadge(k)}</span><span class="text-sm font-bold">${v}</span></div>`).join('');
        const top = d.topProducts || [];
        const topWrap = $('#rpt-top');
        if (topWrap) topWrap.innerHTML = top.length ? top.map((p, i) => `<div class="flex items-center gap-3"><span class="text-xs font-bold text-ink-300 w-5">${i+1}</span><span class="text-sm truncate flex-1">${esc(p.name)}</span><span class="text-xs font-bold">${p.unitsSold} sold</span></div>`).join('') : '<p class="text-xs text-ink-400">No data</p>';
        const recent = d.recentOrders || [];
        const recentWrap = $('#rpt-recent');
        if (recentWrap) recentWrap.innerHTML = recent.length ? recent.map((o) => `<div class="flex items-center justify-between gap-3 px-3 py-2"><p class="font-mono font-bold text-xs">${esc(o.id)}</p><p class="text-xs text-ink-400">${esc(o.name)}</p><p class="font-bold text-sm">৳${fmt(o.total)}</p>${statusBadge(o.status)}</div>`).join('') : '<p class="text-xs text-ink-400">No data</p>';
    }).catch(() => {});
}

/* ================= ATTRIBUTES ================= */
export function initAdminAttributes() {
    const wrap = $('#admin-attributes-list');
    if (!wrap) return;
    api('/admin/api/attributes').then((d) => {
        const attrs = d.attributes || [];
        wrap.innerHTML = attrs.length ? attrs.map((a) => `
          <div data-row class="rounded-2xl bg-white ring-1 ring-ink-200/60 p-5">
            <div class="flex items-center justify-between gap-3">
              <div><p class="font-bold text-sm">${esc(a.name)}</p><p class="text-xs text-ink-400">${esc(a.type)} · ${a.valueCount || 0} values ${a.isRequired ? '· Required' : ''} ${a.isFilterable ? '· Filterable' : ''}</p></div>
              <button data-delete-attr="${a.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
            </div>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No attributes yet.</p>';
    }).catch(() => {});
    const form = $('#attribute-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/attributes', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), type: form.elements.type.value, values: form.elements.values?.value.trim() || '', isRequired: form.elements.isRequired?.checked || false, isFilterable: form.elements.isFilterable?.checked || false, sortOrder: Number(form.elements.sortOrder?.value || 0) }) }); form.reset(); toast('Attribute added'); initAdminAttributes(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-attr]');
        if (del && await modalConfirm('Delete this attribute?')) { try { await api('/admin/api/attributes/' + del.dataset.deleteAttr, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
}

/* ================= COLLECTIONS ================= */
export function initAdminCollections() {
    const wrap = $('#admin-collections-list');
    if (!wrap) return;
    api('/admin/api/collections').then((d) => {
        const cols = d.collections || [];
        wrap.innerHTML = cols.length ? cols.map((c) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(c.name)}</p><p class="text-xs text-ink-400">${esc(c.description || 'No description')}</p></div>
            ${c.isFeatured ? '<span class="rounded-full bg-brand-50 text-brand-700 text-[11px] font-bold px-3 py-1">Featured</span>' : ''}
            <button data-delete-collection="${c.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No collections yet.</p>';
    }).catch(() => {});
    const form = $('#collection-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/collections', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), slug: form.elements.slug?.value.trim() || undefined, description: form.elements.description?.value.trim() || null }) }); form.reset(); toast('Collection created'); initAdminCollections(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-collection]');
        if (del && await modalConfirm('Delete this collection?')) { try { await api('/admin/api/collections/' + del.dataset.deleteCollection, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
}

/* ================= BLOG TAGS ================= */
export function initAdminBlogTags() {
    const wrap = $('#admin-blog-tags-list');
    if (!wrap) return;
    api('/admin/api/blog/tags').then((d) => {
        const tags = d.tags || [];
        wrap.innerHTML = tags.length ? tags.map((t) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <span class="rounded-full bg-ink-100 text-ink-700 text-[11px] font-bold px-3 py-1">${esc(t.name)}</span>
            <div class="flex-1 min-w-0"><p class="text-xs text-ink-400 font-mono">${esc(t.slug)} · ${t.postCount || 0} posts</p></div>
            <button data-delete-tag="${t.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No tags yet.</p>';
    }).catch(() => {});
    const form = $('#blog-tag-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/blog/tags', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim() }) }); form.reset(); toast('Tag added'); initAdminBlogTags(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-tag]');
        if (del && await modalConfirm('Delete this tag?')) { try { await api('/admin/api/blog/tags/' + del.dataset.deleteTag, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
}

/* ================= LANGUAGES ================= */
export function initAdminLanguages() {
    const wrap = $('#admin-languages-list');
    if (!wrap) return;
    api('/admin/api/languages').then((d) => {
        const langs = d.languages || [];
        wrap.innerHTML = langs.length ? langs.map((l) => `
          <div data-row class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(l.name)}</p><p class="text-xs text-ink-400 font-mono">${esc(l.code)}</p></div>
            ${l.isDefault ? '<span class="rounded-full bg-brand-50 text-brand-700 text-[11px] font-bold px-3 py-1">Default</span>' : ''}
            <button data-toggle-switch="/admin/api/languages/${l.id}" data-on="${l.isActive ? '1' : '0'}" class="relative w-11 h-6 rounded-full ${l.isActive ? 'bg-brand-500' : 'bg-ink-200'} transition-colors"><span class="toggle-knob absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow ${l.isActive ? 'translate-x-5' : ''} transition-transform"></span></button>
            <button data-delete-lang="${l.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No languages yet.</p>';
    }).catch(() => {});
    const form = $('#language-add-form');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/languages', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), code: form.elements.code.value.trim().toLowerCase(), isDefault: form.elements.isDefault?.checked || false }) }); form.reset(); toast('Language added'); initAdminLanguages(); } catch (err) { toast(err.message, 'err'); }
    });
    wrap.addEventListener('click', async (e) => {
        const del = e.target.closest('[data-delete-lang]');
        if (del && await modalConfirm('Delete this language?')) { try { await api('/admin/api/languages/' + del.dataset.deleteLang, { method: 'DELETE' }); del.closest('[data-row]').remove(); toast('Deleted'); } catch (err) { toast(err.message, 'err'); } }
    });
    initToggles();
}

/* ================= SETTINGS ================= */
export function initAdminSettings() {
    const form = $('#admin-settings-form');
    if (!form) return;
    api('/admin/api/settings').then((d) => {
        const s = d.settings || {};
        Object.entries(s).forEach(([k, v]) => {
            const el = form.elements[k];
            if (!el) return;
            if (el.type === 'checkbox') el.checked = !!v;
            else el.value = v;
        });
    }).catch(() => {});
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = {};
        Array.from(form.elements).forEach((el) => {
            if (!el.name) return;
            data[el.name] = el.type === 'checkbox' ? el.checked : el.value;
        });
        try { await api('/admin/api/settings', { method: 'POST', body: JSON.stringify(data) }); toast('Settings saved'); } catch (err) { toast(err.message, 'err'); }
    });
    form.querySelectorAll('[data-tab-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            form.querySelectorAll('[data-tab-btn]').forEach((b) => b.classList.remove('bg-brand-600', 'text-white'));
            form.querySelectorAll('[data-tab-panel]').forEach((p) => p.classList.add('hidden'));
            btn.classList.add('bg-brand-600', 'text-white');
            const panel = form.querySelector(`[data-tab-panel="${btn.dataset.tabBtn}"]`);
            if (panel) panel.classList.remove('hidden');
        });
    });
}

/* ================= ADMIN PROFILE ================= */
export function initAdminProfile() {
    const form = $('#admin-profile-form');
    if (!form) return;
    api('/admin/api/admins/profile').then((d) => {
        const u = d.admin || {};
        if (form.elements.name) form.elements.name.value = u.name || '';
        if (form.elements.email) form.elements.email.value = u.email || '';
    }).catch(() => {});
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        try { await api('/admin/api/admins/profile', { method: 'POST', body: JSON.stringify({ name: form.elements.name.value.trim(), email: form.elements.email.value.trim() }) }); toast('Profile updated'); } catch (err) { toast(err.message, 'err'); }
    });
    const pwForm = $('#admin-password-form');
    pwForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (pwForm.elements.new_password.value !== pwForm.elements.new_password_confirmation.value) { return toast('Passwords do not match', 'err'); }
        try { await api('/admin/api/admins/password', { method: 'POST', body: JSON.stringify({ current_password: pwForm.elements.current_password.value, new_password: pwForm.elements.new_password.value, new_password_confirmation: pwForm.elements.new_password_confirmation.value }) }); pwForm.reset(); toast('Password changed'); } catch (err) { toast(err.message, 'err'); }
    });
}

/* ================= ADMINISTRATORS ================= */
export function initAdminAdmins() {
    const wrap = $('#admin-admins-list');
    if (!wrap) return;

    let current = null;
    let adminsCache = [];
    const roleOptions = () => [
        { value: 'admin', label: 'Admin' },
        { value: 'superadmin', label: 'Superadmin' },
    ];
    const isSuper = () => current?.role === 'superadmin';

    async function load() {
        try {
            const [me, list] = await Promise.all([api('/admin/api/me'), api('/admin/api/admins')]);
            current = me.admin || null;
            adminsCache = list.admins || [];
            render();
        } catch (err) {
            wrap.innerHTML = '<p class="text-sm text-ink-400 py-6">Could not load administrators.</p>';
        }
    }

    function render() {
        wrap.innerHTML = adminsCache.length ? adminsCache.map((a) => `
          <div class="flex flex-wrap items-center gap-4 rounded-2xl bg-white ring-1 ring-ink-200/60 p-4">
            <span class="w-10 h-10 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center text-sm font-black">${esc((a.name || '?').slice(0, 1).toUpperCase())}</span>
            <div class="flex-1 min-w-0"><p class="font-semibold text-sm">${esc(a.name)}${current && a.id === current.id ? ' <span class="text-[10px] text-ink-400">(you)</span>' : ''}</p><p class="text-xs text-ink-400">${esc(a.email)}</p></div>
            <span class="rounded-full ${a.role === 'superadmin' ? 'bg-brand-50 text-brand-700' : 'bg-ink-100 text-ink-600'} text-[11px] font-bold px-3 py-1">${esc(a.role || 'admin')}</span>
            <div class="flex gap-2">
              <button data-edit-admin="${a.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
              ${isSuper() && (!current || a.id !== current.id) ? `<button data-delete-admin="${a.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold text-brand-600 hover:ring-brand-400">Delete</button>` : ''}
            </div>
          </div>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No admins found.</p>';
    }

    async function openCreate() {
        const values = await openAdminModal({
            title: 'Add Administrator',
            fields: [
                { name: 'name', label: 'Name', required: true },
                { name: 'email', label: 'Email', type: 'email', required: true },
                { name: 'password', label: 'Password', type: 'password', required: true },
                { name: 'role', label: 'Role', type: 'select', options: roleOptions(), value: 'admin' },
            ],
            submitLabel: 'Create',
        });
        if (!values) return;
        try {
            await api('/admin/api/admins', { method: 'POST', body: JSON.stringify(values) });
            toast('Administrator created');
            load();
        } catch (err) { toast(err.message, 'err'); }
    }

    async function openEdit(admin) {
        const fields = [
            { name: 'name', label: 'Name', value: admin.name, required: true },
            { name: 'email', label: 'Email', type: 'email', value: admin.email, required: true },
            { name: 'password', label: 'New password (leave blank to keep)', type: 'password' },
        ];
        if (isSuper()) {
            fields.push({ name: 'role', label: 'Role', type: 'select', options: roleOptions(), value: admin.role });
        }
        const values = await openAdminModal({ title: 'Edit Administrator', fields, submitLabel: 'Save' });
        if (!values) return;
        if (!values.password) delete values.password;
        try {
            await api('/admin/api/admins/' + admin.id, { method: 'POST', body: JSON.stringify(values) });
            toast('Administrator updated');
            load();
        } catch (err) { toast(err.message, 'err'); }
    }

    wrap.addEventListener('click', async (e) => {
        const edit = e.target.closest('[data-edit-admin]');
        if (edit) {
            const admin = adminsCache.find((x) => String(x.id) === edit.dataset.editAdmin);
            if (admin) openEdit(admin);
            return;
        }
        const del = e.target.closest('[data-delete-admin]');
        if (del) {
            if (!await modalConfirm('Delete this administrator? This cannot be undone.')) return;
            try {
                await api('/admin/api/admins/' + del.dataset.deleteAdmin, { method: 'DELETE' });
                toast('Administrator deleted');
                load();
            } catch (err) { toast(err.message, 'err'); }
        }
    });

    $('#admin-add-admin-btn')?.addEventListener('click', openCreate);
    load();
}

/* ================= SYSTEM CACHE/LOGS ================= */
export function initSystemCache() {
    const btn = $('#clear-cache-btn');
    if (!btn) return;
    btn.addEventListener('click', async () => {
        btn.disabled = true; btn.textContent = 'Clearing...';
        try { await api('/admin/api/system/cache', { method: 'POST' }); toast('Cache cleared'); } catch (err) { toast(err.message, 'err'); }
        btn.disabled = false; btn.textContent = 'Clear Cache';
    });
}

export function initSystemLogs() {
    const wrap = $('#system-logs');
    if (!wrap) return;
    api('/admin/api/system/logs').then((d) => {
        const logs = d.logs || [];
        wrap.innerHTML = logs.length ? logs.map((l) => `<pre class="text-xs text-ink-600 bg-ink-50 rounded-lg p-3 whitespace-pre-wrap">${esc(l)}</pre>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No logs.</p>';
    }).catch(() => {});
}

/* ================= INCOMPLETE ORDERS ================= */
export function initAdminIncompleteOrders() {
    const container = document.querySelector('[data-init="initAdminIncompleteOrders"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminIncompleteOrders();
}

async function loadAdminIncompleteOrders(page = 1) {
    const container = document.querySelector('[data-init="initAdminIncompleteOrders"]');
    if (!container) return;
    try {
        const res = await api(`/admin/api/incomplete-orders?page=${page}`);
        const orders = res.data || res.orders || [];
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">Incomplete Orders</h1>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Order ID</th><th class="text-left py-3 px-4 font-semibold">Customer</th><th class="text-left py-3 px-4 font-semibold">Phone</th><th class="text-left py-3 px-4 font-semibold">Total</th><th class="text-left py-3 px-4 font-semibold">Status</th><th class="text-left py-3 px-4 font-semibold">Date</th></tr>
                        </thead>
                        <tbody>${orders.length ? orders.map(o => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-mono font-bold text-xs">${esc(o.id)}</td>
                                <td class="py-3 px-4">${esc(o.name)}</td>
                                <td class="py-3 px-4 font-mono">${esc(o.phone)}</td>
                                <td class="py-3 px-4 font-bold">৳${fmt(o.total)}</td>
                                <td class="py-3 px-4">${statusBadge(o.status)}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc((o.date || '').slice(0, 10))}</td>
                            </tr>`).join('') : '<tr><td colspan="6" class="py-16 text-center text-sm text-ink-400">No incomplete orders.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load incomplete orders</div>';
    }
}

/* ================= CUSTOMERS ================= */
export function initAdminCustomers() {
    const container = document.querySelector('[data-init="initAdminCustomers"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminCustomers();
}

async function loadAdminCustomers(page = 1) {
    const container = document.querySelector('[data-init="initAdminCustomers"]');
    if (!container) return;
    try {
        const res = await api(`/admin/api/customers?page=${page}`);
        const customers = res.data || res.customers || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">Customers</h1>
                    <input type="text" id="customer-search" placeholder="Search customers..." class="rounded-lg border border-ink-200 px-4 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none" oninput="window.__customerSearch && window.__customerSearch(this.value)">
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Email</th><th class="text-left py-3 px-4 font-semibold">Phone</th><th class="text-left py-3 px-4 font-semibold">Address</th><th class="text-left py-3 px-4 font-semibold">Joined</th></tr>
                        </thead>
                        <tbody>${customers.length ? customers.map(u => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(u.name)}</td>
                                <td class="py-3 px-4 text-ink-400">${esc(u.email)}</td>
                                <td class="py-3 px-4 font-mono">${esc(u.phone)}</td>
                                <td class="py-3 px-4 text-xs max-w-50 truncate">${esc(u.address || '')}, ${esc(u.city || '')}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc((u.createdAt || '').slice(0, 10))}</td>
                            </tr>`).join('') : '<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No customers found.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__customerSearch = (q) => {
            const rows = container.querySelectorAll('tbody tr');
            rows.forEach(r => { r.style.display = q && !r.textContent.toLowerCase().includes(q.toLowerCase()) ? 'none' : ''; });
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load customers</div>';
    }
}

/* ================= CONTACTS CUSTOM FIELDS ================= */
export function initAdminContactsCustomFields() {
    const container = document.querySelector('[data-init="initAdminContactsCustomFields"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminContactsCustomFields();
}

async function loadAdminContactsCustomFields() {
    const container = document.querySelector('[data-init="initAdminContactsCustomFields"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/contacts/custom-fields');
        const fields = res.data || res.customFields || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">Contact Custom Fields</h1>
                    <button onclick="window.__addContactCustomField && window.__addContactCustomField()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Add Field</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Type</th><th class="text-left py-3 px-4 font-semibold">Required</th><th class="text-left py-3 px-4 font-semibold">Order</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${fields.length ? fields.map(f => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(f.name)}</td>
                                <td class="py-3 px-4 text-ink-400">${esc(f.type)}</td>
                                <td class="py-3 px-4">${f.required ? '<span class="text-emerald-600 font-bold text-xs">Yes</span>' : '<span class="text-ink-300 text-xs">No</span>'}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${f.sortOrder || 0}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button onclick="window.__editContactCustomField('${esc(f.id)}')" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
                                    <button onclick="window.__deleteContactCustomField('${esc(f.id)}')" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                                </td>
                            </tr>`).join('') : '<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No custom fields yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__addContactCustomField = async () => {
            const name = await modalText('Field name:');
            if (!name) return;
            const type = await modalText('Field type (text, email, phone, number, textarea):', 'text');
            try { await api('/admin/api/contacts/custom-fields', { method: 'POST', body: JSON.stringify({ name, type: type || 'text' }) }); toast('Field added'); loadAdminContactsCustomFields(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__editContactCustomField = async (id) => {
            const name = await modalText('Field name:');
            if (!name) return;
            try { await api('/admin/api/contacts/custom-fields/' + id, { method: 'POST', body: JSON.stringify({ name }) }); toast('Field updated'); loadAdminContactsCustomFields(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteContactCustomField = async (id) => {
            if (!await modalConfirm('Delete this field?')) return;
            try { await api('/admin/api/contacts/custom-fields/' + id, { method: 'DELETE' }); toast('Field deleted'); loadAdminContactsCustomFields(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load custom fields</div>';
    }
}

/* ================= SPEC GROUPS ================= */
export function initAdminSpecGroups() {
    const container = document.querySelector('[data-init="initAdminSpecGroups"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminSpecGroups();
}

async function loadAdminSpecGroups() {
    const container = document.querySelector('[data-init="initAdminSpecGroups"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/spec-groups');
        const groups = res.data || res.specGroups || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">Specification Groups</h1>
                    <button onclick="window.__addSpecGroup && window.__addSpecGroup()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Add Group</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Slug</th><th class="text-left py-3 px-4 font-semibold">Order</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${groups.length ? groups.map(g => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(g.name)}</td>
                                <td class="py-3 px-4 text-xs font-mono text-ink-400">${esc(g.slug)}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${g.sortOrder || 0}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button onclick="window.__editSpecGroup('${esc(g.id)}')" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
                                    <button onclick="window.__deleteSpecGroup('${esc(g.id)}')" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                                </td>
                            </tr>`).join('') : '<tr><td colspan="4" class="py-16 text-center text-sm text-ink-400">No spec groups yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__addSpecGroup = async () => {
            const name = await modalText('Group name:');
            if (!name) return;
            try { await api('/admin/api/spec-groups', { method: 'POST', body: JSON.stringify({ name }) }); toast('Group added'); loadAdminSpecGroups(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__editSpecGroup = async (id) => {
            const name = await modalText('Group name:');
            if (!name) return;
            try { await api('/admin/api/spec-groups/' + id, { method: 'POST', body: JSON.stringify({ name }) }); toast('Group updated'); loadAdminSpecGroups(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteSpecGroup = async (id) => {
            if (!await modalConfirm('Delete this group?')) return;
            try { await api('/admin/api/spec-groups/' + id, { method: 'DELETE' }); toast('Group deleted'); loadAdminSpecGroups(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load spec groups</div>';
    }
}

/* ================= SPEC ATTRIBUTES ================= */
export function initAdminSpecAttributes() {
    const container = document.querySelector('[data-init="initAdminSpecAttributes"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminSpecAttributes();
}

async function loadAdminSpecAttributes() {
    const container = document.querySelector('[data-init="initAdminSpecAttributes"]');
    if (!container) return;
    try {
        const [attrsRes, groupsRes] = await Promise.all([api('/admin/api/spec-attributes'), api('/admin/api/spec-groups')]);
        const attrs = attrsRes.data || attrsRes.specAttributes || [];
        const groups = groupsRes.data || groupsRes.specGroups || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">Specification Attributes</h1>
                    <button onclick="window.__addSpecAttribute && window.__addSpecAttribute()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Add Attribute</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Group</th><th class="text-left py-3 px-4 font-semibold">Type</th><th class="text-left py-3 px-4 font-semibold">Values</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${attrs.length ? attrs.map(a => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(a.name)}</td>
                                <td class="py-3 px-4 text-ink-400">${esc(a.groupName || a.specGroupName || '—')}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc(a.type || 'text')}</td>
                                <td class="py-3 px-4 text-xs">${esc((a.values || []).join(', '))}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button onclick="window.__editSpecAttribute('${esc(a.id)}')" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
                                    <button onclick="window.__deleteSpecAttribute('${esc(a.id)}')" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                                </td>
                            </tr>`).join('') : '<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No spec attributes yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__addSpecAttribute = async () => {
            const name = await modalText('Attribute name:');
            if (!name) return;
            const groupId = await modalText('Group ID (leave empty for none):');
            const values = await modalText('Values (comma separated):');
            try { await api('/admin/api/spec-attributes', { method: 'POST', body: JSON.stringify({ name, specGroupId: groupId || null, values: values ? values.split(',').map(s => s.trim()) : [] }) }); toast('Attribute added'); loadAdminSpecAttributes(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__editSpecAttribute = async (id) => {
            const name = await modalText('Attribute name:');
            if (!name) return;
            const values = await modalText('Values (comma separated):');
            try { await api('/admin/api/spec-attributes/' + id, { method: 'POST', body: JSON.stringify({ name, values: values ? values.split(',').map(s => s.trim()) : [] }) }); toast('Attribute updated'); loadAdminSpecAttributes(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteSpecAttribute = async (id) => {
            if (!await modalConfirm('Delete this attribute?')) return;
            try { await api('/admin/api/spec-attributes/' + id, { method: 'DELETE' }); toast('Attribute deleted'); loadAdminSpecAttributes(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load spec attributes</div>';
    }
}

/* ================= SPEC TABLES ================= */
export function initAdminSpecTables() {
    const container = document.querySelector('[data-init="initAdminSpecTables"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminSpecTables();
}

async function loadAdminSpecTables() {
    const container = document.querySelector('[data-init="initAdminSpecTables"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/spec-attributes');
        const attrs = res.data || res.specAttributes || [];
        const groups = {};
        attrs.forEach(a => {
            const g = a.groupName || a.specGroupName || 'Ungrouped';
            if (!groups[g]) groups[g] = [];
            groups[g].push(a);
        });
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">Specification Tables</h1>
                ${Object.keys(groups).length ? Object.entries(groups).map(([gName, gAttrs]) => `
                    <div class="admin-table-card mb-6">
                        <div class="px-4 py-3 bg-ink-50 border-b border-ink-200 font-bold text-sm">${esc(gName)}</div>
                        <table class="w-full text-sm">
                            <thead class="border-b border-ink-200/60">
                                <tr><th class="text-left py-2 px-4 font-semibold text-xs">Attribute</th><th class="text-left py-2 px-4 font-semibold text-xs">Type</th><th class="text-left py-2 px-4 font-semibold text-xs">Values</th></tr>
                            </thead>
                            <tbody>${gAttrs.map(a => `
                                <tr class="border-b border-ink-200/30 hover:bg-ink-50/50">
                                    <td class="py-2 px-4 font-semibold">${esc(a.name)}</td>
                                    <td class="py-2 px-4 text-xs text-ink-400">${esc(a.type || 'text')}</td>
                                    <td class="py-2 px-4 text-xs">${esc((a.values || []).join(', '))}</td>
                                </tr>`).join('')}</tbody>
                        </table>
                    </div>`).join('') : '<p class="text-sm text-ink-400 py-12 text-center">No specification data yet.</p>'}
            </div>`;
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load spec tables</div>';
    }
}

/* ================= PRODUCT OPTIONS ================= */
export function initAdminProductOptions() {
    const container = document.querySelector('[data-init="initAdminProductOptions"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminProductOptions();
}

async function loadAdminProductOptions() {
    const container = document.querySelector('[data-init="initAdminProductOptions"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/product-options');
        const options = res.data || res.productOptions || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">Product Options</h1>
                    <button onclick="window.__addProductOption && window.__addProductOption()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Add Option</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Type</th><th class="text-left py-3 px-4 font-semibold">Values</th><th class="text-left py-3 px-4 font-semibold">Required</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${options.length ? options.map(o => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(o.name)}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc(o.type || 'select')}</td>
                                <td class="py-3 px-4 text-xs">${esc((o.values || []).map(v => v.label || v).join(', '))}</td>
                                <td class="py-3 px-4">${o.required ? '<span class="text-emerald-600 font-bold text-xs">Yes</span>' : '<span class="text-ink-300 text-xs">No</span>'}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button onclick="window.__editProductOption('${esc(o.id)}')" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
                                    <button onclick="window.__deleteProductOption('${esc(o.id)}')" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                                </td>
                            </tr>`).join('') : '<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No product options yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__addProductOption = async () => {
            const name = await modalText('Option name (e.g. Color, Size):');
            if (!name) return;
            const type = await modalText('Type (select, radio, checkbox, text):', 'select');
            const values = await modalText('Values (comma separated):');
            try { await api('/admin/api/product-options', { method: 'POST', body: JSON.stringify({ name, type: type || 'select', values: values ? values.split(',').map(s => s.trim()) : [] }) }); toast('Option added'); loadAdminProductOptions(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__editProductOption = async (id) => {
            const name = await modalText('Option name:');
            if (!name) return;
            const values = await modalText('Values (comma separated):');
            try { await api('/admin/api/product-options/' + id, { method: 'POST', body: JSON.stringify({ name, values: values ? values.split(',').map(s => s.trim()) : [] }) }); toast('Option updated'); loadAdminProductOptions(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteProductOption = async (id) => {
            if (!await modalConfirm('Delete this option?')) return;
            try { await api('/admin/api/product-options/' + id, { method: 'DELETE' }); toast('Option deleted'); loadAdminProductOptions(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load product options</div>';
    }
}

/* ================= PRODUCT PRICES ================= */
export function initAdminProductPrices() {
    const container = document.querySelector('[data-init="initAdminProductPrices"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminProductPrices();
}

async function loadAdminProductPrices(page = 1) {
    const container = document.querySelector('[data-init="initAdminProductPrices"]');
    if (!container) return;
    try {
        const res = await api(`/admin/api/product-prices?page=${page}`);
        const products = res.data || res.products || [];
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">Product Prices</h1>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Product</th><th class="text-left py-3 px-4 font-semibold">SKU</th><th class="text-left py-3 px-4 font-semibold">Price</th><th class="text-left py-3 px-4 font-semibold">Sale Price</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${products.length ? products.map(p => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50" data-product-row="${esc(p.id)}">
                                <td class="py-3 px-4"><div class="flex items-center gap-3"><img src="${esc((p.images && p.images[0]) || '')}" class="w-10 h-12 rounded-lg object-cover bg-ink-100" alt=""><span class="font-semibold text-sm">${esc(p.name)}</span></div></td>
                                <td class="py-3 px-4 text-xs font-mono text-ink-400">${esc(p.sku)}</td>
                                <td class="py-3 px-4"><input type="number" data-price-field="${esc(p.id)}" value="${p.price}" class="w-24 rounded-lg border border-ink-200 px-2 py-1 text-sm focus:ring-2 focus:ring-brand-500 outline-none"></td>
                                <td class="py-3 px-4"><input type="number" data-sale-price-field="${esc(p.id)}" value="${p.salePrice || ''}" placeholder="—" class="w-24 rounded-lg border border-ink-200 px-2 py-1 text-sm focus:ring-2 focus:ring-brand-500 outline-none"></td>
                                <td class="py-3 px-4 text-right"><button onclick="window.__saveProductPrice('${esc(p.id)}')" class="rounded-lg bg-ink-950 text-white px-3 py-1.5 text-xs font-bold hover:bg-ink-800">Save</button></td>
                            </tr>`).join('') : '<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No products found.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__saveProductPrice = async (id) => {
            const priceVal = document.querySelector(`[data-price-field="${id}"]`)?.value;
            const salePriceVal = document.querySelector(`[data-sale-price-field="${id}"]`)?.value;
            try { await api('/admin/api/product-prices/' + id, { method: 'POST', body: JSON.stringify({ price: Number(priceVal), salePrice: salePriceVal ? Number(salePriceVal) : null }) }); toast('Price updated'); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load product prices</div>';
    }
}

/* ================= PRODUCT INVENTORY ================= */
export function initAdminProductInventory() {
    const container = document.querySelector('[data-init="initAdminProductInventory"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminProductInventory();
}

async function loadAdminProductInventory(page = 1) {
    const container = document.querySelector('[data-init="initAdminProductInventory"]');
    if (!container) return;
    try {
        const res = await api(`/admin/api/product-inventory?page=${page}`);
        const products = res.data || res.products || [];
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">Product Inventory</h1>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Product</th><th class="text-left py-3 px-4 font-semibold">SKU</th><th class="text-left py-3 px-4 font-semibold">Stock</th><th class="text-left py-3 px-4 font-semibold">Threshold</th><th class="text-left py-3 px-4 font-semibold">Status</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${products.length ? products.map(p => {
                            const stock = Number(p.stock);
                            const threshold = Number(p.lowStockThreshold || 10);
                            const statusHtml = stock <= 0 ? '<span class="rounded-full bg-brand-50 text-brand-700 text-[11px] font-bold px-3 py-1">Out of Stock</span>' : stock <= threshold ? '<span class="rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold px-3 py-1">Low Stock</span>' : '<span class="rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold px-3 py-1">In Stock</span>';
                            return `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4"><div class="flex items-center gap-3"><img src="${esc((p.images && p.images[0]) || '')}" class="w-10 h-12 rounded-lg object-cover bg-ink-100" alt=""><span class="font-semibold text-sm">${esc(p.name)}</span></div></td>
                                <td class="py-3 px-4 text-xs font-mono text-ink-400">${esc(p.sku)}</td>
                                <td class="py-3 px-4"><input type="number" data-stock-field="${esc(p.id)}" value="${p.stock}" class="w-20 rounded-lg border border-ink-200 px-2 py-1 text-sm focus:ring-2 focus:ring-brand-500 outline-none"></td>
                                <td class="py-3 px-4 text-xs text-ink-400">${threshold}</td>
                                <td class="py-3 px-4">${statusHtml}</td>
                                <td class="py-3 px-4 text-right"><button onclick="window.__updateInventory('${esc(p.id)}')" class="rounded-lg bg-ink-950 text-white px-3 py-1.5 text-xs font-bold hover:bg-ink-800">Update</button></td>
                            </tr>`;}).join('') : '<tr><td colspan="6" class="py-16 text-center text-sm text-ink-400">No products found.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__updateInventory = async (id) => {
            const stockVal = document.querySelector(`[data-stock-field="${id}"]`)?.value;
            try { await api('/admin/api/product-inventory/' + id, { method: 'POST', body: JSON.stringify({ stock: Number(stockVal) }) }); toast('Inventory updated'); loadAdminProductInventory(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load inventory</div>';
    }
}

function updateInventory(id) {
    const stockVal = document.querySelector(`[data-stock-field="${id}"]`)?.value;
    if (stockVal === undefined) return;
    api('/admin/api/product-inventory/' + id, { method: 'POST', body: JSON.stringify({ stock: Number(stockVal) }) }).then(() => { toast('Inventory updated'); loadAdminProductInventory(); }).catch(err => toast(err.message, 'err'));
}

/* ================= PRODUCT TAGS ================= */
export function initAdminProductTags() {
    const container = document.querySelector('[data-init="initAdminProductTags"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminProductTags();
}

async function loadAdminProductTags() {
    const container = document.querySelector('[data-init="initAdminProductTags"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/product-tags');
        const tags = res.data || res.tags || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">Product Tags</h1>
                    <form onsubmit="event.preventDefault(); window.__addProductTag && window.__addProductTag();" class="flex gap-2">
                        <input type="text" id="new-tag-name" placeholder="Tag name..." class="rounded-lg border border-ink-200 px-4 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none">
                        <button type="submit" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Add Tag</button>
                    </form>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Slug</th><th class="text-left py-3 px-4 font-semibold">Products</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${tags.length ? tags.map(t => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4"><span class="rounded-full bg-ink-100 text-ink-700 text-[11px] font-bold px-3 py-1">${esc(t.name)}</span></td>
                                <td class="py-3 px-4 text-xs font-mono text-ink-400">${esc(t.slug)}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${t.productCount || 0}</td>
                                <td class="py-3 px-4 text-right"><button onclick="window.__deleteProductTag('${esc(t.id)}')" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button></td>
                            </tr>`).join('') : '<tr><td colspan="4" class="py-16 text-center text-sm text-ink-400">No tags yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__addProductTag = async () => {
            const name = document.getElementById('new-tag-name')?.value?.trim();
            if (!name) return;
            try { await api('/admin/api/product-tags', { method: 'POST', body: JSON.stringify({ name }) }); toast('Tag added'); loadAdminProductTags(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteProductTag = async (id) => {
            if (!await modalConfirm('Delete this tag?')) return;
            try { await api('/admin/api/product-tags/' + id, { method: 'DELETE' }); toast('Tag deleted'); loadAdminProductTags(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load tags</div>';
    }
}

/* ================= LIVE CHAT ================= */
export function initAdminLiveChat() {
    const container = document.querySelector('[data-init="initAdminLiveChat"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminLiveChat();
}

async function loadAdminLiveChat() {
    const container = document.querySelector('[data-init="initAdminLiveChat"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/live-chats');
        const chats = res.data || res.chats || [];
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">Live Chat</h1>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-1">
                        <div class="admin-table-card">
                            <div class="px-4 py-3 bg-ink-50 border-b border-ink-200 font-bold text-sm">Conversations</div>
                            <div class="divide-y divide-ink-100 max-h-150 overflow-y-auto">${chats.length ? chats.map(c => `
                                <button onclick="window.__viewLiveChatMessages('${esc(c.id)}')" class="w-full text-left px-4 py-3 hover:bg-ink-50 transition-colors" data-chat-item="${esc(c.id)}">
                                    <div class="flex items-center justify-between">
                                        <p class="font-semibold text-sm">${esc(c.customerName || c.name || 'Guest')}</p>
                                        ${statusBadge(c.status || 'open')}
                                    </div>
                                    <p class="text-xs text-ink-400 mt-1 truncate">${esc(c.lastMessage || '')}</p>
                                </button>`).join('') : '<p class="text-sm text-ink-400 py-10 text-center">No conversations yet.</p>'}</div>
                        </div>
                    </div>
                    <div class="lg:col-span-2">
                        <div id="live-chat-view" class="admin-section-card min-h-100">
                            <p class="text-sm text-ink-400 text-center py-16">Select a conversation to view messages.</p>
                        </div>
                    </div>
                </div>
            </div>`;
        window.__viewLiveChatMessages = async (chatId) => {
            const view = document.getElementById('live-chat-view');
            if (!view) return;
            view.innerHTML = '<div class="flex items-center justify-center h-32"><div class="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div></div>';
            try {
                const res = await api('/admin/api/live-chats/' + chatId);
                const chat = res.data || res.chat || {};
                const messages = chat.messages || [];
                view.innerHTML = `
                    <div class="flex items-center justify-between mb-4 pb-4 border-b border-ink-200">
                        <h3 class="font-bold">${esc(chat.customerName || chat.name || 'Guest')}</h3>
                        ${statusBadge(chat.status || 'open')}
                    </div>
                    <div class="space-y-3 max-h-87.5 overflow-y-auto mb-4">${messages.map(m => `
                        <div class="flex ${m.from === 'admin' ? 'justify-end' : 'justify-start'}">
                            <div class="max-w-[70%] rounded-xl px-4 py-2 text-sm ${m.from === 'admin' ? 'bg-brand-600 text-white' : 'bg-ink-100 text-ink-700'}">
                                <p>${esc(m.text || m.message || '')}</p>
                                <p class="text-[10px] opacity-60 mt-1">${esc((m.time || m.createdAt || '').slice(0, 16).replace('T', ' '))}</p>
                            </div>
                        </div>`).join('') || '<p class="text-sm text-ink-400 text-center">No messages yet.</p>'}</div>
                    <div class="flex gap-2">
                        <input type="text" id="live-chat-reply" placeholder="Type a reply..." class="flex-1 rounded-lg border border-ink-200 px-4 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none">
                        <button onclick="window.__sendLiveChatReply('${esc(chatId)}')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Send</button>
                    </div>`;
            } catch (err) { view.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load messages</div>'; }
        };
        window.__sendLiveChatReply = async (chatId) => {
            const input = document.getElementById('live-chat-reply');
            const text = input?.value?.trim();
            if (!text) return;
            try { await api('/admin/api/live-chats/' + chatId + '/reply', { method: 'POST', body: JSON.stringify({ message: text }) }); toast('Reply sent'); input.value = ''; window.__viewLiveChatMessages(chatId); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load live chats</div>';
    }
}

/* ================= STEADFASTS ================= */
export function initAdminSteadfasts() {
    const container = document.querySelector('[data-init="initAdminSteadfasts"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminSteadfasts();
}

async function loadAdminSteadfasts() {
    const container = document.querySelector('[data-init="initAdminSteadfasts"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/steadfasts');
        const items = (res.data?.data) || res.data || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="font-display text-2xl font-black tracking-tight">Steadfast Couriers</h2>
                        <p class="text-sm text-ink-400 mt-1">Manage Steadfast courier shipments.</p>
                    </div>
                    <button onclick="window.__addSteadfast && window.__addSteadfast()" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">+ Add Shipment</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Order ID</th><th class="text-left py-3 px-4 font-semibold">Consignment</th><th class="text-left py-3 px-4 font-semibold">Tracking</th><th class="text-left py-3 px-4 font-semibold">COD</th><th class="text-left py-3 px-4 font-semibold">Status</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${items.length ? items.map(s => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(s.order_id || '—')}</td>
                                <td class="py-3 px-4 text-xs font-mono text-ink-500">${esc(s.consignment_id || '—')}</td>
                                <td class="py-3 px-4 text-xs font-mono text-ink-500">${esc(s.tracking_code || '—')}</td>
                                <td class="py-3 px-4 font-semibold">${price(parseInt(s.cod_amount || 0))}</td>
                                <td class="py-3 px-4">${statusBadge(s.status || 'pending')}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button onclick="window.__editSteadfast(${s.id})" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
                                    <button onclick="window.__deleteSteadfast(${s.id})" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                                </td>
                            </tr>`).join('') : '<tr><td colspan="6" class="py-16 text-center text-sm text-ink-400">No Steadfast shipments yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__addSteadfast = async () => {
            const orderId = await modalText('Order ID:');
            if (!orderId) return;
            const consignmentId = await modalText('Consignment ID:');
            const codAmount = await modalText('COD Amount:');
            try { await api('/admin/api/steadfasts/store', { method: 'POST', body: JSON.stringify({ order_id: orderId, consignment_id: consignmentId, cod_amount: codAmount || '0' }) }); toast('Shipment added'); loadAdminSteadfasts(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__editSteadfast = async (id) => {
            const status = await modalText('Status (pending/in_transit/delivered/returned):');
            if (!status) return;
            try { await api('/admin/api/steadfasts/' + id, { method: 'POST', body: JSON.stringify({ status }) }); toast('Shipment updated'); loadAdminSteadfasts(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteSteadfast = async (id) => {
            if (!await modalConfirm('Delete this shipment?')) return;
            try { await api('/admin/api/steadfasts/' + id, { method: 'DELETE' }); toast('Shipment deleted'); loadAdminSteadfasts(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load Steadfast shipments</div>';
    }
}

/* ================= SMS GATEWAYS ================= */
export function initAdminSmsGateways() {
    const container = document.querySelector('[data-init="initAdminSmsGateways"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminSmsGateways();
}

async function loadAdminSmsGateways() {
    const container = document.querySelector('[data-init="initAdminSmsGateways"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/sms-gateways');
        const gateways = res.data || res.smsGateways || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">SMS Gateways</h1>
                    <button onclick="window.__addSmsGateway && window.__addSmsGateway()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Add Gateway</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Provider</th><th class="text-left py-3 px-4 font-semibold">Status</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${gateways.length ? gateways.map(g => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(g.name)}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc(g.provider || 'custom')}</td>
                                <td class="py-3 px-4">${g.active ? '<span class="text-emerald-600 font-bold text-xs">Active</span>' : '<span class="text-ink-300 text-xs">Inactive</span>'}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button onclick="window.__editSmsGateway('${esc(g.id)}')" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
                                    <button onclick="window.__deleteSmsGateway('${esc(g.id)}')" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                                </td>
                            </tr>`).join('') : '<tr><td colspan="4" class="py-16 text-center text-sm text-ink-400">No SMS gateways configured.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__addSmsGateway = async () => {
            const name = await modalText('Gateway name:');
            if (!name) return;
            const provider = await modalText('Provider (twilio, nexmo, custom):', 'custom');
            try { await api('/admin/api/sms-gateways', { method: 'POST', body: JSON.stringify({ name, provider: provider || 'custom' }) }); toast('Gateway added'); loadAdminSmsGateways(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__editSmsGateway = async (id) => {
            const name = await modalText('Gateway name:');
            if (!name) return;
            try { await api('/admin/api/sms-gateways/' + id, { method: 'POST', body: JSON.stringify({ name }) }); toast('Gateway updated'); loadAdminSmsGateways(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteSmsGateway = async (id) => {
            if (!await modalConfirm('Delete this gateway?')) return;
            try { await api('/admin/api/sms-gateways/' + id, { method: 'DELETE' }); toast('Gateway deleted'); loadAdminSmsGateways(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load SMS gateways</div>';
    }
}

/* ================= SMS LOGS ================= */
export function initAdminSmsLogs() {
    const container = document.querySelector('[data-init="initAdminSmsLogs"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminSmsLogs();
}

async function loadAdminSmsLogs(page = 1) {
    const container = document.querySelector('[data-init="initAdminSmsLogs"]');
    if (!container) return;
    try {
        const res = await api(`/admin/api/sms-logs?page=${page}`);
        const logs = res.data || res.logs || [];
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">SMS Logs</h1>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Phone</th><th class="text-left py-3 px-4 font-semibold">Message</th><th class="text-left py-3 px-4 font-semibold">Status</th><th class="text-left py-3 px-4 font-semibold">Gateway</th><th class="text-left py-3 px-4 font-semibold">Date</th></tr>
                        </thead>
                        <tbody>${logs.length ? logs.map(l => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-mono text-xs">${esc(l.phone)}</td>
                                <td class="py-3 px-4 text-xs max-w-75 truncate">${esc(l.message)}</td>
                                <td class="py-3 px-4">${l.status === 'sent' ? '<span class="text-emerald-600 text-xs font-bold">Sent</span>' : '<span class="text-brand-600 text-xs font-bold">Failed</span>'}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc(l.gateway || '—')}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc((l.createdAt || '').slice(0, 16).replace('T', ' '))}</td>
                            </tr>`).join('') : '<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No SMS logs yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load SMS logs</div>';
    }
}

/* ================= THEMES ================= */
export function initAdminThemes() {
    const container = document.querySelector('[data-init="initAdminThemes"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminThemes();
}

async function loadAdminThemes() {
    const container = document.querySelector('[data-init="initAdminThemes"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/themes');
        const themes = res.data || res.themes || [];
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">Themes</h1>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">${themes.length ? themes.map(t => `
                    <div class="admin-card ${t.active ? 'ring-2 ring-brand-500' : ''}">
                        <div class="h-40 bg-ink-100 flex items-center justify-center">
                            ${t.preview ? `<img src="${esc(t.preview)}" class="w-full h-full object-cover" alt="">` : '<span class="text-4xl">🎨</span>'}
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between">
                                <h3 class="font-bold">${esc(t.name)}</h3>
                                ${t.active ? '<span class="rounded-full bg-brand-50 text-brand-700 text-[11px] font-bold px-3 py-1">Active</span>' : ''}
                            </div>
                            <p class="text-xs text-ink-400 mt-1">${esc(t.description || '')}</p>
                            <div class="flex gap-2 mt-4">
                                ${!t.active ? `<button onclick="window.__activateTheme('${esc(t.id)}')" class="rounded-lg bg-ink-950 text-white px-3 py-1.5 text-xs font-bold hover:bg-ink-800">Activate</button>` : ''}
                                <button onclick="window.__deleteTheme('${esc(t.id)}')" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                            </div>
                        </div>
                    </div>`).join('') : '<p class="text-sm text-ink-400 py-12 text-center col-span-full">No themes available.</p>'}</div>
            </div>`;
        window.__activateTheme = async (id) => {
            try { await api('/admin/api/themes/' + id + '/activate', { method: 'POST' }); toast('Theme activated'); loadAdminThemes(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteTheme = async (id) => {
            if (!await modalConfirm('Delete this theme?')) return;
            try { await api('/admin/api/themes/' + id, { method: 'DELETE' }); toast('Theme deleted'); loadAdminThemes(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load themes</div>';
    }
}

/* ================= CUSTOM CSS ================= */
export function initAdminCustomCss() {
    const container = document.querySelector('[data-init="initAdminCustomCss"]');
    if (!container) return;
    container.innerHTML = `
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-6">Custom CSS</h1>
            <div class="admin-section-card">
                <textarea id="custom-css" class="w-full h-64 border border-ink-200 rounded-lg p-3 font-mono text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="Enter custom CSS..."></textarea>
                <button onclick="window.__saveCustomCss && window.__saveCustomCss()" class="mt-4 bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Save</button>
            </div>
        </div>`;
    api('/admin/api/settings').then((d) => {
        const s = d.settings || {};
        const el = document.getElementById('custom-css');
        if (el) el.value = s.custom_css || s.customCss || '';
    }).catch(() => {});
    window.__saveCustomCss = async () => {
        const value = document.getElementById('custom-css')?.value || '';
        try { await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ custom_css: value }) }); toast('Custom CSS saved!', 'success'); } catch (err) { toast(err.message, 'err'); }
    };
}

/* ================= CUSTOM JS ================= */
export function initAdminCustomJs() {
    const container = document.querySelector('[data-init="initAdminCustomJs"]');
    if (!container) return;
    container.innerHTML = `
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-6">Custom JavaScript</h1>
            <div class="admin-section-card">
                <textarea id="custom-js" class="w-full h-64 border border-ink-200 rounded-lg p-3 font-mono text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="Enter custom JavaScript..."></textarea>
                <button onclick="window.__saveCustomJs && window.__saveCustomJs()" class="mt-4 bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Save</button>
            </div>
        </div>`;
    api('/admin/api/settings').then((d) => {
        const s = d.settings || {};
        const el = document.getElementById('custom-js');
        if (el) el.value = s.custom_js || s.customJs || '';
    }).catch(() => {});
    window.__saveCustomJs = async () => {
        const value = document.getElementById('custom-js')?.value || '';
        try { await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ custom_js: value }) }); toast('Custom JS saved!', 'success'); } catch (err) { toast(err.message, 'err'); }
    };
}

/* ================= CUSTOM HTML ================= */
export function initAdminCustomHtml() {
    const container = document.querySelector('[data-init="initAdminCustomHtml"]');
    if (!container) return;
    container.innerHTML = `
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-6">Custom HTML</h1>
            <div class="admin-section-card">
                <textarea id="custom-html" class="w-full h-64 border border-ink-200 rounded-lg p-3 font-mono text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="Enter custom HTML..."></textarea>
                <button onclick="window.__saveCustomHtml && window.__saveCustomHtml()" class="mt-4 bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Save</button>
            </div>
        </div>`;
    api('/admin/api/settings').then((d) => {
        const s = d.settings || {};
        const el = document.getElementById('custom-html');
        if (el) el.value = s.custom_html || s.customHtml || '';
    }).catch(() => {});
    window.__saveCustomHtml = async () => {
        const value = document.getElementById('custom-html')?.value || '';
        try { await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ custom_html: value }) }); toast('Custom HTML saved!', 'success'); } catch (err) { toast(err.message, 'err'); }
    };
}

/* ================= ROBOTS.TXT ================= */
export function initAdminRobotsTxt() {
    const container = document.querySelector('[data-init="initAdminRobotsTxt"]');
    if (!container) return;
    container.innerHTML = `
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-6">robots.txt</h1>
            <div class="admin-section-card">
                <textarea id="robots-txt" class="w-full h-64 border border-ink-200 rounded-lg p-3 font-mono text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="User-agent: *\nDisallow: /admin/\nSitemap: https://example.com/sitemap.xml"></textarea>
                <button onclick="window.__saveRobotsTxt && window.__saveRobotsTxt()" class="mt-4 bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Save</button>
            </div>
        </div>`;
    api('/admin/api/settings').then((d) => {
        const s = d.settings || {};
        const el = document.getElementById('robots-txt');
        if (el) el.value = s.robots_txt || s.robotsTxt || '';
    }).catch(() => {});
    window.__saveRobotsTxt = async () => {
        const value = document.getElementById('robots-txt')?.value || '';
        try { await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ robots_txt: value }) }); toast('robots.txt saved!', 'success'); } catch (err) { toast(err.message, 'err'); }
    };
}

/* ================= THEME OPTIONS ================= */
export function initAdminThemeOptions() {
    const container = document.querySelector('[data-init="initAdminThemeOptions"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    api('/admin/api/settings').then((d) => {
        const s = d.settings || {};
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">Theme Options</h1>
                <form id="theme-options-form" class="admin-section-card space-y-6">
                    <div>
                        <label class="block text-sm font-semibold mb-1">Primary Color</label>
                        <input type="color" name="primaryColor" value="${esc(s.primaryColor || '#c28b2c')}" class="w-16 h-10 rounded border border-ink-200 cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-1">Secondary Color</label>
                        <input type="color" name="secondaryColor" value="${esc(s.secondaryColor || '#1c1917')}" class="w-16 h-10 rounded border border-ink-200 cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-1">Font Family</label>
                        <input type="text" name="fontFamily" value="${esc(s.fontFamily || 'Inter')}" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-1">Footer Text</label>
                        <textarea name="footerText" class="w-full h-24 border border-ink-200 rounded-lg p-3 text-sm focus:ring-2 focus:ring-brand-500 outline-none">${esc(s.footerText || '')}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-1">WhatsApp Number</label>
                        <input type="text" name="whatsappNumber" value="${esc(s.whatsappNumber || '')}" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="+880...">
                    </div>
                    <button type="submit" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Save Theme Options</button>
                </form>
            </div>`;
        document.getElementById('theme-options-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const f = e.target.elements;
            try { await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ primaryColor: f.primaryColor.value, secondaryColor: f.secondaryColor.value, fontFamily: f.fontFamily.value.trim(), footerText: f.footerText.value.trim(), whatsappNumber: f.whatsappNumber.value.trim() }) }); toast('Theme options saved!'); } catch (err) { toast(err.message, 'err'); }
        });
    }).catch(() => {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load theme options</div>';
    });
}

/* ================= BARCODE GENERATOR ================= */
export function initAdminBarcodeGenerator() {
    const container = document.querySelector('[data-init="initAdminBarcodeGenerator"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    api('/admin/api/products').then((d) => {
        const products = d.products || [];
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">Barcode Generator</h1>
                <div class="admin-section-card">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-1">Select Product</label>
                        <select id="barcode-product" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none">
                            <option value="">Choose a product...</option>
                            ${products.map(p => `<option value="${esc(p.sku)}" data-name="${esc(p.name)}">${esc(p.name)} (${esc(p.sku)})</option>`).join('')}
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-1">Or enter custom text</label>
                        <input type="text" id="barcode-custom" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="Enter barcode value...">
                    </div>
                    <button onclick="window.__generateBarcode && window.__generateBarcode()" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Generate Barcode</button>
                    <div id="barcode-output" class="mt-6 text-center"></div>
                </div>
            </div>`;
        window.__generateBarcode = () => {
            const select = document.getElementById('barcode-product');
            const custom = document.getElementById('barcode-custom');
            const value = custom?.value?.trim() || select?.value || '';
            if (!value) { toast('Select a product or enter a value', 'err'); return; }
            const output = document.getElementById('barcode-output');
            if (output) output.innerHTML = `
                <div class="inline-block bg-white p-6 rounded-lg border-2 border-ink-200">
                    <div class="font-mono text-3xl font-black tracking-widest">${esc(value)}</div>
                    <div class="mt-2 text-sm text-ink-400">${esc(select?.selectedOptions?.[0]?.dataset?.name || value)}</div>
                    <div class="mt-2 text-xs text-ink-300">Use browser print (Ctrl+P) to print</div>
                </div>`;
        };
    }).catch(() => {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load products</div>';
    });
}

/* ================= BARCODE TEMPLATES ================= */
export function initAdminBarcodeTemplates() {
    const container = document.querySelector('[data-init="initAdminBarcodeTemplates"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminBarcodeTemplates();
}

async function loadAdminBarcodeTemplates() {
    const container = document.querySelector('[data-init="initAdminBarcodeTemplates"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/barcode-templates');
        const templates = res.data || res.templates || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">Barcode Templates</h1>
                    <button onclick="window.__addBarcodeTemplate && window.__addBarcodeTemplate()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Add Template</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Width</th><th class="text-left py-3 px-4 font-semibold">Height</th><th class="text-left py-3 px-4 font-semibold">Format</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${templates.length ? templates.map(t => `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(t.name)}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc(t.width || '50mm')}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc(t.height || '30mm')}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc(t.format || 'CODE128')}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button onclick="window.__editBarcodeTemplate('${esc(t.id)}')" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
                                    <button onclick="window.__deleteBarcodeTemplate('${esc(t.id)}')" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                                </td>
                            </tr>`).join('') : '<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No barcode templates yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;
        window.__addBarcodeTemplate = async () => {
            const name = await modalText('Template name:');
            if (!name) return;
            const format = await modalText('Format (CODE128, EAN13, CODE39):', 'CODE128');
            try { await api('/admin/api/barcode-templates', { method: 'POST', body: JSON.stringify({ name, format: format || 'CODE128' }) }); toast('Template added'); loadAdminBarcodeTemplates(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__editBarcodeTemplate = async (id) => {
            const name = await modalText('Template name:');
            if (!name) return;
            try { await api('/admin/api/barcode-templates/' + id, { method: 'POST', body: JSON.stringify({ name }) }); toast('Template updated'); loadAdminBarcodeTemplates(); } catch (err) { toast(err.message, 'err'); }
        };
        window.__deleteBarcodeTemplate = async (id) => {
            if (!await modalConfirm('Delete this template?')) return;
            try { await api('/admin/api/barcode-templates/' + id, { method: 'DELETE' }); toast('Template deleted'); loadAdminBarcodeTemplates(); } catch (err) { toast(err.message, 'err'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load barcode templates</div>';
    }
}

/* ================= QR BARCODE GENERATOR ================= */
export function initAdminQrBarcodeGenerator() {
    const container = document.querySelector('[data-init="initAdminQrBarcodeGenerator"]');
    if (!container) return;
    container.innerHTML = `
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-6">QR Code Generator</h1>
            <div class="admin-section-card">
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-1">Content / URL</label>
                    <input type="text" id="qr-input" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="https://example.com or any text">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold mb-1">Size</label>
                    <select id="qr-size" class="w-48 rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none">
                        <option value="150">Small (150px)</option>
                        <option value="250" selected>Medium (250px)</option>
                        <option value="400">Large (400px)</option>
                    </select>
                </div>
                <button onclick="window.__generateQr && window.__generateQr()" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Generate QR Code</button>
                <div id="qr-output" class="mt-6 text-center"></div>
            </div>
        </div>`;
    window.__generateQr = () => {
        const value = document.getElementById('qr-input')?.value?.trim();
        if (!value) { toast('Enter some content', 'err'); return; }
        const size = document.getElementById('qr-size')?.value || '250';
        const output = document.getElementById('qr-output');
        if (output) output.innerHTML = `
            <div class="inline-block bg-white p-6 rounded-lg border-2 border-ink-200">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=${size}x${size}&data=${encodeURIComponent(value)}" alt="QR Code" class="mx-auto">
                <div class="mt-3 text-sm text-ink-400 max-w-xs truncate">${esc(value)}</div>
                <a href="https://api.qrserver.com/v1/create-qr-code/?size=${size}x${size}&data=${encodeURIComponent(value)}&download=1" download class="mt-3 inline-block text-xs font-bold text-brand-600 hover:underline">Download QR Code</a>
            </div>`;
    };
}

/* ================= PLUGINS INSTALLED ================= */
export function initAdminToolsDataSync() {
    const container = document.querySelector('[data-init="initAdminToolsDataSync"]');
    if (!container) return;
    container.innerHTML = `
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-6">Data Synchronization</h1>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="admin-section-card">
                    <h3 class="font-bold mb-2">Sync Products</h3>
                    <p class="text-xs text-ink-400 mb-4">Re-sync product data and stock levels from external sources.</p>
                    <button onclick="window.__syncData && window.__syncData('products')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Sync Products</button>
                </div>
                <div class="admin-section-card">
                    <h3 class="font-bold mb-2">Sync Orders</h3>
                    <p class="text-xs text-ink-400 mb-4">Re-sync order data from courier APIs.</p>
                    <button onclick="window.__syncData && window.__syncData('orders')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Sync Orders</button>
                </div>
                <div class="admin-section-card">
                    <h3 class="font-bold mb-2">Sync Inventory</h3>
                    <p class="text-xs text-ink-400 mb-4">Update stock levels from warehouse data.</p>
                    <button onclick="window.__syncData && window.__syncData('inventory')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Sync Inventory</button>
                </div>
                <div class="admin-section-card">
                    <h3 class="font-bold mb-2">Clear Cache</h3>
                    <p class="text-xs text-ink-400 mb-4">Clear all application cache and rebuild.</p>
                    <button onclick="window.__syncData && window.__syncData('cache')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Clear & Rebuild Cache</button>
                </div>
            </div>
            <div id="sync-result" class="mt-6"></div>
        </div>`;
    window.__syncData = async (type) => {
        const result = document.getElementById('sync-result');
        if (result) result.innerHTML = '<div class="flex items-center gap-2 text-sm text-ink-400"><div class="animate-spin rounded-full h-4 w-4 border-b-2 border-blue-600"></div> Syncing ' + esc(type) + '...</div>';
        try { const res = await api('/admin/api/tools/sync', { method: 'POST', body: JSON.stringify({ type }) }); if (result) result.innerHTML = `<div class="rounded-lg bg-emerald-50 text-emerald-700 px-4 py-3 text-sm font-semibold">${esc(res.message || type + ' synced successfully!')}</div>`; toast(type + ' synced!'); } catch (err) { if (result) result.innerHTML = `<div class="rounded-lg bg-brand-50 text-brand-700 px-4 py-3 text-sm font-semibold">Sync failed: ${esc(err.message)}</div>`; toast(err.message, 'err'); }
    };
}

/* ================= SIMPLE SLIDERS ================= */
export function initAdminSimpleSliders() {
    const container = document.querySelector('[data-init="initAdminSimpleSliders"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadSimpleSliders();
}

async function loadSimpleSliders() {
    const container = document.querySelector('[data-init="initAdminSimpleSliders"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/settings');
        const settings = res.settings || res.data || {};
        const sliders = settings.simple_sliders || [];
        container.innerHTML = `
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="font-display text-2xl font-black tracking-tight">Simple Sliders</h2>
                        <p class="text-sm text-ink-400 mt-1">Manage image sliders for your storefront.</p>
                    </div>
                    <button onclick="window.__addSimpleSlider && window.__addSimpleSlider()" class="rounded-xl bg-ink-950 text-white text-sm font-bold px-5 py-3 hover:bg-ink-800 transition-colors">+ Add Slider</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left px-4 py-3 font-medium">Name</th>
                                <th class="text-left px-4 py-3 font-medium">URL</th>
                                <th class="text-left px-4 py-3 font-medium">Status</th>
                                <th class="text-right px-4 py-3 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${sliders.length === 0 ? '<tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No sliders yet. Click "Add Slider" to create one.</td></tr>' :
                            sliders.map((s, i) => `
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium">${esc(s.name || 'Slider ' + (i+1))}</td>
                                    <td class="px-4 py-3 text-gray-500">${esc(s.url || '/')}</td>
                                    <td class="px-4 py-3">${s.active !== false ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-700">Active</span>' : '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-500">Inactive</span>'}</td>
                                    <td class="px-4 py-3 text-right">
                                        <button onclick="window.__editSimpleSlider && window.__editSimpleSlider(${i})" class="text-blue-600 hover:text-blue-800 text-xs font-bold mr-3">Edit</button>
                                        <button onclick="window.__deleteSimpleSlider && window.__deleteSimpleSlider(${i})" class="text-red-600 hover:text-red-800 text-xs font-bold">Delete</button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>`;
        window.__addSimpleSlider = async () => {
            const name = await modalText('Slider name:');
            if (!name) return;
            try {
                const r = await api('/admin/api/settings');
                const s = r.settings || r.data || {};
                const sliders = s.simple_sliders || [];
                sliders.push({ name, url: '/', image: '', active: true });
                await api('/admin/api/settings', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ simple_sliders: sliders })
                });
                toast('Slider added!', 'success');
                loadSimpleSliders();
            } catch (e) { toast('Failed to add slider', 'error'); }
        };
        window.__editSimpleSlider = async (index) => {
            try {
                const r = await api('/admin/api/settings');
                const s = r.settings || r.data || {};
                const sliders = s.simple_sliders || [];
                const slider = sliders[index];
                const name = await modalText('Slider name:', slider.name);
                if (name !== null) slider.name = name;
                const url = await modalText('Link URL:', slider.url);
                if (url !== null) slider.url = url;
                sliders[index] = slider;
        await api('/admin/api/settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ simple_sliders: sliders })
        });
        toast('Slider updated!', 'success');
                loadSimpleSliders();
            } catch (e) { toast('Failed to update slider', 'error'); }
        };
        window.__deleteSimpleSlider = async (index) => {
            if (!await modalConfirm('Delete this slider?')) return;
            try {
                const r = await api('/admin/api/settings');
                const s = r.settings || r.data || {};
                const sliders = s.simple_sliders || [];
                sliders.splice(index, 1);
        await api('/admin/api/settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ simple_sliders: sliders })
        });
        toast('Slider deleted!', 'success');
                loadSimpleSliders();
            } catch (e) { toast('Failed to delete slider', 'error'); }
        };
    } catch (e) {
        container.innerHTML = '<div class="p-6 text-center text-gray-500">Failed to load sliders.</div>';
    }
}

/* ================= WHATSAPP BUTTON ================= */
export function initAdminWhatsappButton() {
    const container = document.querySelector('[data-init="initAdminWhatsappButton"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    api('/admin/api/settings').then((d) => {
        const s = d.settings || {};
        container.innerHTML = `
            <div class="p-6">
                <h1 class="text-2xl font-bold mb-6">WhatsApp Floating Button</h1>
                <form id="whatsapp-form" class="admin-section-card space-y-6 max-w-lg">
                    <div>
                        <label class="block text-sm font-semibold mb-1">Enable WhatsApp Button</label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="whatsappEnabled" ${s.whatsappEnabled ? 'checked' : ''} class="w-5 h-5 rounded border-ink-300 text-brand-600 focus:ring-brand-500"><span class="text-sm text-ink-600">Show floating WhatsApp button</span></label>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-1">WhatsApp Number</label>
                        <input type="text" name="whatsappNumber" value="${esc(s.whatsappNumber || '')}" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="+8801XXXXXXXXX">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-1">Pre-filled Message</label>
                        <textarea name="whatsappMessage" class="w-full h-24 border border-ink-200 rounded-lg p-3 text-sm focus:ring-2 focus:ring-brand-500 outline-none" placeholder="Hello! I'm interested in your products.">${esc(s.whatsappMessage || '')}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-1">Button Color</label>
                        <input type="color" name="whatsappColor" value="${esc(s.whatsappColor || '#25D366')}" class="w-16 h-10 rounded border border-ink-200 cursor-pointer">
                    </div>
                    <button type="submit" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Save Settings</button>
                </form>
            </div>`;
        document.getElementById('whatsapp-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const f = e.target.elements;
            try { await api('/admin/api/settings', { method: 'POST', body: JSON.stringify({ whatsappEnabled: f.whatsappEnabled.checked, whatsappNumber: f.whatsappNumber.value.trim(), whatsappMessage: f.whatsappMessage.value.trim(), whatsappColor: f.whatsappColor.value }) }); toast('WhatsApp settings saved!'); } catch (err) { toast(err.message, 'err'); }
        });
    }).catch(() => {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load settings</div>';
    });
}

/* ================= LOCATION IMPORT ================= */
export function initAdminLocationImport() {
    const container = document.querySelector('[data-init="initAdminLocationImport"]');
    if (!container) return;
    container.innerHTML = `
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-6">Import Locations</h1>
            <div class="admin-section-card max-w-lg">
                <form id="location-import-form">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-1">Import Type</label>
                        <select name="type" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none">
                            <option value="countries">Countries</option>
                            <option value="states">States</option>
                            <option value="cities">Cities</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-1">Upload CSV/JSON File</label>
                        <input type="file" name="file" accept=".csv,.json" class="w-full text-sm text-ink-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-ink-950 file:text-white hover:file:bg-ink-800">
                    </div>
                    <button type="submit" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Import</button>
                </form>
                <div id="import-result" class="mt-4"></div>
            </div>
        </div>`;
    document.getElementById('location-import-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const file = form.elements.file.files[0];
        if (!file) { toast('Select a file', 'err'); return; }
        const fd = new FormData();
        fd.append('file', file);
        fd.append('type', form.elements.type.value);
        const result = document.getElementById('import-result');
        if (result) result.innerHTML = '<div class="text-sm text-ink-400">Importing...</div>';
        try { const res = await api('/admin/api/locations/import', { method: 'POST', body: fd, headers: {} }); if (result) result.innerHTML = `<div class="rounded-lg bg-emerald-50 text-emerald-700 px-4 py-3 text-sm font-semibold">${esc(res.message || 'Import successful!')}</div>`; toast('Locations imported!'); } catch (err) { if (result) result.innerHTML = `<div class="rounded-lg bg-brand-50 text-brand-700 px-4 py-3 text-sm font-semibold">Error: ${esc(err.message)}</div>`; toast(err.message, 'err'); }
    });
}

/* ================= LOCATION EXPORT ================= */
export function initAdminLocationExport() {
    const container = document.querySelector('[data-init="initAdminLocationExport"]');
    if (!container) return;
    container.innerHTML = `
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-6">Export Locations</h1>
            <div class="admin-section-card max-w-lg space-y-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Export Type</label>
                    <select id="export-type" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none">
                        <option value="countries">Countries</option>
                        <option value="states">States</option>
                        <option value="cities">Cities</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Format</label>
                    <select id="export-format" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 outline-none">
                        <option value="json">JSON</option>
                        <option value="csv">CSV</option>
                    </select>
                </div>
                <button onclick="window.__exportLocations && window.__exportLocations()" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Download Export</button>
            </div>
        </div>`;
    window.__exportLocations = async () => {
        const type = document.getElementById('export-type')?.value || 'countries';
        const format = document.getElementById('export-format')?.value || 'json';
        try {
            const res = await api(`/admin/api/locations/export?type=${type}&format=${format}`);
            const blob = new Blob([typeof res === 'string' ? res : JSON.stringify(res.data || res, null, 2)], { type: format === 'csv' ? 'text/csv' : 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url; a.download = `${type}_export.${format}`; a.click();
            URL.revokeObjectURL(url);
            toast('Export downloaded!');
        } catch (err) { toast(err.message, 'err'); }
    };
}

/* ================= PAYMENT METHODS ================= */
export function initAdminPaymentMethods() {
    const container = document.querySelector('[data-init="initAdminPaymentMethods"]');
    if (!container) return;
    container.innerHTML = '<div class="flex items-center justify-center h-64"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div></div>';
    loadAdminPaymentMethods();
}

async function loadAdminPaymentMethods() {
    const container = document.querySelector('[data-init="initAdminPaymentMethods"]');
    if (!container) return;
    try {
        const res = await api('/admin/api/payment-methods');
        const methods = (res.data && res.data.items) || res.items || [];
        container.innerHTML = `
            <div>
                <div class="flex items-center justify-end mb-4">
                    <button id="add-payment-method-btn" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-brand-700">Add Payment Method</button>
                </div>
                <div class="admin-table-card">
                    <table class="w-full text-sm">
                        <thead class="bg-ink-50 border-b border-ink-200">
                            <tr><th class="text-left py-3 px-4 font-semibold">Name</th><th class="text-left py-3 px-4 font-semibold">Type</th><th class="text-left py-3 px-4 font-semibold">Status</th><th class="text-left py-3 px-4 font-semibold">Config</th><th class="text-right py-3 px-4 font-semibold">Actions</th></tr>
                        </thead>
                        <tbody>${methods.length ? methods.map((m) => {
                            const v = m.value || {};
                            const configKeys = Object.keys(v.config || {}).length;
                            return `
                            <tr class="border-b border-ink-200/60 hover:bg-ink-50/50">
                                <td class="py-3 px-4 font-semibold">${esc(v.name || m.key)}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${esc(v.type || 'manual')}</td>
                                <td class="py-3 px-4">${v.active ? '<span class="text-emerald-600 font-bold text-xs">Active</span>' : '<span class="text-ink-300 text-xs">Inactive</span>'}</td>
                                <td class="py-3 px-4 text-xs text-ink-400">${configKeys ? configKeys + ' setting(s)' : '—'}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button data-edit-payment="${m.id}" class="rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:ring-brand-400">Edit</button>
                                    <button data-delete-payment="${m.id}" class="ml-1 rounded-lg ring-1 ring-ink-200 px-3 py-1.5 text-xs font-bold hover:text-brand-600 hover:ring-brand-400">Delete</button>
                                </td>
                            </tr>`;
                        }).join('') : '<tr><td colspan="5" class="py-16 text-center text-sm text-ink-400">No payment methods yet.</td></tr>'}</tbody>
                    </table>
                </div>
            </div>`;

        const configHint = (type) => type === 'bkash'
            ? '{"base_url":"https://tokenized.sandbox.bka.sh/v1.2.0-beta","app_key":"...","app_secret":"...","username":"...","password":"..."}'
            : type === 'sslcommerz' ? '{"store_id":"...","store_password":"...","sandbox":true}' : '{}';

        const methodForm = async (existing = null) => {
            const current = existing?.value || {};
            const values = await openAdminModal({
                title: existing ? 'Edit Payment Method' : 'Add Payment Method',
                fields: [
                    { name: 'name', label: 'Display name', value: current.name || '', required: true },
                    { name: 'type', label: 'Type', type: 'select', value: current.type || 'manual', options: ['cod', 'qr', 'manual', 'bkash', 'sslcommerz'].map((v) => ({ value: v, label: v })) },
                    { name: 'active', label: 'Active', type: 'checkbox', value: current.active ?? true },
                    { name: 'config', label: 'Gateway config (JSON)', type: 'textarea', value: JSON.stringify(current.config || {}), placeholder: configHint(current.type || 'manual') },
                ],
                submitLabel: existing ? 'Save' : 'Create',
            });
            if (!values) return;
            let config = {};
            if ((values.config || '').trim()) {
                try { config = JSON.parse(values.config); } catch (e) { toast('Invalid JSON config', 'err'); return; }
            }
            const body = { name: values.name, type: values.type, active: values.active, config };
            try {
                if (existing) {
                    await api('/admin/api/payment-methods/' + existing.id, { method: 'POST', body: JSON.stringify(body) });
                } else {
                    await api('/admin/api/payment-methods', { method: 'POST', body: JSON.stringify(body) });
                }
                toast(existing ? 'Payment method updated' : 'Payment method added');
                loadAdminPaymentMethods();
            } catch (err) { toast(err.message, 'err'); }
        };

        $('#add-payment-method-btn', container).addEventListener('click', () => methodForm());
        container.querySelector('tbody').addEventListener('click', async (e) => {
            const edit = e.target.closest('[data-edit-payment]');
            if (edit) {
                const method = methods.find((x) => String(x.id) === edit.dataset.editPayment);
                if (method) methodForm(method);
                return;
            }
            const del = e.target.closest('[data-delete-payment]');
            if (del) {
                if (!await modalConfirm('Delete this payment method?')) return;
                try {
                    await api('/admin/api/payment-methods/' + del.dataset.deletePayment, { method: 'DELETE' });
                    toast('Payment method deleted');
                    loadAdminPaymentMethods();
                } catch (err) { toast(err.message, 'err'); }
            }
        });
    } catch (e) {
        container.innerHTML = '<div class="text-center py-12 text-gray-500">Failed to load payment methods</div>';
    }
}

/* ================= LAUNCH ================= */
window.navigateTo = (url) => {
    window.location.href = url;
};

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
    // New features
    initAdminBrands();
    initAdminBlogPosts();
    initBlogPostForm();
    initAdminBlogCategories();
    initAdminFaqCategories();
    initAdminFaqs();
    initAdminTestimonials();
    initAdminNewsletter();
    initAdminFlashSales();
    initAdminLabels();
    initAdminReturns();
    initAdminShipments();
    initAdminInvoices();
    initInvoiceForm();
    initAdminPages();
    initPageForm();
    initAdminCountries();
    initAdminStates();
    initAdminCities();
    initAdminMedia();
    initAdminMenus();
    initAdminAds();
    initAdminDiscounts();
    initAdminTransactions();
    initAdminCustomFields();
    initAdminWidgets();
    initAdminReports();
    initAdminAttributes();
    initAdminCollections();
    initAdminBlogTags();
    initAdminLanguages();
    initAdminSettings();
    initAdminProfile();
    initAdminAdmins();
    initSystemCache();
    initSystemLogs();
    // SPA functions
    initAdminIncompleteOrders();
    initAdminCustomers();
    initAdminContactsCustomFields();
    initAdminSpecGroups();
    initAdminSpecAttributes();
    initAdminSpecTables();
    initAdminProductOptions();
    initAdminProductPrices();
    initAdminProductInventory();
    initAdminProductTags();
    initAdminLiveChat();
    initAdminSteadfasts();
    initAdminSmsGateways();
    initAdminSmsLogs();
    initAdminThemes();
    initAdminCustomCss();
    initAdminCustomJs();
    initAdminCustomHtml();
    initAdminRobotsTxt();
    initAdminThemeOptions();
    initAdminBarcodeGenerator();
    initAdminBarcodeTemplates();
    initAdminQrBarcodeGenerator();
    initAdminToolsDataSync();
    initAdminSimpleSliders();
    initAdminWhatsappButton();
    initAdminLocationImport();
    initAdminLocationExport();
    initAdminPaymentMethods();

    // Move inline "add" forms into modals (keeps their existing handlers).
    modalizeInlineForms();
}