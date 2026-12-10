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
