@extends('layouts.public')
@section('title', 'المواعيد والفحوصات والرسوم')
@section('content')
@php($prefix = auth()->user()->role === 'employee' ? 'employee' : 'citizen')
@php($identityJourney = \App\Services\Identity\IdentityJourney::applies($application))
@php($identityScheduling = !$identityJourney || ($application->status==='accepted' && app(\App\Services\Identity\IdentityJourney::class)->paid($application) && !$application->identityCardForm->arrived_at))
<section class="section"><div class="container"><div class="ops-page-head"><h1>المواعيد والفحوصات والرسوم</h1><p class="ops-help">تابع الموعد والفحص والالتزام المالي لهذا الطلب. تظهر إجراءات التعديل وفق صلاحية الحساب وحالة الطلب.</p></div><h2>{{ $service->name }}</h2><p>الطلب: {{ $application->reference }} — {{ $application->statusLabel() }}</p>
@include('operations.messages')
@include('components.identity-journey-summary')
@include('components.requirements-result', ['requirementsResult'=>$report->toArray()])
<section class="card ops-card mb-3" style="padding:1.5rem"><h2>المواعيد المتاحة</h2><p>الأوقات بتوقيت {{ config('operations.timezone') }}. التوفر يعاد التحقق منه عند تأكيد الحجز.</p>
@php($showSlotForms = $prefix === 'employee' || $slots->isNotEmpty())
@can('operate', $application)
@if($identityScheduling && $showSlotForms)
<form method="POST" action="{{ route($prefix.'.applications.appointments.store',$application->id) }}">@csrf
<label for="request-slot" style="display:block;margin-block:1rem .4rem">اختر الفترة ومركز الخدمة</label><select class="form-control" id="request-slot" name="slot_id" required><option value="">اختر موعدًا</option>@foreach($slots as $slot)<option value="{{ $slot->id }}">{{ $slot->center }} — {{ $slot->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }} — المتبقي {{ $slot->capacity-$slot->bookings_count }}</option>@endforeach</select><div style="margin-block-start:1rem"><button class="btn btn-primary" type="submit">حجز الموعد</button></div></form>
@endif @endcan
@if($slots->isEmpty())
    @if($prefix === 'citizen' && $slots->total() > 0)
        <p>لا توجد فترات في هذه الصفحة. <a href="{{ $slots->url(1) }}">عرض الصفحة الأولى للفترات المتاحة</a>.</p>
    @else
        <p>لا توجد فترات متاحة حاليًا. راجع مركز الخدمة.</p>
    @endif
