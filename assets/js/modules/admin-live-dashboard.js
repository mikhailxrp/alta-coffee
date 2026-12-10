import { createLivePoller } from './admin-live-poll.js';

const METRIC_HIGHLIGHT_MS = 2000;
const STATUS_ACTIVE_TEXT = 'Обновляется автоматически';

export function initAdminLiveDashboard() {
    const section = document.querySelector('[data-live-dashboard]');
    if (!(section instanceof HTMLElement)) return;

    const url = section.dataset.liveUrl;
    const interval = Number(section.dataset.liveInterval);
    if (!url || !Number.isFinite(interval) || interval <= 0) return;

    const statusElement = section.querySelector('[data-live-status]');
    const todayElement = section.querySelector('[data-live-today]');
    const metricElements = [...section.querySelectorAll('[data-live-metric]')];
    const highlightTimers = new Map();

    createLivePoller({
        url,
        interval,
        onData: (data) => {
            setStatusOk(statusElement);

            if (todayElement instanceof HTMLElement && typeof data.todayLabel === 'string') {
                if (todayElement.textContent !== data.todayLabel) {
                    todayElement.textContent = data.todayLabel;
                }
            }

            metricElements.forEach((element) => {
                const metricKey = element.dataset.liveMetric;
                if (!metricKey || !Object.hasOwn(data, metricKey)) return;

                const nextValue = String(data[metricKey]);
                if (element.textContent.trim() === nextValue) return;

                element.textContent = nextValue;
                highlightMetric(element, highlightTimers);
            });
        },
        onError: (info) => {
            setStatusError(statusElement, info);
        },
    });
}

function highlightMetric(element, timers) {
    const previousTimer = timers.get(element);
    if (previousTimer !== undefined) {
        window.clearTimeout(previousTimer);
    }

    element.classList.add('is-updated');
    const timerId = window.setTimeout(() => {
        element.classList.remove('is-updated');
        timers.delete(element);
    }, METRIC_HIGHLIGHT_MS);
    timers.set(element, timerId);
}

function setStatusOk(statusElement) {
    if (!(statusElement instanceof HTMLElement)) return;
    statusElement.textContent = STATUS_ACTIVE_TEXT;
    statusElement.classList.remove('admin-live-status--error');
}

function setStatusError(statusElement, info) {
    if (!(statusElement instanceof HTMLElement)) return;
    statusElement.classList.add('admin-live-status--error');
    statusElement.textContent = info.unauthorized
        ? info.message
        : `Нет связи с сервером. Повторим через ${info.retrySeconds} с`;
}
