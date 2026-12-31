import Alpine from 'alpinejs';

/*
|--------------------------------------------------------------------------
| Theme handling
|--------------------------------------------------------------------------
| Priority: saved localStorage preference > site default (html data-default-theme)
| > system preference. Applied to <html data-theme="...">.
*/
const THEMES = ['dark', 'light', 'nexora'];
const STORAGE_KEY = 'nexora-theme';

function resolveTheme() {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved && THEMES.includes(saved)) return saved;
    const fallback = document.documentElement.dataset.defaultTheme;
    if (fallback && THEMES.includes(fallback)) return fallback;
    return window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
}

function applyTheme(theme) {
    if (!THEMES.includes(theme)) theme = 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    document.documentElement.style.colorScheme = theme === 'light' ? 'light' : 'dark';
}

applyTheme(resolveTheme());

window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', () => {
    if (!localStorage.getItem(STORAGE_KEY)) applyTheme(resolveTheme());
});

window.Alpine = Alpine;

Alpine.store('theme', {
    current: document.documentElement.getAttribute('data-theme') || 'dark',
    set(theme) {
        if (!THEMES.includes(theme)) return;
        this.current = theme;
        applyTheme(theme);
        localStorage.setItem(STORAGE_KEY, theme);
    },
});

Alpine.store('toast', {
    items: [],
    push(message, type = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, message, type });
        setTimeout(() => this.remove(id), 5000);
    },
    remove(id) {
        this.items = this.items.filter((i) => i.id !== id);
    },
});

window.toast = (message, type) => Alpine.store('toast').push(message, type);

Alpine.data('themeSwitcher', () => ({
    open: false,
    themes: [
        { key: 'dark', label: 'تیره', icon: '🌙' },
        { key: 'light', label: 'روشن', icon: '☀️' },
        { key: 'nexora', label: 'Nexora', icon: '✦' },
    ],
}));

Alpine.data('mobileMenu', () => ({
    open: false,
    toggle() {
        this.open = !this.open;
        document.body.style.overflow = this.open ? 'hidden' : '';
    },
    close() {
        this.open = false;
        document.body.style.overflow = '';
    },
}));

Alpine.start();

/* ---------- Scroll reveal ---------- */
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (!reduceMotion && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -30px 0px' }
    );
    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));
} else {
    document.querySelectorAll('.reveal').forEach((el) => el.classList.add('is-visible'));
}

/* ---------- Flash toasts from server ---------- */
document.addEventListener('alpine:init', () => {
    const flash = window.__flash || {};
    if (flash.success) Alpine.store('toast').push(flash.success, 'success');
    if (flash.error) Alpine.store('toast').push(flash.error, 'error');
});

/* ---------- Rich text toolbar (plain HTML textarea enhancement) ---------- */
function enhanceRichText(textarea) {
    if (textarea.dataset.enhanced) return;
    textarea.dataset.enhanced = '1';
    const wrap = document.createElement('div');
    wrap.className = 'flex flex-wrap gap-1.5 mb-2';
    const buttons = [
        ['B', 'bold', 'پررنگ'],
        ['I', 'italic', 'کج'],
        ['H2', 'h2', 'عنوان ۲'],
        ['H3', 'h3', 'عنوان ۳'],
        ['•', 'ul', 'فهرست'],
        ['1.', 'ol', 'فهرست شماره‌دار'],
        ['«»', 'blockquote', 'نقل قول'],
        ['A', 'a', 'پیوند'],
        ['🖼', 'img', 'تصویر'],
        ['P', 'p', 'پاراگراف'],
    ];
    buttons.forEach(([label, cmd, title]) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = label;
        btn.className = 'btn btn-secondary btn-xs';
        btn.title = title;
        btn.addEventListener('click', () => {
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selected = textarea.value.slice(start, end);
            let insert = '';
            if (cmd === 'bold') insert = `<strong>${selected || 'متن پررنگ'}</strong>`;
            else if (cmd === 'italic') insert = `<em>${selected || 'متن کج'}</em>`;
            else if (cmd === 'h2') insert = `<h2>${selected || 'عنوان'}</h2>`;
            else if (cmd === 'h3') insert = `<h3>${selected || 'عنوان'}</h3>`;
            else if (cmd === 'ul') insert = `<ul>\n  <li>${selected || 'مورد اول'}</li>\n  <li>مورد دوم</li>\n</ul>`;
            else if (cmd === 'ol') insert = `<ol>\n  <li>${selected || 'مورد اول'}</li>\n  <li>مورد دوم</li>\n</ol>`;
            else if (cmd === 'blockquote') insert = `<blockquote>${selected || 'متن نقل قول'}</blockquote>`;
            else if (cmd === 'a') insert = `<a href="https://" target="_blank" rel="noopener">${selected || 'متن پیوند'}</a>`;
            else if (cmd === 'img') insert = `<img src="/storage/media/..." alt="${selected || 'توضیح تصویر'}" loading="lazy">`;
            else insert = `<p>${selected || 'متن جدید'}</p>`;
            textarea.setRangeText(insert, start, end, 'end');
            textarea.focus();
            textarea.dispatchEvent(new Event('input'));
        });
        wrap.appendChild(btn);
    });
    textarea.parentNode.insertBefore(wrap, textarea);
}
document.querySelectorAll('[data-richtext]').forEach(enhanceRichText);

/* ---------- Confirm guard and copy helper ---------- */
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    const text = btn.dataset.copy;
    navigator.clipboard?.writeText(text).then(() => window.toast('کپی شد.', 'success'));
});

/* ---------- Scroll progress bar ---------- */
const progress = document.createElement('div');
progress.className = 'page-progress';
document.body.appendChild(progress);
let scrolling = false;
window.addEventListener('scroll', () => {
    if (scrolling) return;
    scrolling = true;
    requestAnimationFrame(() => {
        const h = document.documentElement.scrollHeight - window.innerHeight;
        progress.style.width = h > 0 ? `${Math.min(100, (window.scrollY / h) * 100)}%` : '0%';
        progress.style.opacity = window.scrollY > 80 ? '1' : '0';
        scrolling = false;
    });
});

/* ---------- Declarative confirmation (CSP-safe replacement for inline onsubmit) ---------- */
document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
});

/* ---------- Refund items form helper ---------- */
document.querySelectorAll('form[data-refund-form]').forEach((form) => {
    const updateTotal = () => {
        let total = 0;
        form.querySelectorAll('[data-refund-row]').forEach((row) => {
            const selected = row.querySelector('[data-refund-selected]');
            const qtyInput = row.querySelector('[data-refund-qty]');
            const amountInput = row.querySelector('[data-refund-amount]');
            if (!qtyInput || !amountInput) return;
            const qty = parseInt(qtyInput.value || '0', 10) || 0;
            if (qty <= 0) return;
            if (selected && !selected.checked) return;
            total += parseInt(amountInput.value || '0', 10) || 0;
        });
        const display = form.querySelector('[data-refund-total-display]');
        if (display) display.textContent = total.toLocaleString('fa-IR');
    };
    form.addEventListener('input', (event) => {
        const target = event.target;
        if (target.matches('[data-refund-qty]')) {
            const row = target.closest('[data-refund-row]');
            const amountInput = row?.querySelector('[data-refund-amount]');
            const unitPrice = parseInt(row?.dataset.refundUnitPrice || '0', 10) || 0;
            const qty = parseInt(target.value || '0', 10) || 0;
            if (amountInput) amountInput.value = qty > 0 ? qty * unitPrice : 0;
        }
        updateTotal();
    });
    form.addEventListener('change', updateTotal);
    updateTotal();
});
