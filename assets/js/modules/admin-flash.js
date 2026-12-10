const DEFAULT_HIDE_DELAY_MS = 5000;
const ERROR_HIDE_DELAY_MS = 8000;
const CLOSE_ANIMATION_MS = 240;

export function initAdminFlash() {
    const list = document.querySelector('[data-admin-flash-list]');
    if (!(list instanceof HTMLElement)) return;

    const items = list.querySelectorAll('[data-admin-flash]');
    if (!items.length) return;

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    items.forEach((item) => {
        if (!(item instanceof HTMLElement)) return;
        setupFlashItem(item, list, prefersReducedMotion);
    });
}

function setupFlashItem(item, list, prefersReducedMotion) {
    const delayMs = item.dataset.flashType === 'error' ? ERROR_HIDE_DELAY_MS : DEFAULT_HIDE_DELAY_MS;
    const closeButton = item.querySelector('[data-admin-flash-close]');
    let timerId = null;
    let isClosing = false;

    function clearTimer() {
        if (timerId !== null) {
            window.clearTimeout(timerId);
            timerId = null;
        }
    }

    function dismiss() {
        if (isClosing) return;
        isClosing = true;
        clearTimer();

        if (prefersReducedMotion) {
            removeItem(item, list);
            return;
        }

        item.classList.add('is-closing');
        window.setTimeout(() => removeItem(item, list), CLOSE_ANIMATION_MS);
    }

    function scheduleDismiss() {
        if (isClosing) return;
        clearTimer();
        timerId = window.setTimeout(dismiss, delayMs);
    }

    if (closeButton instanceof HTMLButtonElement) {
        closeButton.addEventListener('click', dismiss);
    }

    item.addEventListener('mouseenter', clearTimer);
    item.addEventListener('mouseleave', scheduleDismiss);
    item.addEventListener('focusin', clearTimer);
    item.addEventListener('focusout', scheduleDismiss);

    scheduleDismiss();
}

function removeItem(item, list) {
    item.remove();
    if (!list.querySelector('[data-admin-flash]')) {
        list.remove();
    }
}
