export function initModal() {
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