@endif
{{ $slots->links() }}
<h3>سجل مواعيد الطلب</h3>
@forelse($appointments as $appointment)
<article class="card ops-card mb-3" style="padding:1rem"><p>{{ $appointment->slot->center }} — {{ $appointment->slot->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }} — {{ $appointment->statusLabel() }}</p>
@can('operate',$application)
@if(in_array($appointment->status,['booked','confirmed']) && $identityScheduling)
<form method="POST" action="{{ route($prefix.'.appointments.update',$appointment) }}">@csrf @method('PATCH')<input type="hidden" name="action" value="cancel"><div style="margin-block-start:1rem"><button class="btn btn-outline">إلغاء الموعد</button></div></form>
@if($showSlotForms)
<form method="POST" action="{{ route($prefix.'.appointments.update',$appointment) }}">@csrf @method('PATCH')<input type="hidden" name="action" value="reschedule"><label for="reschedule-{{ $appointment->id }}" style="display:block;margin-block:1rem .4rem">إعادة الجدولة</label><select class="form-control" name="slot_id" id="reschedule-{{ $appointment->id }}" required><option value="">اختر فترة بديلة</option>@foreach($slots as $slot)<option value="{{ $slot->id }}">{{ $slot->center }} — {{ $slot->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }}</option>@endforeach</select><div style="margin-block-start:1rem"><button class="btn btn-outline">تأكيد إعادة الجدولة</button></div></form>
@endif
@if($prefix==='employee')<form method="POST" action="{{ route('employee.appointments.update',$appointment) }}">@csrf @method('PATCH')<label for="state-{{ $appointment->id }}" style="display:block;margin-block:1rem .4rem">تحديث حالة الحضور</label><select class="form-control" name="action" id="state-{{ $appointment->id }}"><option value="confirmed">مؤكد</option>@if(!$identityJourney)<option value="completed">مكتمل</option>@endif<option value="no_show">لم يحضر</option></select><div style="margin-block-start:1rem"><button class="btn btn-outline">حفظ حالة الموعد</button></div></form>@endif
@endif @endcan</article>
@empty<p>لم يُحجز موعد لهذا الطلب.</p>@endforelse
</section>
<section class="card ops-card mb-3" style="padding:1.5rem"><h2>الفحوصات الطبية</h2>
@if($service->verification_rules['medical']['required'] ?? false)
@forelse($examinations as $exam)<article class="card ops-card mb-3" style="padding:1rem"><p>{{ $loop->first ? 'أحدث نتيجة: ' : 'نتيجة سابقة: ' }}{{ $exam->resultLabel() }} — الفحص: {{ $exam->examined_at?->format('Y-m-d') ?? 'لم يجر بعد' }} — الصلاحية: {{ $exam->expires_at?->format('Y-m-d') ?? 'غير مسجلة' }}</p>@if($prefix==='employee' && auth()->user()->canReviewService($service->id, 'can_manage_medical'))<p>مرجع الإدخال اليدوي: {{ $exam->source_reference }}</p><p>ملاحظات طبية داخلية: {{ $exam->private_notes ?? 'لا توجد' }}</p>@endif</article>@empty<p>لا توجد نتيجة فحص مسجلة. غياب النتيجة لا يعني النجاح.</p>@endforelse
@if(auth()->user()->role === 'employee' && auth()->user()->canReviewService($service->id, 'can_manage_medical'))
<form method="POST" action="{{ route('employee.applications.examinations.store',$application->id) }}">@csrf<input type="hidden" name="expected_id" value="{{ $examinations->first()?->id ?? 0 }}"><input type="hidden" name="expected_rules_version" value="{{ $service->rules_version }}">
<p>إدخال يدوي لموظف مخول بناءً على مستند صادر من الجهة المختصة؛ لا يوجد تحقق طبي خارجي آلي.</p>
<h3>تسجيل نتيجة الفحص</h3><label for="exam-result" style="display:block;margin-block:1rem .4rem">النتيجة</label><select class="form-control" name="result" id="exam-result" required><option value="pending">قيد الانتظار</option><option value="passed">ناجح</option><option value="failed">غير ناجح</option><option value="retest">يحتاج إلى إعادة فحص</option></select>
<label for="exam-date" style="display:block;margin-block:1rem .4rem">تاريخ الفحص</label><input class="form-control" type="date" name="examined_at" id="exam-date">
<label for="exam-expiry" style="display:block;margin-block:1rem .4rem">تاريخ الانتهاء الموثق (عند اشتراطه)</label><input class="form-control" type="date" name="expires_at" id="exam-expiry">
<label for="exam-source" style="display:block;margin-block:1rem .4rem">مرجع النتيجة من الجهة الطبية</label><input class="form-control" name="source_reference" id="exam-source" required maxlength="255">
<label for="exam-appointment" style="display:block;margin-block:1rem .4rem">الموعد المرتبط (اختياري)</label><select class="form-control" name="citizen_appointment_id" id="exam-appointment"><option value="">دون ربط بموعد</option>@foreach($appointments as $appointment)<option value="{{ $appointment->id }}">{{ $appointment->slot->center }} — {{ $appointment->statusLabel() }}</option>@endforeach</select>
<label for="exam-notes" style="display:block;margin-block:1rem .4rem">ملاحظات داخلية لا تظهر للمواطن</label><textarea class="form-control" name="private_notes" id="exam-notes" maxlength="2000"></textarea>
@if($application->service_code === 'license-first-issue')
<fieldset><legend>تفاصيل الفحص الطبية (مشفرة ومحجوبة عن المواطن)</legend>
@foreach(['physical_safety'=>'السلامة البدنية','limbs_safety'=>'سلامة الأطراف','vision'=>'فحص النظر','hearing'=>'اختبار السمع'] as $key=>$label)
<label class="form-label">{{ $label }}<select class="form-control" name="medical_findings[{{ $key }}]"><option value="normal">سليم</option><option value="concern">يحتاج مراجعة</option></select></label>
@endforeach
<label class="form-label">حالة الإعاقة<select class="form-control" name="medical_findings[disability]"><option value="none">لا توجد ملاحظة مسجلة</option><option value="recorded">ملاحظة مسجلة</option><option value="requires_review">تحتاج مراجعة المختص</option></select></label>
<label class="form-label"><input type="checkbox" name="medical_findings[glasses]" value="1"> يستخدم نظارة</label>
<label class="form-label">التقييم النفسي<select class="form-control" name="medical_findings[psychological]"><option value="normal">لا توجد ملاحظة مسجلة</option><option value="requires_review">تحتاج مراجعة المختص</option></select></label>
<label class="form-label">سبب الفحص الإضافي<textarea class="form-control" name="medical_findings[additional_reason]" maxlength="1000"></textarea></label>
<label class="form-label">موعد المتابعة<input class="form-control" type="date" name="medical_findings[follow_up_at]" min="{{ today()->toDateString() }}"></label>
</fieldset>
@endif
<div style="margin-block-start:1rem"><button class="btn btn-primary">تسجيل نسخة جديدة من النتيجة</button></div></form>
@else
<p>تفاصيل الفحص الطبي متاحة للموظف الطبي المخوّل فقط.</p>
@endif
@else<p>لا تشترط قواعد هذه الخدمة فحصًا طبيًا.</p>@endif
</section>
@if($application->service_code === 'license-first-issue')
<section class="card ops-card mb-3" style="padding:1.5rem" dir="rtl"><h2>نتائج اختبارات القيادة</h2>
@forelse($drivingTests as $attempt)
  <p>{{ $attempt->test_type === 'theory' ? 'نظري' : 'عملي' }} — المحاولة {{ $attempt->attempt_number }} — {{ ['passed'=>'ناجح','failed'=>'راسب','deferred'=>'مؤجل'][$attempt->result] }} — {{ $attempt->tested_at->format('Y-m-d') }} — {{ $attempt->recorder->name }}</p>
  @if($attempt->vehicle_details)<p>المركبة: {{ implode(' — ', array_filter($attempt->vehicle_details)) }}</p>@endif
