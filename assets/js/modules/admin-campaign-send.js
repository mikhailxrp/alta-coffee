const CONFLICT_RETRY_MS = 10000;

export function initAdminCampaignSend() {
    const container = document.querySelector('[data-campaign-sender]');
    if (!(container instanceof HTMLElement)) return;
    if (container.dataset.campaignStatus !== 'sending') return;

    const batchUrl = container.dataset.batchUrl || '';
    const batchPauseMs = Math.max(0, Number.parseInt(container.dataset.batchPause || '1000', 10) || 1000);
    const form = container.querySelector('[data-campaign-batch-form]');
    const resumeButton = container.querySelector('[data-campaign-resume-btn]');
    const progressElement = container.querySelector('[data-campaign-progress]');
    const fractionElement = container.querySelector('[data-campaign-fraction]');
    const statusBadgeElement = container.querySelector('[data-campaign-status-badge]');
    const statusTextElement = container.querySelector('[data-campaign-status-text]');
    const sentElement = container.querySelector('[data-campaign-sent]');
    const failedElement = container.querySelector('[data-campaign-failed]');
    const skippedElement = container.querySelector('[data-campaign-skipped]');
    const pendingElement = container.querySelector('[data-campaign-pending]');

    if (!batchUrl || !(form instanceof HTMLFormElement)) return;

    let isRunning = false;
    let isStopped = false;
    let retryTimerId = null;

    function handleBeforeUnload(event) {
        if (!isRunning) return;
        event.preventDefault();
        event.returnValue = '';
    }

    function setRunning(active) {
        isRunning = active;
        if (active) {
            window.addEventListener('beforeunload', handleBeforeUnload);
        } else {
            window.removeEventListener('beforeunload', handleBeforeUnload);
        }

        if (resumeButton instanceof HTMLButtonElement) {
            resumeButton.disabled = active;
            resumeButton.setAttribute('aria-busy', String(active));
        }
    }

    function setStatusMessage(message, isError = false) {
        if (!(statusTextElement instanceof HTMLElement)) return;
        statusTextElement.textContent = message;
        statusTextElement.classList.toggle('is-error', isError);
    }

    function updateProgressView(data) {
        const sent = Number(data.sent || 0);
        const failed = Number(data.failed || 0);
        const skipped = Number(data.skipped || 0);
        const pending = Number(data.pending || 0);
        const total = Number(data.total || 0);
        const processed = sent + failed + skipped;

        if (sentElement instanceof HTMLElement) sentElement.textContent = String(sent);
        if (failedElement instanceof HTMLElement) failedElement.textContent = String(failed);
        if (skippedElement instanceof HTMLElement) skippedElement.textContent = String(skipped);
        if (pendingElement instanceof HTMLElement) pendingElement.textContent = String(pending);
        if (fractionElement instanceof HTMLElement) fractionElement.textContent = `${processed} / ${total}`;

        if (progressElement instanceof HTMLProgressElement) {
            progressElement.max = Math.max(1, total);
            progressElement.value = processed;
        }

        if (data.status === 'sent' && statusBadgeElement instanceof HTMLElement) {
            statusBadgeElement.textContent = 'Отправлена';
        }
    }

    function scheduleNext(delayMs) {
        if (isStopped) return;
        if (retryTimerId !== null) {
            window.clearTimeout(retryTimerId);
        }
        retryTimerId = window.setTimeout(() => {
            retryTimerId = null;
            void sendNextBatch();
        }, delayMs);
    }

    async function sendNextBatch() {
        if (isStopped) return;

        setRunning(true);
        setStatusMessage('Отправляем следующую порцию писем… Не закрывай вкладку.');

        try {
            const response = await fetch(batchUrl, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
            });

            let payload = null;
            try {
                payload = await response.json();
            } catch {
                payload = null;
            }

            if (response.status === 409) {
                const conflictMessage = payload?.errors?.form || 'Отправка уже идёт в другой вкладке.';
                setStatusMessage(`${conflictMessage} Повторная попытка через 10 с…`);
                scheduleNext(CONFLICT_RETRY_MS);
                return;
            }

            if (!response.ok || !payload || !payload.success) {
                const errorMessage = payload?.errors?.form || `Ошибка сервера (${response.status}). Нажми «Продолжить отправку».`;
                isStopped = true;
                setRunning(false);
                setStatusMessage(errorMessage, true);
                return;
            }

            const data = payload.data || {};
            updateProgressView(data);

            if (data.status === 'sent' || Number(data.pending || 0) === 0) {
                isStopped = true;
                container.dataset.campaignStatus = 'sent';
                setRunning(false);
                form.hidden = true;
                setStatusMessage('Рассылка завершена.');
                if (Number(data.failed || 0) > 0) {
                    window.location.reload();
                }
                return;
            }

            setStatusMessage(`Порция отправлена. Осталось получателей: ${Number(data.pending || 0)}.`);
            scheduleNext(batchPauseMs);
        } catch (error) {
            console.error('Campaign batch request failed:', error);
            isStopped = true;
            setRunning(false);
            setStatusMessage('Не удалось связаться с сервером. Нажми «Продолжить отправку», когда связь восстановится.', true);
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (isRunning && !isStopped) return;
        isStopped = false;
        void sendNextBatch();
    });

    void sendNextBatch();
}
