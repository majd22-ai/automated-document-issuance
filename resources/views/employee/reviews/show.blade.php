@extends('layouts.public')
@section('title','مراجعة الطلب واعتماده')
@section('content')
<section class="section"><div class="container"><div class="ops-page-head"><h1>مراجعة الطلب واعتماده</h1><p class="ops-help">راجع تفاصيل الطلب والمرفقات ونتائج التحقق قبل تسجيل قرار المراجعة.</p></div>@include('operations.messages')
@php
    $returnErrors = $errors->getBag('employeeReviewReturn');
    $failedReturn = old('action') === 'return'
        && old('review_return_request') === (string) $application->id
        && $returnErrors->any();
    $oldReturnRows = $failedReturn ? old('deficiencies') : null;
    $returnRows = is_array($oldReturnRows)
        ? array_values(array_filter($oldReturnRows, fn ($row) => ! is_array($row) || filled($row['target_key'] ?? null) || filled($row['description'] ?? null)))
        : [];
    $returnText = fn ($value) => is_string($value) ? $value : '';

    $reviewRouteParameters = ['id' => $application->id] + $returnContext;
    $returnToDashboard = ($returnContext['return_to'] ?? null) === 'dashboard';
    $returnUrl = $returnToDashboard
        ? route('employee.dashboard')
        : route('employee.applications.index', \Illuminate\Support\Arr::except($returnContext, 'return_to'));
@endphp
@if($failedReturn)
<div id="review-return-errors" class="alert alert-danger" role="alert" tabindex="-1">
    <ul>@foreach($returnErrors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
</div>
@endif
<p>الموظف المسؤول: {{ $application->assignee?->name ?? 'غير مسند' }} — آخر تحديث {{ $application->updated_at?->format('Y-m-d H:i') }} — نسخة المراجعة {{ $application->review_version }}</p>
@php
    $initialIdentity = \App\Services\Identity\IdentityJourney::applies($application) && in_array($application->status, ['submitted', 'under_review', 'requires_correction'], true);
    $isLostCardReview = $application->service_code === 'identity-lost';
    $lostCase = $isLostCardReview
        ? \App\Models\LostCardCase::with(['simulatedPoliceReport', 'simulatedPublicationRequest'])
            ->where('application_id', $application->id)
            ->first()
        : null;
    $simReport = $lostCase?->simulatedPoliceReport;
    $simPub = $lostCase?->simulatedPublicationRequest;
    $reqData = $application->request_data ?? [];
@endphp
@if($isLostCardReview)
<section class="card ops-card" style="padding:1.5rem;margin-block:1rem;">
    <h2 style="margin-top:0;">بيانات طلب بدل الفاقد المقدَّمة من المواطن</h2>
    <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem 1.25rem;margin-block:1rem;">
        <div><dt><strong>الرقم المرجعي</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $application->reference }}</bdi></dd></div>
        <div><dt><strong>الاسم الكامل</strong></dt><dd style="margin:.2rem 0 0;">{{ $reqData['applicant_name'] ?? $application->citizen?->name ?? '—' }}</dd></div>
        <div><dt><strong>الرقم الوطني</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $reqData['national_id'] ?? $application->citizen?->national_id ?? '—' }}</bdi></dd></div>
        <div><dt><strong>رقم الجوال</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $reqData['phone'] ?? $reqData['phone_number'] ?? $application->citizen?->phone ?? '—' }}</bdi></dd></div>
        <div><dt><strong>رقم البطاقة المفقودة</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $reqData['lost_card_number'] ?? $lostCase?->card_number ?? $simPub?->card_number ?? '—' }}</bdi></dd></div>
        <div><dt><strong>رقم بلاغ الشرطة</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $reqData['police_reference'] ?? $reqData['police_report_number'] ?? $reqData['loss_reference'] ?? $simReport?->report_number ?? '—' }}</bdi></dd></div>
        <div><dt><strong>تاريخ ومكان الفقدان</strong></dt><dd style="margin:.2rem 0 0;">{{ $reqData['lost_on'] ?? $lostCase?->lost_on ?? '—' }} — {{ $reqData['loss_place'] ?? $reqData['loss_location'] ?? $lostCase?->loss_place ?? '—' }}</dd></div>
        <div><dt><strong>رقم إعلان صحيفة الثورة</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $reqData['notice_reference'] ?? $reqData['publication_register_number'] ?? $simPub?->publication_register_number ?? '—' }}</bdi></dd></div>
        <div><dt><strong>تاريخ النشر / المحافظة</strong></dt><dd style="margin:.2rem 0 0;">{{ $reqData['notice_published_on'] ?? $simPub?->simulated_publication_date?->format('Y-m-d') ?? '—' }} — {{ $reqData['issuing_governorate'] ?? $reqData['card_issue_governorate'] ?? $simPub?->card_issue_governorate ?? '—' }}</dd></div>
    </dl>