@empty<p>لم تُسجل نتائج اختبارات بعد.</p>@endforelse
@if(auth()->user()->role === 'employee' && auth()->user()->canReviewService($service->id, 'can_manage_tests'))
<form method="POST" action="{{ route('employee.applications.driving-tests.store', $application->id) }}">@csrf
<label class="form-label" for="driving-test-type">نوع الاختبار</label><select class="form-control" id="driving-test-type" name="test_type" required><option value="theory">نظري</option><option value="practical">عملي</option></select>
<label class="form-label" for="driving-test-result">النتيجة</label><select class="form-control" id="driving-test-result" name="result" required><option value="passed">ناجح</option><option value="failed">راسب</option><option value="deferred">مؤجل</option></select>
<label class="form-label" for="driving-test-date">تاريخ الاختبار</label><input class="form-control" id="driving-test-date" type="date" name="tested_at" max="{{ today()->toDateString() }}" required>
<div data-test-scores="theory"><p>التقييم النظري</p>@foreach(['traffic_rules'=>'قواعد المرور','traffic_signs'=>'الإشارات المرورية','vehicle_mechanics'=>'مبادئ ميكانيكا المركبات','first_aid'=>'الإسعافات الأولية'] as $key=>$label)<label class="form-label">{{ $label }}<select class="form-control" name="scores[{{ $key }}]" disabled><option value="">—</option><option>جيد</option><option>جيد جدًا</option><option>ممتاز</option><option>ناجح</option><option>راسب</option></select></label>@endforeach</div>
<div data-test-scores="practical" hidden><p>بيانات المركبة المستخدمة (اختيارية)</p><label class="form-label">نوع المركبة<input class="form-control" name="vehicle_details[vehicle_type]" maxlength="80" disabled></label><label class="form-label">الصانع<input class="form-control" name="vehicle_details[make]" maxlength="80" disabled></label><label class="form-label">الطراز<input class="form-control" name="vehicle_details[model]" maxlength="80" disabled></label><label class="form-label">مرجع لوحة تجريبي<input class="form-control" name="vehicle_details[plate_reference]" maxlength="80" disabled></label><p>تقييم القيادة</p>@foreach(['driving_skills'=>'مهارات القيادة','signals'=>'الالتزام بالإشارات','road_safety'=>'السلامة أثناء القيادة','vehicle_control'=>'التحكم في المركبة'] as $key=>$label)<label class="form-label">{{ $label }}<select class="form-control" name="scores[{{ $key }}]" disabled><option value="">—</option><option>جيد</option><option>جيد جدًا</option><option>ممتاز</option><option>ناجح</option><option>راسب</option></select></label>@endforeach</div>
<label class="form-label" for="driving-test-notes">ملاحظات الفاحص</label><textarea class="form-control" id="driving-test-notes" name="notes" maxlength="1000"></textarea>
<button class="btn btn-primary" type="submit">حفظ نتيجة الاختبار</button></form>
<script>
document.getElementById('driving-test-type')?.addEventListener('change', function () {
  document.querySelectorAll('[data-test-scores]').forEach(panel => {
    const active = panel.dataset.testScores === this.value;
    panel.hidden = !active;
    panel.querySelectorAll('input,select,textarea').forEach(input => input.disabled = !active);
  });
});
</script>
@endif
</section>
@endif
<section class="card ops-card mb-3" style="padding:1.5rem"><h2>رسوم الطلب والسداد</h2>
@if($charge)
<p>المستحق وقت إنشاء الالتزام: {{ $charge->amount }} {{ $charge->currency }} — {{ $charge->statusLabel() }}</p>
<p>المتبقي: {{ $charge->status==='paid' || $charge->status==='not_required' ? '0.00' : $charge->amount }} {{ $charge->currency }}</p>
@if($charge->payment)<p>سداد يدوي: {{ $charge->payment->amount }} {{ $charge->payment->currency }} — {{ $charge->payment->paid_at->format('Y-m-d') }} — مرجع الإيصال {{ $charge->payment->receipt_reference }}</p><p>الطريقة: {{ $charge->payment->method === 'cash' ? 'نقدي بإيصال موثق' : 'تحويل بنكي مسجل يدويًا' }}. لا توجد بوابة دفع إلكترونية متكاملة.</p>@endif
@else<p>لم ينشأ التزام مالي بعد. الرسم المحفوظ مع الطلب: {{ $application->service_fee === null ? 'غير معروف؛ لا يُفترض صفرًا' : $application->service_fee.' '.$application->service_currency }}</p>
@can('recordOperations',$application)<form method="POST" action="{{ route('employee.applications.charges.store',$application->id) }}">@csrf<div style="margin-block-start:1rem"><button class="btn btn-outline">إنشاء الرسم من بيانات الطلب المحفوظة</button></div></form>@endcan
@endif
@can('recordOperations',$application)
@if((!$charge || $charge->status==='due') && !$identityJourney)
<form method="POST" action="{{ route('employee.applications.payments.store',$application->id) }}">@csrf
<p>يجب التحقق من الإيصال الأصلي قبل التسجيل. لا تعتمد العملية على تصريح المواطن بأنه دفع.</p>
<h3>بيانات الإيصال والسداد</h3><label for="payment-amount" style="display:block;margin-block:1rem .4rem">المبلغ الكامل</label><input class="form-control" name="amount" id="payment-amount" value="{{ $charge?->amount ?? $application->service_fee }}" inputmode="decimal" required>
<label for="payment-currency" style="display:block;margin-block:1rem .4rem">العملة</label><input class="form-control" name="currency" id="payment-currency" value="{{ $charge?->currency ?? $application->service_currency }}" maxlength="20" required>
<label for="payment-reference" style="display:block;margin-block:1rem .4rem">مرجع الإيصال الفريد (حروف إنجليزية وأرقام)</label><input class="form-control" name="receipt_reference" id="payment-reference" maxlength="150" required>
<label for="payment-date" style="display:block;margin-block:1rem .4rem">تاريخ السداد</label><input class="form-control" name="paid_at" id="payment-date" type="date" required>
<label for="payment-method" style="display:block;margin-block:1rem .4rem">الطريقة</label><select class="form-control" name="method" id="payment-method"><option value="cash">نقدي بإيصال موثق</option><option value="bank_transfer">تحويل بنكي — تحقق يدوي</option></select><div style="margin-block-start:1rem"><button class="btn btn-primary">تسجيل السداد اليدوي</button></div></form>
@endif @endcan
</section>
<a href="{{ $prefix==='citizen' ? route('citizen.applications.show',$application->id) : route('employee.applications.review',$application->id) }}">العودة إلى تفاصيل الطلب</a>
</div></section>
@endsection




