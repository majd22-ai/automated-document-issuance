@extends('layouts.public')
@section('title', 'تفاصيل طلب الجواز')
@section('content')
@php
    $prefix = auth()->user()->role.'.passport.';
    $status = $passport->statusEnum();
    $reviewing = in_array($status->value, ['Under Review', 'Resubmitted'], true);
    $canReview = auth()->user()->can('operate', [$passport, 'can_review']);
    $canApprove = auth()->user()->can('operate', [$passport, 'can_approve']);
    $fields = \App\Models\PassportApplication::EDITABLE_FIELDS;
    $documents = \App\Models\PassportApplication::DOCUMENT_LABELS;
@endphp
<main class="container" dir="rtl">
    <h1>طلب إصدار جواز سفر لأول مرة</h1>
    <p><bdi>{{ $passport->application_number }}</bdi> · {{ $passport->statusLabel() }} · {{ $passport->office->name }}</p>
    @include('passport.errors')
    @foreach (['صاحب الجواز' => $passport->holder_civil_snapshot, 'ولي الأمر' => $passport->guardian_civil_snapshot] as $title => $snapshot)
        @if ($snapshot)
            <section class="card">
                <h2>{{ $title }}</h2>
                <dl>
                    @foreach (['name' => 'الاسم', 'national_id' => 'الرقم الوطني', 'birth_date' => 'تاريخ الميلاد', 'birth_place' => 'مكان الميلاد', 'gender' => 'الجنس', 'nationality' => 'الجنسية'] as $key => $label)
                        <dt>{{ $label }}</dt><dd>{{ $snapshot[$key] ?? 'غير مسجل' }}</dd>
                    @endforeach
                    @if ($title === 'ولي الأمر')
                        <dt>صلة ولي الأمر</dt><dd>{{ \App\Models\PassportApplication::GUARDIAN_RELATIONSHIPS[$passport->guardian_relationship] ?? '' }}</dd>
                    @endif
                </dl>
            </section>
        @endif
    @endforeach
    <section class="card">
        <h2>البيانات الإضافية والمرفقات</h2>
        <dl>
            @foreach ($fields as $key => $label)
                <dt>{{ $label }}</dt><dd>{{ $key === 'issuance_reason' ? $passport->reasonLabel() : ($passport->{$key} ?: 'غير مسجل') }}</dd>
            @endforeach
        </dl>
        <ul>
            @foreach ($passport->currentAttachments as $file)
                <li><a target="_blank" rel="noopener" href="{{ route($prefix.'file', [$passport, $file]) }}">{{ $file->document_label }}</a> · نسخة {{ $file->version_number }}</li>
            @endforeach
        </ul>
    </section>
    @if ($checks)
        <section class="card">
            <h2>نتائج التحقق</h2>
            <dl>
                @foreach (['civil_record_complete' => 'القيد مكتمل', 'card_valid' => 'حالة البطاقة صالحة', 'has_duplicate_open_request' => 'طلب متعارض', 'has_prior_active_passport' => 'جواز سابق سارٍ', 'travel_restriction' => 'قيد على السفر'] as $key => $label)
                    <dt>{{ $label }}</dt><dd>{{ ($checks[$key] ?? false) ? 'نعم' : 'لا' }}</dd>
                @endforeach
            </dl>
        </section>
    @endif
    @if ($prefix !== 'citizen.passport.' || $passport->documentRecord)
        <p>
            <a class="btn btn-outline" target="_blank" rel="noopener" href="{{ route($prefix.'preview', $passport) }}">معاينة الوثيقة</a>
            <a class="btn btn-outline" href="{{ route($prefix.'preview', ['passport' => $passport, 'pdf' => 1]) }}">تنزيل PDF</a>
        </p>
    @endif
    @if ($passport->serviceRequest->charge)
        <p>الرسوم {{ $passport->serviceRequest->charge->amount }} {{ $passport->serviceRequest->charge->currency }}
            · {{ $passport->payment_status === 'paid' ? 'تم السداد' : 'بانتظار السداد' }}</p>
    @endif
    @if ($prefix === 'citizen.passport.' && $status->value === 'Awaiting Payment')
        <button id="passport-pay-invoice" class="btn btn-primary" type="button" data-open-payment-modal="{{ $passport->citizen_service_request_id }}">تفاصيل الفاتورة والدفع التجريبي</button>
        @if (request()->boolean('invoice'))
            <script>
                window.addEventListener('load', () => document.getElementById('passport-pay-invoice').click(), {once: true});
            </script>
        @endif
    @endif
    @if ($passport->activeAppointment && ($prefix !== 'citizen.passport.' || $passport->paid_at))
        <section class="card"><h2>موعد الحضور</h2><p>{{ $passport->activeAppointment->appointment_date->format('Y-m-d') }} · <bdi>{{ $passport->activeAppointment->start_time }}</bdi> · {{ $passport->office->name }}</p>
        <p>أحضر أصول الوثائق إلى مكتب الجوازات المحدد في الموعد.</p></section>
    @endif
    @if ($prefix === 'citizen.passport.' && $status->value === 'Needs Correction')
        <form class="card" method="post" enctype="multipart/form-data" action="{{ route($prefix.'correct', $passport) }}">
            @csrf
            <h2>استكمال الطلب</h2><p>{{ $passport->correction_note }}</p>
            @foreach ($passport->correction_fields ?? [] as $key)
                @include('passport.field', ['label' => $fields[$key], 'value' => old($key, $passport->{$key}), 'required' => true])
            @endforeach
            @foreach ($passport->correction_documents ?? [] as $key)
                <label>{{ $documents[$key] }} <input type="file" name="files[{{ $key }}]" required></label>
            @endforeach
            <button class="btn btn-primary">إعادة إرسال الطلب</button>
        </form>
    @endif
    @if ($canReview && $status->value === 'Submitted')
        @include('passport.action', ['action' => 'start', 'label' => 'بدء المراجعة'])
    @endif
    @if ($canReview && $reviewing)
        <form class="card" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <h2>قائمة التحقق</h2>
            @foreach (\App\Models\PassportApplication::CHECKLIST_ITEMS as $key => $item)
                @continue(($item['minor_only'] ?? false) && !$passport->isMinor())
                <label><input type="checkbox" name="checklist[{{ $key }}]" value="1" @required(in_array($key, $passport->requiredChecklistKeys(), true))> {{ $item['label'] }}</label>
            @endforeach
            <button class="btn btn-primary" name="action" value="review">إتمام المراجعة</button>
        </form>
        <form class="card" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <h2>تصحيح البيانات الإضافية</h2>
            @foreach ($fields as $key => $label)
                @include('passport.field', ['value' => old($key, $passport->{$key}), 'required' => false])
            @endforeach
            <label>سبب التعديل <textarea name="note" required></textarea></label>
            <button class="btn btn-outline" name="action" value="edit">حفظ التعديلات</button>
        </form>
    @endif
    @if ($canReview && in_array($status->value, ['Submitted', 'Under Review', 'Resubmitted', 'Reviewed'], true))
        <form class="card" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <h2>إعادة الطلب للاستكمال</h2>
            @foreach ($fields as $key => $label)
                <label><input type="checkbox" name="fields[]" value="{{ $key }}"> {{ $label }}</label>
            @endforeach
            @foreach ($documents as $key => $label)
                <label><input type="checkbox" name="documents[]" value="{{ $key }}"> {{ $label }}</label>
            @endforeach
            <label>سبب الاستكمال <textarea name="note" required></textarea></label>
            <button class="btn btn-outline" name="action" value="return">إعادة الطلب</button>
        </form>
    @endif
    @if ($canApprove && in_array($status->value, ['Reviewed', 'No Show'], true))
        <form class="card" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <label>موعد الحضور <select name="schedule_id" required>
                <option value="">اختر الموعد</option>
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->id }}">{{ $schedule->schedule_date->format('Y-m-d') }} · {{ $schedule->start_time }} · {{ $schedule->remainingCapacity() }} متاح</option>
                @endforeach
            </select></label>
            <button class="btn btn-primary" name="action" value="{{ $status->value === 'Reviewed' ? 'accept' : 'reschedule' }}">{{ $status->value === 'Reviewed' ? 'اعتماد وحجز الموعد' : 'إعادة الجدولة' }}</button>
        </form>
    @endif
    @if ($canApprove && in_array($status->value, ['Submitted', 'Under Review', 'Resubmitted', 'Reviewed'], true))
        <form class="card" method="post" action="{{ route('employee.passport.action', $passport) }}">
            @csrf
            <label>سبب الرفض <textarea name="note" required></textarea></label>
            <button class="btn btn-outline" name="action" value="reject">رفض الطلب</button>
        </form>
    @endif
    @if ($status->value === 'Appointment Confirmed')
        @can('operate', [$passport, 'can_issue'])
            @include('passport.action', ['action' => 'issue', 'label' => 'إصدار الوثيقة التجريبية'])
        @endcan
        @if ($canApprove && $passport->activeAppointment && now()->gt($passport->activeAppointment->appointment_date->setTimeFromTimeString($passport->activeAppointment->end_time)))
            @include('passport.action', ['action' => 'no-show', 'label' => 'تسجيل عدم الحضور'])
        @endif
    @endif
    @if ($status->value === 'Issued')
        @can('operate', [$passport, 'can_deliver'])
            @include('passport.action', ['action' => 'deliver', 'label' => 'تسجيل التسليم'])
        @endcan
    @endif
    <section class="card">
        <h2>سجل المراحل</h2>
        <ul>
            @foreach ($passport->statusHistory as $entry)
                <li>{{ \App\Enums\PassportApplicationStatus::tryFrom($entry->to_status)?->label() }} · {{ $entry->occurred_at }} {{ $entry->note }}</li>
            @endforeach
        </ul>
    </section>
</main>
@endsection
