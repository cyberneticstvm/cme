(() => {
    'use strict';
    const toggle = document.querySelector('[data-password-toggle]');
    toggle?.addEventListener('click', () => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        toggle.setAttribute('aria-pressed', String(show));
    });
    document.querySelector('[data-error-summary]')?.focus();
    document.querySelectorAll('[data-admin-submit]').forEach(form => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        });
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('[data-admin-submit] button[type="submit"]').forEach(button => {
        if (button.hasAttribute('aria-busy')) { button.disabled = false; }
        button.removeAttribute('aria-busy');
    }));
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') { return; }
        const menu = document.querySelector('.admin-mobile-menu[open]');
        if (menu) { menu.open = false; menu.querySelector('summary').focus(); }
    });

    const passSelectionKey = 'visionx.admin.print-pass-selection';
    document.querySelectorAll('[data-admin-logout]').forEach(form => {
        form.addEventListener('submit', () => {
            try { sessionStorage.removeItem(passSelectionKey); } catch { /* Storage may be disabled. */ }
        });
    });

    const printForm = document.querySelector('[data-print-passes]');
    if (printForm) {
        const checkboxes = [...document.querySelectorAll('[data-print-pass]')];
        const available = checkboxes.filter(checkbox => !checkbox.disabled);
        const unavailable = checkboxes.filter(checkbox => checkbox.disabled);
        const summary = printForm.querySelector('[data-print-selection]');
        const clear = printForm.querySelector('[data-print-clear]');
        const inputs = printForm.querySelector('[data-print-inputs]');
        const generate = printForm.querySelector('button[type="submit"]');
        const limit = 2;
        const readSelection = () => {
            try {
                const saved = JSON.parse(sessionStorage.getItem(passSelectionKey) ?? '[]');
                return new Map(saved.slice(0, limit));
            } catch {
                return new Map();
            }
        };
        let selection = readSelection();

        const updatePrintSelection = () => {
            unavailable.forEach(checkbox => selection.delete(checkbox.value));
            available.forEach(checkbox => {
                checkbox.checked = selection.has(checkbox.value);
                checkbox.disabled = selection.size >= limit && !checkbox.checked;
            });
            inputs.replaceChildren();
            for (const id of selection.keys()) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'registration_ids[]';
                input.value = id;
                inputs.append(input);
            }
            summary.textContent = selection.size
                ? selection.size + ' of ' + limit + ' selected · ' + [...selection.values()].join(', ')
                : '';
            clear.hidden = selection.size === 0;
            generate.disabled = selection.size === 0;
            try { sessionStorage.setItem(passSelectionKey, JSON.stringify([...selection])); } catch { /* Selection works on the current page. */ }
        };

        available.forEach(checkbox => {
            checkbox.removeAttribute('name');
            checkbox.addEventListener('change', () => {
                if (!checkbox.checked) { selection.delete(checkbox.value); }
                else if (selection.size < limit) { selection.set(checkbox.value, checkbox.dataset.printPass); }
                updatePrintSelection();
            });
        });
        clear.addEventListener('click', () => {
            selection.clear();
            updatePrintSelection();
            available[0]?.focus();
        });
        window.addEventListener('pageshow', event => {
            if (event.persisted) { selection = readSelection(); updatePrintSelection(); }
        });
        updatePrintSelection();
    }

    const deleteDialog = document.querySelector('#admin-delete-dialog');
    if (!deleteDialog) { return; }
    const deleteForm = deleteDialog.querySelector('[data-delete-form]');
    const deleteSubmit = deleteForm.querySelector('button[type="submit"]');
    const deleteSubmitLabel = deleteDialog.querySelector('[data-delete-submit-label]');
    const deleteProgress = deleteDialog.querySelector('[data-delete-progress]');
    const cancelButtons = [...deleteDialog.querySelectorAll('[data-delete-cancel]')];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let deleteTrigger;
    let deleting = false;
    let closeTimer;

    const finishClose = () => {
        clearTimeout(closeTimer);
        deleteDialog.close();
        deleteDialog.classList.remove('is-closing');
        document.body.classList.remove('admin-confirmation-open');
        deleteForm.removeAttribute('action');
        if (deleteTrigger?.isConnected) { deleteTrigger.focus({ preventScroll: true }); }
    };
    const closeDeleteDialog = () => {
        if (deleting || !deleteDialog.open || deleteDialog.classList.contains('is-closing')) { return; }
        deleteDialog.classList.add('is-closing');
        closeTimer = setTimeout(finishClose, reducedMotion.matches ? 0 : 180);
    };
    document.querySelectorAll('[data-delete-registration]').forEach(trigger => {
        trigger.addEventListener('click', () => {
            if (deleteDialog.open) { return; }
            deleteTrigger = trigger;
            deleteForm.setAttribute('action', trigger.dataset.deleteUrl);
            deleteDialog.querySelector('[data-delete-name]').textContent = trigger.dataset.delegateName;
            deleteDialog.querySelector('[data-delete-email]').textContent = trigger.dataset.delegateEmail;
            deleteDialog.querySelector('[data-delete-reference]').textContent = trigger.dataset.delegateReference;
            deleteDialog.querySelector('[data-delete-initial]').textContent = [...trigger.dataset.delegateName][0]?.toLocaleUpperCase() || '';
            deleteDialog.showModal();
            document.body.classList.add('admin-confirmation-open');
            deleteDialog.querySelector('[autofocus]').focus({ preventScroll: true });
        });
    });
    cancelButtons.forEach(button => button.addEventListener('click', closeDeleteDialog));
    deleteDialog.addEventListener('cancel', event => {
        event.preventDefault();
        closeDeleteDialog();
    });
    deleteDialog.addEventListener('keydown', event => {
        if (event.key !== 'Tab') { return; }
        const controls = [...deleteDialog.querySelectorAll('button:not([disabled])')];
        const first = controls[0];
        const last = controls.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    });
    deleteDialog.addEventListener('click', event => {
        if (event.target !== deleteDialog) { return; }
        const bounds = deleteDialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            closeDeleteDialog();
        }
    });
    deleteForm.addEventListener('submit', event => {
        if (deleting || !deleteDialog.open || !deleteForm.getAttribute('action')) {
            event.preventDefault();
            return;
        }
        deleting = true;
        deleteSubmit.disabled = true;
        deleteSubmit.setAttribute('aria-busy', 'true');
        deleteSubmitLabel.textContent = 'Deleting...';
        deleteProgress.textContent = 'Deleting the registration. Please wait.';
        cancelButtons.forEach(button => { button.disabled = true; });
    });
    window.addEventListener('pageshow', () => {
        deleting = false;
        deleteSubmit.disabled = false;
        deleteSubmit.removeAttribute('aria-busy');
        deleteSubmitLabel.textContent = 'Delete registration';
        deleteProgress.textContent = '';
        cancelButtons.forEach(button => { button.disabled = false; });
        if (deleteDialog.open) { finishClose(); }
    });
})();