</section>
@endif
@if($application->service_code === 'birth-certificate-first-issue')
@php
    $bcParents = is_array($reqData['parent_snapshots'] ?? null) ? $reqData['parent_snapshots'] : [];
    $bcWitnesses = \App\Models\BirthCertificateWitness::where('citizen_service_request_id', $application->id)->orderBy('position')->get();
@endphp
<section class="card ops-card" style="padding:1.5rem;margin-block:1rem;">
    <h2 style="margin-top:0;">بيانات طلب شهادة الميلاد والوالدين والشاهد</h2>
    <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem 1.25rem;margin-block:1rem;">
        <div><dt><strong>اسم المولود</strong></dt><dd style="margin:.2rem 0 0;">{{ $reqData['child_name'] ?? '—' }}</dd></div>
        <div><dt><strong>الجنس</strong></dt><dd style="margin:.2rem 0 0;">{{ $reqData['child_gender'] ?? '—' }}</dd></div>
        <div><dt><strong>تاريخ ومكان الميلاد</strong></dt><dd style="margin:.2rem 0 0;">{{ $reqData['birth_date'] ?? '—' }} — {{ $reqData['birth_place'] ?? '—' }}</dd></div>
        <div><dt><strong>رقم واقعة الميلاد</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $reqData['birth_record_number'] ?? '—' }}</bdi></dd></div>
        <div><dt><strong>الأب (من السجل المدني)</strong></dt><dd style="margin:.2rem 0 0;">{{ $bcParents['father']['name'] ?? $reqData['father_name'] ?? '—' }} (<bdi dir="ltr">{{ $bcParents['father']['national_id'] ?? $reqData['father_national_id'] ?? '—' }}</bdi>)</dd></div>
        <div><dt><strong>الأم (من السجل المدني)</strong></dt><dd style="margin:.2rem 0 0;">{{ $bcParents['mother']['name'] ?? $reqData['mother_name'] ?? '—' }} (<bdi dir="ltr">{{ $bcParents['mother']['national_id'] ?? $reqData['mother_national_id'] ?? '—' }}</bdi>)</dd></div>
    </dl>
    @if($bcWitnesses->isNotEmpty())
        <h3>الشهود المرفقون بالطلب</h3>
        @foreach($bcWitnesses as $bcWitness)
            <div style="border:1px solid #cbd5e1;border-radius:6px;padding:.75rem 1rem;margin-block:.5rem;background:#f8fafc;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
                <div>
                    <strong>شاهد {{ $bcWitness->position }}:</strong> {{ $bcWitness->name }} — <bdi dir="ltr">{{ $bcWitness->national_id }}</bdi>
                    <br><small>الوثيقة: {{ $bcWitness->document_type }} (<bdi dir="ltr">{{ $bcWitness->document_number }}</bdi>) · سلامة الصورة: {{ $bcWitness->selfieIntact() ? 'سليمة ومطابقة' : 'غير سليمة / مفقودة' }}</small>
                </div>
                @if($bcWitness->selfieIntact())
                    <a class="btn btn-outline" href="{{ route('employee.birth-certificates.witnesses.selfie', $bcWitness) }}" target="_blank" rel="noopener">عرض صورة الشاهد</a>
                @endif
            </div>
        @endforeach
    @endif
