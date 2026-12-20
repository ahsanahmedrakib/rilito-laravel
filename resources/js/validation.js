// Lightweight real-time form validation (yup-like API), vanilla JS.
// Usage:
//   import { v, bindForm } from './validation';
//   bindForm({
//     form: document.querySelector('#my-form'),
//     schema: {
//       email: v.string().required('Email is required').email('Enter a valid email'),
//       password: v.string().required('Password is required').min(8, 'At least 8 characters'),
//       confirm: v.string().required().matches('password', 'Passwords do not match'),
//     },
//     onSubmit: async (values) => { /* values are ready; submit here */ },
//   });


const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const BD_PHONE_RE = /^01\d{9}$/;
const BN_DIGITS = '০১২৩৪৫৬৭৮৯';

// Accepts 01XXXXXXXXX with optional +880/880 prefix, spaces, dashes, dots or Bengali digits.
export function normalizeBdPhone(value) {
    let digits = String(value ?? '').replace(/[০-৯]/g, (d) => String(BN_DIGITS.indexOf(d))).replace(/\D/g, '');
    if (digits.startsWith('00')) digits = digits.slice(2);
    if (digits.startsWith('880')) digits = digits.slice(3);
    if (digits.length === 10 && digits.startsWith('1')) digits = '0' + digits;
    return digits;
}
const HEX_RE = /^#[0-9a-fA-F]{6}$/;
const URL_RE = /^(https?:\/\/|\/|\.\/|\.\.\/|data:image)/i;

function valueOf(el) {
    if (el.type === 'checkbox') return el.checked;
    if (el.type === 'number') return el.value.trim() === '' ? '' : Number(el.value);
    return el.value;
}

export function collectValues(form) {
    const values = {};
    const raw = {};
    form.querySelectorAll('[name]').forEach((el) => {
        if (el.disabled) return;
        const n = el.name;
        if (el.type === 'checkbox') { values[n] = el.checked; raw[n] = el.checked; return; }
        values[n] = valueOf(el);
        raw[n] = el.value;
    });
    return { values, raw };
}

class Rule {
    constructor() { this.tests = []; this.name = 'This field'; }
    label(name) { this.name = name; return this; }
    required(msg) { return this._test((v) => v !== undefined && v !== null && v !== '' && v !== false, msg || `${this.name} is required`); }
    min(n, msg) { return this._test((v) => isEmpty(v) || (typeof v === 'number' ? v >= n : String(v).length >= n), msg || `${this.name} must be at least ${n}`); }
    max(n, msg) { return this._test((v) => isEmpty(v) || (typeof v === 'number' ? v <= n : String(v).length <= n), msg || `${this.name} must be at most ${n}`); }
    email(msg) { return this._test((v) => isEmpty(v) || EMAIL_RE.test(String(v).trim()), msg || 'Enter a valid email address'); }
    phoneBD(msg) { return this._test((v) => isEmpty(v) || BD_PHONE_RE.test(normalizeBdPhone(v)), msg || 'Enter a valid 11-digit Bangladeshi number (01XXXXXXXXX)'); }
    hex(msg) { return this._test((v) => isEmpty(v) || HEX_RE.test(String(v)), msg || 'Use a hex color like #123456'); }
    slug(msg) { return this._test((v) => isEmpty(v) || /^[a-z0-9]+(-[a-z0-9]+)*$/.test(String(v)), msg || 'Use lowercase letters, numbers and hyphens only'); }
    url(msg) { return this._test((v) => isEmpty(v) || URL_RE.test(String(v).trim()), msg || 'Enter a valid URL'); }
    regex(re, msg) { return this._test((v) => isEmpty(v) || re.test(String(v)), msg || 'Invalid format'); }
    matches(field, msg) { return this._test((v, values) => isEmpty(v) || v === values[field], msg || 'Values do not match'); }
    integer(msg) { return this._test((v) => isEmpty(v) || Number.isInteger(Number(v)), msg || 'Must be a whole number'); }
    minValue(n, msg) { return this._test((v) => isEmpty(v) || Number(v) >= n, msg || `${this.name} must be at least ${n}`); }
    _test(fn, msg) { this.tests.push({ fn, msg }); return this; }
}

function isEmpty(v) { return v === undefined || v === null || v === '' || (typeof v === 'number' && isNaN(v)); }

export const v = {
    string() { return new Rule(); },
    number() { return new Rule(); },
    email() { return new Rule().label('Email'); },
};

function errorTargetFor(input) {
    return input.parentElement && input.parentElement.querySelector('[data-validation-error]');
}

function setError(input, msg) {
    if (!input) return;
    let err = errorTargetFor(input);
    if (!err && input.parentElement) {
        err = document.createElement('p');
        err.setAttribute('data-validation-error', '1');
        err.className = 'mt-1 text-xs text-brand-600 font-semibold';
        input.parentElement.appendChild(err);
    }
    if (err) {
        err.textContent = msg || '';
        err.classList.toggle('hidden', !msg);
    }
    const baseRing = ['ring-ink-200', 'ring-ink-950', 'ring-brand-500', 'ring-2'];
    input.classList.toggle('ring-brand-500', !!msg);
    input.classList.toggle('ring-2', !!msg);
    if (!msg) { input.classList.remove('ring-brand-500', 'ring-2'); }
}

function runSchema(form, schema, { show = true, only = null } = {}) {
    const { values, raw } = collectValues(form);
    const errors = {};
    Object.keys(schema).forEach((key) => {
        const rule = schema[key];
        if (!rule || !rule.tests) return;
        const value = values[key];
        for (const t of rule.tests) {
            if (typeof t.fn === 'function' && !t.fn(value, values)) { errors[key] = t.msg; break; }
        }
    });
    if (show === false) return { valid: Object.keys(errors).length === 0, errors, values };
    form.querySelectorAll('[name]').forEach((el) => {
        if (only && el.name !== only) return;
        setError(el, errors[el.name] || '');
    });
    return { valid: Object.keys(errors).length === 0, errors, values };
}

export function validateSchema(form, schema, opts = {}) {
    return runSchema(form, schema, opts);
}

export function bindForm({ form, schema, onSubmit, onSubmitInvalid }) {
    if (!form) return;
    const fields = Object.keys(schema).filter((k) => schema[k] && schema[k].tests);
    fields.forEach((name) => {
        const input = form.elements[name];
        if (!input) return;
        const run = () => runSchema(form, schema);
        ['input', 'blur', 'change'].forEach((ev) => input.addEventListener(ev, run));
    });
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const { valid, errors, values } = runSchema(form, schema);
        if (!valid) {
            const first = fields.find((f) => errors[f]);
            if (first && form.elements[first]) form.elements[first].focus();
            if (onSubmitInvalid) onSubmitInvalid(errors);
            return;
        }
        if (onSubmit) onSubmit(values);
    });
}

/* Live validation only — does NOT intercept form submission (for native/server
   POST forms like login/register that must submit normally). */
export function bindRealtime({ form, schema }) {
    if (!form) return;
    const fields = Object.keys(schema).filter((k) => schema[k] && schema[k].tests);
    fields.forEach((name) => {
        const input = form.elements[name];
        if (!input) return;
        const run = () => runSchema(form, schema);
        ['input', 'blur', 'change'].forEach((ev) => input.addEventListener(ev, run));
    });
}
