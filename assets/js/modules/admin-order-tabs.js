const STORAGE_KEY = 'admin_orders_open_tabs';
const LIST_TAB = 'orders';
const ORDER_PREFIX = 'order-';

export function initAdminOrderTabs() {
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
            activateTab(name);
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

    async function activateTab(name) {
        if (name === LIST_TAB && !getPanel(LIST_TAB)) {
            window.location.href = listUrl;
            return;
        }

        activeTab = name;
        renderTabs();
        syncPanels();

        if (name === LIST_TAB || getPanel(name)) return;

        const id = name.slice(ORDER_PREFIX.length);
        await loadOrderPanel(id);
    }

    async function loadOrderPanel(id) {
        if (loadingIds.has(id)) return;
        loadingIds.add(id);

        const panelName = ORDER_PREFIX + id;
        let panel = getPanel(panelName);
        if (!(panel instanceof HTMLElement)) {
            panel = document.createElement('div');
            panel.className = 'admin-tabs__panel';
            panel.dataset.adminTabPanel = panelName;
            panel.append(createLoadingCard());
            panels.append(panel);
            syncPanels();
        }

        try {
            const response = await fetch(`${fragmentBase}${encodeURIComponent(id)}?fragment=1`, {
                headers: { 'X-Requested-With': 'fetch' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const sections = [...documentFragment.querySelectorAll('.admin-section')];
            if (sections.length === 0) throw new Error('empty fragment');

            panel.replaceChildren(...sections.map((section) => document.importNode(section, true)));
            syncPanels();
        } catch {
            window.location.href = `${fragmentBase}${id}`;
        } finally {
            loadingIds.delete(id);
        }
    }

    function closeTab(name) {
        const id = name.slice(ORDER_PREFIX.length);
        openTabs = openTabs.filter((value) => value !== id);
        writeOpenTabs(openTabs);

        const panel = getPanel(name);
        if (panel instanceof HTMLElement) {
            panel.remove();
        }

        if (activeTab === name) {
            activeTab = LIST_TAB;
            if (!getPanel(LIST_TAB)) {
                window.location.href = listUrl;
                return;
            }
        }

        renderTabs();
        syncPanels();
    }

    function openOrder(id) {
        openTabs = addTab(openTabs, id);
        writeOpenTabs(openTabs);
        activateTab(ORDER_PREFIX + id);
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
