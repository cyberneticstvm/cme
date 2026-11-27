export const posterDismissalKey = 'visionx.poster.event-poster.dismissed';
const posterCookieName = 'visionx_event_poster_dismissed';
const registrationDismissalKey = 'visionx.registration-deadline.dismissed';

export function hasDismissedPoster(storage, cookies = '') {
    try {
        if (storage.getItem(posterDismissalKey) === '1') { return true; }
    } catch {
        // Cookie fallback keeps the site usable when local storage is unavailable.
    }
    return cookies.split(';').some(cookie => cookie.trim() === `${posterCookieName}=1`);
}

export function rememberPosterDismissal(storage, setCookie) {
    try {
        storage.setItem(posterDismissalKey, '1');
        return true;
    } catch {
        try {
            setCookie(`${posterCookieName}=1; Max-Age=315360000; Path=/; SameSite=Lax`);
            return true;
        } catch {
            return false;
        }
    }
}

function initializePosterPopup() {
    const registrationDialog = document.querySelector('#registration-deadline');
    const dialog = registrationDialog ?? document.querySelector('#welcome-poster');
    if (!dialog || typeof dialog.showModal !== 'function') { return; }

    const storage = {
        getItem: key => window.localStorage.getItem(key),
        setItem: (key, value) => window.localStorage.setItem(key, value),
    };
    const getCookies = () => {
        try { return document.cookie; } catch { return ''; }
    };
    const isDismissed = () => {
        if (!registrationDialog) { return hasDismissedPoster(storage, getCookies()); }
        try { return window.sessionStorage.getItem(registrationDismissalKey) === '1'; } catch { return false; }
    };
    const rememberDismissal = () => {
        if (!registrationDialog) {
            rememberPosterDismissal(storage, cookie => { document.cookie = cookie; });
            return;
        }
        try { window.sessionStorage.setItem(registrationDismissalKey, '1'); } catch {
            // The notice can still be closed when session storage is unavailable.
        }
    };
    if (isDismissed()) { return; }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let previousFocus;
    let closing = false;
    let closeTimer;
    let backdropPointerDown = false;
    const announceVisibility = () => document.dispatchEvent(new Event('visionx:poster-visibility'));
    const finishClose = () => {
        clearTimeout(closeTimer);
        if (dialog.open) { dialog.close(); }
        dialog.classList.remove('is-closing');
        document.body.classList.remove('poster-is-open');
        announceVisibility();
        if (previousFocus?.isConnected) { previousFocus.focus({ preventScroll: true }); }
    };
    const closePoster = (persist = true) => {
        if (!dialog.open || closing) { return; }
        closing = true;
        if (persist) { rememberDismissal(); }
        if (reducedMotion.matches) { finishClose(); return; }
        dialog.classList.add('is-closing');
        closeTimer = setTimeout(finishClose, 320);
    };
    dialog.querySelectorAll('[data-dismiss-poster]').forEach(button => {
        button.addEventListener('click', () => closePoster());
    });
    dialog.addEventListener('cancel', event => { event.preventDefault(); closePoster(); });
    dialog.addEventListener('animationend', event => {
        if (event.target === dialog && event.animationName === 'poster-leave') { finishClose(); }
    });
    const isOutside = event => {
        const bounds = dialog.getBoundingClientRect();
        return event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom;
    };
    dialog.addEventListener('pointerdown', event => { backdropPointerDown = event.target === dialog && isOutside(event); });
    dialog.addEventListener('click', event => {
        if (backdropPointerDown && event.target === dialog && isOutside(event)) { closePoster(); }
        backdropPointerDown = false;
    });
    const showPopup = () => {
        if (isDismissed()) { return; }
        previousFocus = document.activeElement;
        dialog.showModal();
        document.body.classList.add('poster-is-open');
        announceVisibility();
    };
    const openingDelay = new Promise(resolve => setTimeout(resolve, 500));
    if (registrationDialog) {
        openingDelay.then(showPopup);
        return;
    }

    window.addEventListener('storage', event => {
        if (event.key === posterDismissalKey && event.newValue === '1') { closePoster(false); }
    });
    const image = dialog.querySelector('[data-popup-poster]');
    const imageReady = new Promise(resolve => {
        image.addEventListener('load', () => resolve(true), { once: true });
        image.addEventListener('error', () => resolve(false), { once: true });
    });
    image.src = image.dataset.src;
    Promise.all([imageReady, openingDelay]).then(([loaded]) => {
        if (loaded) { showPopup(); }
    });
}

if (typeof document !== 'undefined') { initializePosterPopup(); }