</section>
@php
    $bcIssued = \App\Models\BirthCertificate::where('citizen_service_request_id', $application->id)->exists() || $application->issuedDocument()->exists();
    $bcPaid = $application->charge?->status === 'paid';
    $bcHasAppointment = $application->appointments()->whereIn('status', ['booked', 'confirmed'])->exists();
    $bcCanCompleteAdmin = in_array($application->status, ['accepted', 'approved'], true)
        && $bcPaid && $bcHasAppointment && ! $bcIssued
        && auth()->user()->role === 'employee'
        && auth()->user()->canReviewService($application->government_service_id, 'can_review');
@endphp
<section class="card ops-card" style="padding:1.5rem;margin-block:1rem;" id="birth-certificate-administrative-data">
    <h2 style="margin-top:0;">استكمال البيانات الإدارية لواقعة الميلاد</h2>
    <p class="text-muted" style="margin-top:0;">
        تُعرض بيانات المولود والأب والأم والشاهد أعلاه للقراءة فقط ولا يمكن تعديلها من هذه المرحلة. الحقول أدناه هي الحقول الإدارية الموجودة فعليًا في نموذج شهادة الميلاد المعتمد بالمنصة.
    </p>
    @if($bcCanCompleteAdmin)
        <form method="post" action="{{ route('employee.birth-certificates.administrative.update', $application) }}" style="display:grid;gap:1rem;max-width:680px;">
            @csrf
            <input type="hidden" name="expected_version" value="{{ $application->review_version }}">
            <div>
                <label for="bc_birth_record_number"><strong>رقم واقعة الميلاد / القيد</strong> <span style="color:#b91c1c;">*</span></label>
                <input id="bc_birth_record_number" name="birth_record_number" type="text" maxlength="100" required
                       value="{{ old('birth_record_number', $reqData['birth_record_number'] ?? '') }}"
                       class="form-control" style="width:100%;margin-top:.35rem;">
            </div>
            <div>
                <label for="bc_hospital_name"><strong>المستشفى أو المركز الصحي</strong> <small>(اختياري)</small></label>
                <input id="bc_hospital_name" name="hospital_name" type="text" maxlength="200"
                       value="{{ old('hospital_name', $reqData['hospital_name'] ?? '') }}"
                       class="form-control" style="width:100%;margin-top:.35rem;">
            </div>
            <div>
                <label for="bc_birth_record_date"><strong>تاريخ تسجيل واقعة الميلاد</strong> <small>(اختياري)</small></label>
                <input id="bc_birth_record_date" name="birth_record_date" type="date" max="{{ now()->toDateString() }}"
                       value="{{ old('birth_record_date', $reqData['birth_record_date'] ?? '') }}"
                       class="form-control" style="width:100%;margin-top:.35rem;">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">حفظ البيانات الإدارية</button>
            </div>
        </form>
    @else
        <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem 1.25rem;margin-block:.5rem 1rem;">
            <div><dt><strong>رقم واقعة الميلاد / القيد</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $reqData['birth_record_number'] ?? '—' }}</bdi></dd></div>
            <div><dt><strong>المستشفى أو المركز الصحي</strong></dt><dd style="margin:.2rem 0 0;">{{ $reqData['hospital_name'] ?? '—' }}</dd></div>
            <div><dt><strong>تاريخ تسجيل واقعة الميلاد</strong></dt><dd style="margin:.2rem 0 0;"><bdi dir="ltr">{{ $reqData['birth_record_date'] ?? '—' }}</bdi></dd></div>
        </dl>
        <p class="text-muted" style="margin:0;">
            @if($bcIssued)
                تم إقفال البيانات الإدارية بعد إصدار الوثيقة ولا يمكن تعديلها.
            @elseif(! in_array($application->status, ['accepted', 'approved'], true))
                يتاح استكمال البيانات الإدارية بعد قبول الطلب وسداد الرسوم وحجز الموعد.
            @elseif(! $bcPaid)
                بانتظار سداد رسوم الخدمة قبل إتاحة استكمال البيانات الإدارية.
            @elseif(! $bcHasAppointment)
                بانتظار حجز موعد نشط للطلب قبل إتاحة استكمال البيانات الإدارية.
            @else
                هذه البيانات للقراءة فقط حسب صلاحيات حسابك.
            @endif
        </p>
    @endif
