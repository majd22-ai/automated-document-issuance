(() => {
    const form = document.querySelector('[data-lost-report-form]');
    const btn = document.querySelector('[data-lost-submit-btn]');
    const nameInput = document.getElementById('loss-holder-name');

    nameInput?.addEventListener('input', () => {
        const parts = nameInput.value.trim().split(/\s+/).filter(Boolean);
        nameInput.setCustomValidity(parts.length > 0 && parts.length < 4 ? 'أدخل الاسم الرباعي كاملاً (أربعة مقاطع على الأقل).' : '');
    });

    form?.addEventListener('submit', event => {
        if (!form.checkValidity()) return;
        if (btn?.dataset.submitted === '1') {
            event.preventDefault();
            return;
        }
        if (btn) {
            btn.dataset.submitted = '1';
            btn.disabled = true;
            btn.textContent = 'جارٍ تسجيل البلاغ...';
        }
    });

    document.querySelector('[data-copy-lost-sms]')?.addEventListener('click', async event => {
        const input = document.querySelector('[data-lost-sms-code]');
        if (!input) return;
        input.select();
        try {
            await navigator.clipboard.writeText(input.value);
            event.currentTarget.textContent = 'تم نسخ الرمز';
        } catch {
            event.currentTarget.textContent = 'حدد الرمز وانسخه';
        }
    });
})();
