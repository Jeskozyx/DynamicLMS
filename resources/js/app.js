function isOutsideDialogBox(event, dialog) {
    const rect = dialog.getBoundingClientRect();

    return (
        event.clientX < rect.left ||
        event.clientX > rect.right ||
        event.clientY < rect.top ||
        event.clientY > rect.bottom
    );
}

function bindDialogLightDismissFallback(dialog) {
    if ('closedBy' in HTMLDialogElement.prototype || dialog.dataset.lightDismissBound === '1') {
        return;
    }

    dialog.dataset.lightDismissBound = '1';
    let pressedOutside = false;

    dialog.addEventListener('pointerdown', (event) => {
        pressedOutside = isOutsideDialogBox(event, dialog);
    });

    dialog.addEventListener('pointerup', (event) => {
        if (pressedOutside && isOutsideDialogBox(event, dialog)) {
            dialog.close();
        }
    });
}

function bindMobileDrawer() {
    const drawer = document.getElementById('mobile-nav-drawer');
    const openButton = document.getElementById('mobile-menu-trigger');
    const closeButton = document.getElementById('mobile-menu-close');
    const sheet = document.getElementById('mobile-nav-sheet');

    if (!drawer || !openButton || !sheet || drawer.dataset.drawerBound === '1') {
        return;
    }

    drawer.dataset.drawerBound = '1';

    const closeDrawer = () => {
        if (drawer.open) {
            drawer.close();
        }
    };

    openButton.addEventListener('click', () => {
        if (!drawer.open) {
            drawer.showModal();
            openButton.setAttribute('aria-expanded', 'true');
        }
    });

    if (closeButton) {
        closeButton.addEventListener('click', closeDrawer);
    }

    drawer.addEventListener('click', (event) => {
        if (!sheet.contains(event.target)) {
            closeDrawer();
        }
    });

    drawer.addEventListener('close', () => {
        drawer.returnValue = '';
        openButton.setAttribute('aria-expanded', 'false');
    });
}

function syncUserInvalidAria(element) {
    if (!element?.matches?.('input, select, textarea')) {
        return;
    }

    if (element.matches(':user-invalid')) {
        element.setAttribute('aria-invalid', 'true');
    } else if (element.getAttribute('aria-invalid') !== 'true') {
        element.setAttribute('aria-invalid', 'false');
    }
}

function initLmsEnhancements() {
    bindMobileDrawer();

    document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
        bindDialogLightDismissFallback(dialog);
    });

    document.querySelectorAll('dialog').forEach((dialog) => {
        if (dialog.dataset.returnResetBound === '1') {
            return;
        }
        dialog.dataset.returnResetBound = '1';
        dialog.addEventListener('close', () => {
            dialog.returnValue = '';
        });
    });
}

document.addEventListener('DOMContentLoaded', initLmsEnhancements);
document.addEventListener('livewire:navigated', initLmsEnhancements);

document.addEventListener('blur', (event) => syncUserInvalidAria(event.target), true);
document.addEventListener('invalid', (event) => syncUserInvalidAria(event.target), true);
document.addEventListener('input', (event) => {
    if (event.target?.hasAttribute?.('aria-invalid')) {
        syncUserInvalidAria(event.target);
    }
});
