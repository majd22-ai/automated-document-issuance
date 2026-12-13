(() => {
    const form = document.getElementById('passport-intake');
    const type = document.getElementById('passport-holder-type');
    const minor = document.getElementById('passport-minor');
    const governorate = document.getElementById('passport-governorate');
    const office = document.getElementById('passport-office');
    const result = document.getElementById('passport-lookup-result');
    const civilBox = document.getElementById('passport-civil-preview');
    const civilDl = document.getElementById('passport-civil-dl');
    const reasonSelect = document.getElementById('passport-field-issuance_reason');
    const reasonOtherWrap = document.getElementById('passport-reason-other-wrap');
    const reasonOtherInput = document.getElementById('passport-field-issuance_reason_other');
    const summaryBox = document.getElementById('passport-review-summary');

    const allOfficeOptions = [...office.querySelectorAll('option[data-governorate]')];
    const officePlaceholder = office.querySelector('option[value=""]') || office.options[0];

    function syncType() {
        const isMinor = type.value === 'minor';
        minor.hidden = minor.disabled = !isMinor;
        if (form.elements.guardian_relationship) form.elements.guardian_relationship.required = isMinor;
        for (const card of form.querySelectorAll('[data-minor-doc="1"]')) {
            card.hidden = !isMinor;
            for (const input of card.querySelectorAll('input')) {
                input.disabled = !isMinor;
            }
        }
        result.textContent = '';
        civilBox.hidden = true;
    }
    function syncOffices() {
        const currentValue = office.value;
        const selectedGov = governorate.value;
        const matching = selectedGov
            ? allOfficeOptions.filter(option => option.dataset.governorate === selectedGov)
            : [];
        if (officePlaceholder) {
            officePlaceholder.textContent = selectedGov ? 'اختر المكتب' : 'اختر المحافظة أولًا';
        }
        office.replaceChildren(...(officePlaceholder ? [officePlaceholder] : []), ...matching);
        office.disabled = !selectedGov;
        if (selectedGov && matching.some(option => option.value === currentValue)) {
            office.value = currentValue;
        } else {
            office.value = '';
        }
    }
    function syncReasonOther() {
        if (!reasonSelect || !reasonOtherWrap || !reasonOtherInput) return;
        const isOther = reasonSelect.value === 'other';
        reasonOtherWrap.hidden = !isOther;
        reasonOtherInput.required = isOther;
        if (!isOther) reasonOtherInput.value = '';
    }
    function renderSummary() {
        const isMinor = type.value === 'minor';
        const items = [
            ['نوع الطلب', type.selectedOptions[0]?.textContent?.trim() || '—'],
            ['الرقم الوطني لمقدّم الطلب', form.elements['national_id']?.value || '—'],
        ];
        if (isMinor) {
            const relSelect = form.elements['guardian_relationship'];
            items.push(
                ['صلة قرابة ولي الأمر', relSelect?.selectedOptions[0]?.textContent?.trim() || '—'],
                ['هاتف ولي الأمر', form.elements['guardian_phone']?.value || '—'],
                ['الاسم الرباعي للقاصر', form.elements['minor_name']?.value || '—'],
                ['الرقم الوطني للقاصر (إن وجد)', form.elements['minor_national_id']?.value || 'غير مدخل'],
                ['رقم شهادة/قيد الميلاد', form.elements['minor_birth_record_number']?.value || '—'],
                ['تاريخ ميلاد القاصر', form.elements['minor_birth_date']?.value || '—'],
                ['مكان ميلاد القاصر', form.elements['minor_birth_place']?.value || '—'],
            );
        }
        items.push(
            ['المحافظة', governorate.selectedOptions[0]?.textContent?.trim() || '—'],
            ['مكتب الجوازات', office.selectedOptions[0]?.textContent?.trim() || '—'],
            ['المهنة', form.elements['occupation']?.value || '—'],
            ['المؤهل العلمي', form.elements['education_level']?.value || '—'],
            ['جهة العمل', form.elements['employer']?.value || '—'],
            ['عنوان السكن الحالي', form.elements['current_address']?.value || '—'],
            ['المديرية', form.elements['address_district']?.value || '—'],
            ['رقم الهاتف الأساسي', form.elements['phone']?.value || '—'],
            ['رقم الهاتف البديل', form.elements['alt_phone']?.value || '—'],
            ['البريد الإلكتروني', form.elements['email']?.value || '—'],
            ['سبب الإصدار', reasonSelect?.selectedOptions[0]?.textContent?.trim() || '—'],
        );
        if (reasonSelect?.value === 'other' && reasonOtherInput?.value) {
            items.push(['تفصيل سبب الإصدار', reasonOtherInput.value]);
        }

        const attachedFiles = [...form.querySelectorAll('input[type=file]')]
            .filter(input => !input.disabled && input.files.length > 0)
            .map(input => {
                const label = form.querySelector(`label[for="${input.id}"]`)?.textContent?.trim() || input.name;
                return `${label}: ${input.files[0].name}`;
            });

        summaryBox.replaceChildren();
        const ul = document.createElement('ul');
        ul.style.cssText = 'margin:0;padding-inline-start:1.25rem;display:grid;gap:.35rem;';
        items.forEach(([k, v]) => {
            const li = document.createElement('li');
            const strong = document.createElement('strong');
            strong.textContent = `${k}: `;
            li.append(strong, document.createTextNode(v));
            ul.appendChild(li);
        });
        const liFiles = document.createElement('li');
        const strongFiles = document.createElement('strong');
        strongFiles.textContent = `المرفقات المحددة (${attachedFiles.length}): `;
        liFiles.append(strongFiles, document.createTextNode(attachedFiles.length ? attachedFiles.join(' ، ') : 'لم يتم تحديد مرفقات بعد'));
        ul.appendChild(liFiles);
        summaryBox.appendChild(ul);
    }

    type.addEventListener('change', syncType);
    governorate.addEventListener('change', syncOffices);
    reasonSelect?.addEventListener('change', syncReasonOther);
    document.getElementById('passport-refresh-summary')?.addEventListener('click', renderSummary);
    form.addEventListener('change', renderSummary);
    syncType();
    syncOffices();
    syncReasonOther();
    renderSummary();

    for (const input of form.querySelectorAll('input[type=file]')) {
        input.addEventListener('change', () => {
            const actions = input.parentElement.querySelector('div');
            const statusEl = actions.querySelector('.passport-file-status');
            const link = actions.querySelector('a');
            if (link.href.startsWith('blob:')) URL.revokeObjectURL(link.href);
            link.removeAttribute('href');
            link.hidden = true;
            const file = input.files[0];
            input.setCustomValidity('');
            if (!file) {
                statusEl.textContent = 'لم يُرفع بعد';
                return;
            }
            const allowedTypes = input.accept.split(',');
            if ((file.type && !allowedTypes.includes(file.type)) || file.size > 2048 * 1024) {
                statusEl.textContent = 'نوع أو حجم الملف غير مسموح (الحد 2MB)';
                input.setCustomValidity(statusEl.textContent);
                return;
            }
            statusEl.textContent = `جاهز: ${file.name}`;
            link.href = URL.createObjectURL(file);
            link.hidden = false;
        });
    }

    document.getElementById('passport-lookup').addEventListener('click', async () => {
        const body = new FormData();
        for (const key of ['_token','passport_holder_type','national_id','guardian_relationship','minor_national_id','minor_birth_record_number','minor_name','minor_birth_date','minor_birth_place']) {
            if (form.elements[key] && !form.elements[key].disabled && form.elements[key].value) body.append(key, form.elements[key].value);
        }
        const button = document.getElementById('passport-lookup');
        button.disabled = true;
        result.textContent = 'جارٍ التحقق…';
        civilBox.hidden = true;
        try {
            const response = await fetch(form.dataset.lookupUrl, {method: 'POST', headers: {Accept: 'application/json'}, body});
            const data = await response.json();
            if (!response.ok) {
                result.textContent = Object.values(data.errors ?? {}).flat().join(' ') || 'تعذر التحقق من السجل.';
            } else if (data.requires_guardianship_proof) {
                result.textContent = 'تم التحقق المبدئي؛ يتطلب إرفاق مستند إثبات الولاية أو صلة القرابة عند الإرسال.';
            } else {
                const holder = data.holder || {};
                result.textContent = `تم التحقق: ${holder.name ?? ''} — ${holder.birth_date ?? ''} — ${holder.birth_place ?? ''}`;
                civilDl.replaceChildren();
                const fields = [
                    ['الاسم الكامل', holder.name],
                    ['الرقم الوطني', holder.national_id || 'قيد ميلاد: ' + (holder.birth_record_number || 'غير مسجل')],
                    ['الجنس', holder.gender],
                    ['الجنسية', holder.nationality],
                    ['تاريخ الميلاد', holder.birth_date],
                    ['مكان الميلاد', holder.birth_place],
                    ['حالة البطاقة', holder.card_status_label || holder.card_status],
                ];
                fields.forEach(([label, val]) => {
                    const div = document.createElement('div');
                    const dt = document.createElement('dt');
                    dt.style.fontWeight = 'bold';
                    dt.textContent = label;
                    const dd = document.createElement('dd');
                    dd.style.margin = '0';
                    dd.textContent = val || 'غير مسجل';
                    div.append(dt, dd);
                    civilDl.appendChild(div);
                });
                civilBox.hidden = false;
            }
        } catch {
            result.textContent = 'تعذر الاتصال بالسجل المدني المحاكى.';
        } finally {
            button.disabled = false;
        }
    });
})();
