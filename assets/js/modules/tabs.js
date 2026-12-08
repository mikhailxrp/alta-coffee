export function initTabs() {
    const tabGroups = document.querySelectorAll('[data-tabs]');
    if (!tabGroups.length) return;

    tabGroups.forEach(setupTabGroup);
    setupTabJumpLinks();
}

function setupTabGroup(group) {
    const tabs = Array.from(group.querySelectorAll('[role="tab"]'));
    if (!tabs.length) return;

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => activateTab(tab, tabs));
        tab.addEventListener('keydown', (event) => handleTabKeydown(event, tab, tabs));
    });
}

function setupTabJumpLinks() {
    const jumpLinks = document.querySelectorAll('[data-tab-jump]');
    if (!jumpLinks.length) return;

    jumpLinks.forEach((link) => {
        link.addEventListener('click', () => {
            const targetTab = document.getElementById(link.dataset.tabJump);
            if (!targetTab) return;

            const group = targetTab.closest('[data-tabs]');
            if (!group) return;

            const tabs = Array.from(group.querySelectorAll('[role="tab"]'));
            activateTab(targetTab, tabs);
        });
    });
}

function activateTab(activeTab, tabs) {
    tabs.forEach((tab) => {
        const isSelected = tab === activeTab;
        const panelId = tab.getAttribute('aria-controls');
        const panel = panelId ? document.getElementById(panelId) : null;

        tab.setAttribute('aria-selected', String(isSelected));
        tab.classList.toggle('is-active', isSelected);

        if (isSelected) {
            tab.removeAttribute('tabindex');
        } else {
            tab.setAttribute('tabindex', '-1');
        }

        if (panel) {
            panel.hidden = !isSelected;
        }
    });
}

function handleTabKeydown(event, currentTab, tabs) {
    const currentIndex = tabs.indexOf(currentTab);
    if (currentIndex === -1) return;

    let nextIndex = null;

    if (event.key === 'ArrowRight') {
        nextIndex = (currentIndex + 1) % tabs.length;
    } else if (event.key === 'ArrowLeft') {
        nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
    } else if (event.key === 'Home') {
        nextIndex = 0;
    } else if (event.key === 'End') {
        nextIndex = tabs.length - 1;
    }

    if (nextIndex === null) return;

    event.preventDefault();
    const nextTab = tabs[nextIndex];
    activateTab(nextTab, tabs);
    nextTab.focus();
}
