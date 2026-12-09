import { notify } from './notify.js';

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const DEMO_SUBMIT_DELAY = 350;

const SUCCESS_MESSAGES = {
    subscribe: 'Готово! Твой промокод на скидку 20% на первый кофе: ALTA20. Назови его бариста у стойки.',
    question: 'Спасибо! Вопрос принят — бариста ответит в течение 15 минут в рабочее время.',
    order: 'Заявка принята! Соберём заказ к твоему приходу на ул. Покровка, 24.',
};

export function initForms() {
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
