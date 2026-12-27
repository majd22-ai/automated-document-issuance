@php($values = old('data', $editPayload['data'] ?? $draft->payload['data'] ?? []))
@php($values = is_array($values) ? $values : [])
@php($parentSnapshots = $draft->payload['parent_snapshots'] ?? [])
@php($parentSnapshots = is_array($parentSnapshots) ? $parentSnapshots : [])
@push('scripts')
<script src="{{ asset('js/birth-certificate-parents.js') }}?v={{ filemtime(public_path('js/birth-certificate-parents.js')) }}" defer></script>
@endpush
<section class="identity-panel" data-request-step data-bc-report-gate>
<h2>بلاغ الولادة</h2>
<p>الخدمة متاحة لأحد أفراد الأسرة البالغين الحاملين لبطاقة شخصية نشطة (<strong>الأب، الأم، الأخ، أو الأخت</strong>). حدد أولًا هل يوجد بلاغ مولود مسبق:</p>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:.75rem;margin-block:.75rem 1rem;">
    <label style="display:flex;align-items:flex-start;gap:.6rem;padding:.9rem 1rem;border:1.5px solid #cbd5e1;border-radius:10px;background:#fff;cursor:pointer;">
        <input type="radio" name="bc_has_report" value="yes" checked data-bc-report-choice>
        <span>
            <strong>نعم، يوجد بلاغ ولادة مسبق</strong><br>
            <small style="color:#475569;">بلّغ الأب سابقًا ولديك صورة البلاغ لإرفاقها ومتابعة بقية البيانات.</small>
        </span>
    </label>
    <label style="display:flex;align-items:flex-start;gap:.6rem;padding:.9rem 1rem;border:1.5px solid #cbd5e1;border-radius:10px;background:#fff;cursor:pointer;">
        <input type="radio" name="bc_has_report" value="no" data-bc-report-choice>
        <span>
            <strong>لا، لا يوجد بلاغ ولادة</strong><br>
            <small style="color:#475569;">أصدر بلاغ مولود جديد أولًا (محاكاة) ليظهر لك نموذج البلاغ ورقمه ثم أكمل بقية الحقول.</small>
        </span>
    </label>
</div>

<div data-bc-report-existing style="padding:.75rem 1rem;border-radius:8px;background:#edf9fc;border:1px solid #b8e4ef;color:#0b6b82;">
    ممتاز — أكمل بيانات المولود والوالدين أدناه، ثم أرفق <strong>صورة بلاغ المولود</strong> مباشرةً في خطوة «إشعار واقعة الميلاد».
</div>

