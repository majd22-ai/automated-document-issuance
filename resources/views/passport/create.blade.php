@extends('layouts.public')
@section('title', 'إصدار جواز سفر لأول مرة')
@include('components.request-wizard-assets')
@push('scripts')
<script src="{{ asset('js/passport-intake.js') }}?v={{ filemtime(public_path('js/passport-intake.js')) }}" defer></script>
@endpush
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

    <form id="passport-intake" method="post" enctype="multipart/form-data" action="{{ route('citizen.passport.submit') }}"
          data-request-wizard data-lookup-url="{{ route('citizen.passport.lookup') }}">
        @csrf
        @include('components.request-wizard-progress', ['steps' => ['صاحب الجواز', 'المكتب والتواصل', 'المرفقات', 'المراجعة والإرسال']])

        <fieldset data-request-step class="card ops-card" style="padding:1.5rem;margin-block:1rem;">
            <legend><strong>تحديد صاحب الجواز والتحقق من السجل المدني</strong></legend>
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
                        <label for="passport-guardian-relationship">صلة القرابة بالقاصر</label>
                        <select class="form-control" id="passport-guardian-relationship" name="guardian_relationship">
                            <option value="">اختر الصلة</option>
                            @foreach (\App\Models\PassportApplication::GUARDIAN_RELATIONSHIPS as $key => $label)
                                <option value="{{ $key }}" @selected(old('guardian_relationship') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="passport-guardian-phone">رقم هاتف ولي الأمر</label>
                        <input class="form-control" id="passport-guardian-phone" name="guardian_phone" value="{{ old('guardian_phone', auth()->user()->phone) }}">
                    </div>
                    <div>
                        <label for="passport-minor-national-id">الرقم الوطني للقاصر (إن وجد)</label>
                        <input class="form-control" id="passport-minor-national-id" name="minor_national_id" value="{{ old('minor_national_id') }}">
                    </div>
                    <div>
                        <label for="passport-minor-birth-record-number">رقم قيد الميلاد (في السجل المحاكى)</label>
                        <input class="form-control" id="passport-minor-birth-record-number" name="minor_birth_record_number" value="{{ old('minor_birth_record_number') }}">
                    </div>
                    <div>
                        <label for="passport-minor-name">الاسم الرباعي للقاصر</label>
                        <input class="form-control" id="passport-minor-name" name="minor_name" value="{{ old('minor_name') }}">
                    </div>
                    <div>
                        <label for="passport-minor-birth-date">تاريخ ميلاد القاصر</label>
                        <input class="form-control" type="date" id="passport-minor-birth-date" name="minor_birth_date" value="{{ old('minor_birth_date') }}">
                    </div>
                    <div>
                        <label for="passport-minor-birth-place">مكان ميلاد القاصر</label>
                        <input class="form-control" id="passport-minor-birth-place" name="minor_birth_place" value="{{ old('minor_birth_place') }}">
                    </div>
                    <div>
                        <label for="passport-minor-birth-cert-number">رقم شهادة الميلاد</label>
                        <input class="form-control" id="passport-minor-birth-cert-number" name="minor_birth_cert_number" value="{{ old('minor_birth_cert_number') }}">
                    </div>
                    <div>
                        <label for="passport-minor-birth-cert-issued-at">تاريخ إصدار شهادة الميلاد</label>
                        <input class="form-control" type="date" id="passport-minor-birth-cert-issued-at" name="minor_birth_cert_issued_at" value="{{ old('minor_birth_cert_issued_at') }}">
                    </div>
                    <div>
                        <label for="passport-minor-birth-cert-issuer">جهة إصدار شهادة الميلاد</label>
                        <input class="form-control" id="passport-minor-birth-cert-issuer" name="minor_birth_cert_issuer" value="{{ old('minor_birth_cert_issuer') }}">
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

        <fieldset data-request-step class="card ops-card" style="padding:1.5rem;margin-block:1rem;">
            <legend><strong>مكتب الجوازات والبيانات الإضافية والتواصل</strong></legend>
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

        <fieldset data-request-step class="card ops-card" style="padding:1.5rem;margin-block:1rem;">
            <legend><strong>المرفقات والمستندات المطلوبة</strong></legend>
            <p class="ops-help">حجم كل ملف حتى 2 ميغابايت. الصورة الشخصية بصيغة JPG أو PNG، وبقية المستندات تسمح أيضًا بصيغة PDF. يمكنك معاينة أي ملف قبل الإرسال.</p>
            @if($errors->any())
                <p class="ops-help">أعد اختيار المرفقات عند استكمال الطلب بعد تصحيح الأخطاء.</p>
            @endif
            <div class="ops-grid">
                @foreach (\App\Models\PassportApplication::DOCUMENT_LABELS as $key => $label)
                    <div class="card" @if(in_array($key, ['birth_certificate', 'guardianship_proof', 'guardian_id_front', 'guardian_id_back'], true)) data-minor-doc="1" @endif style="padding:.85rem;border:1px solid #e2e8f0;">
                        <label for="passport-file-{{ $key }}" style="display:block;font-weight:600;margin-bottom:.35rem;">{{ $label }}</label>
                        <input type="file" id="passport-file-{{ $key }}" name="files[{{ $key }}]" accept="image/jpeg,image/png{{ $key === 'personal_photo' ? '' : ',application/pdf' }}">
                        <div style="margin-top:.4rem;display:flex;gap:.5rem;align-items:center;">
                            <small class="passport-file-status" style="color:#64748b;">لم يُرفع بعد</small>
                            <a class="btn btn-outline" style="padding:.2rem .55rem;font-size:.82rem;" target="_blank" rel="noopener noreferrer" hidden>معاينة المرفق</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </fieldset>

        <section data-request-step class="card ops-card" style="padding:1.5rem;margin-block:1rem;background:#f8fafc;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
                <h2 style="margin:0;">مراجعة الطلب قبل الإرسال</h2>
                <button type="button" class="btn btn-outline" id="passport-refresh-summary">تحديث ملخص المراجعة</button>
            </div>
            <div id="passport-review-summary" style="margin-top:.75rem;font-size:.95rem;line-height:1.7;">
                أدخل البيانات واختر المكتب ثم اضغط «تحديث ملخص المراجعة» أو راجع بيانات الخطوات السابقة قبل تأكيد الإرسال.
            </div>
            <label style="display:block;margin-top:1rem;padding:.75rem;background:#fff;border:1px solid #cbd5e1;border-radius:6px;">
                <input type="checkbox" name="declaration" value="1" required>
                أقر بصحة البيانات والمرفقات المقدمة، وأتحمل مسؤولية صحة المعلومات، وأوافق على استكمال أي نواقص يحددها الموظف المختص.
            </label>
        </section>
        @include('components.request-wizard-controls')
        <button class="btn btn-primary" type="submit" data-request-final>إرسال طلب الجواز</button>
    </form>
</div>
</section>

@endsection
