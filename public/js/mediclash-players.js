
'use strict';

document.addEventListener('DOMContentLoaded', () => {

    // Open dialogs.
    document.querySelectorAll('[data-open-dialog]').forEach(button => {

        button.addEventListener('click', () => {

            const id = button.dataset.openDialog;
            const dialog = document.getElementById(id);

            if (dialog instanceof HTMLDialogElement && !dialog.open) {
                dialog.showModal();
            }

        });

    });

    // Close dialogs.
    document.querySelectorAll('[data-close-dialog]').forEach(button => {

        button.addEventListener('click', () => {

            const dialog = button.closest('dialog');

            if (dialog) {
                dialog.close();
            }

        });

    });

    // Clear password inputs when a dialog closes.
    document.querySelectorAll('.player-dialog').forEach(dialog => {

        dialog.addEventListener('close', () => {

            dialog.querySelectorAll('input[type="password"]').forEach(input => {
                input.value = '';
            });

        });

    });

    // Temporary and permanent ban controls.
    document.querySelectorAll('[data-ban-form]').forEach(form => {

        const banType = form.querySelector('[data-ban-type]');
        const temporary = form.querySelector('[data-temporary]');
        const durationMode = form.querySelector('[data-duration-mode]');

        const durationFields = form.querySelectorAll('[data-duration-field]');

        function syncBanFields() {

            const isTemporary = banType.value === 'temporary';

            temporary.hidden = !isTemporary;

            durationMode.disabled = !isTemporary;
            durationMode.required = isTemporary;

            durationFields.forEach(group => {

                const visible =
                    isTemporary &&
                    group.dataset.durationField === durationMode.value;

                group.hidden = !visible;

                group.querySelectorAll('input, select').forEach(field => {

                    field.disabled = !visible;
                    field.required = visible;

                });

            });

        }

        banType.addEventListener('change', syncBanFields);
        durationMode.addEventListener('change', syncBanFields);

        syncBanFields();

    });

    // Reopen the relevant dialog after server validation fails.
    const dialogContainer = document.getElementById('player-dialogs');

    const reopen = dialogContainer?.dataset.reopen;

    if (reopen) {

        const dialog = document.getElementById(reopen);
        const error = document.querySelector('.main .alert-error');

        if (dialog instanceof HTMLDialogElement && error) {

            const form = dialog.querySelector('.dialog-form');

            if (form) {
                form.before(error.cloneNode(true));
            }

            dialog.showModal();

        }

    }

});