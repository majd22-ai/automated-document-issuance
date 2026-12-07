@extends('layouts.public')
@section('title', 'إصدار جواز سفر لأول مرة')
@section('content')
<section class="ops-section">
<div class="container" dir="rtl">
    <div class="ops-page-head">
        <h1>إصدار جواز سفر لأول مرة</h1>
        <p class="ops-help">خدمة محاكاة تعليمية لإصدار جواز سفر يمني لأول مرة. جميع البيانات المسترجعة من السجل المدني للقراءة فقط ولا تصدر وثيقة سفر حقيقية.</p>
    </div>

    @include('passport.errors')

    @if (!empty($openApplications) && $openApplications->isNotEmpty())
        <div class="card ops-card" style="padding:1.25rem;margin-block:1rem;border-inline-start:4px solid #b45309;background:#fffbeb;">
            <h2 style="margin-top:0;">طلبات إصدار الجواز المفتوحة حالياً</h2>
            <p class="ops-help">لا يمكن تقديم طلب جديد مكرر لنفس صاحب الجواز أثناء وجود طلب مفتوح:</p>
            <ul>
                @foreach ($openApplications as $open)
                    <li>
                        طلب رقم <bdi><strong>{{ $open->application_number }}</strong></bdi>
                        — {{ $open->holderName() }}
                        — الحالة: <strong>{{ $open->statusLabel() }}</strong>
                        — المكتب: {{ $open->office?->name }}
                        <a class="btn btn-outline" style="padding:.25rem .65rem;margin-inline-start:.5rem;" href="{{ route('citizen.passport.show', $open) }}">الانتقال إلى تفاصيل الطلب</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errors->has('national_id'))
        <p><a class="btn btn-outline" href="{{ route('citizen.applications.index') }}">عرض طلباتي</a></p>
    @endif

    <form id="passport-intake" method="post" enctype="multipart/form-data" action="{{ route('citizen.passport.submit') }}">
        @csrf

        <fieldset class="card ops-card" style="padding:1.5rem;margin-block:1rem;">
            <legend><strong>1. تحديد صاحب الجواز والتحقق من السجل المدني</strong></legend>
            <div class="ops-grid">
                <div>
                    <label for="passport-holder-type">هل الطلب لك أم لقاصر أنت ولي أمره؟</label>
                    <select class="form-control" name="passport_holder_type" id="passport-holder-type">
                        @foreach (\App\Models\PassportApplication::HOLDER_TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('passport_holder_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="passport-national-id">الرقم الوطني لمقدّم الطلب (حساب المواطن / ولي الأمر)</label>
                    <input class="form-control" id="passport-national-id" name="national_id" value="{{ old('national_id', auth()->user()->nationalIdentity()) }}" required>
                </div>
            </div>

            <fieldset id="passport-minor" style="margin-top:1rem;padding:1rem;border:1px solid #cbd5e1;border-radius:8px;">
                <legend><strong>بيانات ولي الأمر والقاصر</strong></legend>
                <div class="ops-grid">
                    <div>
                        <label>صلة القرابة بالقاصر</label>
                        <select class="form-control" name="guardian_relationship">
                            <option value="">اختر الصلة</option>
                            @foreach (\App\Models\PassportApplication::GUARDIAN_RELATIONSHIPS as $key => $label)
                                <option value="{{ $key }}" @selected(old('guardian_relationship') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label>رقم هاتف ولي الأمر</label>
                        <input class="form-control" name="guardian_phone" value="{{ old('guardian_phone', auth()->user()->phone) }}">
                    </div>
                    <div>
                        <label>الرقم الوطني للقاصر (إن وجد)</label>
                        <input class="form-control" name="minor_national_id" value="{{ old('minor_national_id') }}">
                    </div>
                    <div>
                        <label>رقم قيد الميلاد (في السجل المحاكى)</label>
                        <input class="form-control" name="minor_birth_record_number" value="{{ old('minor_birth_record_number') }}">
                    </div>
                    <div>
                        <label>الاسم الرباعي للقاصر</label>
                        <input class="form-control" name="minor_name" value="{{ old('minor_name') }}">
                    </div>
                    <div>
                        <label>تاريخ ميلاد القاصر</label>
                        <input class="form-control" type="date" name="minor_birth_date" value="{{ old('minor_birth_date') }}">
                    </div>
                    <div>
                        <label>مكان ميلاد القاصر</label>
                        <input class="form-control" name="minor_birth_place" value="{{ old('minor_birth_place') }}">
                    </div>
                    <div>
                        <label>رقم شهادة الميلاد</label>
                        <input class="form-control" name="minor_birth_cert_number" value="{{ old('minor_birth_cert_number') }}">
                    </div>
                    <div>
                        <label>تاريخ إصدار شهادة الميلاد</label>
                        <input class="form-control" type="date" name="minor_birth_cert_issued_at" value="{{ old('minor_birth_cert_issued_at') }}">
                    </div>
                    <div>
                        <label>جهة إصدار شهادة الميلاد</label>
                        <input class="form-control" name="minor_birth_cert_issuer" value="{{ old('minor_birth_cert_issuer') }}">
                    </div>
                </div>
            </fieldset>

            <div style="margin-top:1rem;">
                <button type="button" class="btn btn-secondary" id="passport-lookup">تحقق من السجل المدني المحاكى</button>
                <p id="passport-lookup-result" role="status" style="margin-top:.6rem;font-weight:600;"></p>
                <div id="passport-civil-preview" class="card" hidden style="padding:1rem;margin-top:.75rem;background:#f8fafc;border:1px solid #cbd5e1;">
                    <h3 style="margin-top:0;">البيانات المسترجعة من السجل المدني (للقراءة فقط)</h3>
                    <dl id="passport-civil-dl" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.5rem 1rem;"></dl>
                    <p class="ops-help" style="margin-bottom:0;">
                        إذا اكتشفت خطأً في البيانات الأساسية المسترجعة، يرجى التوجه إلى
                        <a href="{{ route('services.civil-registry.guide', 'corrections') }}">خدمة تصحيح بيانات السجل المدني</a>
                        ولا يمكن تعديلها من نموذج الجواز.
                    </p>
                </div>
            </div>
        </fieldset>

        <fieldset class="card ops-card" style="padding:1.5rem;margin-block:1rem;">
            <legend><strong>2. مكتب الجوازات والبيانات الإضافية والتواصل</strong></legend>
            <div class="ops-grid">
                <div>
                    <label for="passport-governorate">محافظة مكتب الجوازات</label>
                    <select class="form-control" name="governorate_id" id="passport-governorate" required>
                        <option value="">اختر المحافظة</option>
                        @foreach ($governorates as $governorate)
                            <option value="{{ $governorate->id }}" @selected(old('governorate_id') == $governorate->id)>{{ $governorate->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="passport-office">مكتب الجوازات (المفعّلة والمستقبلة للطلبات الجديدة فقط)</label>
                    <select class="form-control" name="office_id" id="passport-office" required>
                        <option value="">اختر المكتب</option>
                        @foreach ($offices as $office)
                            <option data-governorate="{{ $office->governorate_id }}" value="{{ $office->id }}" @selected(old('office_id') == $office->id)>{{ $office->name }}</option>
                        @endforeach
                    </select>
                </div>
                @foreach (\App\Models\PassportApplication::EDITABLE_FIELDS as $key => $label)
                    @include('passport.field', [
                        'value' => old($key, $key === 'phone' ? auth()->user()->phone : ($key === 'email' ? auth()->user()->email : '')),
                        'required' => in_array($key, ['occupation', 'current_address', 'phone', 'issuance_reason'], true),
                        'toggleReasonOther' => true,
                    ])
                @endforeach
            </div>
        </fieldset>

        <fieldset class="card ops-card" style="padding:1.5rem;margin-block:1rem;">
            <legend><strong>3. المرفقات والمستندات المطلوبة</strong></legend>
            <p class="ops-help">حجم كل ملف حتى 2 ميغابايت. الصورة الشخصية بصيغة JPG أو PNG، وبقية المستندات تسمح أيضًا بصيغة PDF. يمكنك معاينة أي ملف قبل الإرسال.</p>
            <div class="ops-grid">
                @foreach (\App\Models\PassportApplication::DOCUMENT_LABELS as $key => $label)
                    <div class="card" style="padding:.85rem;border:1px solid #e2e8f0;">
                        <label style="display:block;font-weight:600;margin-bottom:.35rem;">{{ $label }}</label>
                        <input type="file" name="files[{{ $key }}]" accept="image/jpeg,image/png{{ $key === 'personal_photo' ? '' : ',application/pdf' }}">
                        <div style="margin-top:.4rem;display:flex;gap:.5rem;align-items:center;">
                            <small class="passport-file-status" style="color:#64748b;">لم يُرفع بعد</small>
                            <a class="btn btn-outline" style="padding:.2rem .55rem;font-size:.82rem;" target="_blank" rel="noopener noreferrer" hidden>معاينة المرفق</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </fieldset>

        <section class="card ops-card" style="padding:1.5rem;margin-block:1rem;background:#f8fafc;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
                <h2 style="margin:0;">4. مراجعة الطلب قبل الإرسال</h2>
                <button type="button" class="btn btn-outline" id="passport-refresh-summary">تحديث ملخص المراجعة</button>
            </div>
            <div id="passport-review-summary" style="margin-top:.75rem;font-size:.95rem;line-height:1.7;">
                أدخل البيانات واختر المكتب ثم اضغط «تحديث ملخص المراجعة» أو راجع الحقول أدناه قبل تأكيد الإرسال.
            </div>
            <label style="display:block;margin-top:1rem;padding:.75rem;background:#fff;border:1px solid #cbd5e1;border-radius:6px;">
                <input type="checkbox" name="declaration" value="1" required>
                أقر بصحة البيانات والمرفقات المقدمة، وأتحمل مسؤولية صحة المعلومات، وأوافق على استكمال أي نواقص يحددها الموظف المختص.
            </label>
            <div style="margin-top:1rem;">
                <button class="btn btn-primary" type="submit">إرسال طلب الجواز</button>
            </div>
        </section>
    </form>
</div>
</section>

<script>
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

    function syncType() {
        minor.hidden = minor.disabled = type.value !== 'minor';
        result.textContent = '';
        civilBox.hidden = true;
    }
    function syncOffices() {
        for (const option of office.querySelectorAll('[data-governorate]')) {
            option.hidden = option.disabled = option.dataset.governorate !== governorate.value;
        }
        if (office.selectedOptions[0]?.disabled) office.value = '';
    }
    function syncReasonOther() {
        if (!reasonSelect || !reasonOtherWrap || !reasonOtherInput) return;
        const isOther = reasonSelect.value === 'other';
        reasonOtherWrap.hidden = !isOther;
        reasonOtherInput.required = isOther;
        if (!isOther) reasonOtherInput.value = '';
    }
    function renderSummary() {
        const items = [
            ['نوع الطلب', type.selectedOptions[0]?.textContent || ''],
            ['الرقم الوطني لمقدّم الطلب', form.elements['national_id']?.value || '—'],
            ['المحافظة', governorate.selectedOptions[0]?.textContent || '—'],
            ['مكتب الجوازات', office.selectedOptions[0]?.textContent || '—'],
            ['المهنة', form.elements['occupation']?.value || '—'],
            ['العنوان', form.elements['current_address']?.value || '—'],
            ['رقم الهاتف الأساسي', form.elements['phone']?.value || '—'],
            ['سبب الإصدار', reasonSelect?.selectedOptions[0]?.textContent || '—'],
        ];
        const attached = [...form.querySelectorAll('input[type=file]')].filter(i => i.files.length > 0).length;
        summaryBox.replaceChildren();
        const ul = document.createElement('ul');
        items.forEach(([k, v]) => {
            const li = document.createElement('li');
            li.textContent = `${k}: ${v}`;
            ul.appendChild(li);
        });
        const liFiles = document.createElement('li');
        liFiles.textContent = `عدد المرفقات المختارة: ${attached}`;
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

    for (const input of form.querySelectorAll('input[type=file]')) {
        input.addEventListener('change', () => {
            const actions = input.parentElement.querySelector('div');
            const statusEl = actions.querySelector('.passport-file-status');
            const link = actions.querySelector('a');
            if (link.href.startsWith('blob:')) URL.revokeObjectURL(link.href);
            link.removeAttribute('href');
            link.hidden = true;
            const file = input.files[0];
            if (!file) {
                statusEl.textContent = 'لم يُرفع بعد';
                return;
            }
            if (!['image/jpeg', 'image/png', 'application/pdf'].includes(file.type) || file.size > 2048 * 1024) {
                statusEl.textContent = 'نوع أو حجم الملف غير مسموح (الحد 2MB)';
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
            const response = await fetch(@json(route('citizen.passport.lookup')), {method: 'POST', headers: {Accept: 'application/json'}, body});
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
</script>
@endsection
