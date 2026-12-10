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
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let activeAnimation = null;

    button.addEventListener('click', () => {
        if (activeAnimation) return;

        const isCurrentlyExpanded = button.getAttribute('aria-expanded') === 'true';
        const nextExpanded = !isCurrentlyExpanded;

        button.setAttribute('aria-expanded', String(nextExpanded));
        button.textContent = nextExpanded ? collapseLabel : expandLabel;

        const finish = () => {
            hiddenItems.forEach((item) => {
                item.hidden = !nextExpanded;
            });
            button.removeAttribute('aria-busy');
            activeAnimation = null;

            if (!nextExpanded) {
                const activeTab = button.closest('[data-tabs]')?.querySelector('[role="tab"][aria-selected="true"]');
                activeTab?.focus({ preventScroll: true });
                list.closest('section')?.scrollIntoView({ block: 'start' });
            }
        };

        if (!nextExpanded || reducedMotion.matches || typeof list.animate !== 'function') {
            finish();
            return;
        }

        button.setAttribute('aria-busy', 'true');
        activeAnimation = animateExpandableList(list, hiddenItems, finish);
    });

    window.addEventListener('resize', () => activeAnimation?.finish());
    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) activeAnimation?.finish();
    });
}

function animateExpandableList(list, items, onFinish) {
    const startHeight = list.getBoundingClientRect().height;
    items.forEach((item) => {
        item.hidden = false;
    });
    const endHeight = list.getBoundingClientRect().height;

    list.classList.add('is-animating');

    const styles = getComputedStyle(list);
    const options = {
        duration: parseFloat(styles.getPropertyValue('--duration-expandable')),
        easing: styles.getPropertyValue('--easing-expandable').trim(),
        fill: 'both',
    };
    const heightAnimation = list.animate([
        { height: `${startHeight}px` },
        { height: `${endHeight}px` },
    ], options);
    const cardAnimations = items.map((item) => item.animate([
        { opacity: 0 },
        { opacity: 1 },
    ], options));

    heightAnimation.onfinish = () => {
        onFinish();
        heightAnimation.cancel();
        cardAnimations.forEach((animation) => animation.cancel());
        list.classList.remove('is-animating');
    };

    return heightAnimation;
}
