(() => {
    const input = document.querySelector('[data-identity-photo]');
    const preview = document.querySelector('[data-identity-photo-preview]');
    if (!input || !preview) return;
    let submitting = false;
    input.form?.addEventListener('submit', event => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        const status = document.querySelector('[data-photo-check-status]');
        if (status && input.files.length) status.hidden = false;
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        const status = document.querySelector('[data-photo-check-status]');
        if (status) status.hidden = true;
    });
    const savedSource = preview.getAttribute('src');
    let objectUrl;
    const release = () => { if (objectUrl) URL.revokeObjectURL(objectUrl); objectUrl = undefined; };
    input.addEventListener('change', () => {
        release();
        const file = input.files[0];
        if (file && file.type.startsWith('image/')) {
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
            preview.hidden = false;
        } else {
            if (savedSource) preview.src = savedSource;
            else preview.removeAttribute('src');
            preview.hidden = !savedSource;
        }
    });
    window.addEventListener('pagehide', release);
})();
(() => {
    const details = document.querySelector('[data-birth-details]');
    if (!details) return;

    const calendar = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', {
        timeZone: 'UTC', year: 'numeric', month: 'numeric', day: 'numeric',
    });
    if (calendar.resolvedOptions().calendar !== 'islamic-umalqura') return;

    const parts = ['year', 'month', 'day'];
    const fields = key => parts.map(part => details.querySelector(`select[name="birth_dates[${key}][${part}]"]`));
    const gregorian = fields('birth_gregorian');
    const hijri = fields('birth_hijri');
    if ([...gregorian, ...hijri].some(field => !field)) return;

    function updateHijri() {
        const [year, month, day] = gregorian.map(field => Number(field.value));
        if (!year || !month || !day) return;
        const date = new Date(Date.UTC(year, month - 1, day));
        if (date.getUTCFullYear() !== year || date.getUTCMonth() + 1 !== month || date.getUTCDate() !== day) return;

        const values = Object.fromEntries(calendar.formatToParts(date).map(({ type, value }) => [type, value]));
        for (const [index, field] of hijri.entries()) {
            field.value = String(Number(values[parts[index]]));
        }
    }

    gregorian.forEach(field => field.addEventListener('change', updateHijri));
    const savedHijri = details.querySelector('input[name="data[birth_hijri]"]');
    if (!savedHijri?.value && hijri.every(field => !field.value)) updateHijri();
})();
