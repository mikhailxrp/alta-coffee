import { createLivePoller } from './admin-live-poll.js';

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

export function initAdminLiveOrders() {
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
