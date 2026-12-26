import Alpine from 'alpinejs';

const base = document.querySelector('meta[name="base-url"]')?.content ?? '';
const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/** Per visitor data is fetched after load so the HTML itself can be cached. */
Alpine.store('me', {
    user: null,
    items: [],
    personal: 0,
    seen: JSON.parse(localStorage.getItem('smf_read') || '[]'),
    get unread() {
        return this.items.filter((i) => !i.read && !this.seen.includes(i.id)).length + this.personal;
    },
    isRead(item) {
        return item.read || this.seen.includes(item.id);
    },
    async load() {
        try {
            const res = await fetch(`${base}/me/state`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) return;
            const data = await res.json();
            Object.assign(this, { user: data.user, items: data.items, personal: data.unreadPersonal });
            // A new personal notification since the last page rings the bell.
            const before = Number(localStorage.getItem('smf_unread') || 0);
            localStorage.setItem('smf_unread', data.unreadPersonal);
            if (data.unreadPersonal > before) window.announceWithBell?.();
        } catch { /* the bell is optional */ }
    },
    mark(ids) {
        if (!ids.length) return;
        this.seen = [...new Set([...this.seen, ...ids])].slice(-200);
        localStorage.setItem('smf_read', JSON.stringify(this.seen));
        if (this.user) {
            this.personal = 0;
            fetch(`${base}/me/read`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ ids }),
                keepalive: true,
            });
        }
    },
});

window.Alpine = Alpine;
Alpine.start();
Alpine.store('me').load();

// Temple bell: rings when the site is opened or reloaded, on success messages and on a tap.
const ghanti = document.querySelector('[data-ghanti]');
let bell;
window.ringBell = () => {
    if (!ghanti) return Promise.resolve();
    bell ??= new Audio(ghanti.dataset.src);
    bell.currentTime = 0;
    return bell.play().then(() => {
        sessionStorage.setItem('smf_rang', '1');
        ghanti.querySelector('svg').animate(
            [0, 22, -18, 14, -10, 6, 0].map((angle) => ({ transform: `rotate(${angle}deg)` })),
            { duration: 1600, easing: 'ease-in-out' },
        );
    });
};
ghanti?.addEventListener('click', () => window.ringBell().catch(() => {}));

// Browsers may block sound until the visitor touches the page; if so, ring on that first touch.
// iPhones only report taps on plain page areas as pointer or touch events, not as clicks.
const TAPS = ['pointerup', 'touchend', 'click', 'keydown'];
let waiting = false;
window.announceWithBell = () => window.ringBell().catch(() => {
    if (waiting) return;
    waiting = true;
    const retry = () => window.ringBell().then(() => {
        TAPS.forEach((type) => document.removeEventListener(type, retry, true));
        waiting = false;
    }).catch(() => {});
    TAPS.forEach((type) => document.addEventListener(type, retry, true));
});

const arrived = performance.getEntriesByType('navigation')[0]?.type === 'reload' || !sessionStorage.getItem('smf_arrived');
sessionStorage.setItem('smf_arrived', '1');
const welcome = document.querySelector('[data-welcome]');
welcome?.addEventListener('click', () => {
    welcome.hidden = true;
    window.ringBell().catch(() => {});
});
if (arrived && welcome) {
    // Arriving on the site: ring at once, or ask for the one tap the browser requires.
    window.ringBell().catch(() => { welcome.hidden = false; });
} else if (!sessionStorage.getItem('smf_rang') || document.querySelector('[data-ring]')) {
    window.announceWithBell();
}

// Prevent double submission of bookings and donations.
document.addEventListener('submit', (e) => {
    const button = e.target.querySelector('[data-once]');
    if (button) setTimeout(() => { button.disabled = true; }, 0);
});
window.addEventListener('pageshow', () => document.querySelectorAll('[data-once]').forEach((b) => { b.disabled = false; }));

document.querySelectorAll('[data-share]').forEach((button) => button.addEventListener('click', async () => {
    const data = { title: document.title, url: location.href };
    if (navigator.share) return navigator.share(data).catch(() => {});
    await navigator.clipboard.writeText(data.url);
    button.textContent = document.documentElement.lang === 'hi' ? 'लिंक कॉपी हुआ' : 'Link copied';
}));

// Dates show as dd/mm/yyyy; the form still submits yyyy-mm-dd.
const dates = document.querySelectorAll('input[type=date]');
if (dates.length) {
    Promise.all([import('flatpickr'), import('flatpickr/dist/flatpickr.min.css')]).then(([{ default: flatpickr }]) => {
        dates.forEach((input) => {
            const picker = flatpickr(input, {
                dateFormat: 'Y-m-d', altInput: true, altFormat: 'd/m/Y', allowInput: true, disableMobile: true,
                minDate: input.min || null, maxDate: input.max || null,
            });
            const shown = picker.altInput;
            shown.placeholder = 'dd/mm/yyyy';
            shown.inputMode = 'numeric';
            if (input.id) {
                shown.id = `${input.id}_shown`;
                document.querySelector(`label[for="${input.id}"]`)?.setAttribute('for', shown.id);
            }
            if (input.getAttribute('form')) shown.setAttribute('form', input.getAttribute('form'));
        });
    });
}

// Highlights the section being read in a sticky section menu.
const sectionNav = document.querySelector('[data-section-nav]');
if (sectionNav) {
    const links = [...sectionNav.querySelectorAll('a[href^="#"]')];
    const observer = new IntersectionObserver((entries) => entries.filter((e) => e.isIntersecting).forEach((entry) => {
        links.forEach((link) => {
            const active = link.hash === `#${entry.target.id}`;
            link.setAttribute('aria-current', active);
            const row = link.parentElement;
            if (active) row.scrollTo({ left: link.offsetLeft - (row.clientWidth - link.clientWidth) / 2, behavior: 'smooth' });
        });
    }), { rootMargin: '-35% 0px -60% 0px' });
    links.forEach((link) => { const section = document.querySelector(link.hash); if (section) observer.observe(section); });
}
