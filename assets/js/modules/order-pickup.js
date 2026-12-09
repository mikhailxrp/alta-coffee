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
