/**
 * mock-wallet-payment.js
 * نظام محاكاة تفاصيل الطلب والدفع المدمج عبر النوافذ المنبثقة
 */
(() => {
    'use strict';

    let currentAppId = null;
    let paymentData = null;
    let selectedWallet = 'jaib';

    const backdrop = document.createElement('div');
    backdrop.className = 'payment-modal-backdrop';
    backdrop.id = 'mock-payment-backdrop';
    backdrop.innerHTML = `
        <div class="payment-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="pay-modal-title" style="max-width:620px;">
            <div class="payment-modal-header">
                <h3 class="payment-modal-title" id="pay-modal-title">تفاصيل ومتابعة الطلب</h3>
                <button type="button" class="payment-modal-close" data-close-modal aria-label="إغلاق">✕</button>
            </div>
            <div class="payment-modal-body" id="pay-modal-content">
                <div style="text-align:center;padding:2rem;">جارٍ تحميل تفاصيل الطلب...</div>
            </div>
        </div>
    `;
    document.body.appendChild(backdrop);

    const contentArea = backdrop.querySelector('#pay-modal-content');
    const modalTitle = backdrop.querySelector('#pay-modal-title');

    // إنشاء نافذة المساعدة المنبثقة لخطوات توليد الكود
    const helpBackdrop = document.createElement('div');
    helpBackdrop.className = 'payment-modal-backdrop';
    helpBackdrop.id = 'mock-help-backdrop';
    helpBackdrop.style.zIndex = '10005';
    helpBackdrop.innerHTML = `
        <div class="payment-modal-dialog" role="dialog" aria-modal="true" style="max-width:500px;">
            <div class="payment-modal-header">
                <h3 class="payment-modal-title" id="help-modal-title">خطوات توليد كود الشراء</h3>
                <button type="button" class="payment-modal-close" data-close-help aria-label="إغلاق">✕</button>
            </div>
            <div class="payment-modal-body" id="help-modal-content"></div>
            <div style="padding:1rem 1.5rem;background:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;">
                <button type="button" class="btn btn-outline" data-close-help style="width:100%;">فهمت، إغلاق الدليل</button>
            </div>
        </div>
    `;
    document.body.appendChild(helpBackdrop);

    function closeHelpModal() {
        helpBackdrop.classList.remove('is-open');
    }

    helpBackdrop.querySelectorAll('[data-close-help]').forEach(b => b.addEventListener('click', closeHelpModal));
    helpBackdrop.addEventListener('click', (e) => {
        if (e.target === helpBackdrop) closeHelpModal();
    });

    // إنشاء نافذة منبثقة لعرض الكود التجريبي المولد من المحفظة مع إمكانية النسخ
    const codeBackdrop = document.createElement('div');
    codeBackdrop.className = 'payment-modal-backdrop';
    codeBackdrop.id = 'mock-code-backdrop';
    codeBackdrop.style.zIndex = '10006';
    codeBackdrop.innerHTML = `
        <div class="payment-modal-dialog" role="dialog" aria-modal="true" style="max-width:480px;text-align:center;">
            <div class="payment-modal-header">
                <h3 class="payment-modal-title" id="code-modal-title">كود الشراء التجريبي من داخل المحفظة</h3>
                <button type="button" class="payment-modal-close" data-close-code aria-label="إغلاق">✕</button>
            </div>
            <div class="payment-modal-body" id="code-modal-content">
                <div style="display:inline-flex;align-items:center;gap:0.5rem;background:#f8fafc;border:1px solid #e2e8f0;padding:0.4rem 0.85rem;border-radius:20px;font-size:0.85rem;font-weight:600;margin-bottom:1rem;">
                    <img id="code-modal-wallet-img" src="/images/wallets/jaib-logo.png" style="width:22px;height:22px;object-fit:contain;">
                    <span id="code-modal-wallet-name">محفظة جيب (Jaib)</span>
                </div>

                <div style="background:#f0f9ff;border:2px dashed #0284c7;border-radius:10px;padding:1.25rem 1rem;margin-bottom:1rem;">
                    <span style="display:block;font-size:0.85rem;color:#64748b;margin-bottom:0.4rem;">كود الشراء الخاص بالعملية:</span>
                    <div id="code-display-value" style="font-family:monospace;font-size:2.2rem;font-weight:700;letter-spacing:6px;color:#0284c7;user-select:all;" dir="ltr">------</div>
                    <div id="code-amount-badge" style="display:inline-block;background:#e0f2fe;color:#0369a1;font-weight:700;font-size:0.85rem;padding:0.25rem 0.75rem;border-radius:6px;margin-top:0.4rem;">
                        مبلغ كود الشراء: <span id="code-display-amount">3500.00 ريال يمني</span>
                    </div>
                    <div id="code-amount-warning" style="display:none;margin-top:0.6rem;font-size:0.82rem;padding:0.5rem 0.75rem;" class="payment-alert payment-alert-error"></div>
                    <div style="margin-top:0.85rem;">
                        <button type="button" class="btn btn-primary" id="btn-copy-code-val" style="padding:0.5rem 1.75rem;font-size:0.9rem;font-weight:600;">
                            نسخ الكود
                        </button>
                    </div>
                </div>

                <p style="font-size:0.85rem;color:#475569;line-height:1.6;margin:0;">
                    تم توليد كود الشراء بنجاح. انسخ الكود ثم أغلق هذه النافذة والصقه في حقل «كود الشراء»، وأدخل رقم هاتفك واضغط على «تأكيد الدفع».
                </p>
            </div>
            <div style="padding:0.85rem 1.5rem;background:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;">
                <button type="button" class="btn btn-outline" data-close-code style="width:100%;">إغلاق النافذة</button>
            </div>
        </div>
    `;
    document.body.appendChild(codeBackdrop);

    function closeCodeModal() {
        codeBackdrop.classList.remove('is-open');
    }

    codeBackdrop.querySelectorAll('[data-close-code]').forEach(b => b.addEventListener('click', closeCodeModal));
    codeBackdrop.addEventListener('click', (e) => {
        if (e.target === codeBackdrop) closeCodeModal();
    });

    function openCodeModal(code, wallet, amount, currency) {
        const imgEl = codeBackdrop.querySelector('#code-modal-wallet-img');
        const nameEl = codeBackdrop.querySelector('#code-modal-wallet-name');
        const valEl = codeBackdrop.querySelector('#code-display-value');
        const amountEl = codeBackdrop.querySelector('#code-display-amount');
        const warningEl = codeBackdrop.querySelector('#code-amount-warning');
        const copyBtn = codeBackdrop.querySelector('#btn-copy-code-val');

        imgEl.src = wallet === 'jaib' ? '/images/wallets/jaib-logo.png' : '/images/wallets/jawali-logo.png';
        nameEl.textContent = wallet === 'jaib' ? 'محفظة جيب (Jaib)' : 'محفظة جوالي (Jawali)';
        valEl.textContent = code;

        const codeAmount = amount || paymentData.amount;
        const codeCurrency = currency || paymentData.currency;
        if (amountEl) {
            amountEl.textContent = `${codeAmount} ${codeCurrency}`;
        }

        if (warningEl) {
            if (parseFloat(codeAmount) < parseFloat(paymentData.amount)) {
                warningEl.style.display = 'block';
                warningEl.textContent = `تنبيه: قيمة كود الشراء (${codeAmount} ${codeCurrency}) أقل من الرسوم المطلوبة (${paymentData.amount} ${paymentData.currency})، وستقوم بوابة الدفع برفض العملية.`;
            } else {
                warningEl.style.display = 'none';
            }
        }

        copyBtn.textContent = 'نسخ الكود';
        copyBtn.onclick = async () => {
            await copyTextToClipboard(code);
            copyBtn.textContent = 'تم النسخ ✓';
            setTimeout(() => { copyBtn.textContent = 'نسخ الكود'; }, 2000);
        };

        codeBackdrop.classList.add('is-open');
    }

    // إنشاء نافذة تأكيد الدفع وبيانات المشترك قبل الخصم
    const confirmBackdrop = document.createElement('div');
    confirmBackdrop.className = 'payment-modal-backdrop';
    confirmBackdrop.id = 'mock-confirm-backdrop';
    confirmBackdrop.style.zIndex = '10007';
    confirmBackdrop.innerHTML = `
        <div class="payment-modal-dialog" role="dialog" aria-modal="true" style="max-width:500px;text-align:right;">
            <div class="payment-modal-header" style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                <h3 class="payment-modal-title" id="confirm-modal-title" style="color:#1e293b;font-size:1.05rem;">تأكيد بيانات المشترك وإتمام الدفع</h3>
                <button type="button" class="payment-modal-close" data-close-confirm aria-label="إغلاق">✕</button>
            </div>
            <div class="payment-modal-body" id="confirm-modal-content" style="padding:1.5rem;">
                <div style="text-align:center;margin-bottom:1.25rem;">
                    <div style="display:inline-flex;align-items:center;justify-content:center;width:52px;height:52px;border-radius:50%;background:#e0f2fe;color:#0284c7;margin-bottom:0.75rem;">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="M9 12l2 2 4-4"/>
                        </svg>
                    </div>
                    <h4 style="margin:0 0 0.4rem 0;font-size:1.05rem;color:#0f172a;line-height:1.5;" id="confirm-question-title">
                        هل فعلاً تود الدفع عن طريق كود شراء باسم المشترك؟
                    </h4>
                    <p style="margin:0;font-size:0.86rem;color:#64748b;">
                        يرجى مراجعة بيانات المشترك المرتبطة برقم الهاتف للتأكد قبل خصم الرسوم:
                    </p>
                </div>

                <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:1rem;margin-bottom:1.25rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:0.6rem;border-bottom:1px solid #e2e8f0;margin-bottom:0.6rem;">
                        <span style="color:#64748b;font-size:0.85rem;">اسم المشترك المربوط بالرقم:</span>
                        <strong style="color:#0f172a;font-size:0.95rem;" id="confirm-subscriber-name">-</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:0.6rem;border-bottom:1px solid #e2e8f0;margin-bottom:0.6rem;">
                        <span style="color:#64748b;font-size:0.85rem;">رقم هاتف المشترك:</span>
                        <strong style="font-family:monospace;direction:ltr;color:#0369a1;font-size:1rem;" id="confirm-subscriber-phone">-</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:0.6rem;border-bottom:1px solid #e2e8f0;margin-bottom:0.6rem;">
                        <span style="color:#64748b;font-size:0.85rem;">محفظة السداد:</span>
                        <div style="display:flex;align-items:center;gap:0.4rem;">
                            <img id="confirm-wallet-logo" src="" style="width:20px;height:20px;object-fit:contain;">
                            <strong style="color:#0f172a;font-size:0.9rem;" id="confirm-wallet-name">-</strong>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span style="color:#64748b;font-size:0.85rem;">المبلغ المطلوب خصمه:</span>
                        <strong style="color:#0284c7;font-size:1.1rem;" id="confirm-charge-amount">-</strong>
                    </div>
                </div>

                <div class="payment-alert payment-alert-info" style="font-size:0.82rem;margin-bottom:1.25rem;line-height:1.6;">
                    تأكيد: سيتم التحقق من كود الشراء المولد وخصم المبلغ المحدد من محفظة المشترك الموضح اسمه أعلاه.
                </div>

                <div style="display:flex;gap:0.75rem;">
                    <button type="button" class="btn btn-primary" id="btn-modal-do-pay" style="flex:1;padding:0.65rem;font-weight:700;">
                        نعم، تأكيد وخصم المبلغ
                    </button>
                    <button type="button" class="btn btn-outline" data-close-confirm style="flex:1;padding:0.65rem;">
                        تراجع وتعديل
                    </button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(confirmBackdrop);

    function closeConfirmModal() {
        confirmBackdrop.classList.remove('is-open');
    }

    confirmBackdrop.querySelectorAll('[data-close-confirm]').forEach(b => b.addEventListener('click', closeConfirmModal));
    confirmBackdrop.addEventListener('click', (e) => {
        if (e.target === confirmBackdrop) closeConfirmModal();
    });

    function openHelpModal(wallet) {
        const titleEl = helpBackdrop.querySelector('#help-modal-title');
        const bodyEl = helpBackdrop.querySelector('#help-modal-content');

        if (wallet === 'jaib') {
            titleEl.textContent = 'خطوات توليد كود الشراء من محفظة جيب (Jaib)';
            bodyEl.innerHTML = `
                <div style="background:#fff7ed;border:1px solid #ffedd5;border-radius:8px;padding:0.75rem;margin-bottom:1rem;color:#9a3412;font-size:0.85rem;display:flex;align-items:center;gap:0.5rem;">
                    <img src="/images/wallets/jaib-logo.png" style="width:24px;height:24px;object-fit:contain;">
                    <span>اتبع الخطوات التالية داخل تطبيق محفظة جيب على هاتفك:</span>
                </div>
                <ol style="margin:0;padding-inline-start:1.4rem;line-height:1.9;font-size:0.9rem;color:#1e293b;">
                    <li>يفتح المواطن تطبيق جيب على هاتفه.</li>
                    <li>يختار «الشراء أونلاين».</li>
                    <li>يختار «كود شراء».</li>
                    <li>يُدخل مبلغ رسوم الخدمة.</li>
                    <li>يضغط «توليد الكود» ثم تنفيذ.</li>
                    <li>يظهر له كود شراء خاص بالعملية.</li>
                    <li>ينسخ الكود ويعود إلى منصتك.</li>
                    <li>يُدخل رقم الهاتف المسجل في جيب وكود الشراء.</li>
                    <li>تتحقق المنصة من العملية وتؤكد الدفع بعد قبولها من مزود الخدمة.</li>
                </ol>
            `;
        } else {
            titleEl.textContent = 'خطوات تأكيد الدفع عبر محفظة جوالي (Jawali)';
            bodyEl.innerHTML = `
                <div style="background:#f0fdfa;border:1px solid #ccfbf1;border-radius:8px;padding:0.75rem;margin-bottom:1rem;color:#115e59;font-size:0.85rem;display:flex;align-items:center;gap:0.5rem;">
                    <img src="/images/wallets/jawali-logo.png" style="width:24px;height:24px;object-fit:contain;">
                    <span>اتبع الخطوات التالية لتأكيد العملية عبر محفظة جوالي:</span>
                </div>
                <ol style="margin:0;padding-inline-start:1.4rem;line-height:1.9;font-size:0.9rem;color:#1e293b;">
                    <li>يختار المواطن محفظة جوالي.</li>
                    <li>يدخل رقم هاتف المحفظة.</li>
                    <li>يدخل كود الشراء.</li>
                    <li>يضغط «متابعة».</li>
                    <li>يرسل النظام طلب الدفع.</li>
                    <li>يُرسل رمز تحقق إلى هاتف المحفظة.</li>
                    <li>يدخل المواطن رمز التحقق في الموقع.</li>
                    <li>يضغط «تأكيد الدفع».</li>
                    <li>يتلقى الموقع نتيجة العملية ويحدّث الطلب.</li>
                </ol>
            `;
        }

        helpBackdrop.classList.add('is-open');
    }

    function closeModal() {
        backdrop.classList.remove('is-open');
        closeHelpModal();
        closeCodeModal();
        closeConfirmModal();
    }

    backdrop.querySelector('[data-close-modal]').addEventListener('click', closeModal);
    backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) closeModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (confirmBackdrop.classList.contains('is-open')) {
                closeConfirmModal();
            } else if (codeBackdrop.classList.contains('is-open')) {
                closeCodeModal();
            } else if (helpBackdrop.classList.contains('is-open')) {
                closeHelpModal();
            } else if (backdrop.classList.contains('is-open')) {
                closeModal();
            }
        }
    });

    /**
     * فتح المودال وجلب تفاصيل الطلب والخط الزمني والرسم
     */
    window.openPaymentModal = async function(appId) {
        currentAppId = appId;
        modalTitle.textContent = 'تفاصيل ومتابعة الطلب';
        backdrop.classList.add('is-open');
        contentArea.innerHTML = '<div style="text-align:center;padding:2rem;color:#64748b;">جارٍ تحميل تفاصيل المعاملة والرسوم...</div>';

        try {
            const endpoint = `/citizen/applications/${appId}/payment-details`;
            const res = await fetch(endpoint, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error('تعذر تحميل بيانات الطلب');
            paymentData = await res.json();
            renderIntegratedView();
        } catch (err) {
            contentArea.innerHTML = `
                <div class="payment-alert payment-alert-error">
                    تعذر جلب تفاصيل هذا الطلب حالياً. يرجى إعادة المحاولة لاحقاً.
                </div>
            `;
        }
    };

    /**
     * عرض الواجهة المدمجة الشاملة: بيانات الطلب + الخط الزمني + خيارات السداد
     */
    function renderIntegratedView() {
        modalTitle.textContent = 'تفاصيل ومتابعة الطلب';

        // قسم الخط الزمني بصيغة أنيقة ومختصرة
        let timelineHtml = '';
        if (paymentData.timeline && paymentData.timeline.length > 0) {
            timelineHtml = `
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:1rem;margin-block:1rem;">
                    <h4 style="margin:0 0 .6rem 0;font-size:.95rem;color:#334155;">الخط الزمني للمعاملة</h4>
                    <ol style="margin:0;padding-inline-start:1.2rem;font-size:.85rem;color:#475569;">
                        ${paymentData.timeline.map(item => `
                            <li style="margin-bottom:.4rem;">
                                <strong>${escapeHtml(item.action_label)}</strong>
                                <span style="color:#64748b;font-size:.78rem;margin-inline-start:.4rem;" dir="ltr">(${escapeHtml(item.occurred_at)})</span>
                                ${item.public_reason ? `<div style="color:#64748b;font-size:.8rem;margin-top:.15rem;">${escapeHtml(item.public_reason)}</div>` : ''}
                            </li>
                        `).join('')}
                    </ol>
                </div>
            `;
        }

        // تفاصيل الموعد والزيارة لمصلحة الأحوال المدنية أو استلام الوثيقة إن وجد
        let appointmentHtml = '';
        if (paymentData.appointment) {
            const instructions = paymentData.appointment.instructions || [
                'مراجعة مصلحة الأحوال المدنية في الموعد المحدد وإحضار أصول الوثائق والمستندات.',
                'إجراء فحص فصيلة الدم داخل المصلحة وتسليم النتيجة للموظف المختص.',
                'تسجيل بصمات أصابع اليد والتقاط الصورة الحيوية للوجه على أجهزة الأحوال المدنية.',
                'استلام البطاقة الشخصية الخاصة بك بعد اعتمادها وطباعتها.'
            ];
            const appointmentTitle = paymentData.appointment.title || 'موعد الحضور إلى مصلحة الأحوال المدنية';
            appointmentHtml = `
                <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:1rem;margin-block:1rem;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.65rem;">
                        <h4 style="margin:0;font-size:.95rem;color:#166534;font-weight:700;">${escapeHtml(appointmentTitle)}</h4>
                        <span style="font-size:0.75rem;background:#dcfce7;color:#15803d;padding:0.2rem 0.55rem;border-radius:4px;font-weight:600;">موعد مؤكد</span>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;background:#ffffff;border:1px solid #bbf7d0;border-radius:6px;padding:.85rem;margin-bottom:.85rem;font-size:.85rem;">
                        <div>
                            <span style="color:#64748b;display:block;font-size:.78rem;margin-bottom:0.2rem;">تاريخ ووقت الموعد</span>
                            <strong style="color:#166534;font-size:0.95rem;"><bdi>${escapeHtml(paymentData.appointment.date_time)}</bdi></strong>
                        </div>
                        <div>
                            <span style="color:#64748b;display:block;font-size:.78rem;margin-bottom:0.2rem;">المركز المعتمد</span>
                            <strong style="color:#166534;font-size:0.9rem;">${escapeHtml(paymentData.appointment.center)}</strong>
                        </div>
                    </div>
                    <div style="font-size:.84rem;color:#334155;">
                        <strong style="display:block;margin-bottom:.4rem;color:#166534;">خطوات وإجراءات الاستلام المطلوبة:</strong>
                        <ol style="margin:0;padding-inline-start:1.3rem;line-height:1.85;">
                            ${instructions.map(item => `<li>${escapeHtml(item)}</li>`).join('')}
                        </ol>
                    </div>
                    ${paymentData.appointment.pickup_form_url ? `
                    <div style="margin-top:.85rem;">
                        <a class="btn btn-primary" href="${escapeHtml(paymentData.appointment.pickup_form_url)}" target="_blank" rel="noopener">استلام النموذج الإلكتروني</a>
                    </div>` : ''}
                </div>
            `;
        }

        // تفاصيل الدفع والرسوم
        let feeSectionHtml = '';
        if (paymentData.is_paid) {
            feeSectionHtml = `
                <div class="payment-alert payment-alert-success" style="margin-top:1rem;">
                    <strong>حالة الرسوم:</strong> تم سداد الرسوم بنجاح.
                    ${paymentData.successful_payment ? `<br><small>المرجع: ${escapeHtml(paymentData.successful_payment.transaction_reference)} (${escapeHtml(paymentData.successful_payment.wallet)})</small>` : ''}
                </div>
            `;
        } else if (paymentData.has_fee && !paymentData.payment_number) {
            feeSectionHtml = '<p>يتاح السداد بعد مراجعة الطلب وحجز موعد الاستلام وإصدار الفاتورة.</p>';
        } else if (paymentData.has_fee) {
            const walletButtonHtml = paymentData.can_pay_wallet !== false ? `
                <div style="border-top:1px dashed #cbd5e1;padding-top:.85rem;margin-top:.75rem;">
                    <button type="button" class="btn btn-primary" id="btn-goto-wallet" style="width:100%;padding:0.65rem;font-weight:600;">
                        دفع عبر المحافظ الإلكترونية
                    </button>
                    <small style="display:block;text-align:center;color:#64748b;margin-top:.35rem;">
                        متاح عبر محفظة جيب (Jaib) أو محفظة جوالي (Jawali)
                    </small>
                </div>
            ` : '';
            feeSectionHtml = `
                <div class="payment-postal-box" style="margin-top:1rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem;">
                        <span style="font-weight:600;color:#334155;">رسوم الخدمة المستحقة:</span>
                        <span style="font-size:1.15rem;font-weight:700;color:#0284c7;">${escapeHtml(paymentData.amount)} ${escapeHtml(paymentData.currency)}</span>
                    </div>

                    <p style="margin:0 0 0.4rem 0;font-size:0.85rem;color:#475569;">
                        ${paymentData.postal_invoice_number ? "رقم السداد عبر مكتب البريد التجريبي:" : "للسداد نقداً عبر مكاتب البريد، زود الموظف برقم السداد:"}
                    </p>
                    <div style="margin-bottom:0.75rem;">
                        <span class="payment-number-display" id="display-payment-num">${escapeHtml(paymentData.payment_number)}</span>
                        <button type="button" class="payment-copy-btn" id="btn-copy-num">نسخ الرقم</button>
                        ${paymentData.postal_invoice_number ? `<button type="button" class="payment-copy-btn" data-ops-open="citizen-postal" data-ops-postal-invoice="${escapeHtml(paymentData.postal_invoice_number)}">فتح محاكاة مكتب البريد</button>` : ''}
                    </div>
                    ${paymentData.postal_invoice_number ? `
                    <p style="margin:0;font-size:0.8rem;color:#64748b;">
                        انسخ الرقم ثم افتح «المحاكاة والأنظمة المتكاملة» &larr; «مكتب البريد التجريبي» وألصقه لإتمام السداد التجريبي.
                    </p>` : ''}

                    ${walletButtonHtml}
                </div>
            `;
        } else {
            feeSectionHtml = `<p style="font-size:0.85rem;color:#64748b;margin-top:1rem;">الخدمة لا تتطلب رسوماً مالية أو لم تصدر رسومها بعد.</p>`;
        }

        contentArea.innerHTML = `
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;background:#f1f5f9;border-radius:8px;padding:.85rem;font-size:.88rem;">
                <div>
                    <span style="color:#64748b;display:block;font-size:.78rem;">اسم الخدمة</span>
                    <strong>${escapeHtml(paymentData.service_name)}</strong>
                </div>
                <div>
                    <span style="color:#64748b;display:block;font-size:.78rem;">رقم الطلب</span>
                    <bdi style="font-family:monospace;font-weight:700;">${escapeHtml(paymentData.reference)}</bdi>
                </div>
                ${paymentData.passport_holder_name ? `
                <div>
                    <span style="color:#64748b;display:block;font-size:.78rem;">اسم صاحب الجواز</span>
                    <strong>${escapeHtml(paymentData.passport_holder_name)}</strong>
                </div>
                <div>
                    <span style="color:#64748b;display:block;font-size:.78rem;">مكتب الجوازات</span>
                    <strong>${escapeHtml(paymentData.passport_office_name || '—')}</strong>
                </div>` : `
                <div>
                    <span style="color:#64748b;display:block;font-size:.78rem;">اسم مقدم الطلب</span>
                    <strong>${escapeHtml(paymentData.citizen_name || '—')}</strong>
                </div>
                <div>
                    <span style="color:#64748b;display:block;font-size:.78rem;">حالة السداد</span>
                    <strong>${escapeHtml(paymentData.status_label || 'بانتظار السداد')}</strong>
                </div>`}
                <div>
                    <span style="color:#64748b;display:block;font-size:.78rem;">المرحلة الحالية</span>
                    <span style="color:#0284c7;font-weight:600;">${escapeHtml(paymentData.request_status)}</span>
                </div>
                <div>
                    <span style="color:#64748b;display:block;font-size:.78rem;">الخطوة التالية</span>
                    <span style="font-size:.82rem;">${escapeHtml(paymentData.next_step)}</span>
                </div>
            </div>

            ${appointmentHtml}
            ${timelineHtml}
            ${feeSectionHtml}
        `;

        const copyBtn = contentArea.querySelector('#btn-copy-num');
        if (copyBtn) {
            copyBtn.addEventListener('click', async () => {
                await copyTextToClipboard(paymentData.payment_number);
                copyBtn.textContent = 'تم النسخ ✓';
                setTimeout(() => { copyBtn.textContent = 'نسخ الرقم'; }, 2000);
            });
        }

        contentArea.querySelector('[data-ops-postal-invoice]')?.addEventListener('click', closeModal);
        const walletBtn = contentArea.querySelector('#btn-goto-wallet');
        if (walletBtn) {
            walletBtn.addEventListener('click', renderWalletSelectionView);
        }
    }

    /**
     * عرض واجهة اختيار المحفظة الإلكترونية
     */
    function renderWalletSelectionView() {
        modalTitle.textContent = 'السداد عبر المحفظة الإلكترونية';
        contentArea.innerHTML = `
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
                <h4 style="margin:0;font-size:1.05rem;">اختر المحفظة الإلكترونية</h4>
                <button type="button" class="btn btn-outline" id="btn-back-init" style="font-size:0.8rem;padding:0.25rem 0.5rem;">← العودة للتفاصيل</button>
            </div>
            <p style="font-size:0.85rem;color:#64748b;margin:0 0 1rem 0;">
                حدد المحفظة للمتابعة إلى شاشة المحاكاة وتأكيد السداد.
            </p>

            <div class="wallet-selection-grid">
                <div class="wallet-card-option ${selectedWallet === 'jaib' ? 'is-active' : ''}" data-wallet="jaib">
                    <span class="wallet-logo-badge">
                        <img src="/images/wallets/jaib-logo.png" alt="جيب" class="wallet-logo-img">
                    </span>
                    <p style="margin:0;font-size:0.9rem;font-weight:700;color:#1e293b;">محفظة جيب</p>
                    <small style="color:#64748b;">Jaib Wallet</small>
                </div>
                <div class="wallet-card-option ${selectedWallet === 'jawali' ? 'is-active' : ''}" data-wallet="jawali">
                    <span class="wallet-logo-badge">
                        <img src="/images/wallets/jawali-logo.png" alt="جوالي" class="wallet-logo-img">
                    </span>
                    <p style="margin:0;font-size:0.9rem;font-weight:700;color:#1e293b;">محفظة جوالي</p>
                    <small style="color:#64748b;">Jawali Wallet</small>
                </div>
            </div>

            <div id="wallet-form-container"></div>
        `;

        contentArea.querySelector('#btn-back-init').addEventListener('click', renderIntegratedView);

        contentArea.querySelectorAll('.wallet-card-option').forEach(card => {
            card.addEventListener('click', () => {
                contentArea.querySelectorAll('.wallet-card-option').forEach(c => c.classList.remove('is-active'));
                card.classList.add('is-active');
                selectedWallet = card.dataset.wallet;
                renderWalletForm();
            });
        });

        renderWalletForm();
    }

    /**
     * عرض نموذج محاكاة الدفع الخاص بالمحفظة
     */
    function renderWalletForm() {
        const formContainer = contentArea.querySelector('#wallet-form-container');
        const walletName = selectedWallet === 'jaib' ? 'محفظة جيب (Jaib)' : 'محفظة جوالي (Jawali)';
        const logoSrc = selectedWallet === 'jaib' ? '/images/wallets/jaib-logo.png' : '/images/wallets/jawali-logo.png';
        const walletAcc = paymentData.wallet_accounts ? paymentData.wallet_accounts[selectedWallet] : null;
        const walletBalanceHtml = walletAcc
            ? `<div style="display:flex;justify-content:space-between;align-items:center;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:0.6rem 0.85rem;margin-bottom:0.85rem;font-size:0.85rem;">
                    <span>رصيد محفظتك التجريبية (<bdi style="font-family:monospace;">${escapeHtml(walletAcc.account_number)}</bdi>):</span>
                    <strong style="color:${walletAcc.status === 'active' ? '#0f766e' : '#dc2626'};">${escapeHtml(walletAcc.balance)} ${escapeHtml(walletAcc.currency)} (${escapeHtml(walletAcc.status_label)})</strong>
               </div>`
            : '';

        formContainer.innerHTML = `
            <div class="wallet-simulator-panel">
                <div class="wallet-sim-banner">
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <img src="${logoSrc}" alt="${walletName}" style="width:28px;height:28px;object-fit:contain;border-radius:4px;">
                        <span style="font-weight:700;color:#1e293b;">${walletName}</span>
                    </div>
                    <span class="wallet-sim-badge">بيئة محاكاة تجريبية مستقلة</span>
                </div>

                <div class="wallet-amount-callout">
                    <span>الرسوم الرسمية (محتسبة تلقائيًا من قاعدة البيانات):</span>
                    <span style="color:#0284c7;font-size:1.1rem;">${escapeHtml(paymentData.amount)} ${escapeHtml(paymentData.currency)}</span>
                </div>

                ${walletBalanceHtml}

                <div id="sim-status-msg"></div>

                <form id="wallet-pay-form">
                    <div class="wallet-form-group">
                        <label>رقم هاتف المحفظة (الخاص بصاحب الطلب)</label>
                        <input type="tel" id="sim-phone" class="form-control" value="${escapeHtml(paymentData.applicant_phone || '')}" placeholder="أدخل رقم هاتف صاحب الطلب المسجل" required>
                        <small style="color:#64748b;display:block;margin-top:0.25rem;">
                            الرقم المسجل في المنصة: <strong>${escapeHtml(paymentData.applicant_phone || 'غير محدد')}</strong> (لا تطلب هذه المحاكاة أي كلمة مرور أو رمز حقيقي).
                        </small>
                    </div>

                    <div class="wallet-form-group">
                        <label>رمز التحقق التجريبي (OTP / كود الشراء)</label>
                        <div class="wallet-input-row">
                            <input type="text" id="sim-code" class="form-control" placeholder="أدخل رمز OTP التجريبي هنا" maxlength="10" required>
                            <button type="button" class="wallet-otp-btn" id="btn-request-otp">
                                توليد رمز OTP تجريبي
                            </button>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0.4rem;flex-wrap:wrap;gap:.4rem;">
                            <button type="button" id="btn-how-to-generate" style="background:transparent;border:none;color:#0284c7;font-size:0.82rem;font-weight:600;cursor:pointer;padding:0;text-decoration:underline;">
                                كيف يعمل الدفع التجريبي؟
                            </button>
                            <small style="color:#64748b;">
                                تجربة الأكواد (999999 للفشل، 888888 للمنتهي، 777777 للمستخدم)
                            </small>
                        </div>
                    </div>

                    <div style="margin-top:1.25rem;display:flex;gap:0.6rem;">
                        <button type="submit" class="btn btn-primary" id="btn-confirm-pay" style="flex:2;padding:0.65rem;">
                            تأكيد الدفع وخصم الرسوم
                        </button>
                        <button type="button" class="btn btn-outline" id="btn-cancel-pending" style="flex:1;padding:0.65rem;display:none;">
                            إلغاء العملية
                        </button>
                    </div>
                </form>
            </div>
        `;

        const phoneInput = formContainer.querySelector('#sim-phone');
        const codeInput = formContainer.querySelector('#sim-code');
        const otpBtn = formContainer.querySelector('#btn-request-otp');
        const cancelBtn = formContainer.querySelector('#btn-cancel-pending');
        const statusMsg = formContainer.querySelector('#sim-status-msg');
        const payForm = formContainer.querySelector('#wallet-pay-form');
        const confirmBtn = formContainer.querySelector('#btn-confirm-pay');
        const howToBtn = formContainer.querySelector('#btn-how-to-generate');
        let lastPendingPaymentId = null;

        if (howToBtn) {
            howToBtn.addEventListener('click', () => {
                openHelpModal(selectedWallet);
            });
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', async () => {
                cancelBtn.disabled = true;
                try {
                    const res = await fetch(`/citizen/applications/${currentAppId}/payment-cancel`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                        body: JSON.stringify({ payment_id: lastPendingPaymentId })
                    });
                    const data = await res.json();
                    if (res.ok) {
                        lastPendingPaymentId = null;
                        codeInput.value = '';
                        cancelBtn.style.display = 'none';
                        statusMsg.innerHTML = `<div class="payment-alert payment-alert-info">${escapeHtml(data.message || 'تم إلغاء العملية.')}</div>`;
                    } else {
                        statusMsg.innerHTML = `<div class="payment-alert payment-alert-error">${escapeHtml(data.message || 'تعذر إلغاء العملية')}</div>`;
                    }
                } catch {
                    statusMsg.innerHTML = '<div class="payment-alert payment-alert-error">خطأ في الاتصال بالسيرفر.</div>';
                } finally {
                    cancelBtn.disabled = false;
                }
            });
        }

        // طلب كود OTP جديد (بالمبلغ المحسوب تلقائياً في الخادم دون إرسال مبلغ من المتصفح)
        otpBtn.addEventListener('click', async () => {
            otpBtn.disabled = true;
            otpBtn.textContent = 'جارٍ التوليد...';
            statusMsg.innerHTML = '';

            try {
                const res = await fetch(`/citizen/applications/${currentAppId}/payment-otp`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        wallet_type: selectedWallet,
                        phone: phoneInput.value,
                        wallet_account_id: walletAcc ? walletAcc.id : null
                    })
                });
                const data = await res.json();
                if (res.ok) {
                    lastPendingPaymentId = data.payment_id || null;
                    if (cancelBtn) cancelBtn.style.display = 'inline-block';
                    openCodeModal(data.payment_code, selectedWallet, data.amount, data.currency);
                    statusMsg.innerHTML = `
                        <div class="payment-alert payment-alert-info">
                            تم توليد رمز OTP التجريبي بنجاح بمبلغ <strong>${escapeHtml(data.amount)} ${escapeHtml(data.currency)}</strong> (مرجع: <bdi style="font-family:monospace;">${escapeHtml(data.transaction_reference || '')}</bdi>). انسخه والصقه لإتمام الدفع.
                        </div>
                    `;
                } else {
                    statusMsg.innerHTML = `<div class="payment-alert payment-alert-error">${escapeHtml(data.message || 'تعذر توليد كود التحقق')}</div>`;
                }
            } catch (err) {
                statusMsg.innerHTML = '<div class="payment-alert payment-alert-error">خطأ في الاتصال بالسيرفر.</div>';
            } finally {
                otpBtn.disabled = false;
                otpBtn.textContent = 'توليد رمز OTP تجريبي';
            }
        });

        // تأكيد الدفع: إظهار نافذة تأكيد بيانات المشترك قبل الخصم
        payForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!phoneInput.value.trim() || !codeInput.value.trim()) return;

            const subscriberName = paymentData.subscriber_name || paymentData.citizen_name || 'صاحب الطلب';
            const walletLabel = selectedWallet === 'jaib' ? 'محفظة جيب (Jaib)' : 'محفظة جوالي (Jawali)';
            const walletLogo = selectedWallet === 'jaib' ? '/images/wallets/jaib-logo.png' : '/images/wallets/jawali-logo.png';

            confirmBackdrop.querySelector('#confirm-question-title').textContent =
                `هل فعلاً تود الدفع عن طريق كود شراء باسم (${subscriberName})؟`;
            confirmBackdrop.querySelector('#confirm-subscriber-name').textContent = subscriberName;
            confirmBackdrop.querySelector('#confirm-subscriber-phone').textContent = phoneInput.value.trim();
            confirmBackdrop.querySelector('#confirm-wallet-logo').src = walletLogo;
            confirmBackdrop.querySelector('#confirm-wallet-name').textContent = walletLabel;
            confirmBackdrop.querySelector('#confirm-charge-amount').textContent = `${paymentData.amount} ${paymentData.currency}`;

            const doPayBtn = confirmBackdrop.querySelector('#btn-modal-do-pay');
            doPayBtn.disabled = false;
            doPayBtn.textContent = 'نعم، تأكيد وخصم المبلغ';

            doPayBtn.onclick = async () => {
                doPayBtn.disabled = true;
                doPayBtn.textContent = 'جارٍ التحقق والخصم...';
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'جارٍ معالجة الدفع عبر البوابة...';
                statusMsg.innerHTML = '';

                const idempotencyKey = 'IDEM-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);

                try {
                    const res = await fetch(`/citizen/applications/${currentAppId}/payment-verify`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                        body: JSON.stringify({
                            wallet_type: selectedWallet,
                            payment_code: codeInput.value.trim(),
                            phone: phoneInput.value.trim(),
                            idempotency_key: idempotencyKey
                        })
                    });

                    const data = await res.json();

                    if (res.ok && data.status === 'SUCCESS') {
                        closeConfirmModal();
                        paymentData.is_paid = true;
                        paymentData.successful_payment = {
                            wallet: selectedWallet === 'jaib' ? 'محفظة جيب (Jaib)' : 'محفظة جوالي (Jawali)',
                            transaction_reference: data.payment.transaction_reference,
                            paid_at: data.payment.paid_at,
                            amount: data.payment.amount + ' ' + data.payment.currency,
                            verification_token: data.payment.verification_token || null,
                            balance_after: data.balance_after || null
                        };
                        renderSuccessView(paymentData.successful_payment);
                    } else {
                        closeConfirmModal();
                        statusMsg.innerHTML = `
                            <div class="payment-alert payment-alert-error">
                                <strong>فشلت العملية (${escapeHtml(data.status || 'FAILED')}):</strong><br>
                                ${escapeHtml(data.message || 'تعذر تأكيد الدفع')}
                            </div>
                        `;
                        confirmBtn.disabled = false;
                        confirmBtn.textContent = 'تأكيد الدفع';
                    }
                } catch (err) {
                    closeConfirmModal();
                    statusMsg.innerHTML = '<div class="payment-alert payment-alert-error">خطأ في الاتصال بالخادم. حاول مجدداً.</div>';
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'تأكيد الدفع';
                }
            };

            confirmBackdrop.classList.add('is-open');
        });
    }

    /**
     * عرض شاشة نجاح الدفع والإيصال
     */
    function renderSuccessView(payment) {
        modalTitle.textContent = 'تأكيد سداد الرسوم';
        contentArea.innerHTML = `
            <div class="payment-alert payment-alert-success" style="text-align:center;">
                <h4 style="margin:0 0 0.5rem 0;font-size:1.15rem;">تم دفع رسوم الخدمة بنجاح</h4>
                <p style="margin:0;font-size:0.9rem;">
                    تم تأكيد عملية السداد الخاصة بطلبك وتحديث حالة الفاتورة إلى مدفوع.
                </p>
            </div>

            <div class="payment-receipt-box">
                <div class="payment-receipt-row">
                    <span>حالة الدفع:</span>
                    <strong style="color:#166534;">مدفوع</strong>
                </div>
                <div class="payment-receipt-row">
                    <span>طريقة الدفع:</span>
                    <span>${escapeHtml(payment?.wallet || 'المحفظة الإلكترونية')}</span>
                </div>
                <div class="payment-receipt-row">
                    <span>رقم العملية (المرجع):</span>
                    <bdi style="font-family:monospace;font-weight:700;">${escapeHtml(payment?.transaction_reference || '—')}</bdi>
                </div>
                <div class="payment-receipt-row">
                    <span>المبلغ المدفوع:</span>
                    <strong>${escapeHtml(payment?.amount || paymentData.amount + ' ' + paymentData.currency)}</strong>
                </div>
                <div class="payment-receipt-row">
                    <span>تاريخ ووقت الدفع:</span>
                    <span dir="ltr">${escapeHtml(payment?.paid_at || new Date().toLocaleString())}</span>
                </div>
            </div>

            <div style="margin-top:1.25rem;display:flex;gap:0.6rem;flex-wrap:wrap;justify-content:center;">
                <a href="/citizen/applications/${currentAppId}/payment-receipt.pdf" class="btn btn-primary" style="flex:1;padding:0.65rem;text-align:center;">
                    تحميل الإيصال الإلكتروني (PDF)
                </a>
                ${payment?.verification_token ? `<a href="/verify/payment/${encodeURIComponent(payment.verification_token)}" target="_blank" rel="noopener" class="btn btn-outline" style="flex:1;padding:0.65rem;text-align:center;">التحقق من الإيصال (QR)</a>` : ''}
            </div>

            <div style="margin-top:0.75rem;text-align:center;">
                <button type="button" class="btn btn-outline" id="btn-close-final" style="width:100%;padding:0.65rem;">
                    إغلاق وتحديث
                </button>
            </div>
        `;

        contentArea.querySelector('#btn-close-final').addEventListener('click', () => {
            closeModal();
            location.reload();
        });
    }

    async function copyTextToClipboard(text) {
        if (!text) return;
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(text);
                return;
            }
        } catch {
            // Fall through to execCommand fallback.
        }
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        try { document.execCommand('copy'); } catch { /* Ignore clipboard restrictions. */ }
        document.body.removeChild(textarea);
    }

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // ربط أي زر يحمل السمة data-open-payment-modal
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-payment-modal]');
        if (btn) {
            e.preventDefault();
            const appId = btn.dataset.openPaymentModal;
            if (appId) window.openPaymentModal(appId);
        }
    });

})();