</section>
@endif
@php($initialTasks = $initialIdentity ? app(\App\Services\Identity\InitialIdentityReview::class)->tasks($application->identityCardForm) : [])
@if($initialIdentity)
@if($application->status === 'under_review' && ($application->identityCardForm->isRenewal() || $application->identityCardForm->isLostReplacement())
    && auth()->user()->can('transition', [$application, \App\Enums\ServiceRequestStatus::Accepted]))
    @php($nextTask = collect($initialTasks)->reject(fn ($task) => $task['approved'])->keys()->first())
    <p><a class="btn btn-outline" href="#{{ $nextTask ? 'identity-task-'.$nextTask : 'renewal-pickup-booking' }}">{{ $nextTask ? 'متابعة: '.$initialTasks[$nextTask]['label'] : 'الانتقال إلى حجز موعد الاستلام' }}</a></p>
@endif
@include('components.initial-identity-review')
<details><summary>نتائج النظام وبيانات الطلب — افتحها عند وجود اختلاف</summary>
@endif
@if(!$initialIdentity && $isLostCardReview)<details><summary>نتائج النظام وبيانات الطلب المتقدمة — افتحها عند الحاجة</summary>@endif
<div class="card ops-card" style="padding:1.5rem">@include('components.request-details')</div>
@unless($initialIdentity)
@include('components.identity-journey')
@endunless
@can('viewAnyDemoCivilRegistry', \App\Models\User::class)
    <button type="button" class="btn btn-outline" data-demo-registry-open data-ops-open="demo" aria-controls="operations-tools">فتح السجل المدني التجريبي</button>
