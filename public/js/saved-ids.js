(() => {
    const dialog = document.querySelector('[data-reveal-dialog]');
    const form = dialog?.querySelector('[data-reveal-form]');
    const confirmationInput = dialog?.querySelector('#confirmation_password');
    const revealError = dialog?.querySelector('[data-reveal-error]');
    const confirmButton = dialog?.querySelector('[data-confirm-reveal]');
    const status = document.querySelector('[data-copy-status]');

    if (!(dialog instanceof HTMLDialogElement) || !(form instanceof HTMLFormElement)
        || !(confirmationInput instanceof HTMLInputElement) || !(revealError instanceof HTMLElement)
        || !(confirmButton instanceof HTMLButtonElement) || !(status instanceof HTMLElement)) {
        return;
    }

    const csrfToken = form.querySelector('input[name="_token"]').value;
    let pendingButton = null;
    let visibleButton = null;
    let visiblePassword = null;
    let visibleCopyButton = null;
    let hideTimer = null;

    const hidePassword = () => {
        window.clearTimeout(hideTimer);
        hideTimer = null;

        if (visiblePassword) {
            visiblePassword.textContent = '••••••••';
            visiblePassword.setAttribute('aria-label', 'Password hidden');
        }
        if (visibleButton) {
            visibleButton.textContent = 'Show Password';
            visibleButton.setAttribute('aria-pressed', 'false');
        }
        if (visibleCopyButton) {
            visibleCopyButton.hidden = true;
        }

        visibleButton = null;
        visiblePassword = null;
        visibleCopyButton = null;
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

        const copyIdButton = event.target.closest('[data-copy-target]');
        if (copyIdButton instanceof HTMLButtonElement) {
            const field = document.getElementById(copyIdButton.dataset.copyTarget);
            if (field instanceof HTMLInputElement) {
                await copyText(field.value, field, 'Name#Tag copied.');
            }
            return;
        }

        const copyPasswordButton = event.target.closest('[data-copy-password-target]');
        if (copyPasswordButton instanceof HTMLButtonElement) {
            if (visiblePassword && copyPasswordButton.dataset.copyPasswordTarget === visiblePassword.id) {
                await copyText(visiblePassword.textContent ?? '', visiblePassword, 'Password copied.');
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

        const passwordElement = document.getElementById(pendingButton.dataset.passwordTarget);
        const copyButton = document.getElementById(pendingButton.dataset.passwordCopyButton);
        if (!result || typeof result.password !== 'string' || !(passwordElement instanceof HTMLElement)
            || !(copyButton instanceof HTMLButtonElement)) {
            revealError.textContent = 'Could not reveal password.';
            revealError.hidden = false;
            return;
        }

        passwordElement.textContent = result.password;
        passwordElement.setAttribute('aria-label', 'Password visible');
        copyButton.hidden = false;
        pendingButton.textContent = 'Hide Password';
        pendingButton.setAttribute('aria-pressed', 'true');
        visibleButton = pendingButton;
        visiblePassword = passwordElement;
        visibleCopyButton = copyButton;
        pendingButton = null;
        dialog.close();
        status.textContent = 'Password visible for 30 seconds.';
        hideTimer = window.setTimeout(hidePassword, 30_000);
    });

    dialog.querySelector('[data-cancel-reveal]').addEventListener('click', () => {
        pendingButton = null;
        confirmationInput.value = '';
        dialog.close();
    });
    dialog.addEventListener('cancel', () => {
        pendingButton = null;
        confirmationInput.value = '';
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
