// Everything works without this file except the confirmation dialogs and closing an error; it only makes things quicker.

const announcer = () => document.getElementById('announcer');

const setBusy = (form, submitter, busy) => {
    const button = submitter ?? form.querySelector('button:not([type="button"])');
    form.toggleAttribute('data-sending', busy);
    if (!button) return;
    button.setAttribute('aria-busy', String(busy));
    const label = button.querySelector('[data-label]');
    if (label && button.dataset.busy) {
        if (busy) {
            label.dataset.label = label.textContent;
            label.textContent = button.dataset.busy;
        } else if (label.dataset.label) {
            label.textContent = label.dataset.label;
        }
    }
};

/** Shows the new page without losing the scroll position. */
const swap = (html, focusId) => {
    const page = new DOMParser().parseFromString(html, 'text/html');
    const next = page.querySelector('main');
    const current = document.querySelector('main');
    if (!next || !current) return false;
    current.replaceWith(next);
    announcer().textContent = next.querySelector('[data-flash]')?.textContent.trim() ?? '';
    const target = next.querySelector('[autofocus]') ?? (focusId ? document.getElementById(focusId) : null);
    target?.focus({ preventScroll: true });
    return true;
};

const showOffline = () => {
    const template = document.getElementById('offline-message');
    document.querySelector('[data-flash]')?.remove();
    document.querySelector('main').prepend(template.content.cloneNode(true));
    announcer().textContent = template.content.textContent.trim();
};

const sendInBackground = async (form, submitter) => {
    let response;
    let html;
    try {
        response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'text/html' },
        });
        html = await response.text();
    } catch {
        setBusy(form, submitter, false);
        showOffline();
        return;
    }
    // Signed out or refused: load the page again to show where things stand
    if (!response.ok || new URL(response.url).pathname !== location.pathname) {
        location.assign(response.ok ? response.url : location.href);
    } else if (!swap(html, submitter?.id)) {
        location.reload();
    }
};

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.method === 'dialog') return;
    if (form.hasAttribute('data-sending')) {
        event.preventDefault();
        return;
    }
    if (form.hasAttribute('data-async')) {
        event.preventDefault();
        sendInBackground(form, event.submitter);
    }
    setBusy(form, event.submitter, true);
});

// The browser may restore a page with its buttons still busy
window.addEventListener('pageshow', (event) => {
    if (event.persisted) document.querySelectorAll('form[data-sending]').forEach((form) => setBusy(form, null, false));
});

document.addEventListener('click', async (event) => {
    const opener = event.target.closest('[data-dialog]');
    if (opener) {
        document.getElementById(opener.dataset.dialog)?.showModal();
        return;
    }

    const close = event.target.closest('[data-flash-close]');
    if (close) {
        close.closest('[data-flash]').remove();
        return;
    }

    const copy = event.target.closest('[data-copy]');
    if (copy) {
        const input = document.getElementById(copy.dataset.copy);
        try {
            await navigator.clipboard.writeText(input.value);
            copy.querySelector('[data-label]').textContent = copy.dataset.copied;
            announcer().textContent = copy.dataset.copied;
        } catch {
            input.focus();
            input.select();
        }
    }
});

// Back in the app: show what the others have changed in the meantime
let checkedAt = Date.now();
document.addEventListener('visibilitychange', async () => {
    const main = document.querySelector('main[data-live]');
    const typing = main && [...main.querySelectorAll('input[type="text"]')].some((input) => input.value !== input.defaultValue || input === document.activeElement);
    if (document.visibilityState !== 'visible' || !main || typing || Date.now() - checkedAt < 5000) return;
    checkedAt = Date.now();
    try {
        const response = await fetch(location.href, { headers: { Accept: 'text/html' } });
        if (response.ok && new URL(response.url).pathname === location.pathname) swap(await response.text());
    } catch {
        // Offline: keep showing the last state
    }
});

// Start page: the words of the big sentence light up one after another while scrolling
const reveal = document.querySelector('[data-reveal]');
if (reveal && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const words = [...reveal.querySelectorAll('[data-word]')];
    let queued = false;
    const update = () => {
        queued = false;
        const { top, height } = reveal.getBoundingClientRect();
        // Starts when the sentence enters the lower part of the window, done well before it leaves
        const progress = (innerHeight * 0.85 - top) / (height + innerHeight * 0.2);
        words.forEach((word, index) => word.classList.toggle('is-read', word.classList.contains('is-read') || index < progress * words.length));
    };
    reveal.setAttribute('data-reveal-ready', '');
    update();
    addEventListener('scroll', () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(update);
    }, { passive: true });
}
