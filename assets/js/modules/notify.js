const NOTIFY_TIMEOUT = 5000;

let container = null;

export function initNotify() {
    if (container) return;

    const existing = document.querySelector('[data-notify-list]');
    if (existing instanceof HTMLElement) {
        container = existing;
        container.querySelectorAll('.notify').forEach((toast) => {
            window.setTimeout(() => toast.remove(), NOTIFY_TIMEOUT);
        });
        return;
    }

    container = document.createElement('div');
    container.className = 'notify-list';
    container.setAttribute('aria-live', 'polite');
    container.setAttribute('data-notify-list', '');
    document.body.append(container);
}

export function notify(message, type = 'info') {
    if (!container) initNotify();

    const toast = document.createElement('p');
    toast.className = `notify notify--${type}`;
    toast.textContent = message;
    container.append(toast);

    window.setTimeout(() => toast.remove(), NOTIFY_TIMEOUT);
}
