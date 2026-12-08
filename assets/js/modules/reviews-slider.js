export function initReviewsSlider() {
    const track = document.querySelector('[data-slider-track]');
    const prevButton = document.querySelector('[data-slider-prev]');
    const nextButton = document.querySelector('[data-slider-next]');
    if (!track || !prevButton || !nextButton) return;

    const updateControls = () => {
        const maxScrollLeft = track.scrollWidth - track.clientWidth;
        prevButton.disabled = track.scrollLeft <= 2;
        nextButton.disabled = track.scrollLeft >= maxScrollLeft - 2;
    };

    const scrollByCard = (direction) => {
        const firstCard = track.firstElementChild;
        const step = firstCard ? firstCard.getBoundingClientRect().width + 24 : 340;
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        track.scrollBy({
            left: direction * step,
            behavior: prefersReducedMotion ? 'auto' : 'smooth',
        });
    };

    prevButton.addEventListener('click', () => scrollByCard(-1));
    nextButton.addEventListener('click', () => scrollByCard(1));
    track.addEventListener('scroll', updateControls, { passive: true });
    window.addEventListener('resize', updateControls, { passive: true });

    updateControls();
}
