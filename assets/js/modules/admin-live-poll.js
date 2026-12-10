const MAX_BACKOFF_MS = 60000;
const UNAUTHORIZED_FALLBACK_MESSAGE = 'Сессия истекла. Обнови страницу и войди снова.';

export function createLivePoller({ url, interval, onData, onError }) {
    let currentDelay = interval;
    let timerId = null;
    let controller = null;
    let inFlight = false;
    let stopped = false;

    const cancelPending = () => {
        if (timerId !== null) {
            window.clearTimeout(timerId);
            timerId = null;
        }
        if (controller !== null) {
            controller.abort();
            controller = null;
        }
    };

    const scheduleNext = (delay) => {
        if (stopped || document.visibilityState !== 'visible') return;
        if (timerId !== null) {
            window.clearTimeout(timerId);
        }
        timerId = window.setTimeout(() => {
            timerId = null;
            poll();
        }, delay);
    };

    const stop = () => {
        stopped = true;
        cancelPending();
        document.removeEventListener('visibilitychange', handleVisibilityChange);
        window.removeEventListener('pagehide', handlePageHide);
    };

    async function poll() {
        if (stopped || document.visibilityState !== 'visible' || inFlight) return;

        cancelPending();
        const requestController = new AbortController();
        controller = requestController;
        inFlight = true;

        try {
            const response = await fetch(url + window.location.search, {
                headers: { Accept: 'application/json' },
                signal: requestController.signal,
            });

            if (response.status === 401) {
                const message = await extractErrorMessage(response);
                stop();
                onError({ unauthorized: true, message });
                return;
            }

            if (!response.ok) {
                throw new Error(`Live request failed with status ${response.status}`);
            }

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('Unexpected live response content type');
            }

            const result = await response.json();
            if (!result || result.success !== true || typeof result.data !== 'object' || result.data === null) {
                throw new Error('Invalid live response payload');
            }

            currentDelay = interval;
            onData(result.data);
        } catch (error) {
            if (error?.name === 'AbortError') return;

            console.error('Admin live poll failed:', error);
            currentDelay = Math.min(currentDelay * 2, MAX_BACKOFF_MS);
            onError({
                unauthorized: false,
                retrySeconds: Math.round(currentDelay / 1000),
            });
        } finally {
            inFlight = false;
            if (controller === requestController) {
                controller = null;
            }
            if (!stopped && document.visibilityState === 'visible') {
                scheduleNext(currentDelay);
            }
        }
    }

    function handleVisibilityChange() {
        if (stopped) return;

        if (document.visibilityState === 'hidden') {
            cancelPending();
            return;
        }

        if (document.visibilityState === 'visible') {
            cancelPending();
            poll();
        }
    }

    function handlePageHide() {
        cancelPending();
    }

    document.addEventListener('visibilitychange', handleVisibilityChange);
    window.addEventListener('pagehide', handlePageHide);

    if (document.visibilityState === 'visible') {
        scheduleNext(currentDelay);
    }

    return { stop };
}

async function extractErrorMessage(response) {
    try {
        const result = await response.json();
        const formError = result?.errors?.form;
        if (typeof formError === 'string' && formError.trim() !== '') {
            return formError.trim();
        }
    } catch {
        // Если тело ответа 401 не является JSON, используем запасное сообщение.
    }

    return UNAUTHORIZED_FALLBACK_MESSAGE;
}
