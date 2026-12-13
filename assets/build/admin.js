'use strict';

const __modules = Object.create(null);

// Module: assets/js/modules/admin-campaign-send.js

__modules['modules/admin-campaign-send.js'] = (() => {
    const __exports = Object.create(null);
    const CONFLICT_RETRY_MS = 10000;

    function initAdminCampaignSend() {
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
    __exports.initAdminCampaignSend = initAdminCampaignSend;
    return __exports;
})();

// Module: assets/js/modules/admin-confirm.js

__modules['modules/admin-confirm.js'] = (() => {
    const __exports = Object.create(null);
    function initAdminConfirm() {
        const dialog = document.querySelector('[data-admin-confirm-dialog]');
        if (!(dialog instanceof HTMLDialogElement)) return;

        const textElement = dialog.querySelector('[data-admin-confirm-text]');
        const confirmButton = dialog.querySelector('[data-admin-confirm-submit]');
        const cancelButtons = dialog.querySelectorAll('[data-admin-confirm-cancel]');
        if (!(textElement instanceof HTMLElement) || !(confirmButton instanceof HTMLButtonElement)) {
            return;
        }

        let pendingForm = null;

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;

            const message = form.dataset.confirmMessage;
            if (!message || form.dataset.confirmBypass === 'true') return;

            event.preventDefault();
            pendingForm = form;
            textElement.textContent = message;
            dialog.showModal();
        });

        confirmButton.addEventListener('click', () => {
            if (!(pendingForm instanceof HTMLFormElement)) {
                dialog.close();
                return;
            }

            const formToSubmit = pendingForm;
            pendingForm = null;
            formToSubmit.dataset.confirmBypass = 'true';
            dialog.close();
            formToSubmit.submit();
        });

        cancelButtons.forEach((button) => {
            button.addEventListener('click', () => {
                pendingForm = null;
                dialog.close();
            });
        });

        dialog.addEventListener('cancel', () => {
            pendingForm = null;
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                pendingForm = null;
                dialog.close();
            }
        });
    }
    __exports.initAdminConfirm = initAdminConfirm;
    return __exports;
})();

// Module: assets/js/modules/admin-flash.js

