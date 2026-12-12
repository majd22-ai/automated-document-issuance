(() => {
    const errors = JSON.parse(document.currentScript.dataset.formErrors);
    let messageNumber = 0;
    let firstField;

    for (const form of document.querySelectorAll('form[data-field-errors], form[data-request-wizard]')) {
        for (const field of form.querySelectorAll('input[name]:not([type=hidden]), select[name], textarea[name]')) {
            if (field.matches(':disabled') || field.closest('[inert]')) continue;
            const step = field.closest('[data-request-step], [data-registration-step]');
            const hidden = field.closest('[hidden]');
            if (hidden && hidden !== step) continue;

            const list = field.name.endsWith('[]');
            const name = field.name.replace(/\[([^\]]*)\]/g, (_, key) => key ? '.' + key : '');
            const keys = list
                ? Object.keys(errors).filter(key => key === name || key.startsWith(name + '.'))
                : [name, field.dataset.errorKey].filter(key => key && Object.hasOwn(errors, key));
            const messages = [...new Set(keys.flatMap(key => errors[key]))];
            if (!messages.length) continue;

            const descriptions = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
            for (const message of messages) {
                const linked = [...descriptions].some(id => document.getElementById(id)?.textContent.trim() === message);
                if (linked) continue;

                const existing = [...form.querySelectorAll('[data-inline-error]')]
                    .find(item => keys.includes(item.dataset.inlineError) && item.textContent.trim() === message);
                const description = existing || document.createElement('small');
                if (!description.id) description.id = 'server-field-error-' + ++messageNumber;
                if (!existing) {
                    description.className = 'server-field-error';
                    description.textContent = message;
                    description.dataset.inlineError = name;
                    (field.closest('label') || field).after(description);
                }
                descriptions.add(description.id);
            }

            field.setAttribute('aria-invalid', 'true');
            field.dataset.serverInvalid = 'true';
            field.setAttribute('aria-describedby', [...descriptions].join(' '));
            firstField ??= field;
        }
    }

    if (firstField) {
        firstField.form.dispatchEvent(new CustomEvent('form-error-focus', { detail: firstField }));
        firstField.focus();
    }
})();
