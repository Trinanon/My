(() => {
    const dialog = document.querySelector('[data-reveal-dialog]');
    const form = dialog?.querySelector('[data-reveal-form]');
    const confirmationInput = dialog?.querySelector('#confirmation_password');
    const revealError = dialog?.querySelector('[data-reveal-error]');
    const confirmButton = dialog?.querySelector('[data-confirm-reveal]');
    const dialogTitle = dialog?.querySelector('[data-dialog-title]');
    const revealedView = dialog?.querySelector('[data-revealed-view]');
    const revealedId = dialog?.querySelector('[data-revealed-id]');
    const revealedPassword = dialog?.querySelector('[data-revealed-password]');
    const status = document.querySelector('[data-copy-status]');

    if (!(dialog instanceof HTMLDialogElement) || !(form instanceof HTMLFormElement)
        || !(confirmationInput instanceof HTMLInputElement) || !(revealError instanceof HTMLElement)
        || !(confirmButton instanceof HTMLButtonElement) || !(dialogTitle instanceof HTMLElement)
        || !(revealedView instanceof HTMLElement) || !(revealedId instanceof HTMLInputElement)
        || !(revealedPassword instanceof HTMLInputElement) || !(status instanceof HTMLElement)) {
        return;
    }

    const csrfToken = form.querySelector('input[name="_token"]').value;
    let pendingButton = null;
    let visibleButton = null;
    let hideTimer = null;

    const hidePassword = () => {
        window.clearTimeout(hideTimer);
        hideTimer = null;

        revealedId.value = '';
        revealedPassword.value = '';
        revealedView.hidden = true;
        form.hidden = false;
        confirmationInput.value = '';
        revealError.hidden = true;
        revealError.textContent = '';
        dialogTitle.textContent = 'Confirm your website password';

        if (visibleButton) {
            visibleButton.textContent = 'Show Password';
            visibleButton.setAttribute('aria-pressed', 'false');
        }
        if (dialog.open) {
            dialog.close();
        }

        pendingButton = null;
        visibleButton = null;
    };

    const copyText = async (value, target, successMessage) => {
        try {
            await navigator.clipboard.writeText(value);
            status.textContent = successMessage;
        } catch (copyError) {
            if (!(copyError instanceof DOMException) && !(copyError instanceof TypeError)) {
                throw copyError;
            }

            if (target instanceof HTMLInputElement) {
                target.focus();
                target.select();
            } else {
                const range = document.createRange();
                range.selectNodeContents(target);
                const selection = window.getSelection();
                selection?.removeAllRanges();
                selection?.addRange(range);
            }
            status.textContent = 'Copy unavailable; select the highlighted text and copy it manually.';
        }
    };

    document.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const copyIdButton = event.target.closest('[data-copy-saved-id]');
        if (copyIdButton instanceof HTMLButtonElement) {
            await copyText(revealedId.value, revealedId, 'ID copied.');
            return;
        }

        const copySavedPasswordButton = event.target.closest('[data-copy-saved-password]');
        if (copySavedPasswordButton instanceof HTMLButtonElement) {
            await copyText(revealedPassword.value, revealedPassword, 'Password copied.');
            return;
        }

        const copyRiotIdButton = event.target.closest('[data-copy-target]');
        if (copyRiotIdButton instanceof HTMLButtonElement) {
            const field = document.getElementById(copyRiotIdButton.dataset.copyTarget);
            if (field instanceof HTMLInputElement) {
                await copyText(field.value, field, 'Name#Tag copied.');
            }
            return;
        }

        const button = event.target.closest('[data-password-toggle]');
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        if (button === visibleButton) {
            hidePassword();
            status.textContent = 'Password hidden.';
            return;
        }

        hidePassword();
        pendingButton = button;
        confirmationInput.value = '';
        revealError.hidden = true;
        revealError.textContent = '';
        dialog.showModal();
        confirmationInput.focus();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!(pendingButton instanceof HTMLButtonElement)) {
            return;
        }

        confirmButton.disabled = true;
        let response;
        try {
            response = await fetch(pendingButton.dataset.revealUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ confirmation_password: confirmationInput.value }),
            });
        } catch (fetchError) {
            if (!(fetchError instanceof TypeError)) {
                throw fetchError;
            }

            revealError.textContent = 'Could not contact the server. Try again.';
            revealError.hidden = false;
            confirmationInput.value = '';
            confirmButton.disabled = false;
            return;
        }
        confirmationInput.value = '';
        confirmButton.disabled = false;

        if (response.status === 422) {
            revealError.textContent = 'Incorrect website password.';
            revealError.hidden = false;
            confirmationInput.focus();
            return;
        }
        if (response.status === 429) {
            revealError.textContent = 'Too many attempts. Try again later.';
            revealError.hidden = false;
            return;
        }
        if (!response.ok) {
            revealError.textContent = `Could not reveal password (HTTP ${response.status}).`;
            revealError.hidden = false;
            return;
        }

        let result;
        try {
            result = await response.json();
        } catch (parseError) {
            if (!(parseError instanceof SyntaxError)) {
                throw parseError;
            }
            revealError.textContent = 'Could not read the server response.';
            revealError.hidden = false;
            return;
        }

        const loginId = pendingButton.dataset.loginId;
        if (!result || typeof result.password !== 'string' || typeof loginId !== 'string') {
            revealError.textContent = 'Could not reveal password.';
            revealError.hidden = false;
            return;
        }

        revealedId.value = loginId;
        revealedPassword.value = result.password;
        form.hidden = true;
        revealedView.hidden = false;
        dialogTitle.textContent = 'Saved credentials';
        revealedId.focus();
        pendingButton.textContent = 'Hide Password';
        pendingButton.setAttribute('aria-pressed', 'true');
        visibleButton = pendingButton;
        pendingButton = null;
        status.textContent = 'ID and password visible for 30 seconds.';
        hideTimer = window.setTimeout(() => {
            hidePassword();
            status.textContent = 'Password hidden.';
        }, 30_000);
    });

    dialog.querySelector('[data-cancel-reveal]').addEventListener('click', hidePassword);
    dialog.querySelector('[data-close-credentials]').addEventListener('click', hidePassword);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        hidePassword();
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            hidePassword();
            pendingButton = null;
            if (dialog.open) {
                dialog.close();
            }
        }
    });
    window.addEventListener('pagehide', hidePassword);
})();