__modules['modules/admin-flash.js'] = (() => {
    const __exports = Object.create(null);
    const DEFAULT_HIDE_DELAY_MS = 5000;
    const ERROR_HIDE_DELAY_MS = 8000;
    const CLOSE_ANIMATION_MS = 240;

    function initAdminFlash() {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        document.querySelectorAll('[data-admin-flash-list]').forEach((list) => {
            if (!(list instanceof HTMLElement)) return;

            list.querySelectorAll('[data-admin-flash]').forEach((item) => {
                if (!(item instanceof HTMLElement)) return;
                setupFlashItem(item, list, prefersReducedMotion);
            });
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
    __exports.initAdminFlash = initAdminFlash;
    return __exports;
})();

// Module: assets/js/modules/admin-live-poll.js

__modules['modules/admin-live-poll.js'] = (() => {
    const __exports = Object.create(null);
    const MAX_BACKOFF_MS = 60000;
    const UNAUTHORIZED_FALLBACK_MESSAGE = 'Сессия истекла. Обнови страницу и войди снова.';

    function createLivePoller({ url, interval, onData, onError }) {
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
    __exports.createLivePoller = createLivePoller;
    return __exports;
})();

// Module: assets/js/modules/admin-live-dashboard.js

__modules['modules/admin-live-dashboard.js'] = (() => {
    const __exports = Object.create(null);
    const { createLivePoller } = __modules['modules/admin-live-poll.js'];

    const METRIC_HIGHLIGHT_MS = 2000;
    const STATUS_ACTIVE_TEXT = 'Обновляется автоматически';

    function initAdminLiveDashboard() {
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
    __exports.initAdminLiveDashboard = initAdminLiveDashboard;
    return __exports;
})();

// Module: assets/js/modules/admin-live-orders.js

__modules['modules/admin-live-orders.js'] = (() => {
    const __exports = Object.create(null);
    const { createLivePoller } = __modules['modules/admin-live-poll.js'];

    const NEW_ROW_HIGHLIGHT_MS = 4000;
    const STATUS_ACTIVE_TEXT = 'Обновляется автоматически';
    const HIGHLIGHTED_STATUSES = ['new', 'done', 'cancelled'];
    const ORDER_TEXT_FIELDS = [
        'pickupTimeLabel',
        'pickupDateLabel',
        'itemTitle',
        'formattedPrice',
        'categoryLabel',
        'name',
        'phone',
        'note',
    ];

    function initAdminLiveOrders() {
        const section = document.querySelector('[data-live-orders]');
        if (!(section instanceof HTMLElement)) return;

        const url = section.dataset.liveUrl;
        const interval = Number(section.dataset.liveInterval);
        if (!url || !Number.isFinite(interval) || interval <= 0) return;

        const tbody = section.querySelector('[data-live-rows]');
        const template = section.querySelector('[data-live-row-template]');
        const tableWrap = section.querySelector('[data-live-table-wrap]');
        const emptyCard = section.querySelector('[data-live-empty]');
        const countElement = section.querySelector('[data-live-count]');
        const statusElement = section.querySelector('[data-live-status]');
        const announceElement = section.querySelector('[data-live-announce]');

        if (
            !(tbody instanceof HTMLTableSectionElement)
            || !(template instanceof HTMLTemplateElement)
            || !(tableWrap instanceof HTMLElement)
            || !(emptyCard instanceof HTMLElement)
        ) {
            return;
        }

        createLivePoller({
            url,
            interval,
            onData: (data) => {
                setStatusOk(statusElement);

                if (typeof data.signature !== 'string' || !Array.isArray(data.orders)) return;
                if (data.signature === tbody.dataset.liveSignature) return;
                if (isAdminEditingTable(tbody)) return;

                const previousIds = new Set(
                    [...tbody.querySelectorAll('tr[data-order-id]')].map((row) => row.dataset.orderId),
                );

                const rows = [];
                const newRows = [];

                data.orders.forEach((order) => {
                    const row = buildOrderRow(template, order);
                    if (!row) return;

                    if (!previousIds.has(String(order.id))) {
                        row.classList.add('is-new');
                        newRows.push(row);
                    }

                    rows.push(row);
                });

                tbody.replaceChildren(...rows);
                tbody.dataset.liveSignature = data.signature;

                if (countElement instanceof HTMLElement) {
                    countElement.textContent = String(data.count ?? rows.length);
                }

                const isEmpty = rows.length === 0;
                emptyCard.hidden = !isEmpty;
                tableWrap.hidden = isEmpty;

                if (newRows.length > 0) {
                    window.setTimeout(() => {
                        newRows.forEach((row) => row.classList.remove('is-new'));
                    }, NEW_ROW_HIGHLIGHT_MS);

                    if (announceElement instanceof HTMLElement) {
                        announceElement.textContent = `Новых заказов: ${newRows.length}`;
                    }
                }
            },
            onError: (info) => {
                setStatusError(statusElement, info);
            },
        });
    }

    function isAdminEditingTable(tbody) {
        if (document.activeElement instanceof Node && tbody.contains(document.activeElement)) {
            return true;
        }

        const selects = tbody.querySelectorAll('[data-order-status-select]');
        return [...selects].some(
            (select) => select instanceof HTMLSelectElement && select.value !== select.dataset.initialStatus,
        );
    }

    function buildOrderRow(template, order) {
        const prototypeRow = template.content.firstElementChild;
        if (!(prototypeRow instanceof HTMLTableRowElement)) return null;

        const row = prototypeRow.cloneNode(true);
        const idText = String(order.id);
        const statusValue = typeof order.status === 'string' ? order.status : 'new';
        row.dataset.orderId = idText;
        HIGHLIGHTED_STATUSES.forEach((statusName) => {
            row.classList.toggle(`admin-table__row--status-${statusName}`, statusValue === statusName);
        });

        ORDER_TEXT_FIELDS.forEach((fieldName) => {
            const element = row.querySelector(`[data-field="${fieldName}"]`);
            if (!(element instanceof HTMLElement)) return;

            const rawValue = typeof order[fieldName] === 'string' ? order[fieldName] : '';
            element.textContent = fieldName === 'note' ? (rawValue !== '' ? rawValue : '—') : rawValue;
        });

        const phoneLink = row.querySelector('[data-field-href="phoneHref"]');
        if (phoneLink instanceof HTMLAnchorElement && typeof order.phoneHref === 'string') {
            phoneLink.href = order.phoneHref;
        }

        row.querySelectorAll('[data-order-open]').forEach((link) => {
            if (!(link instanceof HTMLAnchorElement)) return;
            link.href = `/admin/orders/${idText}`;
            link.dataset.orderId = idText;
        });

        const form = row.querySelector('[data-order-status-form]');
        if (form instanceof HTMLFormElement) {
            form.action = `/admin/orders/${idText}/status`;
        }

        const controlId = `order-status-${idText}`;
        const label = row.querySelector('[data-order-status-label]');
        if (label instanceof HTMLLabelElement) {
            label.htmlFor = controlId;
            label.textContent = `Статус заказа №${idText}`;
        }

        const select = row.querySelector('[data-order-status-select]');
        if (select instanceof HTMLSelectElement) {
            select.id = controlId;
            select.dataset.initialStatus = statusValue;
            select.value = statusValue;
        }

        return row;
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
    __exports.initAdminLiveOrders = initAdminLiveOrders;
    return __exports;
})();

// Module: assets/js/modules/admin-order-tabs.js

__modules['modules/admin-order-tabs.js'] = (() => {
    const __exports = Object.create(null);
    const STORAGE_KEY = 'admin_orders_open_tabs';
    const LIST_TAB = 'orders';
    const ORDER_PREFIX = 'order-';
    const NOTICE_HIDE_MS = 8000;

    function initAdminOrderTabs() {
        const workspace = document.querySelector('[data-orders-workspace]');
        if (!(workspace instanceof HTMLElement)) return;

        const tabsBar = workspace.querySelector('[data-admin-tabs]');
        const panels = workspace.querySelector('[data-admin-tab-panels]');
        if (!(tabsBar instanceof HTMLElement) || !(panels instanceof HTMLElement)) return;

        const fragmentBase = workspace.dataset.orderFragmentBase || '/admin/orders/';
        const currentId = workspace.dataset.currentOrderId || '';
        const listUrl = '/admin/orders';
        const loadingIds = new Set();

        let openTabs = readOpenTabs();
        if (currentId !== '') {
            openTabs = addTab(openTabs, currentId);
        }
        writeOpenTabs(openTabs);

        let activeTab = currentId !== '' ? ORDER_PREFIX + currentId : LIST_TAB;

        function getPanel(name) {
            return panels.querySelector(`[data-admin-tab-panel="${name}"]`);
        }

        function createPanel(name) {
            const panel = document.createElement('div');
            panel.className = 'admin-tabs__panel';
            panel.dataset.adminTabPanel = name;
            return panel;
        }

        function renderTabs() {
            const nodes = [createTab(LIST_TAB, 'Заказы', false)];
            openTabs.forEach((id) => {
                nodes.push(createTab(ORDER_PREFIX + id, `Заказ №${id}`, true));
            });
            tabsBar.replaceChildren(...nodes);
        }

        function createTab(name, label, closable) {
            const wrapper = document.createElement('div');
            wrapper.className = `admin-tabs__tab${activeTab === name ? ' is-active' : ''}`;

            const link = document.createElement('a');
            link.className = 'admin-tabs__link';
            link.textContent = label;
            link.href = name === LIST_TAB
                ? listUrl
                : `${fragmentBase}${name.slice(ORDER_PREFIX.length)}`;
            if (activeTab === name) {
                link.setAttribute('aria-current', 'page');
            }
            link.addEventListener('click', (event) => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                activateTab(name, true);
            });
            wrapper.append(link);

            if (closable) {
                const closeButton = document.createElement('button');
                closeButton.type = 'button';
                closeButton.className = 'admin-tabs__close';
                closeButton.textContent = '×';
                closeButton.setAttribute('aria-label', `Закрыть вкладку «${label}»`);
                closeButton.addEventListener('click', (event) => {
                    event.stopPropagation();
                    closeTab(name);
                });
                wrapper.append(closeButton);
            }

            return wrapper;
        }

        function syncPanels() {
            [...panels.children].forEach((panel) => {
                panel.hidden = panel.dataset.adminTabPanel !== activeTab;
            });
        }

        function focusActiveTab() {
            const link = tabsBar.querySelector('.is-active .admin-tabs__link');
            if (link instanceof HTMLElement) {
                link.focus();
            }
        }

        async function activateTab(name, restoreFocus = false) {
            if (name === LIST_TAB && !getPanel(LIST_TAB)) {
                window.location.href = listUrl;
                return;
            }

            activeTab = name;
            renderTabs();
            syncPanels();
            if (restoreFocus) {
                focusActiveTab();
            }

            if (name === LIST_TAB) return;
            if (getPanel(name)) return;

            const id = name.slice(ORDER_PREFIX.length);
            const placeholder = createPanel(name);
            placeholder.append(createLoadingCard());
            panels.append(placeholder);
            syncPanels();

            if (!loadingIds.has(id)) {
                await loadOrderPanel(id);
            }
        }

        async function loadOrderPanel(id) {
            if (loadingIds.has(id)) return;
            loadingIds.add(id);

            const panelName = ORDER_PREFIX + id;
            let panel = getPanel(panelName);
            if (!(panel instanceof HTMLElement)) {
                panel = createPanel(panelName);
                panels.append(panel);
            }
            panel.replaceChildren(createLoadingCard());
            syncPanels();

            try {
                const response = await fetch(`${fragmentBase}${encodeURIComponent(id)}?fragment=1`, {
                    headers: { 'X-Requested-With': 'fetch' },
                    credentials: 'same-origin',
                });

                // Сессия истекла: сервер перенаправил на страницу входа — уходим туда.
                if (response.redirected) {
                    window.location.href = response.url;
                    return;
                }

                if (response.status === 404) {
                    if (openTabs.includes(id)) {
                        closeTab(panelName);
                        showNotice(`Заказ №${id} не найден — вкладка закрыта.`);
                    }
                    return;
                }

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
                const sections = [...documentFragment.querySelectorAll('.admin-section')];
                if (sections.length === 0) throw new Error('empty fragment');

                const target = getPanel(panelName);
                if (!(target instanceof HTMLElement)) return;
                target.replaceChildren(...sections.map((section) => document.importNode(section, true)));
                syncPanels();
            } catch {
                if (!openTabs.includes(id)) return;

                const target = getPanel(panelName);
                if (target instanceof HTMLElement) {
                    target.replaceChildren(createErrorCard(() => {
                        loadOrderPanel(id);
                    }));
                    syncPanels();
                }
            } finally {
                loadingIds.delete(id);
            }
        }

        function closeTab(name) {
            const restoreFocus = tabsBar.contains(document.activeElement);
            const id = name.slice(ORDER_PREFIX.length);
            openTabs = openTabs.filter((value) => value !== id);
            writeOpenTabs(openTabs);

            const panel = getPanel(name);
            if (panel instanceof HTMLElement) {
                panel.remove();
            }

            if (activeTab !== name) {
                renderTabs();
                syncPanels();
                if (restoreFocus) {
                    focusActiveTab();
                }
                return;
            }

            const fallback = openTabs.length > 0
                ? ORDER_PREFIX + openTabs[openTabs.length - 1]
                : LIST_TAB;
            activeTab = fallback;

            if (fallback === LIST_TAB && !getPanel(LIST_TAB)) {
                window.location.href = listUrl;
                return;
            }

            renderTabs();
            syncPanels();
            if (restoreFocus) {
                focusActiveTab();
            }

            if (!getPanel(fallback)) {
                activateTab(fallback, restoreFocus);
            }
        }

        function openOrder(id) {
            openTabs = addTab(openTabs, id);
            writeOpenTabs(openTabs);
            activateTab(ORDER_PREFIX + id);
        }

        function showNotice(message) {
            let container = workspace.querySelector('[data-tab-notices]');
            if (!(container instanceof HTMLElement)) {
                container = document.createElement('div');
                container.className = 'admin-section__notices';
                container.dataset.tabNotices = '';
                container.setAttribute('role', 'status');
                container.setAttribute('aria-live', 'polite');
                workspace.prepend(container);
            }

            const notice = document.createElement('div');
            notice.className = 'notify notify--error notify--dismissible';

            const text = document.createElement('p');
            text.className = 'notify__text';
            text.textContent = message;

            const close = document.createElement('button');
            close.type = 'button';
            close.className = 'notify__close';
            close.textContent = '×';
            close.setAttribute('aria-label', 'Закрыть уведомление');
            close.addEventListener('click', () => removeNotice(notice, container));

            notice.append(text, close);
            container.prepend(notice);

            window.setTimeout(() => removeNotice(notice, container), NOTICE_HIDE_MS);
        }

        function removeNotice(notice, container) {
            notice.remove();
            if (container instanceof HTMLElement && container.isConnected && container.children.length === 0) {
                container.remove();
            }
        }

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;
            const link = event.target.closest('[data-order-open]');
            if (!(link instanceof HTMLAnchorElement)) return;
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            const id = link.dataset.orderId || '';
            if (!/^\d+$/.test(id)) return;

            event.preventDefault();
            openOrder(id);
        });

        renderTabs();
        syncPanels();
    }

    function createLoadingCard() {
        const card = document.createElement('div');
        card.className = 'admin-card';

        const text = document.createElement('p');
        text.className = 'admin-card__label';
        text.textContent = 'Загружаем заказ…';

        card.append(text);
        return card;
    }

    function createErrorCard(onRetry) {
        const card = document.createElement('div');
        card.className = 'admin-card';

        const text = document.createElement('p');
        text.className = 'admin-card__label';
        text.textContent = 'Не удалось загрузить заказ. Проверь соединение и попробуй ещё раз.';

        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'btn btn--secondary';
        retry.textContent = 'Повторить';
        retry.addEventListener('click', onRetry);

        card.append(text, retry);
        return card;
    }

    function readOpenTabs() {
        try {
            const raw = window.sessionStorage.getItem(STORAGE_KEY);
            const values = raw !== null ? JSON.parse(raw) : [];
            if (!Array.isArray(values)) return [];

            return [...new Set(values.filter((value) => /^\d+$/.test(String(value))).map(String))];
        } catch {
            return [];
        }
    }

    function writeOpenTabs(ids) {
        try {
            window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
        } catch {
            // Приватный режим браузера может запрещать sessionStorage.
        }
    }

    function addTab(ids, id) {
        return ids.includes(id) ? ids : [...ids, id];
    }
    __exports.initAdminOrderTabs = initAdminOrderTabs;
    return __exports;
})();

// Module: assets/js/modules/admin-sort-drag.js

__modules['modules/admin-sort-drag.js'] = (() => {
    const __exports = Object.create(null);
    function initAdminSortDrag(table, callbacks) {
        const body = table.tBodies[0];
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const styles = getComputedStyle(table);
        const duration = parseFloat(styles.getPropertyValue('--duration-sort'));
        const easing = styles.getPropertyValue('--easing-sort').trim();
        const shifts = new Map();
        let state = null;
        let frame = null;
        let settling = false;
        let suppressClick = false;

        function animateReorder(change, liftedRow) {
            const rows = [...body.querySelectorAll('[data-sort-row]')].filter((row) => row !== liftedRow);
            const before = new Map(rows.map((row) => [row, row.getBoundingClientRect().top]));
            shifts.forEach((animation) => animation.cancel());
            shifts.clear();
            change();
            if (reducedMotion.matches) return;
            rows.forEach((row) => {
                const distance = before.get(row) - row.getBoundingClientRect().top;
                if (Math.abs(distance) < 1) return;
                const animation = row.animate([
                    { transform: `translateY(${distance}px)` },
                    { transform: 'translateY(0)' },
                ], { duration, easing });
                shifts.set(row, animation);
                animation.onfinish = () => {
                    if (shifts.get(row) === animation) shifts.delete(row);
                };
            });
        }

        function setOffset(animation, offset) {
            const transform = `translateY(${offset}px)`;
            animation.effect.setKeyframes([{ transform }, { transform }]);
        }

        function layoutTop(row) {
            return row.offsetTop + (row.offsetParent?.getBoundingClientRect().top || 0);
        }

        function updateFrame() {
            frame = null;
            if (!state?.started) return;
            const bounds = table.getBoundingClientRect();
            if (state.x >= bounds.left && state.x <= bounds.right) {
                const edge = 56;
                const speed = state.y < edge ? -Math.min(12, (edge - state.y) / 4)
                    : state.y > innerHeight - edge ? Math.min(12, (state.y - innerHeight + edge) / 4) : 0;
                if (speed) window.scrollBy({ top: speed, behavior: 'instant' });
            }
            const bodyBounds = body.getBoundingClientRect();
            const height = state.row.offsetHeight;
            const top = Math.max(bodyBounds.top, Math.min(bodyBounds.bottom - height, state.y - state.grabOffset));
            const others = [...body.querySelectorAll('[data-sort-row]')].filter((row) => row !== state.row);
            const reference = others.find((row) => top + height / 2 < layoutTop(row) + row.offsetHeight / 2) || null;
            if (state.row.nextElementSibling !== reference) {
                animateReorder(() => body.insertBefore(state.row, reference), state.row);
            }
            setOffset(state.lift, top - layoutTop(state.row));
            frame = requestAnimationFrame(updateFrame);
        }

        function finishDrag(cancelled = true) {
            if (!state) return;
            const current = state;
            state = null;
            cancelAnimationFrame(frame);
            frame = null;
            if (table.hasPointerCapture(current.pointerId)) table.releasePointerCapture(current.pointerId);
            if (!current.started) return;
            window.setTimeout(() => { suppressClick = false; }, 0);
            settling = true;
            const visualTop = current.row.getBoundingClientRect().top;
            if (cancelled) animateReorder(() => current.order.forEach((row) => body.append(row)), current.row);
            current.lift.cancel();
            const offset = visualTop - current.row.getBoundingClientRect().top;
            const finish = () => {
                shifts.forEach((animation) => animation.cancel());
                shifts.clear();
                current.row.classList.remove('is-dragging');
                table.classList.remove('is-dragging');
                settling = false;
                current.row.querySelector('[data-sort-handle]')?.focus({ preventScroll: true });
                if (cancelled) callbacks.onCancel();
                else callbacks.onDrop(current.row, current.order);
            };
            if (reducedMotion.matches) {
                finish();
            } else {
                const landing = current.row.animate([
                    { transform: `translateY(${offset}px)` },
                    { transform: 'translateY(0)' },
                ], { duration, easing });
                landing.onfinish = finish;
            }
        }

        table.addEventListener('pointerdown', (event) => {
            const handle = event.target.closest('[data-sort-handle]');
            if (!handle || event.button !== 0 || event.pointerType !== 'mouse' || state || settling || !callbacks.canStart()) return;
            const row = handle.closest('[data-sort-row]');
            state = {
                row, pointerId: event.pointerId, startX: event.clientX, startY: event.clientY,
                x: event.clientX, y: event.clientY, grabOffset: event.clientY - row.getBoundingClientRect().top,
                order: [...body.querySelectorAll('[data-sort-row]')], started: false, lift: null,
            };
        });

        document.addEventListener('pointermove', (event) => {
            if (!state || state.pointerId !== event.pointerId) return;
            state.x = event.clientX;
            state.y = event.clientY;
            if (!state.started) {
                if (Math.hypot(state.x - state.startX, state.y - state.startY) < 6) return;
                state.started = true;
                suppressClick = true;
                table.setPointerCapture(event.pointerId);
                state.row.classList.add('is-dragging');
                table.classList.add('is-dragging');
                state.lift = state.row.animate([{ transform: 'translateY(0)' }, { transform: 'translateY(0)' }], { duration: 1, fill: 'both' });
                state.lift.pause();
                state.lift.currentTime = 0;
                callbacks.onStart();
            }
            event.preventDefault();
            if (frame === null) frame = requestAnimationFrame(updateFrame);
        }, { passive: false });

        document.addEventListener('pointerup', (event) => {
            if (!state || state.pointerId !== event.pointerId) return;
            const bounds = body.getBoundingClientRect();
            finishDrag(event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom);
            window.setTimeout(() => { suppressClick = false; }, 0);
        });
        document.addEventListener('pointercancel', (event) => {
            if (state?.pointerId === event.pointerId) finishDrag();
        });
        document.addEventListener('keydown', (event) => {
            if (state?.started && event.key === 'Escape') {
                event.preventDefault();
                finishDrag();
            }
        });
        window.addEventListener('blur', () => finishDrag());
        window.addEventListener('resize', () => finishDrag());
        table.addEventListener('dragstart', (event) => event.preventDefault());
        table.addEventListener('click', (event) => {
            if (!suppressClick) return;
            event.preventDefault();
            event.stopImmediatePropagation();
        }, true);
        return { cancel: () => finishDrag() };
    }
    __exports.initAdminSortDrag = initAdminSortDrag;
    return __exports;
})();

// Module: assets/js/modules/notify.js

__modules['modules/notify.js'] = (() => {
    const __exports = Object.create(null);
    const NOTIFY_TIMEOUT = 5000;

    let container = null;

    function initNotify() {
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

    function notify(message, type = 'info') {
        if (!container) initNotify();

        const toast = document.createElement('p');
        toast.className = `notify notify--${type}`;
        toast.textContent = message;
        container.append(toast);

        window.setTimeout(() => toast.remove(), NOTIFY_TIMEOUT);
    }
    __exports.initNotify = initNotify;
    __exports.notify = notify;
    return __exports;
})();

// Module: assets/js/modules/admin-sort.js

__modules['modules/admin-sort.js'] = (() => {
    const __exports = Object.create(null);
    const { initAdminSortDrag } = __modules['modules/admin-sort-drag.js'];
    const { notify } = __modules['modules/notify.js'];

    function initAdminSort() {
        document.querySelectorAll('[data-sort-table]').forEach(setupSortableTable);
    }

    function setupSortableTable(table) {
        const section = table.closest('section');
        const form = section?.querySelector('[data-sort-form]');
        const status = section?.querySelector('[data-sort-status]');
        const help = section?.querySelector('[data-sort-help]');
        const rows = [...table.querySelectorAll('[data-sort-row]')];
        if (!(form instanceof HTMLFormElement) || rows.length < 2) return;

        const desktop = window.matchMedia('(min-width: 64em) and (hover: hover) and (pointer: fine)');
        let saving = false;
        let dragging = false;

        const updateInputMode = () => {
            drag.cancel();
            table.classList.toggle('is-sortable', desktop.matches);
            if (help) help.hidden = !desktop.matches;
            rows.forEach((row) => {
                row.classList.remove('is-sort-controls-open');
                const handle = row.querySelector('[data-sort-handle]');
                if (!handle) return;
                handle.hidden = !desktop.matches;
                handle.draggable = false;
                handle.setAttribute('aria-expanded', 'false');
            });
        };

        const markSaving = () => {
            saving = true;
            table.setAttribute('aria-busy', 'true');
            table.classList.add('is-saving');
            if (status) status.textContent = 'Сохраняем порядок…';
        };

        table.addEventListener('click', (event) => {
            const handle = event.target.closest('[data-sort-handle]');
            if (!handle || saving || dragging) return;
            const row = handle.closest('[data-sort-row]');
            const expanded = row.classList.toggle('is-sort-controls-open');
            handle.setAttribute('aria-expanded', String(expanded));
        });

        table.addEventListener('keydown', (event) => {
            const handle = event.target.closest('[data-sort-handle]');
            if (!handle || saving || dragging) return;
            if (event.key === 'Escape') {
                drag.cancel();
                handle.closest('[data-sort-row]').classList.remove('is-sort-controls-open');
                handle.setAttribute('aria-expanded', 'false');
                return;
            }
            const direction = { ArrowUp: 'up', ArrowDown: 'down' }[event.key];
            if (!direction) return;
            event.preventDefault();
            const moveForm = handle.closest('[data-sort-row]').querySelector(`[data-sort-${direction}]`);
            if (moveForm?.querySelector('button').disabled === false) moveForm.requestSubmit();
        });

        table.addEventListener('submit', (event) => {
            if (!event.target.matches('[data-sort-up], [data-sort-down]')) return;
            event.preventDefault();
            if (saving || dragging) return;
            const row = event.target.closest('[data-sort-row]');
            const direction = event.target.elements.namedItem('direction').value;
            const originalOrder = [...table.querySelectorAll('[data-sort-row]')];
            const neighbour = direction === 'up' ? row.previousElementSibling : row.nextElementSibling;
            if (!neighbour) return;
            if (direction === 'up') row.parentElement.insertBefore(row, neighbour);
            else row.parentElement.insertBefore(neighbour, row);
            saveMove(row, direction, null, originalOrder);
        });

        async function saveMove(row, direction, target, originalOrder) {
            markSaving();
            const data = new FormData(form);
            data.set('direction', direction);
            if (target) data.set('target_id', target.dataset.sortId);
            else data.delete('target_id');
            try {
                const response = await fetch(row.dataset.sortUrl, {
                    method: 'POST', body: data, headers: { Accept: 'application/json' },
                });
                if (!response.ok && response.status !== 419 && response.status !== 422) {
                    throw new Error('Не удалось сохранить порядок. Проверь соединение и обнови список перед повтором.');
                }
                if (!response.headers.get('content-type')?.includes('application/json')) {
                    throw new Error('Сессия устарела. Войди в админку и повтори действие.');
                }
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.errors?.form || 'Не удалось сохранить порядок.');
                notify(result.data.message, 'success');
            } catch (error) {
                originalOrder.forEach((item) => row.parentElement.append(item));
                const message = error instanceof TypeError || error instanceof SyntaxError
                    ? 'Не удалось сохранить порядок. Проверь соединение и повтори действие.'
                    : error.message;
                notify(message, 'error');
            } finally {
                saving = false;
                table.removeAttribute('aria-busy');
                table.classList.remove('is-saving');
                if (status) status.textContent = '';
                updateMoveButtons(table);
                const handle = row.querySelector('[data-sort-handle]');
                if (!handle.hidden) handle.focus({ preventScroll: true });
            }
        }

        const drag = initAdminSortDrag(table, {
            canStart: () => desktop.matches && !saving,
            onStart: () => {
                dragging = true;
                if (status) status.textContent = 'Перемещаем строку. Escape — отмена.';
            },
            onCancel: () => {
                dragging = false;
                if (status) status.textContent = '';
            },
            onDrop: (row, originalOrder) => {
                dragging = false;
                const current = [...table.querySelectorAll('[data-sort-row]')];
                if (current.every((item, index) => item === originalOrder[index])) {
                    if (status) status.textContent = '';
                    return;
                }
                const target = row.nextElementSibling || row.previousElementSibling;
                saveMove(row, row.nextElementSibling ? 'before' : 'after', target, originalOrder);
            },
        });

        desktop.addEventListener('change', updateInputMode);
        updateInputMode();
    }

    function updateMoveButtons(table) {
        const rows = [...table.querySelectorAll('[data-sort-row]')];
        rows.forEach((row, index) => {
            row.querySelector('[data-sort-up] button').disabled = index === 0;
            row.querySelector('[data-sort-down] button').disabled = index === rows.length - 1;
        });
    }
    __exports.initAdminSort = initAdminSort;
    return __exports;
})();

// Entry: assets/js/admin.js

(() => {
    const { initAdminCampaignSend } = __modules['modules/admin-campaign-send.js'];
    const { initAdminConfirm } = __modules['modules/admin-confirm.js'];
    const { initAdminFlash } = __modules['modules/admin-flash.js'];
    const { initAdminLiveDashboard } = __modules['modules/admin-live-dashboard.js'];
    const { initAdminLiveOrders } = __modules['modules/admin-live-orders.js'];
    const { initAdminOrderTabs } = __modules['modules/admin-order-tabs.js'];
    const { initAdminSort } = __modules['modules/admin-sort.js'];

    document.addEventListener('DOMContentLoaded', () => {
        initAdminFlash();
        initAdminConfirm();
        initAdminSort();
        initAdminLiveDashboard();
        initAdminLiveOrders();
        initAdminOrderTabs();
        initAdminCampaignSend();
    });
})();
