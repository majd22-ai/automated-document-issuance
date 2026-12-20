(() => {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage) return;
        if (form.dataset.confirmApproved === 'true') {
            delete form.dataset.confirmApproved;
            return;
        }

        const dialogId = form.dataset.confirmDialog || 'destructive_action_dialog';
        const confirmFn = window['confirm_' + dialogId];
        if (typeof confirmFn !== 'function') return;

        event.preventDefault();
        const confirmed = await confirmFn(form.dataset.confirmMessage, {
            title: form.dataset.confirmTitle || 'تأكيد الإجراء',
            confirmText: form.dataset.confirmText || 'تأكيد الحذف',
            cancelText: form.dataset.cancelText || 'إلغاء',
            variant: form.dataset.confirmVariant || 'danger',
            opener: event.submitter || form.querySelector('[type="submit"]'),
        });

        if (confirmed) {
            form.dataset.confirmApproved = 'true';
            form.requestSubmit(event.submitter || undefined);
        }
    });
})();
