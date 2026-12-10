'use strict';

const __modules = Object.create(null);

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
    const { initAdminConfirm } = __modules['modules/admin-confirm.js'];
    const { initAdminSort } = __modules['modules/admin-sort.js'];

    document.addEventListener('DOMContentLoaded', () => {
        initAdminConfirm();
        initAdminSort();
    });
})();
