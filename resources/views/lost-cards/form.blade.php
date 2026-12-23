@extends('layouts.public')
@section('title', 'استمارة إصدار بدل فاقد للبطاقة الشخصية')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/identity-card-wizard.css') }}?v={{ filemtime(public_path('css/identity-card-wizard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/lost-cards.css') }}?v={{ filemtime(public_path('css/lost-cards.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/identity-card-wizard.js') }}?v={{ filemtime(public_path('js/identity-card-wizard.js')) }}" defer></script>
<script src="{{ asset('js/lost-cards.js') }}?v={{ filemtime(public_path('js/lost-cards.js')) }}" defer></script>
@endpush
@section('content')
@php
    $steps = [
        1 => ['title' => 'التحقق ومصادقة الجوال', 'desc' => 'أدخل الاسم الرباعي ورقم الجوال للمطابقة مع السجل المدني والتحقق برمز SMS.'],
        2 => ['title' => 'البيانات الأساسية والرقم الوطني', 'desc' => 'تحقق من بياناتك الأساسية المسترجعة من السجل المدني ورقم البلاغ المرتبط.'],
        3 => ['title' => 'إرفاق الصورة الشخصية', 'desc' => 'ارفع صورة شخصية حديثة مطابقة للمواصفات المعتمدة.'],
        4 => ['title' => $form->submitted_at && ! $form->correctionIsOpen() ? 'تأكيد تقديم الطلب' : 'المراجعة النهائية والإرسال', 'desc' => 'راجع جميع البيانات والصورة وأكد إرسال طلب بدل الفاقد.'],
    ];
    $completion = (int) round(min(4, max(1, $step)) / count($steps) * 100);
    $submittedComplete = $form->submitted_at && ! $form->correctionIsOpen();
