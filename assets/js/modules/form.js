import { notify } from './notify.js';

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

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
