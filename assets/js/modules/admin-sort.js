import { initAdminSortDrag } from './admin-sort-drag.js';
import { notify } from './notify.js';

export function initAdminSort() {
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
