'use strict';

const __modules = Object.create(null);

// Module: assets/js/modules/notify.js

__modules['modules/notify.js'] = (() => {
    const __exports = Object.create(null);
    const NOTIFY_TIMEOUT = 5000;

    let container = null;

    function initNotify() {
        if (container) return;

        container = document.createElement('div');
        container.className = 'notify-list';
        container.setAttribute('aria-live', 'polite');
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
    const OPEN_MINUTES = 8 * 60;
    const LAST_SLOT_MINUTES = 20 * 60 + 45;
    const STEP_MINUTES = 15;
    const MAX_DAYS_AHEAD = 7;
    const MINUTE_OPTIONS = [0, 15, 30, 45];

    const PREP_MINUTES_BY_CATEGORY = {
        drinks: 15,
        beans: 30,
        merch: 30,
    };

    const MODAL_DESCRIPTIONS = {
        drinks: 'Приготовим напиток к твоему приходу сегодня на ул. Покровка, 24 — без ожидания в очереди.',
        beans: 'Отложим заказ на ул. Покровка, 24 и подготовим к твоему визиту в удобный день.',
        merch: 'Отложим заказ на ул. Покровка, 24 и подготовим к твоему визиту в удобный день.',
    };

    const HINTS = {
        drinks: 'Напиток готовим к приходу, поэтому только на сегодня.',
        goods: 'Работаем ежедневно с 08:00 до 21:00. Можно выбрать день на неделю вперёд.',
        drinksClosed: 'Сегодня уже не успеем: работаем до 21:00. Загляни завтра с 08:00.',
        goodsClosed: 'Сегодня уже не успеем собрать заказ — ближайший день завтра, с 08:00.',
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
            renderPickup(elements, state, new Date());
        });

        form.addEventListener('change', (event) => {
            handlePickupChange(elements, state, event);
        });

        form.addEventListener('form:before-validate', (event) => {
            handleBeforeValidate(elements, state, event);
        });
    }

    function handlePickupChange(elements, state, event) {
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
        renderPickup(elements, state, new Date());
    }

    function handleBeforeValidate(elements, state, event) {
        const previousValue = elements.timeInput.value;
        const previousDate = state.date;

        clearPickupError(elements);
        renderPickup(elements, state, new Date());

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

    function renderPickup(elements, state, now) {
        const { category } = state;
        const days = getAvailableDays(now, category);
        const isDrinks = category === 'drinks';

        if (elements.desc) {
            elements.desc.textContent = MODAL_DESCRIPTIONS[category];
        }

        elements.dateField.hidden = isDrinks;

        if (!days.length) {
            renderClosedState(elements, now);
            return;
        }

        if (!days.some((day) => day.value === state.date)) {
            state.date = days[0].value;
        }

        const minMinutes = getMinMinutesForDate(state.date, now, category);
        const availableHours = getAvailableHours(minMinutes);

        if (!availableHours.includes(state.hour)) {
            state.hour = availableHours[0];
        }

        const availableMinutes = getAvailableMinutes(state.hour, minMinutes);
        if (!availableMinutes.includes(state.minute)) {
            state.minute = availableMinutes[0];
        }

        renderDays(elements.daysList, days, state.date, now);
        renderHours(elements.hoursList, availableHours, state.hour);
        renderMinutes(elements.minutesList, availableMinutes, state.minute);

        elements.timeInput.value = formatTime(state.hour * 60 + state.minute);
        elements.summary.hidden = false;
        elements.summary.textContent = `Заберёшь ${buildSummaryText(state, now)}`;
        elements.submitButton.disabled = false;

        const isTodayAvailable = days[0].value === formatDateValue(now);
        if (isDrinks) {
            elements.hint.textContent = HINTS.drinks;
        } else {
            elements.hint.textContent = isTodayAvailable ? HINTS.goods : HINTS.goodsClosed;
        }
    }

    function renderClosedState(elements, now) {
        renderDays(elements.daysList, [createDay(now)], formatDateValue(now), now);
        renderHours(elements.hoursList, [], null);
        renderMinutes(elements.minutesList, [], null);

        elements.timeInput.value = '';
        elements.summary.hidden = true;
        elements.summary.textContent = '';
        elements.hint.textContent = HINTS.drinksClosed;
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

    function renderHours(list, availableHours, selectedHour) {
        const options = [];

        for (let hour = OPEN_MINUTES / 60; hour <= Math.floor(LAST_SLOT_MINUTES / 60); hour += 1) {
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

    function getAvailableDays(now, category) {
        const isTodayAvailable = getEarliestSlotToday(now, category) !== null;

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

    function getMinMinutesForDate(dateValue, now, category) {
        if (dateValue !== formatDateValue(now)) return OPEN_MINUTES;

        return getEarliestSlotToday(now, category) ?? OPEN_MINUTES;
    }

    function getEarliestSlotToday(now, category) {
        const currentMinutes = now.getHours() * 60 + now.getMinutes();
        const targetMinutes = currentMinutes + PREP_MINUTES_BY_CATEGORY[category];
        const roundedMinutes = Math.ceil(targetMinutes / STEP_MINUTES) * STEP_MINUTES;
        const slotMinutes = Math.max(OPEN_MINUTES, roundedMinutes);

        return slotMinutes > LAST_SLOT_MINUTES ? null : slotMinutes;
    }

    function getAvailableHours(minMinutes) {
        const hours = [];
        const lastHour = Math.floor(LAST_SLOT_MINUTES / 60);

        for (let hour = Math.floor(minMinutes / 60); hour <= lastHour; hour += 1) {
            if (getAvailableMinutes(hour, minMinutes).length) {
                hours.push(hour);
            }
        }

        return hours;
    }

    function getAvailableMinutes(hour, minMinutes) {
        return MINUTE_OPTIONS.filter((minute) => {
            const total = hour * 60 + minute;
            return total >= minMinutes && total <= LAST_SLOT_MINUTES;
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
    const DEMO_SUBMIT_DELAY = 350;

    const SUCCESS_MESSAGES = {
        subscribe: 'Готово! Твой промокод на скидку 20% на первый кофе: ALTA20. Назови его бариста у стойки.',
        question: 'Спасибо! Вопрос принят — бариста ответит в течение 15 минут в рабочее время.',
        order: 'Заявка принята! Соберём заказ к твоему приходу на ул. Покровка, 24.',
    };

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

        const message = buildSuccessMessage(form);
        setFormLoading(form, true);

        try {
            await delay(DEMO_SUBMIT_DELAY);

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

    function buildSuccessMessage(form) {
        const kind = form.dataset.formKind || 'question';

        if (kind === 'order') {
            const formData = new FormData(form);
            const pickupDate = String(formData.get('pickup_date') ?? '');
            const pickupTime = String(formData.get('pickup_time') ?? '');

            if (pickupDate && pickupTime) {
                const dateLabel = formatPickupDateLabel(pickupDate);
                return `Заявка принята! Соберём заказ ${dateLabel} к ${pickupTime} на ул. Покровка, 24.`;
            }
        }

        return SUCCESS_MESSAGES[kind] || SUCCESS_MESSAGES.question;
    }

    function formatPickupDateLabel(dateValue) {
        const now = new Date();
        const todayValue = [
            now.getFullYear(),
            String(now.getMonth() + 1).padStart(2, '0'),
            String(now.getDate()).padStart(2, '0'),
        ].join('-');

        if (dateValue === todayValue) {
            return 'сегодня';
        }

        const [year, month, day] = dateValue.split('-').map(Number);
        if (!year || !month || !day) {
            return dateValue;
        }

        const date = new Date(year, month - 1, day);
        return new Intl.DateTimeFormat('ru-RU', {
            day: 'numeric',
            month: 'long',
        }).format(date);
    }

    function setFormLoading(form, isLoading) {
        const submitButton = form.querySelector('[type="submit"]');
        if (!submitButton) return;

        submitButton.disabled = isLoading;
        submitButton.setAttribute('aria-busy', String(isLoading));
        form.classList.toggle('is-loading', isLoading);
    }

    function showFormErrors(form, errors) {
        let firstInvalidField = null;

        Object.entries(errors).forEach(([name, message]) => {
            const field = form.elements.namedItem(name);
            if (!(field instanceof HTMLElement)) return;

            showFieldError(field, message);
            firstInvalidField ??= field;
        });

        firstInvalidField?.focus();
    }

    function clearFormErrors(form) {
        const invalidFields = form.querySelectorAll('[aria-invalid="true"]');
        invalidFields.forEach((field) => clearFieldError(field));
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

    function delay(ms) {
        return new Promise((resolve) => window.setTimeout(resolve, ms));
    }
    __exports.initForms = initForms;
    return __exports;
})();

// Module: assets/js/modules/tweaker-config.js

__modules['modules/tweaker-config.js'] = (() => {
    const __exports = Object.create(null);
    const FONT_OPTIONS = [
        {
            value: 'jost',
            label: 'Jost (фирменный)',
            css: "'Jost', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
        },
        {
            value: 'system-sans',
            label: 'Системный без засечек',
            css: "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif",
        },
        {
            value: 'neo-grotesk',
            label: 'Helvetica / Arial',
            css: "'Helvetica Neue', Helvetica, Arial, sans-serif",
        },
        {
            value: 'serif',
            label: 'С засечками (Georgia)',
            css: "Georgia, 'Times New Roman', serif",
        },
        {
            value: 'ui-serif',
            label: 'Системный с засечками',
            css: 'ui-serif, Georgia, serif',
        },
        {
            value: 'mono',
            label: 'Моноширинный',
            css: "ui-monospace, 'SF Mono', Consolas, 'Liberation Mono', monospace",
        },
    ];

    const HEADING_FONT_OPTIONS = [
        {
            value: 'inherit',
            label: 'Как у текста',
            css: 'var(--font-family-base)',
        },
        ...FONT_OPTIONS,
    ];

    function roundCssNumber(value) {
        return Number(value.toFixed(3));
    }

    function hexToRgb(hex) {
        const clean = hex.slice(1);
        return {
            r: Number.parseInt(clean.slice(0, 2), 16),
            g: Number.parseInt(clean.slice(2, 4), 16),
            b: Number.parseInt(clean.slice(4, 6), 16),
        };
    }

    function findFontCss(options, value) {
        return options.find((option) => option.value === value)?.css || options[0].css;
    }

    const TWEAKER_GROUPS = [
        {
            id: 'fonts',
            title: 'Шрифты',
            defaultOpen: true,
            hint: 'Системные шрифты могут не иметь всех насыщенностей — браузер подставит ближайшую.',
            controls: [
                {
                    id: 'font-family-base',
                    label: 'Шрифт текста',
                    type: 'select',
                    default: 'jost',
                    options: FONT_OPTIONS,
                    dependsOn: ['font-family-base', 'font-family-heading', 'custom-font', 'custom-font-target'],
                    build(values) {
                        const baseCss = findFontCss(FONT_OPTIONS, values['font-family-base']);
                        const headingOption = values['font-family-heading'];
                        const headingCss = findFontCss(HEADING_FONT_OPTIONS, headingOption);
                        const customName = values['custom-font'].trim();
                        const customTarget = values['custom-font-target'];
                        const result = {};

                        if (customName) {
                            const customStack = `'${customName}', ${baseCss}`;

                            if (customTarget === 'base') {
                                result['--font-family-base'] = customStack;
                                result['--font-family-heading'] = headingOption === 'inherit' ? baseCss : headingCss;
                                return result;
                            }

                            if (customTarget === 'heading') {
                                if (values['font-family-base'] !== 'jost') {
                                    result['--font-family-base'] = baseCss;
                                }
                                result['--font-family-heading'] = customStack;
                                return result;
                            }

                            result['--font-family-base'] = customStack;
                            if (headingOption !== 'inherit') {
                                result['--font-family-heading'] = customStack;
                            }
                            return result;
                        }

                        if (values['font-family-base'] !== 'jost') {
                            result['--font-family-base'] = baseCss;
                        }
                        if (headingOption !== 'inherit') {
                            result['--font-family-heading'] = headingCss;
                        }

                        return result;
                    },
                },
                {
                    id: 'font-family-heading',
                    label: 'Шрифт заголовков',
                    type: 'select',
                    default: 'inherit',
                    options: HEADING_FONT_OPTIONS,
                },
                {
                    id: 'custom-font',
                    label: 'Свой шрифт (имя установленного)',
                    type: 'text',
                    default: '',
                    pattern: '^[\\p{L}\\p{N} \\-]{0,40}$',
                    maxLength: 40,
                    placeholder: 'Например, Inter',
                },
                {
                    id: 'custom-font-target',
                    label: 'Применить свой шрифт к',
                    type: 'select',
                    default: 'both',
                    options: [
                        { value: 'base', label: 'Текст', css: '' },
                        { value: 'heading', label: 'Заголовки', css: '' },
                        { value: 'both', label: 'Оба', css: '' },
                    ],
                },
            ],
        },
        {
            id: 'typography-headings',
            title: 'Типографика: заголовки',
            controls: [
                {
                    id: 'font-size-h1-min',
                    label: 'H1: мобильный',
                    type: 'range',
                    default: 2.5,
                    min: 1.5,
                    max: 6,
                    step: 0.125,
                    unit: 'rem',
                    clampPair: { role: 'min', partner: 'font-size-h1-max' },
                    dependsOn: ['font-size-h1-min', 'font-size-h1-max'],
                    build(values) {
                        const min = roundCssNumber(values['font-size-h1-min']);
                        const max = roundCssNumber(values['font-size-h1-max']);
                        return {
                            '--font-size-h1': `clamp(${min}rem, 5.2vw, ${max}rem)`,
                        };
                    },
                },
                {
                    id: 'font-size-h1-max',
                    label: 'H1: десктоп',
                    type: 'range',
                    default: 4.75,
                    min: 1.5,
                    max: 6,
                    step: 0.125,
                    unit: 'rem',
                    clampPair: { role: 'max', partner: 'font-size-h1-min' },
                },
                {
                    id: 'font-size-h2-min',
                    label: 'H2: мобильный',
                    type: 'range',
                    default: 2,
                    min: 1.25,
                    max: 5,
                    step: 0.125,
                    unit: 'rem',
                    clampPair: { role: 'min', partner: 'font-size-h2-max' },
                    dependsOn: ['font-size-h2-min', 'font-size-h2-max'],
                    build(values) {
                        const min = roundCssNumber(values['font-size-h2-min']);
                        const max = roundCssNumber(values['font-size-h2-max']);
                        return {
                            '--font-size-h2': `clamp(${min}rem, 4.2vw, ${max}rem)`,
                        };
                    },
                },
                {
                    id: 'font-size-h2-max',
                    label: 'H2: десктоп',
                    type: 'range',
                    default: 3.5,
                    min: 1.25,
                    max: 5,
                    step: 0.125,
                    unit: 'rem',
                    clampPair: { role: 'max', partner: 'font-size-h2-min' },
                },
                {
                    id: 'font-size-h3-min',
                    label: 'H3: мобильный',
                    type: 'range',
                    default: 1.375,
                    min: 1,
                    max: 3,
                    step: 0.125,
                    unit: 'rem',
                    clampPair: { role: 'min', partner: 'font-size-h3-max' },
                    dependsOn: ['font-size-h3-min', 'font-size-h3-max'],
                    build(values) {
                        const min = roundCssNumber(values['font-size-h3-min']);
                        const max = roundCssNumber(values['font-size-h3-max']);
                        return {
                            '--font-size-h3': `clamp(${min}rem, 2.2vw, ${max}rem)`,
                        };
                    },
                },
                {
                    id: 'font-size-h3-max',
                    label: 'H3: десктоп',
                    type: 'range',
                    default: 1.875,
                    min: 1,
                    max: 3,
                    step: 0.125,
                    unit: 'rem',
                    clampPair: { role: 'max', partner: 'font-size-h3-min' },
                },
                {
                    id: 'font-size-lg-min',
                    label: 'Подзаголовок (lg): мобильный',
                    type: 'range',
                    default: 1.25,
                    min: 1,
                    max: 2.5,
                    step: 0.125,
                    unit: 'rem',
                    clampPair: { role: 'min', partner: 'font-size-lg-max' },
                    dependsOn: ['font-size-lg-min', 'font-size-lg-max'],
                    build(values) {
                        const min = roundCssNumber(values['font-size-lg-min']);
                        const max = roundCssNumber(values['font-size-lg-max']);
                        return {
                            '--font-size-lg': `clamp(${min}rem, 1.8vw, ${max}rem)`,
                        };
                    },
                },
                {
                    id: 'font-size-lg-max',
                    label: 'Подзаголовок (lg): десктоп',
                    type: 'range',
                    default: 1.5,
                    min: 1,
                    max: 2.5,
                    step: 0.125,
                    unit: 'rem',
                    clampPair: { role: 'max', partner: 'font-size-lg-min' },
                },
                {
                    id: 'font-weight-heading',
                    label: 'Насыщенность заголовков',
                    type: 'range',
                    default: 800,
                    min: 300,
                    max: 900,
                    step: 100,
                    unit: '',
                    token: '--font-weight-heading',
                },
                {
                    id: 'font-weight-title',
                    label: 'Насыщенность подзаголовков',
                    type: 'range',
                    default: 700,
                    min: 300,
                    max: 900,
                    step: 100,
                    unit: '',
                    token: '--font-weight-title',
                },
                {
                    id: 'letter-spacing-heading',
                    label: 'Трекинг заголовков',
                    type: 'range',
                    default: -0.02,
                    min: -0.06,
                    max: 0.06,
                    step: 0.005,
                    unit: 'em',
                    verifyToken: '--letter-spacing-heading',
                    dependsOn: ['letter-spacing-heading'],
                    build(values) {
                        const heading = roundCssNumber(values['letter-spacing-heading']);
                        const delta = values['letter-spacing-heading'] - (-0.02);
                        const display = roundCssNumber(-0.025 + delta);
                        return {
                            '--letter-spacing-heading': `${heading}em`,
                            '--letter-spacing-display': `${display}em`,
                        };
                    },
                },
                {
                    id: 'line-height-tight',
                    label: 'Межстрочный: плотный',
                    type: 'range',
                    default: 1.08,
                    min: 0.9,
                    max: 1.6,
                    step: 0.02,
                    unit: '',
                    token: '--line-height-tight',
                },
                {
                    id: 'line-height-snug',
                    label: 'Межстрочный: сжатый',
                    type: 'range',
                    default: 1.2,
                    min: 0.9,
                    max: 1.6,
                    step: 0.02,
                    unit: '',
                    token: '--line-height-snug',
                },
            ],
        },
        {
            id: 'typography-text',
            title: 'Типографика: текст',
            controls: [
                {
                    id: 'font-size-base',
                    label: 'Размер основного текста',
                    type: 'range',
                    default: 1,
                    min: 0.875,
                    max: 1.25,
                    step: 0.0625,
                    unit: 'rem',
                    token: '--font-size-base',
                },
                {
                    id: 'font-scale-small',
                    label: 'Масштаб мелкого текста',
                    type: 'range',
                    default: 1,
                    min: 0.8,
                    max: 1.2,
                    step: 0.05,
                    unit: '×',
                    dependsOn: ['font-scale-small'],
                    build(values) {
                        const k = values['font-scale-small'];
                        return {
                            '--font-size-xs': `${roundCssNumber(0.8125 * k)}rem`,
                            '--font-size-sm': `${roundCssNumber(0.9375 * k)}rem`,
                            '--font-size-md': `${roundCssNumber(1.125 * k)}rem`,
                        };
                    },
                },
                {
                    id: 'line-height-base',
                    label: 'Межстрочный текста',
                    type: 'range',
                    default: 1.6,
                    min: 1.2,
                    max: 2,
                    step: 0.05,
                    unit: '',
                    token: '--line-height-base',
                },
                {
                    id: 'font-weight-body',
                    label: 'Насыщенность текста',
                    type: 'range',
                    default: 400,
                    min: 300,
                    max: 600,
                    step: 100,
                    unit: '',
                    token: '--font-weight-body',
                },
                {
                    id: 'font-weight-ui',
                    label: 'Насыщенность интерфейса',
                    type: 'range',
                    default: 500,
                    min: 300,
                    max: 700,
                    step: 100,
                    unit: '',
                    token: '--font-weight-ui',
                },
                {
                    id: 'font-weight-strong',
                    label: 'Насыщенность акцентов',
                    type: 'range',
                    default: 600,
                    min: 400,
                    max: 800,
                    step: 100,
                    unit: '',
                    token: '--font-weight-strong',
                },
            ],
        },
        {
            id: 'colors-surface',
            title: 'Фоны',
            controls: [
                { id: 'color-bg-page', label: 'Фон страницы', type: 'color', default: '#f8f8fa', token: '--color-bg-page' },
                { id: 'color-bg-hero', label: 'Фон hero и подвала', type: 'color', default: '#eeeff1', token: '--color-bg-hero' },
                { id: 'color-bg-surface', label: 'Фон карточек', type: 'color', default: '#ffffff', token: '--color-bg-surface' },
                { id: 'color-bg-surface-subtle', label: 'Вторичная поверхность', type: 'color', default: '#f3f4f6', token: '--color-bg-surface-subtle' },
                { id: 'color-bg-surface-hover', label: 'Наведение на поверхность', type: 'color', default: '#e9ebee', token: '--color-bg-surface-hover' },
                { id: 'color-bg-elevated', label: 'Приподнятая поверхность', type: 'color', default: '#ffffff', token: '--color-bg-elevated' },
                {
                    id: 'color-bg-backdrop-color',
                    label: 'Цвет подложки модалки',
                    type: 'color',
                    default: '#1b1b1d',
                    dependsOn: ['color-bg-backdrop-color', 'color-bg-backdrop-alpha'],
                    build(values) {
                        const { r, g, b } = hexToRgb(values['color-bg-backdrop-color']);
                        const alpha = roundCssNumber(values['color-bg-backdrop-alpha']);
                        return {
                            '--color-bg-backdrop': `rgb(${r} ${g} ${b} / ${alpha})`,
                        };
                    },
                },
                {
                    id: 'color-bg-backdrop-alpha',
                    label: 'Прозрачность подложки',
                    type: 'range',
                    default: 0.56,
                    min: 0,
                    max: 1,
                    step: 0.02,
                    unit: '',
                },
            ],
        },
        {
            id: 'colors-text',
            title: 'Текст',
            controls: [
                { id: 'color-text-primary', label: 'Основной текст', type: 'color', default: '#1b1b1d', token: '--color-text-primary' },
                { id: 'color-text-secondary', label: 'Вторичный текст', type: 'color', default: '#64646a', token: '--color-text-secondary' },
                { id: 'color-text-inverse', label: 'Инверсный текст', type: 'color', default: '#ffffff', token: '--color-text-inverse' },
            ],
        },
        {
            id: 'colors-accent',
            title: 'Акцент и кнопки',
            controls: [
                { id: 'color-accent', label: 'Основной акцент', type: 'color', default: '#1b1b1d', token: '--color-accent' },
                {
                    id: 'accent-auto-states',
                    label: 'Подбирать hover и active автоматически',
                    type: 'toggle',
                    default: false,
                    dependsOn: ['accent-auto-states', 'color-accent-hover', 'color-accent-active'],
                    build(values) {
                        if (values['accent-auto-states']) {
                            return {
                                '--color-accent-hover': 'color-mix(in srgb, var(--color-accent), white 12%)',
                                '--color-accent-active': 'color-mix(in srgb, var(--color-accent), black 25%)',
                            };
                        }

                        const result = {};
                        if (values['color-accent-hover'] !== '#323236') {
                            result['--color-accent-hover'] = values['color-accent-hover'];
                        }
                        if (values['color-accent-active'] !== '#0e0e10') {
                            result['--color-accent-active'] = values['color-accent-active'];
                        }
                        return result;
                    },
                },
                {
                    id: 'color-accent-hover',
                    label: 'Акцент при наведении',
                    type: 'color',
                    default: '#323236',
                    disabledWhen: 'accent-auto-states',
                    verifyToken: '--color-accent-hover',
                },
                {
                    id: 'color-accent-active',
                    label: 'Акцент при нажатии',
                    type: 'color',
                    default: '#0e0e10',
                    disabledWhen: 'accent-auto-states',
                    verifyToken: '--color-accent-active',
                },
                { id: 'color-focus-ring', label: 'Кольцо фокуса', type: 'color', default: '#1b1b1d', token: '--color-focus-ring' },
            ],
        },
        {
            id: 'colors-brand',
            title: 'Бренд и статусы',
            controls: [
                { id: 'color-brand-green', label: 'Зелёный бренда', type: 'color', default: '#78a942', token: '--color-brand-green' },
                { id: 'color-brand-green-soft', label: 'Мягкий зелёный фон', type: 'color', default: '#eef6e5', token: '--color-brand-green-soft' },
                { id: 'color-brand-star', label: 'Цвет звёзд', type: 'color', default: '#ffb703', token: '--color-brand-star' },
                { id: 'color-danger', label: 'Ошибка (текст и рамка)', type: 'color', default: '#d64545', token: '--color-danger' },
                { id: 'color-danger-soft', label: 'Ошибка (фон)', type: 'color', default: '#fdecec', token: '--color-danger-soft' },
                { id: 'color-success', label: 'Успех (текст и рамка)', type: 'color', default: '#2f7d32', token: '--color-success' },
                { id: 'color-success-soft', label: 'Успех (фон)', type: 'color', default: '#eaf5eb', token: '--color-success-soft' },
            ],
        },
        {
            id: 'colors-borders',
            title: 'Рамки',
            controls: [
                { id: 'color-border', label: 'Базовая рамка', type: 'color', default: '#e5e6ea', token: '--color-border' },
                { id: 'color-border-strong', label: 'Усиленная рамка', type: 'color', default: '#c9cbd2', token: '--color-border-strong' },
            ],
        },
        {
            id: 'ui-elements',
            title: 'Элементы интерфейса',
            controls: [
                { id: 'radius-sm', label: 'Скругление малое', type: 'range', default: 0.75, min: 0, max: 2, step: 0.125, unit: 'rem', token: '--radius-sm' },
                { id: 'radius-md', label: 'Скругление среднее', type: 'range', default: 1.25, min: 0, max: 2, step: 0.125, unit: 'rem', token: '--radius-md' },
                { id: 'radius-lg', label: 'Скругление большое', type: 'range', default: 1.5, min: 0, max: 2, step: 0.125, unit: 'rem', token: '--radius-lg' },
                {
                    id: 'radius-btn',
                    label: 'Скругление кнопок',
                    type: 'select',
                    default: 'pill',
                    token: '--radius-btn',
                    options: [
                        { value: 'pill', label: 'Пилюля', css: 'var(--radius-pill)' },
                        { value: 'sm', label: 'Как малое', css: 'var(--radius-sm)' },
                        { value: 'none', label: 'Квадратные', css: '0' },
                    ],
                },
                { id: 'border-width', label: 'Толщина рамок', type: 'range', default: 1, min: 0, max: 3, step: 0.5, unit: 'px', token: '--border-width' },
                {
                    id: 'text-transform-caps',
                    label: 'Регистр кнопок',
                    type: 'select',
                    default: 'uppercase',
                    token: '--text-transform-caps',
                    options: [
                        { value: 'uppercase', label: 'ПРОПИСНЫЕ', css: 'uppercase' },
                        { value: 'none', label: 'Как в тексте', css: 'none' },
                    ],
                },
                { id: 'letter-spacing-caps', label: 'Трекинг кнопок', type: 'range', default: 0.05, min: 0, max: 0.15, step: 0.01, unit: 'em', token: '--letter-spacing-caps' },
            ],
        },
        {
            id: 'spacing',
            title: 'Отступы и сетка',
            controls: [
                {
                    id: 'space-scale',
                    label: 'Плотность (множитель отступов)',
                    type: 'range',
                    default: 1,
                    min: 0.6,
                    max: 1.6,
                    step: 0.05,
                    unit: '×',
                    dependsOn: ['space-scale'],
                    build(values) {
                        const k = values['space-scale'];
                        return {
                            '--space-1': `${roundCssNumber(0.25 * k)}rem`,
                            '--space-2': `${roundCssNumber(0.5 * k)}rem`,
                            '--space-3': `${roundCssNumber(0.75 * k)}rem`,
                            '--space-4': `${roundCssNumber(1 * k)}rem`,
                            '--space-5': `${roundCssNumber(1.5 * k)}rem`,
                            '--space-6': `${roundCssNumber(2 * k)}rem`,
                            '--space-7': `${roundCssNumber(2.5 * k)}rem`,
                            '--space-8': `${roundCssNumber(3 * k)}rem`,
                            '--space-10': `${roundCssNumber(4 * k)}rem`,
                        };
                    },
                },
                {
                    id: 'space-section-scale',
                    label: 'Отступ между секциями',
                    type: 'range',
                    default: 1,
                    min: 0.5,
                    max: 1.75,
                    step: 0.05,
                    unit: '×',
                    dependsOn: ['space-section-scale'],
                    build(values) {
                        const k = values['space-section-scale'];
                        return {
                            '--space-section': `clamp(${roundCssNumber(4 * k)}rem, ${roundCssNumber(7.5 * k)}vw, ${roundCssNumber(7 * k)}rem)`,
                        };
                    },
                },
                { id: 'container-xl', label: 'Ширина контейнера (xl)', type: 'range', default: 1200, min: 960, max: 1440, step: 20, unit: 'px', token: '--container-xl' },
                { id: 'container-2xl', label: 'Ширина контейнера (2xl)', type: 'range', default: 1320, min: 960, max: 1440, step: 20, unit: 'px', token: '--container-2xl' },
            ],
        },
        {
            id: 'shadows',
            title: 'Тени',
            controls: [
                {
                    id: 'shadow-color',
                    label: 'Цвет тени',
                    type: 'color',
                    default: '#1b1b1d',
                    dependsOn: ['shadow-color', 'shadow-strength', 'shadow-size'],
                    build(values) {
                        const { r, g, b } = hexToRgb(values['shadow-color']);
                        const strength = values['shadow-strength'];
                        const size = values['shadow-size'];

                        const makeShadow = (y, blur, baseAlpha) => {
                            const alpha = roundCssNumber(Math.min(1, baseAlpha * strength));
                            return `0 ${roundCssNumber(y * size)}px ${roundCssNumber(blur * size)}px rgb(${r} ${g} ${b} / ${alpha})`;
                        };

                        return {
                            '--shadow-sm': makeShadow(8, 24, 0.06),
                            '--shadow-md': makeShadow(20, 45, 0.07),
                            '--shadow-lg': makeShadow(28, 64, 0.12),
                            '--drop-shadow-product': `drop-shadow(${makeShadow(16, 24, 0.14)})`,
                        };
                    },
                },
                { id: 'shadow-strength', label: 'Сила теней', type: 'range', default: 1, min: 0, max: 3, step: 0.1, unit: '×' },
                { id: 'shadow-size', label: 'Размер теней', type: 'range', default: 1, min: 0.5, max: 2, step: 0.1, unit: '×' },
            ],
        },
        {
            id: 'animations',
            title: 'Анимации',
            controls: [
                {
                    id: 'transition-scale',
                    label: 'Скорость переходов',
                    type: 'range',
                    default: 1,
                    min: 0,
                    max: 3,
                    step: 0.25,
                    unit: '×',
                    dependsOn: ['transition-scale'],
                    build(values) {
                        const k = values['transition-scale'];
                        return {
                            '--transition-fast': `${roundCssNumber(160 * k)}ms ease`,
                            '--transition-base': `${roundCssNumber(240 * k)}ms ease`,
                        };
                    },
                },
            ],
        },
        {
            id: 'debug',
            title: 'Отладка',
            controls: [
                { id: 'debug-outlines', label: 'Контуры блоков', type: 'toggle', default: false },
            ],
        },
    ];

    const CONTRAST_PAIRS = [
        { label: 'Текст на странице', fg: 'color-text-primary', bg: 'color-bg-page' },
        { label: 'Вторичный текст на карточке', fg: 'color-text-secondary', bg: 'color-bg-surface' },
        { label: 'Вторичный текст на hero', fg: 'color-text-secondary', bg: 'color-bg-hero' },
        { label: 'Текст основной кнопки', fg: 'color-text-inverse', bg: 'color-accent' },
        { label: 'Ошибка', fg: 'color-danger', bg: 'color-danger-soft' },
        { label: 'Успех', fg: 'color-success', bg: 'color-success-soft' },
    ];
    __exports.TWEAKER_GROUPS = TWEAKER_GROUPS;
    __exports.CONTRAST_PAIRS = CONTRAST_PAIRS;
    return __exports;
})();

// Module: assets/js/modules/tweaker-css.js

__modules['modules/tweaker-css.js'] = (() => {
    const __exports = Object.create(null);
    const { TWEAKER_GROUPS } = __modules['modules/tweaker-config.js'];

    const HEX_COLOR_PATTERN = /^#[0-9a-f]{6}$/;

    function roundCssNumber(value) {
        return Number(value.toFixed(3));
    }

    function getControlMap() {
        const controls = new Map();
        const defaults = {};

        TWEAKER_GROUPS.forEach((group) => {
            group.controls.forEach((control) => {
                controls.set(control.id, control);
                defaults[control.id] = control.default;
            });
        });

        return { controls, defaults };
    }

    function snapToStep(value, min, max, step) {
        const clamped = Math.min(max, Math.max(min, value));
        if (!step || step <= 0) return clamped;

        const steps = Math.round((clamped - min) / step);
        const snapped = min + steps * step;
        const bounded = Math.min(max, Math.max(min, snapped));
        return Number(bounded.toFixed(4));
    }

    function sanitizeControlValue(control, rawValue) {
        if (control.type === 'color') {
            if (typeof rawValue !== 'string') {
                console.warn(`Tweaker: invalid color for "${control.id}", using default`);
                return control.default;
            }
            const normalized = rawValue.trim().toLowerCase();
            if (!HEX_COLOR_PATTERN.test(normalized)) {
                console.warn(`Tweaker: invalid hex "${control.id}", using default`);
                return control.default;
            }
            return normalized;
        }

        if (control.type === 'range') {
            if (typeof rawValue !== 'number' || !Number.isFinite(rawValue)) {
                console.warn(`Tweaker: invalid number for "${control.id}", using default`);
                return control.default;
            }
            if (rawValue < control.min || rawValue > control.max) {
                console.warn(`Tweaker: out-of-range value for "${control.id}", clamping`);
            }
            return snapToStep(rawValue, control.min, control.max, control.step);
        }

        if (control.type === 'select') {
            const valid = typeof rawValue === 'string'
                && control.options.some((option) => option.value === rawValue);
            if (!valid) {
                console.warn(`Tweaker: invalid option for "${control.id}", using default`);
                return control.default;
            }
            return rawValue;
        }

        if (control.type === 'toggle') {
            if (typeof rawValue !== 'boolean') {
                console.warn(`Tweaker: invalid boolean for "${control.id}", using default`);
                return control.default;
            }
            return rawValue;
        }

        if (control.type === 'text') {
            if (typeof rawValue !== 'string') {
                console.warn(`Tweaker: invalid string for "${control.id}", using default`);
                return control.default;
            }
            if (control.maxLength && rawValue.length > control.maxLength) {
                console.warn(`Tweaker: text too long for "${control.id}", using default`);
                return control.default;
            }
            if (control.pattern) {
                const regex = new RegExp(control.pattern, 'u');
                if (!regex.test(rawValue)) {
                    console.warn(`Tweaker: text pattern mismatch for "${control.id}", using default`);
                    return control.default;
                }
            }
            return rawValue;
        }

        return control.default;
    }

    function sanitizeTweakerValues(raw) {
        const { controls, defaults } = getControlMap();
        const sanitized = { ...defaults };

        if (raw === undefined || raw === null) {
            return sanitized;
        }

        if (typeof raw !== 'object' || Array.isArray(raw)) {
            console.warn('Tweaker: invalid values payload, using defaults');
            return sanitized;
        }

        Object.entries(raw).forEach(([key, value]) => {
            const control = controls.get(key);
            if (!control) {
                console.warn(`Tweaker: unknown key "${key}" ignored`);
                return;
            }
            if (value === undefined) return;
            sanitized[key] = sanitizeControlValue(control, value);
        });

        controls.forEach((control) => {
            if (control.clampPair?.role !== 'min') return;
            const partnerId = control.clampPair.partner;
            if (sanitized[control.id] > sanitized[partnerId]) {
                console.warn(`Tweaker: "${control.id}" > "${partnerId}", adjusting max`);
                sanitized[partnerId] = sanitized[control.id];
            }
        });

        return sanitized;
    }

    function buildTweakerCss(values) {
        const { defaults } = getControlMap();
        const cleanValues = sanitizeTweakerValues(values);
        const tokenEntries = new Map();

        TWEAKER_GROUPS.forEach((group) => {
            group.controls.forEach((control) => {
                if (typeof control.build === 'function') {
                    const dependencies = control.dependsOn || [control.id];
                    const hasChanges = dependencies.some((id) => cleanValues[id] !== defaults[id]);
                    if (!hasChanges) return;

                    const built = control.build(cleanValues);
                    Object.entries(built).forEach(([token, cssValue]) => {
                        if (cssValue !== undefined && cssValue !== '') {
                            tokenEntries.set(token, cssValue);
                        }
                    });
                    return;
                }

                if (!control.token) return;
                const current = cleanValues[control.id];
                if (current === defaults[control.id]) return;

                if (control.type === 'select') {
                    const match = control.options.find((option) => option.value === current);
                    if (match && match.css !== '') {
                        tokenEntries.set(control.token, match.css);
                    }
                    return;
                }

                if (control.type === 'range') {
                    tokenEntries.set(control.token, `${roundCssNumber(current)}${control.unit || ''}`);
                    return;
                }

                if (control.type === 'color') {
                    tokenEntries.set(control.token, current);
                }
            });
        });

        if (tokenEntries.size === 0) {
            return '';
        }

        const lines = [];
        tokenEntries.forEach((cssValue, token) => {
            lines.push(`    ${token}: ${cssValue};`);
        });

        return `:root {\n${lines.join('\n')}\n}`;
    }

    function getRelativeLuminance(hex) {
        const normalized = typeof hex === 'string' && HEX_COLOR_PATTERN.test(hex.trim().toLowerCase())
            ? hex.trim().toLowerCase()
            : '#000000';

        const r = Number.parseInt(normalized.slice(1, 3), 16) / 255;
        const g = Number.parseInt(normalized.slice(3, 5), 16) / 255;
        const b = Number.parseInt(normalized.slice(5, 7), 16) / 255;

        const toLinear = (channel) => (
            channel <= 0.04045
                ? channel / 12.92
                : ((channel + 0.055) / 1.055) ** 2.4
        );

        return 0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b);
    }

    function getContrastRatio(hexA, hexB) {
        const lumA = getRelativeLuminance(hexA);
        const lumB = getRelativeLuminance(hexB);
        const lighter = Math.max(lumA, lumB);
        const darker = Math.min(lumA, lumB);
        return (lighter + 0.05) / (darker + 0.05);
    }
    __exports.sanitizeTweakerValues = sanitizeTweakerValues;
    __exports.buildTweakerCss = buildTweakerCss;
    __exports.getContrastRatio = getContrastRatio;
    return __exports;
})();

// Module: assets/js/modules/tweaker.js

__modules['modules/tweaker.js'] = (() => {
    const __exports = Object.create(null);
    const { TWEAKER_GROUPS, CONTRAST_PAIRS } = __modules['modules/tweaker-config.js'];
    const { buildTweakerCss, sanitizeTweakerValues, getContrastRatio } = __modules['modules/tweaker-css.js'];
    const { notify } = __modules['modules/notify.js'];

    const STORAGE_KEYS = {
        enabled: 'tweaker:enabled',
        values: 'tweaker:v1:values',
        snapshots: 'tweaker:v1:snapshots',
        ui: 'tweaker:v1:ui',
    };

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const HEX_INPUT_PATTERN = /^#?[0-9a-f]{6}$/;
    const SIMPLE_VERIFY_UNITS = new Set(['', 'rem', 'px', 'em', 'ms']);
    const MAX_HISTORY = 50;
    const MAX_SNAPSHOTS = 20;
    const SAVE_DEBOUNCE_MS = 300;
    const RESET_CONFIRM_MS = 3000;
    const DEBUG_OUTLINES_CSS = 'body *:not(.tweaker, .tweaker *, .tweaker-toggle, .tweaker-toggle *) { outline: 1px dashed rgb(214 69 69 / 0.35); outline-offset: -1px; }';

    let storageWarned = false;

    function warnStorageOnce(error) {
        if (storageWarned) return;
        storageWarned = true;
        console.warn('Tweaker: localStorage unavailable', error);
    }

    function readStorage(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (error) {
            warnStorageOnce(error);
            return null;
        }
    }

    function writeStorage(key, value) {
        try {
            if (value === null) {
                window.localStorage.removeItem(key);
            } else {
                window.localStorage.setItem(key, value);
            }
            return true;
        } catch (error) {
            warnStorageOnce(error);
            return false;
        }
    }

    function resolveEnabledState() {
        const params = new URLSearchParams(window.location.search);

        if (params.has('tweaker')) {
            const flag = params.get('tweaker');
            if (flag === '0') {
                writeStorage(STORAGE_KEYS.enabled, null);
                return false;
            }
            if (flag === '' || flag === '1') {
                writeStorage(STORAGE_KEYS.enabled, '1');
                return true;
            }
        }

        return readStorage(STORAGE_KEYS.enabled) === '1';
    }

    function verifyConfigDefaults() {
        const rootStyles = getComputedStyle(document.documentElement);

        TWEAKER_GROUPS.forEach((group) => {
            group.controls.forEach((control) => {
                const token = control.verifyToken || control.token;
                if (!token) return;

                if (control.type === 'color') {
                    const actual = rootStyles.getPropertyValue(token).trim().toLowerCase();
                    if (actual !== control.default.toLowerCase()) {
                        console.warn('Tweaker: default mismatch', token, {
                            expected: control.default,
                            actual,
                        });
                    }
                    return;
                }

                if (control.type === 'range' && SIMPLE_VERIFY_UNITS.has(control.unit || '')) {
                    const actual = rootStyles.getPropertyValue(token).trim();
                    const expected = `${Number(control.default.toFixed(3))}${control.unit || ''}`;
                    if (actual !== expected) {
                        console.warn('Tweaker: default mismatch', token, {
                            expected,
                            actual,
                        });
                    }
                }
            });
        });
    }

    function buildControlIndex() {
        const controls = new Map();
        const defaults = {};

        TWEAKER_GROUPS.forEach((group) => {
            group.controls.forEach((control) => {
                controls.set(control.id, control);
                defaults[control.id] = control.default;
            });
        });

        return { controls, defaults };
    }

    function loadStoredJson(key, fallback) {
        const raw = readStorage(key);
        if (!raw) return fallback;

        try {
            return JSON.parse(raw);
        } catch (error) {
            console.warn(`Tweaker: invalid JSON in "${key}"`, error);
            return fallback;
        }
    }

    function loadInitialUiState() {
        const defaultOpenGroups = {};
        TWEAKER_GROUPS.forEach((group) => {
            if (group.defaultOpen) {
                defaultOpenGroups[group.id] = true;
            }
        });

        const parsed = loadStoredJson(STORAGE_KEYS.ui, null);
        if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
            return { isOpen: false, openGroups: defaultOpenGroups };
        }

        const openGroups = parsed.openGroups && typeof parsed.openGroups === 'object' && !Array.isArray(parsed.openGroups)
            ? { ...parsed.openGroups }
            : defaultOpenGroups;

        return {
            isOpen: Boolean(parsed.isOpen),
            openGroups,
        };
    }

    function loadSnapshots() {
        const parsed = loadStoredJson(STORAGE_KEYS.snapshots, []);
        if (!Array.isArray(parsed)) return [];

        return parsed
            .filter((item) => item && typeof item === 'object' && typeof item.name === 'string' && item.name.trim())
            .slice(0, MAX_SNAPSHOTS)
            .map((item) => ({
                name: item.name.trim().slice(0, 40),
                values: sanitizeTweakerValues(item.values),
            }));
    }

    function createSvgIcon(pathData, viewBox = '0 0 24 24', size = 16) {
        const svg = document.createElementNS(SVG_NS, 'svg');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        svg.setAttribute('width', String(size));
        svg.setAttribute('height', String(size));
        svg.setAttribute('viewBox', viewBox);
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');

        const path = document.createElementNS(SVG_NS, 'path');
        path.setAttribute('d', pathData);
        svg.append(path);
        return svg;
    }

    function formatRangeOutput(control, value) {
        const rounded = Number(value.toFixed(4));
        return control.unit ? `${rounded} ${control.unit}` : String(rounded);
    }

    function formatExportTimestamp(date) {
        const pad = (num) => String(num).padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
    }

    function buildExportCssDocument(values) {
        const cssBlock = buildTweakerCss(values);
        if (!cssBlock) return '';

        const stamp = formatExportTimestamp(new Date());
        return `/* Tweaker export — ${stamp}. Перенеси нужные строки в assets/css/base/vars.css */\n${cssBlock}\n`;
    }

    function downloadTextFile(filename, content, mimeType) {
        const blob = new Blob([content], { type: mimeType });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.append(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 0);
    }

    function initTweaker() {
        if (!resolveEnabledState()) return;

        verifyConfigDefaults();

        const sheet = new CSSStyleSheet();
        const debugSheet = new CSSStyleSheet();
        document.adoptedStyleSheets = [...document.adoptedStyleSheets, sheet, debugSheet];

        const { controls, defaults } = buildControlIndex();
        const storedValues = loadStoredJson(STORAGE_KEYS.values, null);

        const state = {
            values: sanitizeTweakerValues(storedValues),
            ui: loadInitialUiState(),
            snapshots: loadSnapshots(),
            history: [],
            historyIndex: 0,
        };
        state.history = [{ ...state.values }];

        const refs = {
            controls: new Map(),
            contrastItems: [],
            snapshotList: null,
            snapshotInput: null,
            snapshotErrorEl: null,
            undoBtn: null,
            redoBtn: null,
            compareBtn: null,
            resetAllBtn: null,
            importInput: null,
        };

        let rafId = 0;
        let saveTimerId = 0;
        let resetConfirmTimerId = 0;
        let isResetConfirming = false;

        const toggleBtn = document.createElement('button');
        toggleBtn.className = 'tweaker-toggle';
        toggleBtn.type = 'button';
        toggleBtn.setAttribute('aria-expanded', String(state.ui.isOpen));
        toggleBtn.setAttribute('aria-controls', 'tweaker');
        toggleBtn.dataset.tweakerToggle = '';
        toggleBtn.textContent = 'Твикер';

        const panel = document.createElement('aside');
        panel.className = 'tweaker';
        panel.id = 'tweaker';
        panel.setAttribute('aria-labelledby', 'tweaker-title');
        panel.hidden = !state.ui.isOpen;

        const header = document.createElement('header');
        header.className = 'tweaker__header';

        const title = document.createElement('h2');
        title.className = 'tweaker__title';
        title.id = 'tweaker-title';
        title.tabIndex = -1;
        title.textContent = 'Твикер дизайна';

        const closeBtn = document.createElement('button');
        closeBtn.className = 'tweaker__close';
        closeBtn.type = 'button';
        closeBtn.setAttribute('aria-label', 'Закрыть твикер');
        closeBtn.append(createSvgIcon('M18 6 6 18M6 6l12 12', '0 0 24 24', 16));

        header.append(title, closeBtn);

        const toolbar = createToolbar();
        const form = createForm();

        panel.append(header, toolbar, form);
        document.body.append(toggleBtn, panel);

        applyAll();

        function createToolbar() {
            const bar = document.createElement('div');
            bar.className = 'tweaker__toolbar';

            const compareBtn = createActionButton('Сравнить с исходным');
            compareBtn.setAttribute('aria-pressed', 'false');
            refs.compareBtn = compareBtn;

            const resetAllBtn = createActionButton('Сбросить всё');
            refs.resetAllBtn = resetAllBtn;

            const undoBtn = createActionButton('Отменить');
            refs.undoBtn = undoBtn;

            const redoBtn = createActionButton('Повторить');
            refs.redoBtn = redoBtn;

            const copyCssBtn = createActionButton('Копировать CSS');
            const downloadCssBtn = createActionButton('Скачать CSS');
            const exportJsonBtn = createActionButton('Экспорт JSON');
            const importJsonBtn = createActionButton('Импорт JSON');

            const importInput = document.createElement('input');
            importInput.type = 'file';
            importInput.accept = 'application/json';
            importInput.hidden = true;
            refs.importInput = importInput;

            compareBtn.addEventListener('pointerdown', (event) => {
                if (event.button !== 0) return;
                setCompareMode(true);
            });
            compareBtn.addEventListener('pointerup', () => setCompareMode(false));
            compareBtn.addEventListener('pointerleave', () => setCompareMode(false));
            compareBtn.addEventListener('pointercancel', () => setCompareMode(false));
            compareBtn.addEventListener('blur', () => setCompareMode(false));
            compareBtn.addEventListener('keydown', (event) => {
                if (event.key === ' ' || event.key === 'Enter') {
                    event.preventDefault();
                    setCompareMode(true);
                }
            });
            compareBtn.addEventListener('keyup', (event) => {
                if (event.key === ' ' || event.key === 'Enter') {
                    setCompareMode(false);
                }
            });

            resetAllBtn.addEventListener('click', handleResetAllClick);
            undoBtn.addEventListener('click', undo);
            redoBtn.addEventListener('click', redo);
            copyCssBtn.addEventListener('click', handleCopyCss);
            downloadCssBtn.addEventListener('click', handleDownloadCss);
            exportJsonBtn.addEventListener('click', handleExportJson);
            importJsonBtn.addEventListener('click', () => importInput.click());
            importInput.addEventListener('change', handleImportFile);

            bar.append(
                compareBtn,
                resetAllBtn,
                undoBtn,
                redoBtn,
                copyCssBtn,
                downloadCssBtn,
                exportJsonBtn,
                importJsonBtn,
                importInput
            );

            return bar;
        }

        function createActionButton(label) {
            const button = document.createElement('button');
            button.className = 'tweaker__action';
            button.type = 'button';
            button.textContent = label;
            return button;
        }

        function createForm() {
            const formEl = document.createElement('form');
            formEl.className = 'tweaker__form';
            formEl.dataset.tweakerForm = '';
            formEl.noValidate = true;

            TWEAKER_GROUPS.forEach((group) => {
                const { details, body } = createGroupDetails(group.id, group.title, Boolean(state.ui.openGroups[group.id]));
                const hintId = group.hint ? `tweaker-group-${group.id}-hint` : '';

                group.controls.forEach((control) => {
                    body.append(createControlElement(control));
                    if (hintId && (control.id === 'font-family-base' || control.id === 'font-family-heading')) {
                        const entry = refs.controls.get(control.id);
                        entry?.input.setAttribute('aria-describedby', hintId);
                    }
                });

                if (group.hint) {
                    const hint = document.createElement('p');
                    hint.className = 'tweaker__hint';
                    hint.id = hintId;
                    hint.textContent = group.hint;
                    body.append(hint);
                }

                formEl.append(details);
            });

            formEl.append(createContrastGroup(), createSnapshotsGroup());

            formEl.addEventListener('submit', (event) => event.preventDefault());
            formEl.addEventListener('input', handleFormInput);
            formEl.addEventListener('change', handleFormChange);
            formEl.addEventListener('click', handleFormClick);
            formEl.addEventListener('toggle', handleGroupToggle, true);

            return formEl;
        }

        function createGroupDetails(id, label, isOpen) {
            const details = document.createElement('details');
            details.className = 'tweaker__group';
            details.dataset.tweakerGroup = id;
            details.open = isOpen;

            const summary = document.createElement('summary');
            summary.className = 'tweaker__group-title';
            summary.textContent = label;

            const body = document.createElement('div');
            body.className = 'tweaker__group-body';

            details.append(summary, body);
            return { details, body };
        }

        function createResetButton(control) {
            const resetBtn = document.createElement('button');
            resetBtn.className = 'tweaker__reset';
            resetBtn.type = 'button';
            resetBtn.dataset.tweakerReset = control.id;
            resetBtn.setAttribute('aria-label', `Сбросить: ${control.label}`);
            resetBtn.hidden = true;
            resetBtn.append(
                createSvgIcon('M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5', '0 0 24 24', 14)
            );
            return resetBtn;
        }

        function createControlElement(control) {
            const wrapper = document.createElement('div');
            wrapper.className = 'tweaker__control';
            if (control.type === 'toggle') {
                wrapper.classList.add('tweaker__control--toggle');
            }

            const inputId = `tweaker-${control.id}`;
            const resetBtn = createResetButton(control);

            if (control.type === 'toggle') {
                const row = document.createElement('div');
                row.className = 'tweaker__toggle-row';

                const labelWrap = document.createElement('div');
                labelWrap.className = 'tweaker__toggle-label-wrap';

                const checkbox = document.createElement('input');
                checkbox.className = 'tweaker__checkbox';
                checkbox.type = 'checkbox';
                checkbox.id = inputId;
                checkbox.dataset.tweakerControl = control.id;

                const label = document.createElement('label');
                label.className = 'tweaker__label';
                label.htmlFor = inputId;
                label.textContent = control.label;

                labelWrap.append(checkbox, label);
                row.append(labelWrap, resetBtn);
                wrapper.append(row);

                refs.controls.set(control.id, { control, input: checkbox, resetBtn });
                return wrapper;
            }

            const head = document.createElement('div');
            head.className = 'tweaker__control-head';

            const label = document.createElement('label');
            label.className = 'tweaker__label';
            label.htmlFor = inputId;
            label.textContent = control.label;

            const meta = document.createElement('div');
            meta.className = 'tweaker__control-meta';

            let output = null;
            if (control.type === 'range') {
                output = document.createElement('output');
                output.className = 'tweaker__output';
                output.htmlFor = inputId;
                meta.append(output);
            }

            meta.append(resetBtn);
            head.append(label, meta);
            wrapper.append(head);

            if (control.type === 'range') {
                const range = document.createElement('input');
                range.className = 'tweaker__range';
                range.type = 'range';
                range.id = inputId;
                range.min = String(control.min);
                range.max = String(control.max);
                range.step = String(control.step);
                range.dataset.tweakerControl = control.id;

                wrapper.append(range);
                refs.controls.set(control.id, { control, input: range, output, resetBtn });
                return wrapper;
            }

            if (control.type === 'color') {
                const colorWrap = document.createElement('div');
                colorWrap.className = 'tweaker__color-wrap';

                const colorInput = document.createElement('input');
                colorInput.className = 'tweaker__color';
                colorInput.type = 'color';
                colorInput.id = inputId;
                colorInput.dataset.tweakerControl = control.id;

                const hexId = `${inputId}-hex`;
                const errorId = `${inputId}-error`;

                const hexLabel = document.createElement('label');
                hexLabel.className = 'sr-only';
                hexLabel.htmlFor = hexId;
                hexLabel.textContent = `${control.label} (HEX)`;

                const hexInput = document.createElement('input');
                hexInput.className = 'tweaker__hex';
                hexInput.type = 'text';
                hexInput.id = hexId;
                hexInput.maxLength = 7;
                hexInput.autocomplete = 'off';
                hexInput.spellcheck = false;
                hexInput.dataset.tweakerHex = control.id;
                hexInput.setAttribute('aria-describedby', errorId);

                const errorEl = document.createElement('p');
                errorEl.className = 'tweaker__error';
                errorEl.id = errorId;
                errorEl.setAttribute('aria-live', 'polite');

                colorWrap.append(colorInput, hexLabel, hexInput);
                wrapper.append(colorWrap, errorEl);
                refs.controls.set(control.id, {
                    control,
                    input: colorInput,
                    hexInput,
                    errorEl,
                    resetBtn,
                });
                return wrapper;
            }

            if (control.type === 'select') {
                const select = document.createElement('select');
                select.className = 'tweaker__select';
                select.id = inputId;
                select.dataset.tweakerControl = control.id;

                control.options.forEach((option) => {
                    const optionEl = document.createElement('option');
                    optionEl.value = option.value;
                    optionEl.textContent = option.label;
                    select.append(optionEl);
                });

                wrapper.append(select);
                refs.controls.set(control.id, { control, input: select, resetBtn });
                return wrapper;
            }

            if (control.type === 'text') {
                const errorId = `${inputId}-error`;

                const textInput = document.createElement('input');
                textInput.className = 'tweaker__text';
                textInput.type = 'text';
                textInput.id = inputId;
                textInput.maxLength = control.maxLength || 40;
                textInput.placeholder = control.placeholder || '';
                textInput.autocomplete = 'off';
                textInput.dataset.tweakerControl = control.id;
                textInput.setAttribute('aria-describedby', errorId);

                const errorEl = document.createElement('p');
                errorEl.className = 'tweaker__error';
                errorEl.id = errorId;
                errorEl.setAttribute('aria-live', 'polite');

                wrapper.append(textInput, errorEl);
                refs.controls.set(control.id, { control, input: textInput, errorEl, resetBtn });
                return wrapper;
            }

            return wrapper;
        }

        function createContrastGroup() {
            const { details, body } = createGroupDetails('contrast', 'Контраст', Boolean(state.ui.openGroups.contrast));

            const list = document.createElement('ul');
            list.className = 'tweaker__contrast';

            CONTRAST_PAIRS.forEach((pair) => {
                const item = document.createElement('li');
                item.className = 'tweaker__contrast-item';

                const name = document.createElement('span');
                name.className = 'tweaker__contrast-name';
                name.textContent = pair.label;

                const value = document.createElement('span');
                value.className = 'tweaker__contrast-value';

                item.append(name, value);
                list.append(item);
                refs.contrastItems.push({ pair, item, value });
            });

            body.append(list);
            return details;
        }

        function createSnapshotsGroup() {
            const { details, body } = createGroupDetails('snapshots', 'Варианты', Boolean(state.ui.openGroups.snapshots));

            const saveWrap = document.createElement('div');
            saveWrap.className = 'tweaker__snapshot-save';

            const label = document.createElement('label');
            label.className = 'tweaker__label';
            label.htmlFor = 'tweaker-snapshot-name';
            label.textContent = 'Название варианта';

            const row = document.createElement('div');
            row.className = 'tweaker__snapshot-row';

            const input = document.createElement('input');
            input.className = 'tweaker__text';
            input.type = 'text';
            input.id = 'tweaker-snapshot-name';
            input.maxLength = 40;
            input.placeholder = 'Например, Тёплый эспрессо';
            input.autocomplete = 'off';
            input.setAttribute('aria-describedby', 'tweaker-snapshot-name-error');
            refs.snapshotInput = input;

            const errorEl = document.createElement('p');
            errorEl.className = 'tweaker__error';
            errorEl.id = 'tweaker-snapshot-name-error';
            errorEl.setAttribute('aria-live', 'polite');
            refs.snapshotErrorEl = errorEl;

            input.addEventListener('input', () => {
                clearFieldError(input, errorEl);
            });

            const saveBtn = document.createElement('button');
            saveBtn.className = 'tweaker__snapshot-btn';
            saveBtn.type = 'button';
            saveBtn.textContent = 'Сохранить';
            saveBtn.addEventListener('click', handleSaveSnapshot);

            row.append(input, saveBtn);
            saveWrap.append(label, row, errorEl);

            const list = document.createElement('ul');
            list.className = 'tweaker__snapshots';
            refs.snapshotList = list;

            const hint = document.createElement('p');
            hint.className = 'tweaker__hint';
            hint.textContent = 'Сохранено: до 20 вариантов в локальном хранилище браузера.';

            body.append(saveWrap, list, hint);
            return details;
        }

        toggleBtn.addEventListener('click', () => {
            setPanelOpen(panel.hidden);
        });

        closeBtn.addEventListener('click', () => {
            setPanelOpen(false, { restoreFocus: true });
        });

        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                setPanelOpen(false, { restoreFocus: true });
                return;
            }

            if ((event.ctrlKey || event.metaKey) && event.code === 'KeyZ') {
                const target = event.target;
                if (isTextEditingElement(target)) return;

                event.preventDefault();
                if (event.shiftKey) {
                    redo();
                } else {
                    undo();
                }
            }
        });

        function isTextEditingElement(target) {
            if (target instanceof HTMLTextAreaElement) return true;
            if (!(target instanceof HTMLInputElement)) return false;
            return target.type === 'text' || target.type === 'search' || target.type === 'url';
        }

        function setPanelOpen(isOpen, options = {}) {
            panel.hidden = !isOpen;
            toggleBtn.setAttribute('aria-expanded', String(isOpen));
            state.ui.isOpen = isOpen;
            saveUiState();

            if (isOpen) {
                title.focus();
            } else if (options.restoreFocus) {
                toggleBtn.focus();
            }
        }

        function handleGroupToggle(event) {
            const details = event.target;
            if (!(details instanceof HTMLDetailsElement)) return;
            const groupId = details.dataset.tweakerGroup;
            if (!groupId) return;

            state.ui.openGroups[groupId] = details.open;
            saveUiState();
        }

        function handleFormInput(event) {
            const target = event.target;
            if (!(target instanceof HTMLElement)) return;

            const hexControlId = target.dataset.tweakerHex;
            if (hexControlId && target instanceof HTMLInputElement) {
                handleHexInput(hexControlId, target);
                return;
            }

            const controlId = target.dataset.tweakerControl;
            if (!controlId) return;
            const entry = refs.controls.get(controlId);
            if (!entry) return;

            const { control } = entry;

            if (control.type === 'color' && target instanceof HTMLInputElement) {
                state.values[control.id] = target.value.toLowerCase();
                if (entry.hexInput) {
                    entry.hexInput.value = state.values[control.id];
                    clearFieldError(entry.hexInput, entry.errorEl);
                }
            } else if (control.type === 'range' && target instanceof HTMLInputElement) {
                const numeric = Number(target.value);
                if (!Number.isFinite(numeric)) return;
                state.values[control.id] = numeric;
                enforceClampPair(control);
            } else if (control.type === 'select' && target instanceof HTMLSelectElement) {
                state.values[control.id] = target.value;
            } else if (control.type === 'toggle' && target instanceof HTMLInputElement) {
                state.values[control.id] = target.checked;
            } else if (control.type === 'text' && target instanceof HTMLInputElement) {
                if (!validateTextControl(control, target, entry.errorEl)) {
                    return;
                }
                state.values[control.id] = target.value;
            }

            scheduleRender();
            scheduleSaveValues();
        }

        function handleFormChange(event) {
            const target = event.target;
            if (!(target instanceof HTMLElement)) return;

            const hexControlId = target.dataset.tweakerHex;
            if (hexControlId && target instanceof HTMLInputElement) {
                const entry = refs.controls.get(hexControlId);
                if (entry && target.getAttribute('aria-invalid') !== 'true') {
                    target.value = state.values[hexControlId];
                }
            }

            if (target.dataset.tweakerControl || hexControlId) {
                pushHistory();
                saveValuesNow();
            }
        }

        function handleFormClick(event) {
            const target = event.target;
            if (!(target instanceof Element)) return;

            const resetBtn = target.closest('[data-tweaker-reset]');
            if (!resetBtn) return;

            const controlId = resetBtn.getAttribute('data-tweaker-reset');
            if (!controlId || !controls.has(controlId)) return;

            resetSingleControl(controlId);
        }

        function handleHexInput(controlId, hexInput) {
            const entry = refs.controls.get(controlId);
            if (!entry) return;

            const normalized = hexInput.value.trim().toLowerCase();
            if (!HEX_INPUT_PATTERN.test(normalized)) {
                showFieldError(hexInput, entry.errorEl, 'Введи 6 символов HEX, например #1b1b1d');
                return;
            }

            const formatted = normalized.startsWith('#') ? normalized : `#${normalized}`;
            clearFieldError(hexInput, entry.errorEl);
            state.values[controlId] = formatted;
            entry.input.value = formatted;

            scheduleRender();
            scheduleSaveValues();
        }

        function validateTextControl(control, input, errorEl) {
            const value = input.value;
            if (control.pattern) {
                const regex = new RegExp(control.pattern, 'u');
                if (!regex.test(value)) {
                    showFieldError(input, errorEl, 'Только буквы, цифры, пробел и дефис (до 40 символов).');
                    return false;
                }
            }
            clearFieldError(input, errorEl);
            return true;
        }

        function enforceClampPair(changedControl) {
            if (!changedControl.clampPair) return;
            const { role, partner } = changedControl.clampPair;

            if (role === 'min' && state.values[changedControl.id] > state.values[partner]) {
                state.values[partner] = state.values[changedControl.id];
                syncControlDom(partner);
            } else if (role === 'max' && state.values[changedControl.id] < state.values[partner]) {
                state.values[partner] = state.values[changedControl.id];
                syncControlDom(partner);
            }
        }

        function resetSingleControl(controlId) {
            const entry = refs.controls.get(controlId);
            if (!entry) return;

            state.values[controlId] = defaults[controlId];
            enforceClampPair(entry.control);

            if (entry.hexInput) {
                clearFieldError(entry.hexInput, entry.errorEl);
            } else if (entry.errorEl) {
                clearFieldError(entry.input, entry.errorEl);
            }

            applyAll();
            pushHistory();
            saveValuesNow();
        }

        function handleResetAllClick() {
            if (!isResetConfirming) {
                isResetConfirming = true;
                refs.resetAllBtn.textContent = 'Точно сбросить?';
                refs.resetAllBtn.classList.add('is-confirming');

                window.clearTimeout(resetConfirmTimerId);
                resetConfirmTimerId = window.setTimeout(cancelResetConfirm, RESET_CONFIRM_MS);
                return;
            }

            cancelResetConfirm();
            state.values = { ...defaults };
            clearAllFieldErrors();
            applyAll();
            pushHistory();
            saveValuesNow();
            notify('Настройки сброшены', 'info');
        }

        function cancelResetConfirm() {
            isResetConfirming = false;
            window.clearTimeout(resetConfirmTimerId);
            if (refs.resetAllBtn) {
                refs.resetAllBtn.textContent = 'Сбросить всё';
                refs.resetAllBtn.classList.remove('is-confirming');
            }
        }

        function setCompareMode(active) {
            sheet.disabled = active;
            refs.compareBtn.setAttribute('aria-pressed', String(active));
            refs.compareBtn.classList.toggle('is-active', active);
        }

        async function handleCopyCss() {
            const cssDoc = buildExportCssDocument(state.values);
            if (!cssDoc) {
                notify('Изменений нет — экспортировать нечего', 'info');
                return;
            }

            try {
                await navigator.clipboard.writeText(cssDoc);
                notify('CSS скопирован в буфер обмена', 'success');
            } catch (error) {
                console.error('Tweaker: failed to copy CSS', error);
                notify('Не удалось скопировать CSS. Используй кнопку «Скачать CSS».', 'error');
            }
        }

        function handleDownloadCss() {
            const cssDoc = buildExportCssDocument(state.values);
            if (!cssDoc) {
                notify('Изменений нет — экспортировать нечего', 'info');
                return;
            }

            downloadTextFile('tweaker-tokens.css', cssDoc, 'text/css;charset=utf-8');
            notify('Файл tweaker-tokens.css скачан', 'success');
        }

        function handleExportJson() {
            const payload = JSON.stringify({
                version: 1,
                values: state.values,
            }, null, 2);

            downloadTextFile('tweaker-preset.json', `${payload}\n`, 'application/json;charset=utf-8');
            notify('Настройки экспортированы в JSON', 'success');
        }

        async function handleImportFile(event) {
            const input = event.currentTarget;
            if (!(input instanceof HTMLInputElement) || !input.files?.length) return;

            const file = input.files[0];
            input.value = '';

            try {
                const text = await file.text();
                const parsed = JSON.parse(text);
                const rawValues = parsed && typeof parsed === 'object' && !Array.isArray(parsed) && parsed.values
                    ? parsed.values
                    : parsed;

                if (!rawValues || typeof rawValues !== 'object' || Array.isArray(rawValues)) {
                    throw new Error('Invalid JSON structure');
                }

                state.values = sanitizeTweakerValues(rawValues);
                clearAllFieldErrors();
                applyAll();
                pushHistory();
                saveValuesNow();
                notify('Настройки импортированы', 'success');
            } catch (error) {
                console.error('Tweaker: failed to import JSON', error);
                notify('Не удалось прочитать JSON-файл настроек', 'error');
            }
        }

        function handleSaveSnapshot() {
            const name = refs.snapshotInput.value.trim();
            if (!name) {
                showFieldError(refs.snapshotInput, refs.snapshotErrorEl, 'Введи название варианта');
                refs.snapshotInput.focus();
                return;
            }
            clearFieldError(refs.snapshotInput, refs.snapshotErrorEl);

            const existingIndex = state.snapshots.findIndex((item) => item.name === name);
            const snapshot = {
                name: name.slice(0, 40),
                values: { ...state.values },
            };

            if (existingIndex >= 0) {
                state.snapshots.splice(existingIndex, 1, snapshot);
            } else {
                if (state.snapshots.length >= MAX_SNAPSHOTS) {
                    notify('Достигнут лимит в 20 вариантов — удали один из списка', 'info');
                    return;
                }
                state.snapshots.unshift(snapshot);
            }

            refs.snapshotInput.value = '';
            saveSnapshots();
            renderSnapshots();
            notify(`Вариант «${snapshot.name}» сохранён`, 'success');
        }

        function applySnapshot(index) {
            const snapshot = state.snapshots[index];
            if (!snapshot) return;

            state.values = sanitizeTweakerValues(snapshot.values);
            clearAllFieldErrors();
            applyAll();
            pushHistory();
            saveValuesNow();
            notify(`Применён вариант «${snapshot.name}»`, 'info');
        }

        function deleteSnapshot(index) {
            const snapshot = state.snapshots[index];
            if (!snapshot) return;

            state.snapshots.splice(index, 1);
            saveSnapshots();
            renderSnapshots();
            notify(`Вариант «${snapshot.name}» удалён`, 'info');
        }

        function pushHistory() {
            const serialized = JSON.stringify(state.values);
            const currentSerialized = JSON.stringify(state.history[state.historyIndex]);
            if (serialized === currentSerialized) return;

            const nextHistory = state.history.slice(0, state.historyIndex + 1);
            nextHistory.push({ ...state.values });
            if (nextHistory.length > MAX_HISTORY) {
                nextHistory.shift();
            }
            state.history = nextHistory;
            state.historyIndex = state.history.length - 1;
            updateHistoryButtons();
        }

        function undo() {
            if (state.historyIndex <= 0) return;
            state.historyIndex -= 1;
            state.values = { ...state.history[state.historyIndex] };
            clearAllFieldErrors();
            applyAll();
            saveValuesNow();
        }

        function redo() {
            if (state.historyIndex >= state.history.length - 1) return;
            state.historyIndex += 1;
            state.values = { ...state.history[state.historyIndex] };
            clearAllFieldErrors();
            applyAll();
            saveValuesNow();
        }

        function scheduleRender() {
            if (rafId) return;
            rafId = window.requestAnimationFrame(() => {
                rafId = 0;
                renderStylesAndUi();
            });
        }

        function scheduleSaveValues() {
            window.clearTimeout(saveTimerId);
            saveTimerId = window.setTimeout(saveValuesNow, SAVE_DEBOUNCE_MS);
        }

        function saveValuesNow() {
            window.clearTimeout(saveTimerId);
            writeStorage(STORAGE_KEYS.values, JSON.stringify(state.values));
        }

        function saveSnapshots() {
            writeStorage(STORAGE_KEYS.snapshots, JSON.stringify(state.snapshots));
        }

        function saveUiState() {
            writeStorage(STORAGE_KEYS.ui, JSON.stringify(state.ui));
        }

        function applyAll() {
            syncAllControlsDom();
            renderStylesAndUi();
            renderSnapshots();
            updateHistoryButtons();
        }

        function renderStylesAndUi() {
            const css = buildTweakerCss(state.values);
            sheet.replaceSync(css);
            debugSheet.replaceSync(state.values['debug-outlines'] ? DEBUG_OUTLINES_CSS : '');

            updateControlsUiState();
            updateContrastUi();
            updateHistoryButtons();
        }

        function syncAllControlsDom() {
            refs.controls.forEach((_, controlId) => syncControlDom(controlId));
        }

        function syncControlDom(controlId) {
            const entry = refs.controls.get(controlId);
            if (!entry) return;

            const { control, input, hexInput, output } = entry;
            const value = state.values[controlId];

            if (control.type === 'toggle') {
                input.checked = Boolean(value);
            } else if (control.type === 'color') {
                input.value = value;
                if (hexInput) {
                    hexInput.value = value;
                }
            } else {
                input.value = String(value);
            }

            if (output) {
                output.textContent = formatRangeOutput(control, value);
            }
        }

        function updateControlsUiState() {
            refs.controls.forEach((entry, controlId) => {
                const { control, input, hexInput, output, resetBtn } = entry;
                const value = state.values[controlId];
                const isDisabled = Boolean(control.disabledWhen && state.values[control.disabledWhen]);

                input.disabled = isDisabled;
                if (hexInput) {
                    hexInput.disabled = isDisabled;
                }
                if (output) {
                    output.textContent = formatRangeOutput(control, value);
                }

                resetBtn.hidden = value === defaults[controlId];
                resetBtn.disabled = isDisabled;
            });
        }

        function updateContrastUi() {
            refs.contrastItems.forEach(({ pair, item, value }) => {
                const fg = state.values[pair.fg];
                const bg = state.values[pair.bg];
                const ratio = getContrastRatio(fg, bg);
                const pass = ratio >= 4.5;

                value.textContent = `${ratio.toFixed(2)} : 1 — ${pass ? 'AA' : 'ниже AA'}`;
                item.classList.toggle('is-fail', !pass);
            });
        }

        function renderSnapshots() {
            const list = refs.snapshotList;
            if (!list) return;

            list.replaceChildren();

            if (state.snapshots.length === 0) {
                const empty = document.createElement('li');
                empty.className = 'tweaker__hint';
                empty.textContent = 'Сохранённых вариантов пока нет.';
                list.append(empty);
                return;
            }

            state.snapshots.forEach((snapshot, index) => {
                const item = document.createElement('li');
                item.className = 'tweaker__snapshot-item';

                const label = document.createElement('span');
                label.className = 'tweaker__snapshot-label';
                label.textContent = snapshot.name;

                const actions = document.createElement('div');
                actions.className = 'tweaker__snapshot-actions';

                const applyBtn = document.createElement('button');
                applyBtn.className = 'tweaker__snapshot-btn';
                applyBtn.type = 'button';
                applyBtn.textContent = 'Применить';
                applyBtn.setAttribute('aria-label', `Применить вариант: ${snapshot.name}`);
                applyBtn.addEventListener('click', () => applySnapshot(index));

                const deleteBtn = document.createElement('button');
                deleteBtn.className = 'tweaker__snapshot-btn tweaker__snapshot-btn--danger';
                deleteBtn.type = 'button';
                deleteBtn.textContent = 'Удалить';
                deleteBtn.setAttribute('aria-label', `Удалить вариант: ${snapshot.name}`);
                deleteBtn.addEventListener('click', () => deleteSnapshot(index));

                actions.append(applyBtn, deleteBtn);
                item.append(label, actions);
                list.append(item);
            });
        }

        function updateHistoryButtons() {
            if (refs.undoBtn) {
                refs.undoBtn.disabled = state.historyIndex <= 0;
            }
            if (refs.redoBtn) {
                refs.redoBtn.disabled = state.historyIndex >= state.history.length - 1;
            }
        }

        function showFieldError(input, errorEl, message) {
            input.setAttribute('aria-invalid', 'true');
            if (errorEl) {
                errorEl.textContent = message;
            }
        }

        function clearFieldError(input, errorEl) {
            input.removeAttribute('aria-invalid');
            if (errorEl) {
                errorEl.textContent = '';
            }
        }

        function clearAllFieldErrors() {
            refs.controls.forEach((entry) => {
                if (entry.hexInput) {
                    clearFieldError(entry.hexInput, entry.errorEl);
                } else if (entry.errorEl) {
                    clearFieldError(entry.input, entry.errorEl);
                }
            });
        }
    }
    __exports.initTweaker = initTweaker;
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
    const { initTweaker } = __modules['modules/tweaker.js'];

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
})();
