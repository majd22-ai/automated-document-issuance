@extends('layouts.public')
@section('title', 'تفاصيل طلب الجواز - ' . $passport->application_number)
@section('content')
@php
    $prefix = auth()->user()->role . '.passport.';
    $status = $passport->statusEnum();
    $isCitizenCorrection = $prefix === 'citizen.passport.' && $status->value === 'Needs Correction';
    $reviewing = in_array($status->value, ['Under Review', 'Resubmitted'], true);
    $canReview = auth()->user()->can('operate', [$passport, 'can_review']);
    $canApprove = auth()->user()->can('operate', [$passport, 'can_approve']);
    $fields = \App\Models\PassportApplication::EDITABLE_FIELDS;
    $documents = \App\Models\PassportApplication::DOCUMENT_LABELS;
@endphp
<section class="ops-section" id="review">
<div class="container" dir="rtl">
    <div class="ops-page-head">
        <h1>طلب إصدار جواز سفر لأول مرة</h1>
        <p class="ops-help">
            رقم الطلب: <bdi><strong>{{ $passport->application_number }}</strong></bdi>
            · الحالة: <span class="ops-status">{{ $passport->statusLabel() }}</span>
            · المكتب: <strong>{{ $passport->office->name }}</strong>
            @if ($passport->governorate) · المحافظة: {{ $passport->governorate->name }} @endif
        </p>
        <div class="ops-toolbar">
            @if (auth()->user()->role === 'citizen')
                <a class="btn btn-outline" href="{{ route('citizen.applications.index') }}">العودة إلى طلباتي</a>
            @else
                <a class="btn btn-outline" href="{{ route($prefix . 'index') }}">قائمة طلبات الجوازات</a>
            @endif
        </div>
    </div>

    @include('operations.messages')
    @unless ($isCitizenCorrection)
        @include('passport.errors')
    @endunless

    <div class="ops-grid">
        @foreach (['صاحب الجواز (مسترجع من السجل المدني — للقراءة فقط)' => $passport->holder_civil_snapshot, 'ولي الأمر / مقدم الطلب (مسترجع من السجل المدني — للقراءة فقط)' => $passport->guardian_civil_snapshot] as $title => $snapshot)
            @if ($snapshot)
                <section class="card ops-card" style="padding:1.25rem;">
                    <h2>{{ $title }}</h2>
                    <dl style="display:grid;grid-template-columns:minmax(120px,auto) 1fr;gap:.45rem .85rem;">
                        @foreach (['name' => 'الاسم الكامل', 'national_id' => 'الرقم الوطني', 'birth_date' => 'تاريخ الميلاد', 'birth_place' => 'مكان الميلاد', 'gender' => 'الجنس', 'nationality' => 'الجنسية', 'card_status_label' => 'حالة البطاقة'] as $key => $label)
                            <dt style="font-weight:700;">{{ $label }}</dt>
                            <dd style="margin:0;">{{ $snapshot[$key] ?? ($key === 'card_status_label' ? ($snapshot['card_status'] ?? 'غير متوفرة') : 'غير مسجل') }}</dd>
                        @endforeach
                        @if (str_contains($title, 'ولي الأمر'))
                            <dt style="font-weight:700;">صلة القرابة</dt>
                            <dd style="margin:0;">{{ \App\Models\PassportApplication::GUARDIAN_RELATIONSHIPS[$passport->guardian_relationship] ?? 'غير محدد' }}</dd>
                            <dt style="font-weight:700;">هاتف ولي الأمر</dt>
                            <dd style="margin:0;">{{ $passport->guardian_phone ?: ($snapshot['phone'] ?? 'غير مسجل') }}</dd>
                        @elseif ($passport->isMinor())
                            <dt style="font-weight:700;">رقم قيد الميلاد</dt>
                            <dd style="margin:0;"><bdi>{{ $passport->minor_birth_record_number ?: 'غير مسجل' }}</bdi></dd>
                            <dt style="font-weight:700;">شهادة الميلاد</dt>
                            <dd style="margin:0;">
                                رقم: <bdi>{{ $passport->minor_birth_cert_number ?: 'غير مسجل' }}</bdi>
                                · تاريخ الإصدار: <bdi>{{ $passport->minor_birth_cert_issued_at?->format('Y-m-d') ?? 'غير مسجل' }}</bdi>
                                · الجهة: {{ $passport->minor_birth_cert_issuer ?: 'غير مسجل' }}
                            </dd>
                        @endif
                    </dl>
                </section>
            @endif
        @endforeach
    </div>

    <div class="ops-grid" style="margin-top:1rem;">
        <section class="card ops-card" style="padding:1.25rem;">
            <h2>البيانات الإضافية والتواصل</h2>
            <dl style="display:grid;grid-template-columns:minmax(130px,auto) 1fr;gap:.4rem .85rem;">
                @foreach ($fields as $key => $label)
                    <dt style="font-weight:700;">{{ $label }}</dt>
                    <dd style="margin:0;">{{ $key === 'issuance_reason' ? $passport->reasonLabel() : ($passport->{$key} ?: 'غير مسجل') }}</dd>
                @endforeach
            </dl>
        </section>

        <section class="card ops-card" style="padding:1.25rem;">
            <h2>المرفقات المرفوعة</h2>
            <p class="ops-help">تخزن جميع المرفقات في مخزن خاص آمن، وتُحفظ النسخ التاريخية عند الاستكمال.</p>
            <ul>
                @forelse ($passport->currentAttachments as $file)
                    <li style="margin-bottom:.45rem;">
                        <a class="btn btn-outline" style="padding:.25rem .65rem;font-size:.85rem;" target="_blank" rel="noopener" href="{{ route($prefix . 'file', [$passport, $file]) }}">
                            معاينة: {{ $file->document_label }}
                        </a>
                        <span>(نسخة {{ $file->version_number }})</span>
                    </li>
                @empty
                    <li>لا توجد مرفقات.</li>
                @endforelse
            </ul>
            @if ($passport->attachments()->where('is_current', false)->exists())
                <details style="margin-top:.75rem;">
                    <summary>عرض النسخ السابقة من المرفقات</summary>
                    <ul>
                        @foreach ($passport->attachments()->where('is_current', false)->orderByDesc('id')->get() as $oldFile)
                            <li>
                                <a target="_blank" rel="noopener" href="{{ route($prefix . 'file', [$passport, $oldFile]) }}">{{ $oldFile->document_label }}</a>
                                — نسخة {{ $oldFile->version_number }} ({{ $oldFile->created_at?->format('Y-m-d H:i') }})
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </section>
    </div>

    @if ($checks)
        <section class="card ops-card" style="padding:1.25rem;margin-top:1rem;">
            <h2>نتائج الربط مع الأنظمة المحاكاة</h2>
            <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:.5rem 1rem;">
                <div><dt><strong>وجود السجل المدني واكتماله</strong></dt><dd style="margin:0;">{{ ($checks['civil_record_complete'] ?? false) ? 'نعم — مكتمل ومطابق' : 'لا — غير مكتمل' }}</dd></div>
                <div><dt><strong>صلاحية البطاقة / القيد</strong></dt><dd style="margin:0;">{{ ($checks['card_valid'] ?? false) ? 'صالحة (' . ($checks['card_status'] ?? '') . ')' : 'غير صالحة (' . ($checks['card_status'] ?? '') . ')' }}</dd></div>
                <div><dt><strong>تعارض مع طلب مفتوح آخر</strong></dt><dd style="margin:0;">{{ ($checks['has_duplicate_open_request'] ?? false) ? 'يوجد تعارض' : 'لا يوجد' }}</dd></div>
                <div><dt><strong>جواز سفر سابق سارٍ</strong></dt><dd style="margin:0;">{{ ($checks['has_prior_active_passport'] ?? false) ? 'يوجد جواز سارٍ' : 'لا يوجد' }}</dd></div>
                <div><dt><strong>محاكاة منع السفر (التقييم)</strong></dt><dd style="margin:0;">{{ ($checks['travel_restriction'] ?? false) ? 'يوجد قيد: ' . $checks['travel_restriction'] : 'لا يوجد قيد مسجل' }}</dd></div>
            </dl>
        </section>
    @endif

    @if ($prefix !== 'citizen.passport.' || $passport->documentRecord)
        <div class="card ops-card" style="padding:1.25rem;margin-top:1rem;display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;">
            <strong>الوثيقة التجريبية للجواز:</strong>
            <a class="btn btn-outline" target="_blank" rel="noopener" href="{{ route($prefix . 'preview', $passport) }}">معاينة الوثيقة داخل النظام</a>
            <a class="btn btn-outline" href="{{ route($prefix . 'preview', ['passport' => $passport, 'pdf' => 1]) }}">توليد وتنزيل PDF تجريبي</a>
            @if ($passport->documentRecord)
                <span>رقم الوثيقة التجريبية: <bdi><strong>{{ $passport->documentRecord->passport_number }}</strong></bdi></span>
            @endif
        </div>
    @endif

    @if ($passport->serviceRequest->charge)
        <div class="card ops-card" style="padding:1.25rem;margin-top:1rem;">
            <h2>بيانات الرسوم والفاتورة</h2>
            <p>
                رقم الفاتورة: <bdi><strong>{{ $passport->serviceRequest->charge->invoice_number ?? ('PAY-' . str_pad((string) $passport->citizen_service_request_id, 8, '0', STR_PAD_LEFT)) }}</strong></bdi>
                · الرسوم: <strong>{{ $passport->serviceRequest->charge->amount }} {{ $passport->serviceRequest->charge->currency }}</strong>
                · الحالة: <strong>{{ $passport->payment_status === 'paid' ? 'مدفوعة' : 'بانتظار السداد' }}</strong>
            </p>
            @if ($prefix === 'citizen.passport.' && $status->value === 'Awaiting Payment')
                <button id="passport-pay-invoice" class="btn btn-primary" type="button" data-open-payment-modal="{{ $passport->citizen_service_request_id }}">تفاصيل الفاتورة والدفع الإلكتروني</button>
                @if (request()->boolean('invoice'))
                    <script>
                        window.addEventListener('load', () => document.getElementById('passport-pay-invoice').click(), {once: true});
                    </script>
                @endif
            @endif
        </div>
    @endif

    @if ($passport->activeAppointment && ($prefix !== 'citizen.passport.' || $passport->paid_at))
        <section class="card ops-card" style="padding:1.25rem;margin-top:1rem;border-inline-start:4px solid #0f766e;">
            <h2>موعد الحضور والاستلام</h2>
            <p>
                الحالة: <strong>{{ $passport->activeAppointment->statusLabel() }}</strong>
                · التاريخ: <bdi><strong>{{ $passport->activeAppointment->appointment_date->format('Y-m-d') }}</strong></bdi>
                · الوقت: <bdi><strong>{{ substr($passport->activeAppointment->start_time, 0, 5) }} – {{ substr($passport->activeAppointment->end_time, 0, 5) }}</strong></bdi>
            </p>
            <p>المكتب: {{ $passport->office->name }} — {{ $passport->office->address }}</p>
            <p class="ops-help">تعليمات الحضور: أحضر أصل البطاقة الشخصية (وأصل شهادة الميلاد/إثبات الولاية للقاصر) وإشعار تأكيد الموعد.</p>
        </section>
    @endif

    @if ($isCitizenCorrection)
        @php
            $correctionDocuments = array_unique($passport->correction_documents ?? []);
        @endphp
        <form class="card ops-card" style="padding:1.5rem;margin-top:1rem;border-inline-start:4px solid #b45309;" method="post" enctype="multipart/form-data" action="{{ route($prefix . 'correct', $passport) }}" data-field-errors>
            @csrf
            <h2>استكمال النواقص المطلوبة</h2>
            <p class="alert alert-danger" role="status"><strong>ملاحظة الموظف:</strong> {{ $passport->correction_note }}</p>
            @if ($errors->any() && $correctionDocuments !== [])
                <p class="ops-help">بعد تصحيح الأخطاء، أعد اختيار المرفقات المطلوبة قبل إعادة الإرسال.</p>
            @endif
            <div class="ops-grid">
                @foreach ($passport->correction_fields ?? [] as $key)
                    @php
                        $previousValue = old($key);
                    @endphp
                    @include('passport.field', [
                        'label' => $fields[$key],
                        'value' => is_string($previousValue) ? $previousValue : $passport->{$key},
                        'required' => true,
                        'idPrefix' => 'correct-',
                    ])
                @endforeach
                @foreach ($correctionDocuments as $key)
                    @php
                        $fieldId = 'correct-file-' . $key;
                        $fileErrors = $errors->get('files.' . $key);
                        $errorIds = array_map(fn ($index) => $fieldId . '-error-' . $index, array_keys($fileErrors));
                    @endphp
                    <div>
                        <label for="{{ $fieldId }}">{{ $documents[$key] }}</label>
                        <input class="form-control" type="file" id="{{ $fieldId }}" name="files[{{ $key }}]" required
                            @if ($errorIds)
                                aria-invalid="true" aria-describedby="{{ implode(' ', $errorIds) }}"
                            @endif
                        >
                        @foreach ($fileErrors as $index => $message)
                            <small id="{{ $errorIds[$index] }}" class="server-field-error">{{ $message }}</small>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <div style="margin-top:1rem;"><button class="btn btn-primary">إعادة إرسال الطلب للاستكمال</button></div>
        </form>
    @endif

    @if ($canReview && $status->value === 'Submitted')
        <div style="margin-top:1rem;">
            @include('passport.action', ['action' => 'start', 'label' => 'بدء مراجعة الطلب'])
        </div>
    @endif

    @if ($canReview && $reviewing)
        <form class="card ops-card" style="padding:1.25rem;margin-top:1rem;" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <h2>قائمة التحقق الإلزامية (Checklist)</h2>
            <div style="display:grid;gap:.45rem;">
                @foreach (\App\Models\PassportApplication::CHECKLIST_ITEMS as $key => $item)
                    @continue(($item['minor_only'] ?? false) && !$passport->isMinor())
                    <label>
                        <input type="checkbox" name="checklist[{{ $key }}]" value="1" @checked(!empty(($passport->review_checklist ?? [])[$key])) @required(in_array($key, $passport->requiredChecklistKeys(), true))>
                        {{ $item['label'] }}
                    </label>
                @endforeach
            </div>
            <div style="margin-top:1rem;">
                <button class="btn btn-primary" name="action" value="review">إتمام المراجعة</button>
            </div>
        </form>

        <form class="card ops-card" style="padding:1.25rem;margin-top:1rem;" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <h2>تصحيح البيانات الإضافية المسموح بها</h2>
            <p class="ops-help">لا يمكن تعديل بيانات السجل المدني الأساسية؛ يتم تسجيل كل تعديل مع القيمة القديمة والجديدة وسبب التعديل.</p>
            <div class="ops-grid">
                @foreach ($fields as $key => $label)
                    @include('passport.field', ['value' => old($key, $passport->{$key}), 'required' => false, 'idPrefix' => 'edit-'])
                @endforeach
            </div>
            <div style="margin-top:.75rem;">
                <label>سبب التعديل <textarea class="form-control" name="note" required></textarea></label>
            </div>
            <div style="margin-top:.75rem;">
                <button class="btn btn-outline" name="action" value="edit">حفظ التعديلات في سجل التصحيح</button>
            </div>
        </form>
    @endif

    @if ($canReview && in_array($status->value, ['Submitted', 'Under Review', 'Resubmitted', 'Reviewed'], true))
        <form class="card ops-card" style="padding:1.25rem;margin-top:1rem;" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <h2>إعادة الطلب للاستكمال</h2>
            <div class="ops-grid">
                <div>
                    <strong>الحقول المطلوب تصحيحها:</strong>
                    @foreach ($fields as $key => $label)
                        <label style="display:block;"><input type="checkbox" name="fields[]" value="{{ $key }}"> {{ $label }}</label>
                    @endforeach
                </div>
                <div>
                    <strong>المستندات المطلوب استكمالها:</strong>
                    @foreach ($documents as $key => $label)
                        <label style="display:block;"><input type="checkbox" name="documents[]" value="{{ $key }}"> {{ $label }}</label>
                    @endforeach
                </div>
            </div>
            <div style="margin-top:.75rem;">
                <label>ملاحظة واضحة للمواطن <textarea class="form-control" name="note" required></textarea></label>
            </div>
            <div style="margin-top:.75rem;">
                <button class="btn btn-outline" name="action" value="return">تأكيد إعادة الطلب للاستكمال</button>
            </div>
        </form>
    @endif

    @if ($canApprove && in_array($status->value, ['Reviewed', 'No Show'], true))
        <form class="card ops-card" style="padding:1.25rem;margin-top:1rem;" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <h2>{{ $status->value === 'Reviewed' ? 'حجز موعد الاستلام وقبول الطلب وإرسال الفاتورة' : 'إعادة جدولة الموعد' }}</h2>
            <label>موعد الحضور المتاح في {{ $passport->office->name }}
                <select class="form-control" name="schedule_id" required>
                    <option value="">اختر الموعد</option>
                    @foreach ($schedules as $schedule)
                        <option value="{{ $schedule->id }}">
                            {{ $schedule->schedule_date->format('Y-m-d') }} · {{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }} · المتبقي {{ $schedule->remainingCapacity() }} من {{ $schedule->capacity }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div style="margin-top:.75rem;">
                <button class="btn btn-primary" name="action" value="{{ $status->value === 'Reviewed' ? 'accept' : 'reschedule' }}">
                    {{ $status->value === 'Reviewed' ? 'قبول الطلب وإرسال إشعار الدفع' : 'تأكيد إعادة الجدولة' }}
                </button>
            </div>
        </form>
    @endif

    @if ($canApprove && in_array($status->value, ['Submitted', 'Under Review', 'Resubmitted', 'Reviewed'], true))
        <form class="card ops-card" style="padding:1.25rem;margin-top:1rem;" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <h2>رفض الطلب</h2>
            <label>سبب الرفض <textarea class="form-control" name="note" required></textarea></label>
            <div style="margin-top:.75rem;"><button class="btn btn-outline" name="action" value="reject">رفض الطلب</button></div>
        </form>
    @endif

    @if ($status->value === 'Appointment Confirmed')
        <div class="card ops-card" style="padding:1.25rem;margin-top:1rem;display:flex;gap:.75rem;flex-wrap:wrap;">
            @can('operate', [$passport, 'can_issue'])
                @include('passport.action', ['action' => 'issue', 'label' => 'إصدار الوثيقة التجريبية'])
            @endcan
            @if ($canApprove && $passport->activeAppointment && now()->gt($passport->activeAppointment->appointment_date->setTimeFromTimeString($passport->activeAppointment->end_time)))
                @include('passport.action', ['action' => 'no-show', 'label' => 'تسجيل عدم الحضور (No Show)'])
            @endif
        </div>
    @endif

    @if ($status->value === 'Issued')
        @can('operate', [$passport, 'can_deliver'])
            <div class="card ops-card" style="padding:1.25rem;margin-top:1rem;">
                <h2>تأكيد التسليم للمواطن</h2>
                <p>تأكيد تسليم الوثيقة التجريبية للطلب <bdi><strong>{{ $passport->application_number }}</strong></bdi> باسم <strong>{{ $passport->holderName() }}</strong>.</p>
                @include('passport.action', ['action' => 'deliver', 'label' => 'تم التسليم'])
            </div>
        @endcan
    @endif

    @if ($passport->corrections->isNotEmpty())
        <section class="card ops-card" style="padding:1.25rem;margin-top:1rem;">
            <h2>سجل التعديلات والتصحيحات</h2>
            <div class="ops-table-wrap">
                <table>
                    <thead><tr><th>الحقل</th><th>القيمة القديمة</th><th>القيمة الجديدة</th><th>المنفذ</th><th>السبب</th><th>الوقت</th></tr></thead>
                    <tbody>
                        @foreach ($passport->corrections as $corr)
                            <tr>
                                <td>{{ $corr->field_label }}</td>
                                <td>{{ $corr->old_value ?: '—' }}</td>
                                <td>{{ $corr->new_value ?: '—' }}</td>
                                <td>{{ $corr->actor?->name ?? $corr->actor_type }}</td>
                                <td>{{ $corr->reason ?: '—' }}</td>
                                <td><bdi>{{ $corr->created_at?->format('Y-m-d H:i') }}</bdi></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="card ops-card" style="padding:1.25rem;margin-top:1rem;">
        <h2>سجل مراحل الطلب</h2>
        <ul>
            @foreach ($passport->statusHistory as $entry)
                <li>
                    <strong>{{ \App\Enums\PassportApplicationStatus::tryFrom($entry->to_status)?->label() ?? $entry->to_status }}</strong>
                    · <bdi>{{ $entry->occurred_at?->format('Y-m-d H:i') }}</bdi>
                    @if ($entry->actor) — بواسطة: {{ $entry->actor->name }} @endif
                    @if ($entry->note) — {{ $entry->note }} @endif
                </li>
            @endforeach
        </ul>
    </section>
</div>
</section>
@endsection
