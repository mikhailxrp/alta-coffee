export function initShowMore() {
    const toggleButtons = document.querySelectorAll('[data-expandable-toggle]');
    if (!toggleButtons.length) return;

    toggleButtons.forEach(setupExpandableToggle);
}

function setupExpandableToggle(button) {
    const targetId = button.getAttribute('aria-controls');
    if (!targetId) return;

    const list = document.getElementById(targetId);
    if (!list) return;

    const hiddenItems = Array.from(list.querySelectorAll('[data-expandable-item]'));
    if (!hiddenItems.length) {
        button.hidden = true;
        return;
    }

    const expandLabel = button.dataset.expandLabel || button.textContent.trim();
    const collapseLabel = button.dataset.collapseLabel || 'Свернуть';

    button.addEventListener('click', () => {
        const isCurrentlyExpanded = button.getAttribute('aria-expanded') === 'true';
        const nextExpanded = !isCurrentlyExpanded;

        hiddenItems.forEach((item) => {
            item.hidden = !nextExpanded;
        });

        button.setAttribute('aria-expanded', String(nextExpanded));
        button.textContent = nextExpanded ? collapseLabel : expandLabel;

        if (!nextExpanded) {
            const activeTab = button.closest('[data-tabs]')?.querySelector('[role="tab"][aria-selected="true"]');
            activeTab?.focus({ preventScroll: true });
            list.closest('section')?.scrollIntoView({ block: 'start' });
        }
    });
}
