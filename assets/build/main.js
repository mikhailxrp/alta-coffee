'use strict';

const __modules = Object.create(null);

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

// Module: assets/js/modules/mobile-menu.js

__modules['modules/mobile-menu.js'] = (() => {
    const __exports = Object.create(null);
    function initMobileMenu() {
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
    __exports.initMobileMenu = initMobileMenu;
    return __exports;
})();

// Module: assets/js/modules/tabs.js

__modules['modules/tabs.js'] = (() => {
    const __exports = Object.create(null);
    function initTabs() {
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
    __exports.initTabs = initTabs;
    return __exports;
})();

// Module: assets/js/modules/show-more.js

__modules['modules/show-more.js'] = (() => {
    const __exports = Object.create(null);
    function initShowMore() {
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
    __exports.initShowMore = initShowMore;
    return __exports;
})();

// Module: assets/js/modules/modal.js

__modules['modules/modal.js'] = (() => {
    const __exports = Object.create(null);
    function initModal() {
        const triggers = document.querySelectorAll('[data-modal-open]');
        if (!triggers.length) return;

        triggers.forEach((trigger) => {
            trigger.addEventListener('click', () => openModal(trigger));
        });

        document.addEventListener('click', handleCloseClick);
        document.addEventListener('click', handleBackdropClick);
    }

    function openModal(trigger) {
        const modal = document.getElementById(trigger.dataset.modalOpen);
        if (!(modal instanceof HTMLDialogElement)) return;

        const productIdValue = trigger.dataset.orderProductId;
        if (productIdValue) {
            const productIdInput = modal.querySelector('[data-order-product-id-input]');
            if (productIdInput instanceof HTMLInputElement) {
                productIdInput.value = productIdValue;
            }
        }

        const itemValue = trigger.dataset.orderItem;
        if (itemValue) {
            const itemInput = modal.querySelector('[data-order-item-input]');
            if (itemInput instanceof HTMLInputElement) {
                itemInput.value = itemValue;
            }
        }

        const categoryValue = trigger.dataset.orderCategory;
        if (categoryValue) {
            const categoryInput = modal.querySelector('[data-order-category-input]');
            if (categoryInput instanceof HTMLInputElement) {
                categoryInput.value = categoryValue;
            }
        }

        modal.dispatchEvent(new CustomEvent('modal:open', {
            detail: { trigger },
        }));

        modal.showModal();
    }

    function handleCloseClick(event) {
        const closeButton = event.target.closest('[data-modal-close]');
        if (!closeButton) return;

        closeButton.closest('dialog')?.close();
    }

    function handleBackdropClick(event) {
        if (!(event.target instanceof HTMLDialogElement)) return;

        event.target.close();
    }
    __exports.initModal = initModal;
    return __exports;
})();

// Module: assets/js/modules/order-pickup.js

__modules['modules/order-pickup.js'] = (() => {
    const __exports = Object.create(null);
    const DEFAULT_OPENS_AT = '08:00';
    const DEFAULT_CLOSES_AT = '21:00';
    const DEFAULT_ADDRESS = 'ул. Покровка, 24';
    const STEP_MINUTES = 15;
    const MAX_DAYS_AHEAD = 7;
    const MINUTE_OPTIONS = [0, 15, 30, 45];
    const TIME_PATTERN = /^([01]\d|2[0-3]):([0-5]\d)$/;

    const PREP_MINUTES_BY_CATEGORY = {
        drinks: 15,
        beans: 30,
        merch: 30,
    };

    const WEEKDAY_FORMATTER = new Intl.DateTimeFormat('ru-RU', { weekday: 'short' });
    const FULL_DATE_FORMATTER = new Intl.DateTimeFormat('ru-RU', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
    const SUMMARY_DATE_FORMATTER = new Intl.DateTimeFormat('ru-RU', {
        weekday: 'short',
        day: 'numeric',
        month: 'long',
    });

    function initOrderPickup() {
        const form = document.querySelector('[data-order-pickup]');
        if (!(form instanceof HTMLFormElement)) return;

        const elements = {
            form,
            categoryInput: form.querySelector('[data-order-category-input]'),
            timeInput: form.querySelector('[data-pickup-time]'),
            dateField: form.querySelector('[data-pickup-date-field]'),
            daysList: form.querySelector('[data-pickup-days]'),
            hoursList: form.querySelector('[data-pickup-hours]'),
            minutesList: form.querySelector('[data-pickup-minutes]'),
            summary: form.querySelector('[data-pickup-summary]'),
            hint: form.querySelector('[data-pickup-hint]'),
            error: form.querySelector('[data-pickup-error]'),
            submitButton: form.querySelector('[type="submit"]'),
            desc: form.closest('dialog')?.querySelector('[data-order-desc]') ?? null,
        };

        const isComplete = Object.entries(elements).every(
            ([key, element]) => key === 'desc' || element instanceof HTMLElement,
        );
        if (!isComplete) return;

        const config = buildPickupConfig(form);

        const state = {
            category: 'drinks',
            date: '',
            hour: null,
            minute: null,
        };

        form.closest('dialog')?.addEventListener('modal:open', () => {
            state.category = getCategory(elements.categoryInput);
            state.date = '';
            state.hour = null;
            state.minute = null;
            clearPickupError(elements);
            renderPickup(elements, state, config, new Date());
        });

        form.addEventListener('change', (event) => {
            handlePickupChange(elements, state, config, event);
        });

        form.addEventListener('form:before-validate', (event) => {
            handleBeforeValidate(elements, state, config, event);
        });
    }

    function buildPickupConfig(form) {
        const opensAt = parseTimeString(form.dataset.opensAt, DEFAULT_OPENS_AT);
        const closesAt = parseTimeString(form.dataset.closesAt, DEFAULT_CLOSES_AT);
        const address = form.dataset.address?.trim() || DEFAULT_ADDRESS;

        let openMinutes = parseTimeToMinutes(opensAt);
        let closeMinutes = parseTimeToMinutes(closesAt);

        if (closeMinutes - STEP_MINUTES < openMinutes) {
            openMinutes = parseTimeToMinutes(DEFAULT_OPENS_AT);
            closeMinutes = parseTimeToMinutes(DEFAULT_CLOSES_AT);
        }

        const lastSlotMinutes = closeMinutes - STEP_MINUTES;
        const normalizedOpensAt = formatTime(openMinutes);
        const normalizedClosesAt = formatTime(closeMinutes);

        return {
            openMinutes,
            lastSlotMinutes,
            modalDescriptions: {
                drinks: `Приготовим напиток к твоему приходу сегодня на ${address} — без ожидания в очереди.`,
                beans: `Отложим заказ на ${address} и подготовим к твоему визиту в удобный день.`,
                merch: `Отложим заказ на ${address} и подготовим к твоему визиту в удобный день.`,
            },
            hints: {
                drinks: 'Напиток готовим к приходу, поэтому только на сегодня.',
                goods: `Работаем ежедневно с ${normalizedOpensAt} до ${normalizedClosesAt}. Можно выбрать день на неделю вперёд.`,
                drinksClosed: `Сегодня уже не успеем: работаем до ${normalizedClosesAt}. Загляни завтра с ${normalizedOpensAt}.`,
                goodsClosed: `Сегодня уже не успеем собрать заказ — ближайший день завтра, с ${normalizedOpensAt}.`,
            },
        };
    }

    function parseTimeString(value, fallback) {
        const trimmed = typeof value === 'string' ? value.trim() : '';
        return TIME_PATTERN.test(trimmed) ? trimmed : fallback;
    }

    function parseTimeToMinutes(timeString) {
        const [hours, minutes] = timeString.split(':').map(Number);
        return hours * 60 + minutes;
    }

    function handlePickupChange(elements, state, config, event) {
        const field = event.target;
        if (!(field instanceof HTMLInputElement) || field.type !== 'radio') return;

        if (field.name === 'pickup_date') {
            state.date = field.value;
        } else if (field.name === 'pickup_hour') {
            state.hour = Number(field.value);
        } else if (field.name === 'pickup_minute') {
            state.minute = Number(field.value);
        } else {
            return;
        }

        clearPickupError(elements);
        renderPickup(elements, state, config, new Date());
    }

    function handleBeforeValidate(elements, state, config, event) {
        const previousValue = elements.timeInput.value;
        const previousDate = state.date;

        clearPickupError(elements);
        renderPickup(elements, state, config, new Date());

        if (!elements.timeInput.value) {
            event.preventDefault();
            return;
        }

        const isSlotKept = previousDate === state.date && previousValue === elements.timeInput.value;
        if (isSlotKept) return;

        event.preventDefault();
        elements.error.textContent = `Выбранное время уже прошло. Ближайшее свободное — ${buildSummaryText(state, new Date())}. Проверь и отправь ещё раз.`;
        elements.hoursList.querySelector('input:checked')?.focus();
    }

    function renderPickup(elements, state, config, now) {
        const { category } = state;
        const days = getAvailableDays(now, category, config);
        const isDrinks = category === 'drinks';

        if (elements.desc) {
            elements.desc.textContent = config.modalDescriptions[category];
        }

        elements.dateField.hidden = isDrinks;

        if (!days.length) {
            renderClosedState(elements, config, now);
            return;
        }

        if (!days.some((day) => day.value === state.date)) {
            state.date = days[0].value;
        }

        const minMinutes = getMinMinutesForDate(state.date, now, category, config);
        const availableHours = getAvailableHours(minMinutes, config);

        if (!availableHours.includes(state.hour)) {
            state.hour = availableHours[0];
        }

        const availableMinutes = getAvailableMinutes(state.hour, minMinutes, config);
        if (!availableMinutes.includes(state.minute)) {
            state.minute = availableMinutes[0];
        }

        renderDays(elements.daysList, days, state.date, now);
        renderHours(elements.hoursList, availableHours, state.hour, config);
        renderMinutes(elements.minutesList, availableMinutes, state.minute);

        elements.timeInput.value = formatTime(state.hour * 60 + state.minute);
        elements.summary.hidden = false;
        elements.summary.textContent = `Заберёшь ${buildSummaryText(state, now)}`;
        elements.submitButton.disabled = false;

        const isTodayAvailable = days[0].value === formatDateValue(now);
        if (isDrinks) {
            elements.hint.textContent = config.hints.drinks;
        } else {
            elements.hint.textContent = isTodayAvailable ? config.hints.goods : config.hints.goodsClosed;
        }
    }

    function renderClosedState(elements, config, now) {
        renderDays(elements.daysList, [createDay(now)], formatDateValue(now), now);
        renderHours(elements.hoursList, [], null, config);
        renderMinutes(elements.minutesList, [], null);

        elements.timeInput.value = '';
        elements.summary.hidden = true;
        elements.summary.textContent = '';
        elements.hint.textContent = config.hints.drinksClosed;
        elements.submitButton.disabled = true;
    }

    function renderDays(list, days, selectedValue, now) {
        const todayValue = formatDateValue(now);
        const tomorrowValue = formatDateValue(addDays(now, 1));

        const options = days.map(({ value, date }) => {
            let caption = WEEKDAY_FORMATTER.format(date);
            if (value === todayValue) caption = 'сегодня';
            if (value === tomorrowValue) caption = 'завтра';

            return {
                name: 'pickup_date',
                value,
                label: String(date.getDate()),
                caption,
                ariaLabel: FULL_DATE_FORMATTER.format(date),
                checked: value === selectedValue,
            };
        });

        syncOptions(list, options);
    }

    function renderHours(list, availableHours, selectedHour, config) {
        const options = [];
        const firstHour = Math.floor(config.openMinutes / 60);
        const lastHour = Math.floor(config.lastSlotMinutes / 60);

        for (let hour = firstHour; hour <= lastHour; hour += 1) {
            options.push({
                name: 'pickup_hour',
                value: String(hour),
                label: String(hour).padStart(2, '0'),
                ariaLabel: `${hour} ч`,
                checked: hour === selectedHour,
                disabled: !availableHours.includes(hour),
            });
        }

        syncOptions(list, options);
    }

    function renderMinutes(list, availableMinutes, selectedMinute) {
        const options = MINUTE_OPTIONS.map((minute) => ({
            name: 'pickup_minute',
            value: String(minute),
            label: `:${String(minute).padStart(2, '0')}`,
            ariaLabel: `${minute} мин`,
            checked: minute === selectedMinute,
            disabled: !availableMinutes.includes(minute),
        }));

        syncOptions(list, options);
    }

    // Обновляет плашки на месте, чтобы не терять фокус при выборе стрелками;
    // пересобирает список, только если изменился сам набор вариантов.
    function syncOptions(list, options) {
        const inputs = [...list.querySelectorAll('.pickup__radio')];
        const isSameSet = inputs.length === options.length
            && inputs.every((input, index) => input.value === options[index].value);

        if (!isSameSet) {
            list.replaceChildren(...options.map((option) => createOption(option)));
            return;
        }

        inputs.forEach((input, index) => {
            const { checked = false, disabled = false } = options[index];
            input.checked = checked;
            input.disabled = disabled;
        });
    }

    function createOption({ name, value, label, caption = '', ariaLabel = '', checked = false, disabled = false }) {
        const wrapper = document.createElement('label');
        wrapper.className = 'pickup__option';

        const input = document.createElement('input');
        input.className = 'pickup__radio';
        input.type = 'radio';
        input.name = name;
        input.value = value;
        input.checked = checked;
        input.defaultChecked = checked;
        input.disabled = disabled;
        if (ariaLabel) input.setAttribute('aria-label', ariaLabel);

        const chip = document.createElement('span');
        chip.className = 'pickup__chip';

        if (caption) {
            const captionElement = document.createElement('span');
            captionElement.className = 'pickup__caption';
            captionElement.textContent = caption;
            chip.append(captionElement);
        }

        const labelElement = document.createElement('span');
        labelElement.className = 'pickup__value';
        labelElement.textContent = label;
        chip.append(labelElement);

        wrapper.append(input, chip);
        return wrapper;
    }

    function getAvailableDays(now, category, config) {
        const isTodayAvailable = getEarliestSlotToday(now, category, config) !== null;

        if (category === 'drinks') {
            return isTodayAvailable ? [createDay(now)] : [];
        }

        const days = [];
        for (let offset = isTodayAvailable ? 0 : 1; offset <= MAX_DAYS_AHEAD; offset += 1) {
            days.push(createDay(addDays(now, offset)));
        }

        return days;
    }

    function createDay(date) {
        return { value: formatDateValue(date), date };
    }

    function getMinMinutesForDate(dateValue, now, category, config) {
        if (dateValue !== formatDateValue(now)) return config.openMinutes;

        return getEarliestSlotToday(now, category, config) ?? config.openMinutes;
    }

    function getEarliestSlotToday(now, category, config) {
        const currentMinutes = now.getHours() * 60 + now.getMinutes();
        const targetMinutes = currentMinutes + PREP_MINUTES_BY_CATEGORY[category];
        const roundedMinutes = Math.ceil(targetMinutes / STEP_MINUTES) * STEP_MINUTES;
        const slotMinutes = Math.max(config.openMinutes, roundedMinutes);

        return slotMinutes > config.lastSlotMinutes ? null : slotMinutes;
    }

    function getAvailableHours(minMinutes, config) {
        const hours = [];
        const lastHour = Math.floor(config.lastSlotMinutes / 60);

        for (let hour = Math.floor(minMinutes / 60); hour <= lastHour; hour += 1) {
            if (getAvailableMinutes(hour, minMinutes, config).length) {
                hours.push(hour);
            }
        }

        return hours;
    }

    function getAvailableMinutes(hour, minMinutes, config) {
        return MINUTE_OPTIONS.filter((minute) => {
            const total = hour * 60 + minute;
            return total >= minMinutes && total <= config.lastSlotMinutes;
        });
    }

    function buildSummaryText(state, now) {
        const time = formatTime(state.hour * 60 + state.minute);

        if (state.date === formatDateValue(now)) return `сегодня в ${time}`;
        if (state.date === formatDateValue(addDays(now, 1))) return `завтра в ${time}`;

        return `${SUMMARY_DATE_FORMATTER.format(parseDateValue(state.date))}, в ${time}`;
    }

    function clearPickupError(elements) {
        elements.error.textContent = '';
    }

    function getCategory(categoryInput) {
        const value = categoryInput.value.trim();
        return Object.hasOwn(PREP_MINUTES_BY_CATEGORY, value) ? value : 'drinks';
    }

    function formatDateValue(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function parseDateValue(value) {
        const [year, month, day] = value.split('-').map(Number);
        return new Date(year, month - 1, day);
    }

    function formatTime(totalMinutes) {
        const hours = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
        const minutes = String(totalMinutes % 60).padStart(2, '0');
        return `${hours}:${minutes}`;
    }

    function addDays(date, days) {
        return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
    }
    __exports.initOrderPickup = initOrderPickup;
    return __exports;
})();

// Module: assets/js/modules/reviews-slider.js

__modules['modules/reviews-slider.js'] = (() => {
    const __exports = Object.create(null);
    function initReviewsSlider() {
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
    __exports.initReviewsSlider = initReviewsSlider;
    return __exports;
})();

// Module: assets/js/modules/form.js

__modules['modules/form.js'] = (() => {
    const __exports = Object.create(null);
    const { notify } = __modules['modules/notify.js'];

    const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function initForms() {
        const forms = document.querySelectorAll('[data-form]');
        if (!forms.length) return;

        forms.forEach((form) => {
            form.addEventListener('submit', handleSubmit);
            form.addEventListener('input', handleFieldInput);
            form.addEventListener('change', handleFieldInput);
        });
    }

    async function handleSubmit(event) {
        event.preventDefault();
        const form = event.currentTarget;

        clearFormErrors(form);

        const beforeValidateEvent = new CustomEvent('form:before-validate', { cancelable: true });
        if (!form.dispatchEvent(beforeValidateEvent)) {
            return;
        }

        const errors = validateForm(form);
        if (Object.keys(errors).length > 0) {
            showFormErrors(form, errors);
            return;
        }

        setFormLoading(form, true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
            });

            const isHandledStatus = response.ok || response.status === 422 || response.status === 419;
            if (!isHandledStatus) {
                throw new Error(`Server error: ${response.status}`);
            }

            const result = await response.json();

            if (!result.success) {
                showFormErrors(form, result.errors || {});
                return;
            }

            const message = typeof result.data?.message === 'string'
                ? result.data.message
                : 'Готово! Данные отправлены.';

            form.reset();
            form.closest('dialog')?.close();
            notify(message, 'success');
        } catch (error) {
            console.error('Form submit failed:', error);
            notify('Не удалось отправить форму. Попробуй ещё раз.', 'error');
        } finally {
            setFormLoading(form, false);
        }
    }

    function handleFieldInput(event) {
        const field = event.target;
        if (
            !(field instanceof HTMLInputElement
            || field instanceof HTMLTextAreaElement
            || field instanceof HTMLSelectElement)
        ) {
            return;
        }

        field.setCustomValidity('');

        if (field.getAttribute('aria-invalid') !== 'true') return;

        clearFieldError(field);
    }

    function validateForm(form) {
        const errors = {};
        const fields = form.querySelectorAll('input[required], textarea[required], select[required]');

        fields.forEach((field) => {
            if (field.disabled) return;

            if (field.validity.customError) {
                errors[field.name] = field.validationMessage;
                return;
            }

            if (field.validity.badInput) {
                errors[field.name] = getRangeErrorMessage(field);
                return;
            }

            const value = field.value.trim();

            if (!value) {
                errors[field.name] = 'Пожалуйста, заполни это поле.';
                return;
            }

            if (field.type === 'email' && !EMAIL_PATTERN.test(value)) {
                errors[field.name] = 'Похоже, в адресе почты есть опечатка.';
                return;
            }

            if (field.type === 'tel' && value.replace(/\D/g, '').length < 10) {
                errors[field.name] = 'Укажи номер телефона (минимум 10 цифр).';
                return;
            }

            if (
                field.validity.rangeUnderflow
                || field.validity.rangeOverflow
                || field.validity.stepMismatch
            ) {
                errors[field.name] = getRangeErrorMessage(field);
            }
        });

        return errors;
    }

    function getRangeErrorMessage(field) {
        if (field.dataset.errorRange) {
            return field.dataset.errorRange;
        }

        if (field.validity.stepMismatch) {
            return 'Выбери значение с допустимым шагом.';
        }

        if (field.validity.rangeUnderflow || field.validity.rangeOverflow) {
            return 'Выбери значение в допустимом диапазоне.';
        }

        return 'Проверь правильность заполнения поля.';
    }

    function setFormLoading(form, isLoading) {
        const submitButton = form.querySelector('[type="submit"]');
        if (!submitButton) return;

        submitButton.disabled = isLoading;
        submitButton.setAttribute('aria-busy', String(isLoading));
        form.classList.toggle('is-loading', isLoading);
    }

    function showFormErrors(form, errors) {
        let firstInvalidTarget = null;

        if (typeof errors.form === 'string' && errors.form !== '') {
            notify(errors.form, 'error');
        }

        Object.entries(errors).forEach(([name, message]) => {
            if (name === 'form' || typeof message !== 'string') return;

            const field = form.elements.namedItem(name);
            if (!(field instanceof HTMLElement)) return;

            showFieldError(field, message);

            if (!firstInvalidTarget) {
                firstInvalidTarget = resolveFocusableTarget(field);
            }
        });

        firstInvalidTarget?.focus();
    }

    function resolveFocusableTarget(field) {
        if (field instanceof HTMLInputElement && field.type === 'hidden') {
            return field.closest('fieldset')?.querySelector('input:not([type="hidden"]):not(:disabled)') ?? null;
        }

        return field;
    }

    function clearFormErrors(form) {
        const invalidFields = form.querySelectorAll('[aria-invalid="true"]');
        invalidFields.forEach((field) => clearFieldError(field));

        const pickupError = form.querySelector('[data-pickup-error]');
        if (pickupError instanceof HTMLElement) {
            pickupError.textContent = '';
        }
    }

    function showFieldError(field, message) {
        const errorElement = document.getElementById(`${field.id}-error`);
        if (errorElement) {
            errorElement.textContent = message;
        }

        field.setAttribute('aria-invalid', 'true');
    }

    function clearFieldError(field) {
        const errorElement = document.getElementById(`${field.id}-error`);
        if (errorElement) {
            errorElement.textContent = '';
        }

        field.removeAttribute('aria-invalid');
    }
    __exports.initForms = initForms;
    return __exports;
})();

// Entry: assets/js/main.js

(() => {
    const { initNotify } = __modules['modules/notify.js'];
    const { initMobileMenu } = __modules['modules/mobile-menu.js'];
    const { initTabs } = __modules['modules/tabs.js'];
    const { initShowMore } = __modules['modules/show-more.js'];
    const { initModal } = __modules['modules/modal.js'];
    const { initOrderPickup } = __modules['modules/order-pickup.js'];
    const { initReviewsSlider } = __modules['modules/reviews-slider.js'];
    const { initForms } = __modules['modules/form.js'];

    document.addEventListener('DOMContentLoaded', () => {
        initNotify();
        initMobileMenu();
        initTabs();
        initShowMore();
        initModal();
        initOrderPickup();
        initReviewsSlider();
        initForms();
    });
})();
