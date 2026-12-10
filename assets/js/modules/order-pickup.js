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

export function initOrderPickup() {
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