<div data-bc-report-creator hidden style="border:1.5px solid var(--primary-gold,#d9b83f);border-radius:10px;padding:1rem;background:#fffdf5;margin-top:.75rem;">
    <h3 style="margin-top:0;font-size:1.05rem;">بلاغ عن مولود جديد (محاكاة)</h3>
    <p style="margin-top:0;font-size:.9rem;color:#475569;">أدخل بيانات المولود لإصدار صورة/نموذج بلاغ الولادة التجريبي قبل المتابعة.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.75rem;">
        <div>
            <label class="form-label" for="bc-rep-child-name">اسم المولود</label>
            <input class="form-control" id="bc-rep-child-name" type="text" maxlength="200" placeholder="الاسم الكامل للمولود">
        </div>
        <div>
            <label class="form-label" for="bc-rep-child-gender">جنس المولود</label>
            <select class="form-control" id="bc-rep-child-gender">
                <option value="ذكر">ذكر</option>
                <option value="أنثى">أنثى</option>
            </select>
        </div>
        <div>
            <label class="form-label" for="bc-rep-birth-date">تاريخ الميلاد</label>
            <input class="form-control" id="bc-rep-birth-date" type="date" max="{{ now()->toDateString() }}">
        </div>
        <div>
            <label class="form-label" for="bc-rep-birth-place">مكان الميلاد</label>
            <input class="form-control" id="bc-rep-birth-place" type="text" maxlength="200" placeholder="صنعاء">
        </div>
        <div>
            <label class="form-label" for="bc-rep-hospital">المستشفى أو المركز (اختياري)</label>
            <input class="form-control" id="bc-rep-hospital" type="text" maxlength="200" placeholder="مستشفى السبعين النموذجي">
        </div>
    </div>
    <p class="alert alert-danger" role="alert" data-bc-report-error hidden style="margin-block:.75rem 0;"></p>
    <div style="margin-top:.75rem;">
        <button type="button" class="btn btn-primary" data-bc-report-generate>إصدار بلاغ المولود</button>
    </div>

    <div data-bc-report-preview hidden style="margin-top:1rem;padding:1.25rem;border:2px solid #0b6b82;border-radius:10px;background:#fff;">
        <div style="text-align:center;border-bottom:1.5px solid #0b6b82;padding-bottom:.6rem;margin-bottom:.75rem;">
            <strong style="font-size:1.1rem;color:#0b6b82;">بلاغ ولادة — نموذج تجريبي</strong><br>
            <small style="color:#64748b;">رقم البلاغ: <bdi dir="ltr" data-bc-rp="number">—</bdi> · تاريخ الإصدار: <bdi dir="ltr" data-bc-rp="issued_at">—</bdi></small>
        </div>
        <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.5rem 1rem;margin:0 0 1rem;">
            <div><dt><strong>اسم المولود</strong></dt><dd style="margin:0;" data-bc-rp="child_name">—</dd></div>
            <div><dt><strong>الجنس</strong></dt><dd style="margin:0;" data-bc-rp="child_gender">—</dd></div>
            <div><dt><strong>تاريخ الميلاد</strong></dt><dd style="margin:0;" dir="ltr" data-bc-rp="birth_date">—</dd></div>
            <div><dt><strong>مكان الميلاد</strong></dt><dd style="margin:0;" data-bc-rp="birth_place">—</dd></div>
            <div><dt><strong>المستشفى/المركز</strong></dt><dd style="margin:0;" data-bc-rp="hospital">—</dd></div>
            <div><dt><strong>المُبلِّغ</strong></dt><dd style="margin:0;">{{ auth()->user()->name }}</dd></div>
        </dl>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary" data-bc-report-apply>استخدام البلاغ وتعبئة بقية الحقول تلقائيًا</button>
            <button type="button" class="btn btn-outline" data-bc-report-print>طباعة / حفظ صورة البلاغ</button>
        </div>
    </div>
</div>
</section>

<section class="identity-panel" data-request-step>
<h2>بيانات المولود</h2>
<p>الحقول ذات العلامة (*) مطلوبة. لا يُعد الحفظ مسودة تقديمًا للطلب.</p>
<div class="form-group">
    <label class="form-label" for="request-child_name">اسم المولود كاملًا *</label>
    <input class="form-control" id="request-child_name" name="data[child_name]" maxlength="200" value="{{ $values['child_name'] ?? '' }}" required>
</div>
<div class="form-group">
    <label class="form-label" for="request-child_gender">جنس المولود *</label>
    <select class="form-control" id="request-child_gender" name="data[child_gender]" required>
        <option value="">اختر</option>
        <option value="ذكر" @selected(($values['child_gender'] ?? '') === 'ذكر')>ذكر</option>
        <option value="أنثى" @selected(($values['child_gender'] ?? '') === 'أنثى')>أنثى</option>
    </select>
</div>
<div class="form-group">
    <label class="form-label" for="request-birth_date">تاريخ الميلاد *</label>
    <input class="form-control" id="request-birth_date" name="data[birth_date]" type="date" value="{{ $values['birth_date'] ?? '' }}" required>
</div>
<div class="form-group">
    <label class="form-label" for="request-birth_place">مكان الميلاد *</label>
    <input class="form-control" id="request-birth_place" name="data[birth_place]" type="text" maxlength="200" value="{{ $values['birth_place'] ?? '' }}" required>
</div>
</section>

<section class="identity-panel" data-request-step data-bc-parent-lookup-root data-lookup-url="{{ route('citizen.birth-certificates.lookup-parent') }}">
<h2>الوالدان وقيد الميلاد</h2>

