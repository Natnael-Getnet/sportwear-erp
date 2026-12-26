import Alpine from 'alpinejs';

const currency = document.querySelector('meta[name="currency"]')?.content ?? '';

const money = (n) =>
    `${currency} ${Number(n).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`.trim();

/* -------------------------------------------------------------------------
 * Theme: "light" | "dark" | "system" (saved in localStorage).
 * The first paint is handled by partials/theme-script.blade.php in <head>.
 * ---------------------------------------------------------------------- */
const media = window.matchMedia('(prefers-color-scheme: dark)');

function applyTheme(theme) {
    const dark = theme === 'dark' || (theme === 'system' && media.matches);
    document.documentElement.classList.toggle('dark', dark);
}

window.setTheme = (theme) => {
    localStorage.setItem('theme', theme);
    applyTheme(theme);
};

media.addEventListener('change', () => applyTheme(localStorage.getItem('theme') ?? 'system'));

/* -------------------------------------------------------------------------
 * Phone keyboard: while a text field has focus, <html> gets "keyboard-open".
 * CSS then hides the bottom tab bar and un-sticks the Save bar, so they don't
 * float above the keyboard and cover the field being typed in.
 * ---------------------------------------------------------------------- */
const phone = window.matchMedia('(max-width: 767px)');
const typingTypes = ['text', 'number', 'search', 'email', 'tel', 'password', 'url'];
const isTypingField = (el) => el?.tagName === 'TEXTAREA' || (el?.tagName === 'INPUT' && typingTypes.includes(el.type));

document.addEventListener('focusin', (e) => {
    if (phone.matches && isTypingField(e.target)) document.documentElement.classList.add('keyboard-open');
});
document.addEventListener('focusout', () => {
    // Moving to the next field keeps the keyboard open, so wait and check what has focus now
    setTimeout(() => {
        if (!isTypingField(document.activeElement)) document.documentElement.classList.remove('keyboard-open');
    }, 50);
});

/* -------------------------------------------------------------------------
 * Document forms (<form data-enter-next>): the keyboard's Enter / "Go" key
 * moves to the next field instead of saving the form by accident.
 * ---------------------------------------------------------------------- */
