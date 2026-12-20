(() => {
    const form = document.getElementById('postal-collection-form');
    if (!form) return;
    const button = form.querySelector('button[type="submit"]');
    const status = form.querySelector('[data-postal-submit-status]');
    const verifyLink = form.querySelector('[data-postal-verify]');
    const dialog = document.getElementById('postal-cash-confirmation');
    const confirmCollection = window['confirm_postal-cash-confirmation'];
    const collectionAction = form.dataset.collectionAction;
    if (!button || !status || !verifyLink || !collectionAction || typeof dialog?.showModal !== 'function'
        || typeof confirmCollection !== 'function') return;

    const originalLabel = button.textContent;
    let state = 'idle';

    function reset() {
        state = 'idle';
        button.disabled = false;
        button.textContent = originalLabel;
        status.textContent = '';
        verifyLink.hidden = true;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (state !== 'idle') return;
        state = 'confirming';

        try {
            const confirmed = await confirmCollection(undefined, {
                opener: event.submitter ?? document.activeElement,
            });
            if (confirmed !== true || !form.reportValidity()) {
                reset();
                return;
            }

            state = 'submitting';
            button.disabled = true;
            button.textContent = 'جارٍ إصدار السند…';
            status.textContent = 'جارٍ إرسال التحصيل. انتظر ظهور نتيجة العملية.';
            verifyLink.hidden = false;
            try {
                form.setAttribute('action', collectionAction);
                form.method = 'post';
                HTMLFormElement.prototype.submit.call(form);
            } finally {
                form.method = 'dialog';
                form.removeAttribute('action');
            }
        } catch (error) {
            reset();
            status.textContent = 'تعذّر إرسال التحصيل. تحقق من الفاتورة قبل إعادة المحاولة.';
        }
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted || state !== 'submitting') return;
        button.textContent = originalLabel;
        status.textContent = 'نتيجة محاولة التحصيل غير معروفة. تحقّق من السند قبل إعادة المحاولة';
        verifyLink.hidden = false;
    });

    reset();
})();
