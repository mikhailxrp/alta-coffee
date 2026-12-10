'use strict';

const __modules = Object.create(null);

// Module: assets/js/modules/admin-confirm.js

__modules['modules/admin-confirm.js'] = (() => {
    const __exports = Object.create(null);
    function initAdminConfirm() {
        const dialog = document.querySelector('[data-admin-confirm-dialog]');
        if (!(dialog instanceof HTMLDialogElement)) return;

        const textElement = dialog.querySelector('[data-admin-confirm-text]');
        const confirmButton = dialog.querySelector('[data-admin-confirm-submit]');
        const cancelButtons = dialog.querySelectorAll('[data-admin-confirm-cancel]');
        if (!(textElement instanceof HTMLElement) || !(confirmButton instanceof HTMLButtonElement)) {
            return;
        }

        let pendingForm = null;

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;

            const message = form.dataset.confirmMessage;
            if (!message || form.dataset.confirmBypass === 'true') return;

            event.preventDefault();
            pendingForm = form;
            textElement.textContent = message;
            dialog.showModal();
        });

        confirmButton.addEventListener('click', () => {
            if (!(pendingForm instanceof HTMLFormElement)) {
                dialog.close();
                return;
            }

            const formToSubmit = pendingForm;
            pendingForm = null;
            formToSubmit.dataset.confirmBypass = 'true';
            dialog.close();
            formToSubmit.submit();
        });

        cancelButtons.forEach((button) => {
            button.addEventListener('click', () => {
                pendingForm = null;
                dialog.close();
            });
        });

        dialog.addEventListener('cancel', () => {
            pendingForm = null;
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                pendingForm = null;
                dialog.close();
            }
        });
    }
    __exports.initAdminConfirm = initAdminConfirm;
    return __exports;
})();

// Entry: assets/js/admin.js

(() => {
    const { initAdminConfirm } = __modules['modules/admin-confirm.js'];

    document.addEventListener('DOMContentLoaded', () => {
        initAdminConfirm();
    });
})();