@foreach(['father' => 'الأب', 'mother' => 'الأم'] as $role => $roleLabel)
    @php($snap = $parentSnapshots[$role] ?? null)
    <div style="border:1px solid var(--border-light,#e2e7eb);border-radius:8px;padding:1rem;margin-block:0 1rem;background:#fff;">
        <h3 style="margin-top:0;font-size:1rem;">بيانات {{ $roleLabel }}</h3>
        <div class="form-group" style="display:flex;gap:.5rem;align-items:flex-end;flex-wrap:wrap;">
            <div style="flex:1 1 220px;">
                <label class="form-label" for="request-{{ $role }}_national_id">الرقم الوطني لـ{{ $roleLabel }} *</label>
                <input class="form-control" id="request-{{ $role }}_national_id" name="data[{{ $role }}_national_id]" type="text" dir="ltr" maxlength="50" value="{{ $values[$role.'_national_id'] ?? '' }}" required>
            </div>
            <button type="button" class="btn btn-outline" data-bc-verify="{{ $role }}">تحقق</button>
        </div>

        <p class="alert alert-danger" role="alert" data-bc-error="{{ $role }}" hidden style="margin-block:.5rem;"></p>

        <div class="form-group">
            <label class="form-label" for="request-{{ $role }}_name">اسم {{ $roleLabel }} كاملًا (يُسترجع تلقائيًا) *</label>
            <input class="form-control" id="request-{{ $role }}_name" name="data[{{ $role }}_name]" type="text" maxlength="200" value="{{ $snap['name'] ?? ($values[$role.'_name'] ?? '') }}" readonly required>
        </div>

        <dl data-bc-result="{{ $role }}" @if(!$snap) hidden @endif style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.5rem 1rem;background:#f8fafc;border:1px solid #cbd5e1;border-radius:6px;padding:.75rem 1rem;margin:.5rem 0 0;">
            <div><dt><strong>الاسم الكامل</strong></dt><dd style="margin:0;" data-bc-field="name">{{ $snap['name'] ?? '' }}</dd></div>
            <div><dt><strong>الرقم الوطني</strong></dt><dd style="margin:0;" dir="ltr" data-bc-field="national_id">{{ $snap['national_id'] ?? '' }}</dd></div>
            <div><dt><strong>تاريخ الميلاد</strong></dt><dd style="margin:0;" dir="ltr" data-bc-field="birth_date">{{ $snap['birth_date'] ?? '' }}</dd></div>
            <div><dt><strong>مكان الميلاد</strong></dt><dd style="margin:0;" data-bc-field="birth_place">{{ $snap['birth_place'] ?? '' }}</dd></div>
            <div><dt><strong>الجنسية</strong></dt><dd style="margin:0;" data-bc-field="nationality">{{ $snap['nationality'] ?? '' }}</dd></div>
        </dl>
    </div>
@endforeach

    <div style="border:1px solid var(--border-light,#e2e7eb);border-radius:8px;padding:1rem;margin-block:0 1rem;background:#f8fafc;"
         data-bc-rep-root
         data-rep-lookup-url="{{ route('citizen.birth-certificates.lookup-representative') }}">
        <h3 style="margin-top:0;font-size:1rem;">المصادقة الرقمية لأحد أفراد الأسرة (بديل عن مرفق الهوية)</h3>
        <p style="margin-top:0;font-size:.9rem;color:#475569;">أدخل صلة القرابة والرقم الوطني ورقم الجوال المسجل في السجل المدني؛ يتحقق النظام من وجود سجل مكتمل وبطاقة نشطة ومطابقة رقم الجوال.</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.6rem;align-items:end;">
            <div>
                <label class="form-label" for="bc-rep-role">صلة القرابة</label>
                <select class="form-control" id="bc-rep-role">
                    <option value="father">أب</option>
                    <option value="mother">أم</option>
                    <option value="brother">أخ (بالغ 18+)</option>
                    <option value="sister">أخت (بالغة 18+)</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="bc-rep-national-id">الرقم الوطني</label>
                <input class="form-control" id="bc-rep-national-id" type="text" dir="ltr" maxlength="50" placeholder="99020000001">
            </div>
            <div>
                <label class="form-label" for="bc-rep-phone">رقم الجوال المسجل</label>
                <input class="form-control" id="bc-rep-phone" type="text" dir="ltr" maxlength="20" placeholder="7771000015">
            </div>
            <div>
                <button type="button" class="btn btn-primary" data-bc-rep-verify>مصادقة وتحقق</button>
            </div>
        </div>
        <p class="alert alert-danger" role="alert" data-bc-rep-error hidden style="margin-block:.5rem 0;"></p>
        <p class="alert alert-success" role="status" data-bc-rep-status hidden style="margin-block:.5rem 0;"></p>
    </div>

<div class="form-group">
    <label class="form-label" for="request-birth_record_number">رقم واقعة الميلاد *</label>
    <input class="form-control" id="request-birth_record_number" name="data[birth_record_number]" type="text" maxlength="100" value="{{ $values['birth_record_number'] ?? '' }}" required>
</div>
<div class="form-group">
    <label class="form-label" for="request-hospital_name">المستشفى أو المركز الصحي (اختياري)</label>
    <input class="form-control" id="request-hospital_name" name="data[hospital_name]" type="text" maxlength="200" value="{{ $values['hospital_name'] ?? '' }}">
