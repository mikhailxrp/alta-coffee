export function initMobileMenu() {
    const toggleButton = document.querySelector('[data-mobile-menu-toggle]');
    const nav = document.querySelector('[data-mobile-menu]');
    if (!toggleButton || !nav) return;

    const closeMenu = () => {
        nav.classList.remove('is-open');
        toggleButton.setAttribute('aria-expanded', 'false');
        toggleButton.setAttribute('aria-label', 'Открыть меню навигации');
        document.removeEventListener('keydown', handleKeydown);
    };

    const openMenu = () => {
        nav.classList.add('is-open');
        toggleButton.setAttribute('aria-expanded', 'true');
        toggleButton.setAttribute('aria-label', 'Закрыть меню навигации');
        document.addEventListener('keydown', handleKeydown);
    };

    function handleKeydown(event) {
        if (event.key !== 'Escape') return;

        closeMenu();
        toggleButton.focus();
    }

    toggleButton.addEventListener('click', () => {
        const isOpen = nav.classList.contains('is-open');
        if (isOpen) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    nav.addEventListener('click', (event) => {
        const link = event.target.closest('[data-mobile-menu-link]');
        if (!link) return;

        closeMenu();
    });
}
