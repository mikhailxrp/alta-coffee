import { initNotify } from './modules/notify.js';
import { initMobileMenu } from './modules/mobile-menu.js';
import { initTabs } from './modules/tabs.js';
import { initShowMore } from './modules/show-more.js';
import { initModal } from './modules/modal.js';
import { initOrderPickup } from './modules/order-pickup.js';
import { initReviewsSlider } from './modules/reviews-slider.js';
import { initForms } from './modules/form.js';
import { initTweaker } from './modules/tweaker.js';

document.addEventListener('DOMContentLoaded', () => {
    initNotify();
    initMobileMenu();
    initTabs();
    initShowMore();
    initModal();
    initOrderPickup();
    initReviewsSlider();
    initForms();
    initTweaker();
});