@endcan
@if($application->identityCardForm)<p><a class="btn btn-outline" href="{{ route('employee.identity-card.show', $application->identityCardForm) }}">فتح استمارة البطاقة والصورة وبيانات الشاهدين</a></p>@endif
@include('components.citizen-details',['citizen'=>$application->citizen,'missing'=>$application->citizen->missingCitizenFields()])
<p><a href="{{ route('employee.citizens.show',$application->user_id) }}">الوثائق المسجلة للمواطن وبياناته المرتبطة</a></p>
<section class="card ops-card" style="padding:1.5rem;margin-block:1rem"><h2>نتيجة التحقق الحالية للقبول</h2>@include('components.requirements-result',['requirementsResult'=>$report->toArray()])<details><summary>متطلبات الاعتماد النهائي وتشمل الشروط المؤجلة لما قبل الإصدار</summary>@include('components.requirements-result',['requirementsResult'=>$approvalReport->toArray()])</details></section>
@if($initialIdentity || $isLostCardReview)</details>@endif
@can('assignReview',$application)
@if(in_array($application->status,['submitted','under_review','requires_correction']))
<form class="card ops-card" style="padding:1.5rem" method="POST" action="{{ route('employee.applications.assignment', $reviewRouteParameters) }}" data-ops-assignment>@csrf<input type="hidden" name="decision_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="expected_version" value="{{ $application->review_version }}"><h2>إسناد الطلب</h2><label for="review-assignee" style="display:block;margin-block:1rem .4rem">الموظف المختص</label><select class="form-control" name="assigned_to" id="review-assignee" required>@foreach($reviewers as $reviewer)<option value="{{ $reviewer->id }}" @selected($application->assigned_to===$reviewer->id)>{{ $reviewer->name }}</option>@endforeach</select><label for="assignment-reason" style="display:block;margin-block:1rem .4rem">سبب الإسناد أو تغييره (داخلي)</label><input class="form-control" name="reason" id="assignment-reason" maxlength="1000" required><div style="margin-block-start:1rem"><button class="btn btn-outline">حفظ الإسناد</button></div>
<p class="ops-submit-note" data-assignment-status role="status"></p>
<a href="{{ route('employee.applications.review', $reviewRouteParameters) }}" data-assignment-check hidden>تحقّق من حالة الإسناد</a>
</form>
@endif @endcan
@foreach(['start'=>['submitted',\App\Enums\ServiceRequestStatus::UnderReview,'استلام الطلب وبدء المراجعة'],'accept'=>['under_review',\App\Enums\ServiceRequestStatus::Accepted,'قبول الطلب بعد المراجعة'],'return'=>['under_review',\App\Enums\ServiceRequestStatus::RequiresCorrection,'إعادة الطلب للاستكمال'],'approve'=>['accepted',\App\Enums\ServiceRequestStatus::Approved,'اعتماد تمهيدًا للإصدار'],'reject'=>['under_review',\App\Enums\ServiceRequestStatus::Rejected,'رفض الطلب نهائيًا']] as $action=>$definition)
@continue($initialIdentity && $action === 'start')
@continue($isLostCardReview && $action === 'return')
@if($application->status===$definition[0] && auth()->user()->can('transition',[$application,$definition[1]]) && !($action==='approve' && $application->service_code === 'identity-first-issue' && \App\Services\Identity\IdentityJourney::applies($application)))
@php($decisionTitle = $action==='accept' && $isLostCardReview ? 'تمت المراجعة وإشعار المواطن بالسداد' : ($action==='accept' && \App\Services\Identity\IdentityJourney::applies($application) ? 'قبول مبدئي وإنشاء الفاتورة' : $definition[2]))
@php($renewalIntake = $action === 'accept' && $initialIdentity && ($application->identityCardForm?->isRenewal() || $application->identityCardForm?->isLostReplacement()))
@php($renewalPhotosReviewed = !$renewalIntake || collect($initialTasks)->every('approved'))
@if(!$renewalPhotosReviewed)
<p>أكمل مراجعة صور البطاقة ومطابقة الصورة الشخصية لتحديد موعد الاستلام.</p>
@continue
@endif
@php($isFailedReturn = $action === 'return' && $failedReturn)
@if($initialIdentity && in_array($action, ['return', 'reject']))<details @if($isFailedReturn) open @endif><summary>{{ $decisionTitle }}</summary>@endif
<section class="card ops-card" @if($renewalIntake) id="renewal-pickup-booking" @endif style="padding:1.5rem;margin-block:1rem"><h2>{{ $renewalIntake ? 'حجز موعد استلام البطاقة' : $decisionTitle }}</h2><form method="POST" action="{{ route('employee.applications.decisions', $reviewRouteParameters) }}" @if($action === 'return') id="review-return-form" @endif>@csrf<input type="hidden" name="action" value="{{ $action }}">
@if($action === 'return')
    <input type="hidden" name="review_return_request" value="{{ $application->id }}">
    <input type="hidden" name="_error_bag" value="employeeReviewReturn">