document.addEventListener('keydown', (e) => {
    const form = e.target.closest?.('form[data-enter-next]');
    if (e.key !== 'Enter' || e.defaultPrevented || !form || e.target.tagName !== 'INPUT') return;
    e.preventDefault();
    const fields = [...form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([readonly]), button[type=button][class*=input]')]
        .filter((el) => el.offsetParent !== null);
    const next = fields[fields.indexOf(e.target) + 1];
    next ? next.focus() : e.target.blur(); // last field: close the keyboard
});

/* -------------------------------------------------------------------------
 * Filter forms (method GET): keep the URL clean.
 *  - empty fields are not sent  (?q=&type=  ->  nothing)
 * ---------------------------------------------------------------------- */
const isFilterForm = (form) => form && form.method.toLowerCase() === 'get';

const filterUrl = (form) => {
    const params = new URLSearchParams();
    for (const [key, value] of new FormData(form)) {
        if (value !== '') params.append(key, value);
    }
    const query = params.toString();
    return (form.getAttribute('action') || location.pathname) + (query ? `?${query}` : '');
};

document.addEventListener('submit', (e) => {
    if (!isFilterForm(e.target) || e.target.hasAttribute('data-live')) return;
    e.target.querySelectorAll('input[name], select[name]').forEach((el) => {
        if (el.value === '') el.disabled = true;
    });
});

/* -------------------------------------------------------------------------
 * Live filters: <form method="GET" data-live> + <div id="results">.
 * Typing (or changing a select / date / picker) reloads only #results,
 * so the search box keeps focus. No "Go" button needed.
 * ---------------------------------------------------------------------- */
let liveTimer;
let liveRequest = 0;

async function refreshResults(form) {
    const url = filterUrl(form);
    const request = ++liveRequest;
    const results = document.getElementById('results');
    results?.classList.add('opacity-60');

    const html = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then((r) => r.text());
    if (request !== liveRequest) return; // a newer search already started

    const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('results');
    if (results && fresh) results.replaceWith(fresh);
    history.replaceState(null, '', url);
}

const liveForm = (el) => el.closest?.('form[data-live]');

document.addEventListener('submit', (e) => {
    if (!liveForm(e.target)) return;
    e.preventDefault();
    clearTimeout(liveTimer);
    refreshResults(e.target);
});

document.addEventListener('input', (e) => {
    const form = liveForm(e.target);
    if (!form || !['search', 'text'].includes(e.target.type)) return;
    clearTimeout(liveTimer);
    liveTimer = setTimeout(() => refreshResults(form), 300);
});

document.addEventListener('change', (e) => {
    const form = liveForm(e.target);
    if (form && !['search', 'text'].includes(e.target.type)) refreshResults(form);
});

// <x-combobox> inside a live form (e.g. customer filter)
document.addEventListener('picked', (e) => {
    const form = liveForm(e.target);
    if (form) setTimeout(() => refreshResults(form)); // after Alpine updates the hidden input
});

/* -------------------------------------------------------------------------
 * Searchable select. See resources/views/components/combobox.blade.php
 *   options: [{ id, label }]   (search matches every word in the label,
 *                               so "arsenal home xl" finds "ARS-2627-HOME-XL · Arsenal ...")
 * ---------------------------------------------------------------------- */
Alpine.data('combobox', ({ options, value = '' }) => ({
    options,
    value: value ?? '',
    query: '',
    open: false,
    active: 0,

    get results() {
        const words = this.query.toLowerCase().split(/\s+/).filter(Boolean);
        return this.options
            .filter((o) => words.every((w) => o.label.toLowerCase().includes(w)))
            .slice(0, 50);
    },
    get selectedLabel() {
        return this.options.find((o) => o.id == this.value)?.label ?? '';
    },
    toggle() {
        this.open ? this.close() : this.show();
    },
    show() {
        this.open = true;
        this.query = '';
        this.active = 0;
        // Show + focus right now (still inside the click), so typing straight away
        // isn't lost and phones open the keyboard.
        this.$refs.panel.classList.remove('hidden');
        this.$refs.search.focus();
        // On a phone, move the picker to the top of the screen so the list isn't under the keyboard
        if (phone.matches) setTimeout(() => this.$el.scrollIntoView({ block: 'start', behavior: 'smooth' }), 300);
    },
    close() {
        this.open = false;
    },
    move(step) {
        this.active = Math.max(0, Math.min(this.results.length - 1, this.active + step));
        this.$nextTick(() => this.$refs.list.children[this.active]?.scrollIntoView({ block: 'nearest' }));
    },
    choose(option) {
        if (!option) return;
        this.value = option.id;
        this.close();
        this.$nextTick(() => this.$dispatch('picked', option)); // parent can react (e.g. fill rate)
    },
}));

/* -------------------------------------------------------------------------
 * Editable child table (like ERPNext's grid inside a form).
 * Used by Sales Invoice, Purchase Invoice and Stock Reconciliation.
 *   catalog: [{id, label, rate, stock}]
 *   rows:    [{item_id, qty, rate, discount_percentage, is_free_item}]
 *   discount: invoice discount amount (Sales Invoice only)
 * Same calculation as SalesInvoiceItem::amountFor() on the server.
 * ---------------------------------------------------------------------- */
Alpine.data('childTable', ({ catalog, rows, withRate = true, discount = 0 }) => ({
    catalog,
    withRate,
    discount: discount || '',
    rows: [],
    nextKey: 0,

    init() {
        (rows.length ? rows : [{}]).forEach((row) => this.add(row));
    },
    item(row) {
        return this.catalog.find((i) => i.id == row.item_id);
    },
    pick(row) {
        const item = this.item(row);
        if (item && this.withRate) row.rate = item.rate;
    },
    add(row = {}) {
        // is_free_item comes back as "0"/"1" after a failed save, so turn it into a real true/false
        const isFree = [true, 1, '1'].includes(row.is_free_item);
        this.rows.push({ item_id: '', qty: 1, rate: 0, discount_percentage: '', ...row, is_free_item: isFree, key: this.nextKey++ });
    },
    remove(index) {
        this.rows.splice(index, 1);
    },
    amount(row) {
        if (row.is_free_item) return 0;
        const gross = (Number(row.qty) || 0) * (Number(row.rate) || 0);
        return gross * (1 - (Number(row.discount_percentage) || 0) / 100);
    },
    get total() {
        return this.rows.reduce((sum, row) => sum + this.amount(row), 0);
    },
    get grandTotal() {
        return this.total - (Number(this.discount) || 0);
    },
    money,
}));

/* -------------------------------------------------------------------------
 * Item Attribute values table (Value | Abbr). Enter moves to the next row,
 * adding one at the end. See resources/views/item-attributes/form.blade.php
 * ---------------------------------------------------------------------- */
Alpine.data('attributeValues', (rows = []) => ({
    rows: [],
    nextKey: 0,

    init() {
        (rows.length ? rows : [{}, {}, {}]).forEach((row) => this.add(row, false));
    },
    add(row = {}, focus = true) {
        this.rows.push({ value: '', abbr: '', ...row, key: this.nextKey++ });
        if (focus) this.$nextTick(() => this.$root.querySelectorAll('input[aria-label="Value"]')[this.rows.length - 1]?.focus());
    },
    remove(index) {
        this.rows.splice(index, 1);
        if (!this.rows.length) this.add({}, false);
    },
    next(index) {
        if (index === this.rows.length - 1) return this.add();
        this.$root.querySelectorAll('input[aria-label="Value"]')[index + 1]?.focus();
    },
    // Same as the server: "Medium" -> "MEDIUM" (shown as a hint when Abbr is empty)
    abbrFor(value) {
        return (value || '').normalize('NFKD').replace(/[^A-Za-z0-9]/g, '').toUpperCase();
    },
}));

/* -------------------------------------------------------------------------
 * Installable app (PWA). The service worker (public/sw.js) only works on
 * HTTPS or localhost, so on plain http:// nothing happens.
 *  - Android / Chrome: the "Install app" button uses the browser's own prompt
 *  - iPhone: no prompt exists, so the More page explains Share → Add to Home Screen
 * ---------------------------------------------------------------------- */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));
}

let installPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    installPrompt = e;
    window.dispatchEvent(new CustomEvent('install-available'));
});

Alpine.data('installApp', () => ({
    canInstall: !!installPrompt,
    installed: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,
    isIos: /iphone|ipad|ipod/i.test(navigator.userAgent),

    init() {
        window.addEventListener('install-available', () => (this.canInstall = true));
        window.addEventListener('appinstalled', () => { this.installed = true; this.canInstall = false; });
    },
    async install() {
        if (!installPrompt) return;
        installPrompt.prompt();
        await installPrompt.userChoice;
        installPrompt = null;
        this.canInstall = false;
    },
}));

window.Alpine = Alpine;
Alpine.start();