@endphp
<section class="section identity-wizard" dir="rtl"><div class="container lost-card-page">
    <a href="{{ route('citizen.lost-cards.show', $case) }}">العودة إلى ملف بلاغ الفقدان</a>
    <div class="identity-heading">
        <div>
            <h1>استمارة طلب بطاقة شخصية بدل فاقد</h1>
            <p>رقم البلاغ المرتبط: <strong dir="ltr"><bdi>{{ $case->reference }}</bdi></strong> · مرجع الاستمارة: <b dir="ltr">{{ $form->reference }}</b> · {{ $form->statusLabel() }}</p>
        </div>
        <p>الخطوة {{ $step }} من {{ count($steps) }}</p>
    </div>

    <nav aria-label="مراحل طلب بدل الفاقد">
        <ol class="identity-progress lost-card-progress">
            @foreach($steps as $number => $info)
                <li class="{{ $number === $step ? 'is-current' : '' }}" @if($number === $step) aria-current="step" @endif>
                    <span>{{ $number }}</span>{{ $info['title'] }}
                </li>
            @endforeach
        </ol>
    </nav>
    <label for="lost-completion">نسبة تقدم الاستمارة: {{ $completion }}٪</label>
    <progress id="lost-completion" max="100" value="{{ $completion }}">{{ $completion }}٪</progress>

    @if(session('status') || session('success'))
        <p class="identity-notice" role="status">{{ session('status') ?? session('success') }}</p>
    @endif
    @if($errors->any())
        <div class="identity-error" role="alert">
            <h3>تعذر المتابعة</h3>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if($form->correctionIsOpen())
        <p class="identity-notice">مطلوب استكمال أو تصحيح الطلب (النسخة {{ $form->revision }}): {{ $form->correction_reason }}</p>
    @endif

    <h2>{{ $steps[$step]['title'] }}</h2>
    <p>{{ $steps[$step]['desc'] }}</p>

    @if($step === 4 && $submittedComplete)
        <article class="identity-panel">
            <div class="identity-notice" role="status">
                <h3>تم تقديم طلب بدل الفاقد بنجاح</h3>
                <p>رقم متابعة الطلب: <strong dir="ltr"><bdi>{{ $form->application?->reference ?? $form->reference }}</bdi></strong></p>
                <p>رقم بلاغ الفقدان المرتبط: <strong dir="ltr"><bdi>{{ $case->reference }}</bdi></strong></p>
                <p>حالة الطلب الحالية: <strong>{{ $form->application?->detailedStatus()['label'] ?? $form->statusLabel() }}</strong></p>
            </div>
            <div class="identity-actions">
                <a class="btn btn-primary" href="{{ route('citizen.applications.show', $form->citizen_service_request_id) }}">متابعة حالة الطلب</a>
                @if($form->application && in_array($form->application->status, ['accepted', 'approved', 'processing', 'completed'], true)
                    && app(\App\Services\Identity\IdentityJourney::class)->paid($form->application)
                    && $form->application->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])->exists())
                    <a class="btn btn-outline" href="{{ route('citizen.identity-renewal.pickup-form', $form) }}">استلام النموذج الإلكتروني PDF</a>
                @endif
            </div>
        </article>
    @elseif($step === 1)
        @if($case->otp_verified_at)
            <div class="identity-notice" role="status">
                تم التحقق من الاسم الرباعي ومطابقة رقم الجوال (<bdi dir="ltr">{{ $case->otp_verified_phone }}</bdi>) مع السجل المدني.
            </div>
        @endif

        <form method="post" action="{{ route('citizen.lost-cards.send-otp', $case) }}" class="identity-panel">
            @csrf
            <input type="hidden" name="version" value="{{ $form->version }}">
            <h3>البيانات المطلوبة للتحقق عبر الجوال</h3>
            <div class="identity-field-grid">
                <div class="identity-field">
                    <label for="lost-full-name">الاسم الرباعي <span aria-label="مطلوب">*</span></label>
                    <input id="lost-full-name" name="full_name" type="text" maxlength="255"
                           value="{{ old('full_name', data_get($form->data, 'applicant_name', $case->holder_name)) }}" required>
                    @error('full_name')<p class="identity-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="identity-field">
                    <label for="lost-phone">رقم الجوال <span aria-label="مطلوب">*</span></label>
                    <input id="lost-phone" name="phone" type="tel" dir="ltr" placeholder="7xxxxxxxx" maxlength="30"
                           value="{{ old('phone', data_get($form->data, 'phone')) }}" required>
                    @error('phone')<p class="identity-field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="identity-actions">
                <button class="btn btn-primary" type="submit">
                    {{ $case->otp_sent_at && ! $case->otp_verified_at ? 'إعادة إرسال رمز التحقق SMS' : 'التحقق وإرسال رمز الجوال SMS' }}
                </button>
                @if($case->otp_verified_at)
                    <a class="btn btn-outline" href="{{ route('citizen.lost-cards.form', ['case' => $case, 'step' => 2]) }}">التالي: عرض البيانات الأساسية</a>
                @endif
            </div>
        </form>

        @if($case->otp_sent_at && ! $case->otp_verified_at)
            <form method="post" action="{{ route('citizen.lost-cards.verify-otp', $case) }}" class="identity-panel">
                @csrf
                <input type="hidden" name="version" value="{{ $form->version }}">
                <h3>إدخال رمز التحقق المرسل عبر SMS</h3>
                <p>أرسل رمز مكون من 6 أرقام إلى الجوال <bdi dir="ltr">{{ $case->otp_verified_phone }}</bdi> (صالح لمدة 3 دقائق).</p>
                <div class="identity-field" style="max-width:20rem;">
                    <label for="lost-otp">رمز التحقق <span aria-label="مطلوب">*</span></label>
                    <input id="lost-otp" name="otp" type="text" inputmode="numeric" maxlength="6" dir="ltr" autocomplete="one-time-code" required>
                    @error('otp')<p class="identity-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="identity-actions">
                    <button class="btn btn-primary" type="submit">تأكيد الرمز والانتقال للخطوة التالية</button>
                </div>
            </form>
        @endif

        @if($smsPreviewCode)
            <dialog id="lost-card-sms-modal" data-open-on-load aria-labelledby="lost-sms-title"
                    style="width:min(30rem,calc(100vw - 2rem));margin:auto;padding:1.5rem;border:1px solid #b5cbd2;border-top:4px solid var(--primary-gold);border-radius:.75rem;">
                <h3 id="lost-sms-title" style="margin-top:0;">محاكاة رسالة الجوال (SMS)</h3>
                <p>تم إرسال رسالة نصية تجريبية إلى الرقم: <bdi dir="ltr">{{ $case->otp_verified_phone }}</bdi></p>
                <label for="lost-sms-code-preview">رمز التحقق المرسل</label>
                <input id="lost-sms-code-preview" class="form-control" readonly dir="ltr"
                       style="font-size:1.35rem;font-weight:700;text-align:center;letter-spacing:.25rem;margin-block:.5rem 1rem;"
                       value="{{ $smsPreviewCode }}" data-lost-sms-code>
                <div class="identity-actions" style="margin-block-end:0;">
                    <button class="btn btn-outline" type="button" data-copy-lost-sms>نسخ الرمز</button>
                    <form method="dialog" style="margin:0;"><button class="btn btn-primary" type="submit">موافق وإدخال الرمز</button></form>
                </div>
            </dialog>
        @endif
    @elseif($step === 2)
        <form method="post" action="{{ route('citizen.lost-cards.save', $case) }}" class="identity-panel">
            @csrf
            <input type="hidden" name="step" value="2">
            <input type="hidden" name="version" value="{{ $form->version }}">
            <h3>البيانات الأساسية والرقم الوطني</h3>
            <div class="identity-field-grid">
                @foreach([
                    'الاسم الكامل' => data_get($form->data, 'applicant_name', $civilPerson?->name ?? $case->holder_name),
                    'الرقم الوطني' => data_get($form->data, 'national_id', $civilPerson?->national_id ?? $case->national_id),
                    'تاريخ الميلاد' => data_get($form->data, 'birth_date', $civilPerson?->birth_date),
                    'مكان الميلاد' => data_get($form->data, 'birth_place', $civilPerson?->birth_place),
                    'الجنس' => data_get($form->data, 'gender', $civilPerson?->gender),
                    'الجنسية' => data_get($form->data, 'nationality', 'اليمنية'),
                    'رقم الجوال المؤكد' => data_get($form->data, 'phone', $case->otp_verified_phone),
                    'رقم بلاغ الفقدان المرتبط' => $case->reference,
                    'تاريخ الفقدان' => $case->lost_on,
                    'مكان الفقدان' => $case->loss_place,
                    'رقم البطاقة المفقودة' => $case->card_number ?: 'غير مسجل',
                ] as $label => $value)
                    @if(filled($value))
                        <div class="identity-field">
                            <label for="lost-info-{{ $loop->index }}">{{ $label }}</label>
                            <input id="lost-info-{{ $loop->index }}" value="{{ $value }}" readonly>
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="identity-actions">
                <a class="btn btn-outline" href="{{ route('citizen.lost-cards.form', ['case' => $case, 'step' => 1]) }}">السابق</a>
                <button class="btn btn-primary" name="action" value="next" type="submit">التالي: إرفاق الصورة الشخصية</button>
            </div>
        </form>
    @elseif($step === 3)
        <div class="identity-panel" aria-labelledby="lost-photo-instructions-title">
            <h3 id="lost-photo-instructions-title">تعليمات رفع الصورة الشخصية</h3>
            <p>عزيزي المواطن، يرجى التأكد من مطابقة صورتك للشروط التالية قبل رفعها:</p>
            <ol class="requirements-list">
                <li>أن تكون الصورة حديثة وملونة.</li>
                <li>أن تكون الخلفية بيضاء وموحدة.</li>
                <li>أن يكون الوجه مقابلاً للكاميرا مباشرة.</li>
                <li>أن تكون جميع ملامح الوجه واضحة.</li>
                <li>أن يظهر الرأس كاملاً دون قص.</li>
                <li>أن تكون الصورة بإضاءة جيدة وخالية من الظلال.</li>
                <li>يمنع استخدام الفلاتر أو المؤثرات أو تعديل ملامح الوجه.</li>
                <li>يمنع رفع صور الأشخاص الآخرين أو الصور الجماعية.</li>
                <li>يجب رفع صورة أصلية ملتقطة بالكاميرا وليست صورة لشاشة هاتف أو صورة مطبوعة.</li>
            </ol>
            <p class="identity-notice"><strong>تنبيه:</strong> سيتم مراجعة الصورة وفحصها من قِبل الموظف المختص، وقد يُطلب منك إعادة رفعها إذا لم تستوفِ شروط القبول.</p>
        </div>
        <form method="post" action="{{ route('citizen.lost-cards.save', $case) }}" enctype="multipart/form-data" class="identity-panel">
            @csrf
            <input type="hidden" name="step" value="3">
            <input type="hidden" name="version" value="{{ $form->version }}">
            <div class="identity-field">
                <label for="identity-photo">الصورة الشخصية <span aria-label="مطلوب">*</span></label>
                <p id="lost-photo-help">ارفع صورة شخصية واضحة بصيغة JPG أو JPEG أو PNG، بحد أقصى {{ config('identity_card.photo.max_kb', 2048) }} كيلوبايت، وأبعاد لا تقل عن {{ config('identity_card.photo.min_width', 600) }} × {{ config('identity_card.photo.min_height', 600) }} بكسل.</p>
                <input id="identity-photo" name="photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" @required(!$form->photo) data-identity-photo aria-describedby="lost-photo-help lost-photo-error" @error('photo') aria-invalid="true" @enderror>
                <p id="lost-photo-error" class="identity-field-error">@error('photo'){{ $message }}@enderror</p>
                <p class="identity-notice" role="status" data-photo-check-status hidden>جارٍ رفع الصورة وحفظها لمراجعة الموظف المختص، يرجى الانتظار…</p>
                <img class="identity-photo" data-identity-photo-preview @if($form->photo) src="{{ route('citizen.identity-card.photo', $form) }}" @else hidden @endif alt="معاينة الصورة الشخصية">
                @if($form->photo)<p>توجد صورة محفوظة. يمكنك اختيار صورة بديلة أو المتابعة للمراجعة.</p>@endif
            </div>
            <div class="identity-actions">
                <a class="btn btn-outline" href="{{ route('citizen.lost-cards.form', ['case' => $case, 'step' => 2]) }}">السابق</a>
                <button class="btn btn-outline" name="action" value="save" type="submit">حفظ كمسودة</button>
                <button class="btn btn-primary" name="action" value="next" type="submit">حفظ ومتابعة للمراجعة</button>
            </div>
        </form>
    @elseif($step === 4)
        <form method="post" action="{{ route('citizen.lost-cards.submit', $case) }}" class="identity-panel">
            @csrf
            <input type="hidden" name="version" value="{{ $form->version }}">
            <input type="hidden" name="review_token" value="{{ $reviewToken }}">
            <nav class="identity-actions" aria-label="تعديل بيانات المراحل">
                <a href="{{ route('citizen.lost-cards.form', ['case' => $case, 'step' => 1]) }}">تعديل التحقق والجوال</a>
                <a href="{{ route('citizen.lost-cards.form', ['case' => $case, 'step' => 2]) }}">عرض البيانات الأساسية</a>
                <a href="{{ route('citizen.lost-cards.form', ['case' => $case, 'step' => 3]) }}">تعديل الصورة الشخصية</a>
            </nav>
            <h3>ملخص بيانات طلب بدل الفاقد</h3>
            <dl class="identity-details" style="margin-block:1rem;">
                <div><dt>رقم بلاغ الفقدان المرتبط</dt><dd><bdi>{{ $case->reference }}</bdi></dd></div>
                <div><dt>حالة النسخة السابقة</dt><dd>مسجلة كمفقودة (ملغاة)</dd></div>
                <div><dt>حالة النشر في صحيفة الثورة</dt><dd>{{ $case->notice?->status === 'published' ? 'منشور (عدد '.$case->notice->issue_number.')' : 'تمت موافقة المواطن على النشر (قيد التوثيق)' }}</dd></div>
                <div><dt>الاسم الكامل</dt><dd>{{ data_get($form->data, 'applicant_name', $case->holder_name) }}</dd></div>
                <div><dt>الرقم الوطني</dt><dd><bdi>{{ data_get($form->data, 'national_id', $case->national_id) ?: '—' }}</bdi></dd></div>
                <div><dt>تاريخ الميلاد</dt><dd><bdi>{{ data_get($form->data, 'birth_date') ?: '—' }}</bdi></dd></div>
                <div><dt>مكان الميلاد</dt><dd>{{ data_get($form->data, 'birth_place') ?: '—' }}</dd></div>
                <div><dt>رقم الجوال المؤكد</dt><dd><bdi dir="ltr">{{ data_get($form->data, 'phone', $case->otp_verified_phone) }}</bdi></dd></div>
                <div><dt>مكان وتاريخ الفقدان</dt><dd>{{ $case->loss_place }} · <bdi>{{ $case->lost_on }}</bdi></dd></div>
            </dl>
            @if($form->photo)
                <div>
                    <p><strong>الصورة الشخصية المرفقة:</strong></p>
                    <img class="identity-photo" src="{{ route('citizen.identity-card.photo', $form) }}" alt="معاينة الصورة الشخصية">
                </div>
            @endif
            <div class="identity-panel">
                <label class="identity-declaration">
                    <input type="checkbox" name="declaration" value="1" required @checked(old('declaration'))>
                    أقر بصحة البيانات المدخلة وبفقدان بطاقتي الشخصية الموضحة أعلاه، وأوافق على مراجعة الطلب واستكمال سداد الرسوم وتحديد موعد الاستلام وفق الإجراءات المعتمدة.
                </label>
                @error('declaration')<p class="identity-field-error">{{ $message }}</p>@enderror
            </div>
            <div class="identity-actions">
                <a class="btn btn-outline" href="{{ route('citizen.lost-cards.form', ['case' => $case, 'step' => 3]) }}">السابق</a>
                <button class="btn btn-primary" type="submit">تأكيد وإرسال طلب بدل فاقد</button>
            </div>
        </form>
    @endif
</div></section>
@endsection