@endif
<input type="hidden" name="decision_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="expected_version" value="{{ $application->review_version }}"><input type="hidden" name="expected_rules_version" value="{{ $application->service->rules_version }}"><input type="hidden" name="expected_fingerprint" value="{{ $fingerprint }}">
@if(($action === 'accept' && $initialIdentity && in_array($application->service_code, ['identity-first-issue', 'identity-renewal', 'identity-lost'], true)) || ($action === 'approve' && \App\Services\DocumentRenewal::applies($application)))
    @php($appointmentLabel = in_array($application->service_code, ['identity-renewal', 'identity-lost'], true) ? 'الاستلام' : 'الحضور')
    @php($existingVisit = app(\App\Services\Operations\AppointmentBookings::class)->existingForAcceptance($application)?->slot)
    @if($existingVisit)
        <p>موعد {{ $appointmentLabel }} المسجل <bdi>{{ $existingVisit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }}</bdi> · {{ $existingVisit->center }}</p>
    @else
    @php($visitSlots = \App\Models\AppointmentSlot::where('government_service_id', $application->government_service_id)->where('is_active', true)->where('starts_at', '>', now())->withCount(['bookings as reserved' => fn ($query) => $query->whereIn('status', ['booked', 'confirmed', 'completed', 'no_show'])])->orderBy('starts_at')->get()->filter(fn ($slot) => $slot->reserved < $slot->capacity))
    @if($visitSlots->isNotEmpty())
    <label for="accept-visit-slot">موعد {{ $appointmentLabel }}</label>
    <select name="appointment_slot_id" id="accept-visit-slot" class="form-control" required>
        <option value="">اختر موعدًا متاحًا</option>
        @foreach($visitSlots as $slot)
            <option value="{{ $slot->id }}" @selected((int) old('appointment_slot_id') === $slot->id)>{{ $slot->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }} — {{ $slot->center }}</option>
        @endforeach
    </select>
    @else
        <label for="visit-start">تاريخ ووقت {{ $appointmentLabel }}</label>
        <input id="visit-start" class="form-control" type="datetime-local" name="visit_starts_at" value="{{ old('visit_starts_at') }}" required>
        <label for="visit-center">{{ $renewalIntake ? 'اسم مركز الاستلام وعنوانه' : 'مركز '.$appointmentLabel }}</label>
        <input id="visit-center" class="form-control" name="visit_center" value="{{ old('visit_center') }}" maxlength="150" required>
        <p>مدة الموعد 30 دقيقة بتوقيت {{ config('operations.timezone') }}.</p>
    @endif
    @endif
    <p>{{ $renewalIntake ? 'الموعد مخصص لاستلام البطاقة بعد تجهيزها. تظهر تفاصيله للمواطن بعد تأكيد السداد.' : 'يظهر الموعد للمواطن بعد تأكيد السداد.' }}</p>
    @if($renewalIntake)
        <label><input type="checkbox" name="renewal_review_confirmed" value="1" required @checked(old('renewal_review_confirmed'))> أقر بأنني راجعت الصور المرفقة وتحققت من مطابقة الصورة الشخصية، وقمت بتحديد موعد استلام البطاقة للمواطن.</label>
    @endif
@endif
@if(in_array($action,['return','reject']))<label for="public-{{ $action }}" style="display:block;margin-block:1rem .4rem">السبب الذي يظهر للمواطن</label><textarea class="form-control" name="public_reason" id="public-{{ $action }}" minlength="3" maxlength="2000" required @if($isFailedReturn && ($returnErrors->has('public_reason') || $returnErrors->has('citizen_visible_reason'))) aria-invalid="true" aria-describedby="return-public-error" @endif>{{ $isFailedReturn ? $returnText(old('public_reason')) : '' }}</textarea>
@if($isFailedReturn && ($returnErrors->has('public_reason') || $returnErrors->has('citizen_visible_reason')))<p id="return-public-error" class="text-danger">{{ $returnErrors->first('public_reason') ?: $returnErrors->first('citizen_visible_reason') }}</p>@endif
@endif
@if($action==='return')
    @if($isFailedReturn && $returnErrors->has('deficiencies'))
        <p class="text-danger">{{ $returnErrors->first('deficiencies') }}</p>
    @endif
