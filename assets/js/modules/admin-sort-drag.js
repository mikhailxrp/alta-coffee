export function initAdminSortDrag(table, callbacks) {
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
