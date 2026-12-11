for (const form of document.querySelectorAll('[data-request-wizard]')) {
    const steps = [...form.querySelectorAll('[data-request-step]')];
    const progress = form.querySelector('[data-request-progress]');
    const markers = [...progress.querySelectorAll('li')];
    const position = progress.querySelector('[data-request-position]');
    const bar = progress.querySelector('progress');
    const controls = form.querySelector('[data-request-controls]');
    const back = controls.querySelector('[data-request-back]');
    const next = controls.querySelector('[data-request-next]');
    const finalAction = form.querySelector('[data-request-final]');
    const errors = JSON.parse(form.dataset.errorFields || '[]');
    let current = 0;

    function show(index, focus = true) {
        current = index;
        steps.forEach((step, number) => { step.hidden = number !== index; });
        markers.forEach((marker, number) => {
            marker.classList.toggle('is-current', number === index);
            marker.removeAttribute('aria-current');
        });
        markers[index].setAttribute('aria-current', 'step');
        position.textContent = `الخطوة ${index + 1} من ${markers.length}`;
        bar.value = index + 1;
        back.hidden = index === 0;
        next.hidden = index === steps.length - 1;
        finalAction.hidden = !next.hidden;
        if (focus) {
            const heading = steps[index].querySelector('legend, h2');
            heading?.setAttribute('tabindex', '-1');
            heading?.focus();
        }
    }

    function firstInvalid(step) {
        return [...step.querySelectorAll('input, select, textarea')]
            .find(field => field.willValidate && !field.validity.valid);
    }

    function advance() {
        const invalid = firstInvalid(steps[current]);
        if (invalid) {
            invalid.reportValidity();
            return;
        }
        show(current + 1);
    }

    function hasError(field) {
        const name = field.name.replace(/\[([^\]]+)\]/g, '.$1');
        return errors.some(error => error === name || error.startsWith(name + '.')
            || name.startsWith(error + '.'));
    }

    const errorStep = steps.findIndex(step => [...step.querySelectorAll('[name]')].some(hasError));
    show(errorStep >= 0 ? errorStep : Number(form.dataset.startStep || 1) - 1, false);
    progress.hidden = false;
    controls.hidden = false;
    form.noValidate = true;

    back.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', advance);
    form.addEventListener('submit', event => {
        if (event.submitter?.formNoValidate) return;
        if (current < steps.length - 1) {
            event.preventDefault();
            advance();
            return;
        }

        for (const [index, step] of steps.entries()) {
            const invalid = firstInvalid(step);
            if (!invalid) continue;
            event.preventDefault();
            show(index, false);
            invalid.reportValidity();
            break;
        }
    });
}