<p>حدد نقصًا أو أكثر. field لحقل النموذج، attachment لرمز المرفق، requirement لرمز شرط التحقق، أو other لاستكمال يدوي.</p>
@if($initialIdentity)
<p>لإعادة عنصر محدد اختر «شرط تحقق» واستخدم <bdi>initial_identity.photo</bdi> للصورة.
@if($application->identityCardForm->isRenewal())
استخدم <bdi>initial_identity.previous_card</bdi> للبطاقة السابقة.
@else
استخدم <bdi>initial_identity.witness_1</bdi> للشاهد الأول أو <bdi>initial_identity.witness_2</bdi> للشاهد الثاني.
@endif
</p>
@endif
@for($i = 0; $i < min(20, max(5, count($returnRows))); $i++)
    @php($row = is_array($returnRows[$i] ?? null) ? $returnRows[$i] : [])
    @php($rowKey = 'deficiencies.'.$i)
    <fieldset style="margin-block:1rem">
        <legend>نقص {{ $i+1 }} {{ $i===0?'(مطلوب)':'(اختياري)' }}</legend>
        @if($isFailedReturn && $returnErrors->has($rowKey))
            <p class="text-danger">{{ $returnErrors->first($rowKey) }}</p>
        @endif
        <label for="type-{{ $i }}" style="display:block;margin-block:1rem .4rem">النوع</label>
        <select class="form-control" name="deficiencies[{{ $i }}][target_type]" id="type-{{ $i }}" @if($isFailedReturn && $returnErrors->has($rowKey.'.target_type')) aria-invalid="true" aria-describedby="return-target_type-error-{{ $i }}" @endif>
            @foreach(['other' => 'استكمال يدوي', 'field' => 'حقل في النموذج', 'attachment' => 'مرفق', 'requirement' => 'شرط تحقق'] as $type => $label)
                <option value="{{ $type }}" @selected(($row['target_type'] ?? 'other') === $type)>{{ $label }}</option>
            @endforeach
        </select>
        @if($isFailedReturn && $returnErrors->has($rowKey.'.target_type'))<p id="return-target_type-error-{{ $i }}" class="text-danger">{{ $returnErrors->first($rowKey.'.target_type') }}</p>@endif
        <label for="key-{{ $i }}" style="display:block;margin-block:1rem .4rem">رمز الحقل أو المرفق أو الشرط</label>
        <input class="form-control" name="deficiencies[{{ $i }}][target_key]" id="key-{{ $i }}" value="{{ $returnText($row['target_key'] ?? null) }}" maxlength="100" @required($i===0) @if($isFailedReturn && $returnErrors->has($rowKey.'.target_key')) aria-invalid="true" aria-describedby="return-target_key-error-{{ $i }}" @endif>
        @if($isFailedReturn && $returnErrors->has($rowKey.'.target_key'))<p id="return-target_key-error-{{ $i }}" class="text-danger">{{ $returnErrors->first($rowKey.'.target_key') }}</p>@endif
        <label for="description-{{ $i }}" style="display:block;margin-block:1rem .4rem">وصف واضح للنقص وطريقة استكماله</label>
        <input class="form-control" name="deficiencies[{{ $i }}][description]" id="description-{{ $i }}" value="{{ $returnText($row['description'] ?? null) }}" minlength="3" maxlength="500" @required($i===0) @if($isFailedReturn && $returnErrors->has($rowKey.'.description')) aria-invalid="true" aria-describedby="return-description-error-{{ $i }}" @endif>
        @if($isFailedReturn && $returnErrors->has($rowKey.'.description'))<p id="return-description-error-{{ $i }}" class="text-danger">{{ $returnErrors->first($rowKey.'.description') }}</p>@endif
    </fieldset>
