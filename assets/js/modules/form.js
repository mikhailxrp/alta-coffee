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
    });
}

async function handleSubmit(event) {
    event.preventDefault();
    const form = event.currentTarget;

    clearFormErrors(form);
    const errors = validateForm(form);

    if (Object.keys(errors).length > 0) {
        showFormErrors(form, errors);
        return;
    }

    setFormLoading(form, true);

    try {
        await delay(DEMO_SUBMIT_DELAY);
        const kind = form.dataset.formKind || 'question';
        const message = SUCCESS_MESSAGES[kind] || SUCCESS_MESSAGES.question;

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
    if (!(field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement)) return;
    if (field.getAttribute('aria-invalid') !== 'true') return;

    clearFieldError(field);
}

function validateForm(form) {
    const errors = {};
    const fields = form.querySelectorAll('input[required], textarea[required]');

    fields.forEach((field) => {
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
        }
    });

    return errors;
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