</div>
<div class="form-group">
    <label class="form-label" for="request-birth_record_date">تاريخ تسجيل واقعة الميلاد (اختياري)</label>
    <input class="form-control" id="request-birth_record_date" name="data[birth_record_date]" type="date" value="{{ $values['birth_record_date'] ?? '' }}">
</div>
</section>

@php($savedWitness = isset($draft) && $draft->id ? \App\Models\BirthCertificateWitness::where('birth_certificate_draft_id', $draft->id)->where('user_id', auth()->id())->where('position', 1)->first() : null)
<section class="identity-panel" data-request-step data-bc-witness-root
         data-witness-lookup-url="{{ route('citizen.birth-certificates.lookup-witness') }}"
         data-witness-store-url="{{ route('citizen.birth-certificates.witnesses.store') }}">
    <h2>بيانات الشاهد والتحقق منه</h2>
    <p>أدخل الرقم الوطني للشاهد ثم اضغط «تحقق»، وبعد ظهور البيانات الرسمية أرفق صورة الشاهد (سيلفي) واضغط «حفظ بيانات الشاهد والصورة». البيانات المسترجعة للقراءة فقط.</p>

    <div class="form-group" style="display:flex;gap:.5rem;align-items:flex-end;flex-wrap:wrap;">
        <div style="flex:1 1 220px;">
            <label class="form-label" for="bc-witness-national-id">الرقم الوطني للشاهد *</label>
            <input class="form-control" id="bc-witness-national-id" type="text" dir="ltr" maxlength="50" value="{{ $savedWitness?->national_id ?? '' }}" placeholder="أدخل الرقم الوطني للشاهد">
        </div>
        <button type="button" class="btn btn-outline" data-bc-witness-verify>تحقق</button>
    </div>

    <p class="alert alert-danger" role="alert" data-bc-witness-error hidden style="margin-block:.5rem;"></p>
    <p class="alert alert-success" role="status" data-bc-witness-status @if(!$savedWitness) hidden @endif style="margin-block:.5rem;">
        @if($savedWitness)تم حفظ بيانات الشاهد وصورته بنجاح: {{ $savedWitness->name }}@endif
    </p>

    <dl data-bc-witness-result @if(!$savedWitness) hidden @endif style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.5rem 1rem;background:#f8fafc;border:1px solid #cbd5e1;border-radius:6px;padding:.75rem 1rem;margin:.5rem 0 1rem;">
        <div><dt><strong>الاسم الكامل</strong></dt><dd style="margin:0;" data-bc-w-field="name">{{ $savedWitness?->name ?? '' }}</dd></div>
        <div><dt><strong>الرقم الوطني</strong></dt><dd style="margin:0;" dir="ltr" data-bc-w-field="national_id">{{ $savedWitness?->national_id ?? '' }}</dd></div>
        <div><dt><strong>نوع الوثيقة</strong></dt><dd style="margin:0;" data-bc-w-field="document_type">{{ $savedWitness?->document_type ?? '' }}</dd></div>
        <div><dt><strong>رقم الوثيقة</strong></dt><dd style="margin:0;" dir="ltr" data-bc-w-field="document_number">{{ $savedWitness?->document_number ?? '' }}</dd></div>
        <div><dt><strong>مكان الإصدار</strong></dt><dd style="margin:0;" data-bc-w-field="issued_place">{{ $savedWitness?->issued_place ?? '' }}</dd></div>
        <div><dt><strong>تاريخ الإصدار</strong></dt><dd style="margin:0;" dir="ltr" data-bc-w-field="issued_at">{{ $savedWitness?->issued_at?->format('Y-m-d') ?? '' }}</dd></div>
    </dl>

    <div class="form-group">
        <label class="form-label" for="bc-witness-selfie">صورة الشاهد الشخصية (سيلفي — JPG أو PNG حتى 2 ميجابايت) *</label>
        <input class="form-control" id="bc-witness-selfie" type="file" accept="image/jpeg,image/png">
    </div>

    <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;">
        <button type="button" class="btn btn-outline" data-bc-witness-save>حفظ بيانات الشاهد والصورة</button>
        @if($savedWitness)
            <a class="btn btn-outline" href="{{ route('citizen.birth-certificates.witnesses.selfie', $savedWitness) }}" target="_blank" rel="noopener">معاينة صورة الشاهد المحفوظة</a>
        @endif
    </div>
</section>
