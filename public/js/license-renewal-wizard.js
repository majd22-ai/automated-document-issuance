/**
 * license-renewal-wizard.js
 * رحلة تجديد رخصة القيادة التفاعلية (7 خطوات بأسلوب أبشر) مع التحقق وحفظ التقدم تلقائياً
 */
(() => {
    'use strict';

    const root = document.querySelector('[data-lr-wizard]');
    if (!root) return;

    const progressUrl = root.dataset.progressUrl || '';
    const maxUnlocked = parseInt(root.dataset.maxUnlocked || '1', 10);
    let currentStep = parseInt(root.dataset.initialStep || '1', 10);

    const panels = Array.from(root.querySelectorAll('[data-lr-panel]'));
    const stepButtons = Array.from(root.querySelectorAll('[data-lr-goto]'));
    const alertBox = root.querySelector('[data-lr-step-alert]');
    const saveIndicator = root.querySelector('[data-lr-save-status]');

    const licenseRadios = Array.from(root.querySelectorAll('input[name="wizard_license_id"]'));
    const hiddenLicenseInput = root.querySelector('#lr-prepare-license-id');
    const durationRadios = Array.from(root.querySelectorAll('input[name="renewal_years"]'));
    const feeSummaryEl = root.querySelector('[data-lr-fee-summary]');
    const expirySummaryEl = root.querySelector('[data-lr-expiry-summary]');

    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    function showAlert(message) {
        if (!alertBox) return;
        if (!message) {
            alertBox.hidden = true;
            alertBox.textContent = '';
            return;
        }
        alertBox.textContent = message;
        alertBox.hidden = false;
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function getSelectedLicenseId() {
        const checked = licenseRadios.find(r => r.checked);
        return checked ? parseInt(checked.value, 10) : (hiddenLicenseInput ? parseInt(hiddenLicenseInput.value || '0', 10) : 0);
    }

    function getSelectedYears() {
        const checked = durationRadios.find(r => r.checked);
        return checked ? parseInt(checked.value, 10) : null;
    }

    let saveTimer = null;
    function autoSaveProgress(step) {
        const payload = {
            step,
            selected_license_id: getSelectedLicenseId() || null,
            selected_years: getSelectedYears() || null,
        };

        try {
            localStorage.setItem('lr_wizard_progress', JSON.stringify(payload));
        } catch {
            // ignore storage errors
        }

        if (!progressUrl) return;
        clearTimeout(saveTimer);
        saveTimer = setTimeout(async () => {
            try {
                const res = await fetch(progressUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify(payload),
                });
                if (res.ok && saveIndicator) {
                    saveIndicator.textContent = '✓ تم حفظ التقدم تلقائيًا';
                    saveIndicator.style.opacity = '1';
                    setTimeout(() => {
                        if (saveIndicator) saveIndicator.style.opacity = '0.65';
                    }, 1800);
                }
            } catch {
                // silent fallback
            }
        }, 180);
    }

    function validateBeforeAdvance(fromStep) {
        if (fromStep === 1) {
            if (root.dataset.hasRenewable !== '1') {
                return 'لا توجد رخصة قيادة مؤهلة للتجديد في حسابك حاليًا.';
            }
            if (!getSelectedLicenseId()) {
                return 'يرجى اختيار رخصة القيادة المراد تجديدها أولاً.';
            }
        }
        if (fromStep === 2 && root.dataset.hasUnpaidViolations === '1') {
            return 'يجب سداد جميع المخالفات المرورية المستحقة قبل الانتقال إلى مرحلة الفحص الطبي.';
        }
        if (fromStep === 3 && root.dataset.medicalVerified !== '1') {
            return 'يجب التحقق من وجود فحص طبي إلكتروني معتمد ولائق قبل الانتقال لاختيار مدة التجديد.';
        }
        if (fromStep === 4 && root.dataset.hasActiveRequest !== '1') {
            return 'اختر مدة التجديد واضغط «اعتماد المدة والانتقال للسداد» لتجهيز الفاتورة أولاً.';
        }
        if (fromStep === 5 && root.dataset.chargePaid !== '1') {
            return 'يجب إتمام سداد رسوم التجديد عبر محفظة جيب أو جوالي قبل الانتقال لتأكيد الطلب.';
        }
        if (fromStep === 6 && root.dataset.confirmed !== '1') {
            return 'اضغط «تأكيد الطلب وإرساله للاعتماد» لإتمام هذه المرحلة.';
        }
        return null;
    }

    function renderStep(step, persist = true) {
        currentStep = Math.max(1, Math.min(7, step));
        showAlert('');

        panels.forEach(panel => {
            const panelStep = parseInt(panel.dataset.lrPanel, 10);
            panel.hidden = panelStep !== currentStep;
        });

        stepButtons.forEach(btn => {
            const s = parseInt(btn.dataset.lrGoto, 10);
            const isCurrent = s === currentStep;
            const isDone = s < maxUnlocked && !isCurrent;
            const isLocked = s > maxUnlocked;

            btn.classList.toggle('is-current', isCurrent);
            btn.classList.toggle('is-done', isDone);
            btn.classList.toggle('is-locked', isLocked);
            btn.setAttribute('aria-current', isCurrent ? 'step' : 'false');
            btn.disabled = isLocked;
        });

        // مزامنة رقم الرخصة المختارة مع نموذج التجهيز في الخطوة 4
        if (hiddenLicenseInput && getSelectedLicenseId()) {
            hiddenLicenseInput.value = String(getSelectedLicenseId());
        }

        // تحديث الرابط بدون إعادة تحميل الصفحة
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('step', String(currentStep));
            window.history.replaceState({}, '', url.toString());
        } catch {
            // ignore
        }

        if (persist) {
            autoSaveProgress(currentStep);
        }
    }

    function updateDurationSummary() {
        const checked = durationRadios.find(r => r.checked);
        if (!checked) return;

        durationRadios.forEach(r => {
            const card = r.closest('[data-lr-duration-card]');
            if (card) {
                card.style.borderColor = r.checked ? '#0284c7' : '#cbd5e1';
                card.style.background = r.checked ? '#f0f9ff' : '#ffffff';
            }
        });

        const fee = checked.dataset.fee || '';
        const currency = checked.dataset.currency || 'ريال يمني';
        const years = parseInt(checked.value, 10);

        if (feeSummaryEl && fee) {
            feeSummaryEl.textContent = `${fee} ${currency}`;
        }
        if (expirySummaryEl && years > 0) {
            const d = new Date();
            d.setFullYear(d.getFullYear() + years);
            expirySummaryEl.textContent = d.toISOString().slice(0, 10);
        }
    }

    // ربط أزرار الشريط العلوي
    stepButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = parseInt(btn.dataset.lrGoto, 10);
            if (target > maxUnlocked) {
                showAlert('استكمل المرحلة الحالية أولاً للانتقال إلى هذه الخطوة.');
                return;
            }
            renderStep(target, true);
        });
    });

    // ربط أزرار التالي والسابق داخل كل مرحلة
    root.addEventListener('click', (e) => {
        const nextBtn = e.target.closest('[data-lr-next]');
        if (nextBtn) {
            e.preventDefault();
            const err = validateBeforeAdvance(currentStep);
            if (err) {
                showAlert(err);
                return;
            }
            if (currentStep < 7) {
                renderStep(currentStep + 1, true);
            }
            return;
        }

        const prevBtn = e.target.closest('[data-lr-prev]');
        if (prevBtn) {
            e.preventDefault();
            if (currentStep > 1) {
                renderStep(currentStep - 1, true);
            }
        }
    });

    // حفظ تلقائي عند تغيير الرخصة المختارة أو المدة
    licenseRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            licenseRadios.forEach(r => {
                const card = r.closest('[data-lr-license-card]');
                if (card) {
                    card.style.borderColor = r.checked ? '#0284c7' : '#cbd5e1';
                    card.style.background = r.checked ? '#f0f9ff' : '#ffffff';
                }
            });
            if (hiddenLicenseInput) hiddenLicenseInput.value = radio.value;
            autoSaveProgress(currentStep);
        });
    });

    durationRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            updateDurationSummary();
            autoSaveProgress(currentStep);
        });
    });

    updateDurationSummary();
    renderStep(currentStep, false);
})();