@endfor
<p>حقول النموذج: {{ implode('، ',array_column($application->service_snapshot['application_fields']??[],'key')) ?: 'لا توجد' }}. المرفقات: {{ implode('، ',array_column($application->service_snapshot['verification_rules']['documents']??[],'code')) ?: 'لا توجد' }}.</p>@endif
@if($action!=='start' && !($isLostCardReview && $action === 'reject'))<label for="internal-{{ $action }}" style="display:block;margin-block:1rem .4rem">ملاحظات داخلية للمخولين فقط</label><textarea class="form-control" name="internal_notes" id="internal-{{ $action }}" maxlength="2000" @if($isFailedReturn && $returnErrors->has('internal_notes')) aria-invalid="true" aria-describedby="return-internal-error" @endif>{{ $isFailedReturn ? $returnText(old('internal_notes')) : '' }}</textarea>
@if($isFailedReturn && $returnErrors->has('internal_notes'))<p id="return-internal-error" class="text-danger">{{ $returnErrors->first('internal_notes') }}</p>@endif
@endif
@if($action==='approve')<p>يعاد فحص جميع الشروط الإلزامية. لا ينشئ القرار وثيقة أو رقمًا رسميًا.</p>@endif
<div style="margin-block-start:1rem"><button class="btn {{ $action === 'reject' ? 'btn-danger' : 'btn-primary' }}" type="submit">{{ $renewalIntake ? 'تم التحقق' : ($isLostCardReview && $action === 'reject' ? 'رفض الطلب' : $decisionTitle) }}</button></div></form></section>
@if($initialIdentity && in_array($action, ['return', 'reject']))</details>@endif
@endif @endforeach
@can('resolveReview',$application)
@foreach($application->deficiencies->where('status','awaiting_review') as $deficiency)
<form class="card ops-card" style="padding:1.5rem;margin-block:1rem" method="POST" action="{{ route('employee.applications.deficiencies.resolve',[$application->id,$deficiency->id]) }}">@csrf<input type="hidden" name="expected_version" value="{{ $application->review_version }}"><input type="hidden" name="expected_rules_version" value="{{ $application->service->rules_version }}"><input type="hidden" name="expected_fingerprint" value="{{ $fingerprint }}"><h3>التحقق من استكمال: {{ $deficiency->description }}</h3><p>رد المواطن: {{ $deficiency->citizen_response }}</p><label for="resolve-{{ $deficiency->id }}" style="display:block;margin-block:1rem .4rem">ملاحظة التحقق الداخلية</label><input class="form-control" name="resolution_note" id="resolve-{{ $deficiency->id }}" minlength="3" maxlength="500" required><div style="margin-block-start:1rem"><button class="btn btn-outline">توثيق استكمال النقص</button></div></form>
@endforeach @endcan

@if(((in_array($application->service_code, ['identity-first-issue', 'identity-renewal', 'identity-lost'], true) && $application->identityCardForm)
        || $application->service_code === 'birth-certificate-first-issue')
        && in_array($application->status, ['accepted', 'approved'], true)
        && $application->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])->exists())
<div class="card ops-card" style="padding:1.5rem;margin-block:1.25rem;border-inline-start:4px solid var(--accent, #00897b);background:rgba(0,137,123,0.03);">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1.25rem;">
        <div>
            <h3 style="margin:0 0 0.4rem;color:#0f3f38;font-size:1.15rem;display:flex;align-items:center;gap:0.5rem;">
                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                مراجعة ومعاينة وثيقة البطاقة الشخصية
            </h3>
            <p style="margin:0;color:var(--text-muted, #555);font-size:0.92rem;line-height:1.6;">حُجز موعد {{ in_array($application->service_code, ['identity-renewal', 'identity-lost'], true) ? 'الاستلام' : 'الحضور' }} للمواطن. يمكنك الآن الانتقال إلى صفحة مراجعة ومعاينة وجهي الوثيقة (PVC) والتحقق من صحة واكتمال البيانات قبل الطباعة النهائية.</p>
        </div>
        <div>
            <a href="{{ route('employee.applications.document-preview', ['application' => $application->id, 'citizen_id' => $application->user_id]) }}" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:0.5rem;font-size:1rem;font-weight:700;padding:0.75rem 1.5rem;box-shadow:0 2px 6px rgba(0,0,0,0.12);">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                مراجعة الوثيقة
            </a>
        </div>
    </div>
</div>
@endif

<a href="{{ $returnUrl }}">{{ $returnToDashboard ? 'العودة إلى لوحة الموظف' : 'العودة إلى قائمة المراجعة' }}</a></div></section>

@if($failedReturn)
@push('scripts')
<script>
(() => {
    const form = document.getElementById('review-return-form');
    const invalid = form?.querySelector('[aria-invalid="true"]:not(:disabled)');
    const summary = document.getElementById('review-return-errors');
    (invalid ?? summary)?.focus();
})();
</script>
@endpush
@endif
@endsection
