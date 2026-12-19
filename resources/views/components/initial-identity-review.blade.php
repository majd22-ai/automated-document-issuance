@php
    $identityForm = $application->identityCardForm;
    $renewal = $identityForm->isRenewal() ? app(\App\Services\Identity\IdentityRenewals::class) : null;
    $lostReplacement = $identityForm->isLostReplacement();
    $renewalCopy = $renewal?->cardCopy($identityForm);
    $renewalBack = $renewal?->cardCopy($identityForm, back: true);
@endphp
<section aria-label="المراجعة الأولية لمعاملة الهوية">
<h2>ملف معاملة الهوية — المراجعة الأولية</h2>
@if($renewal)
<p>راجع جودة صور البطاقة ثم قارن الصورة الشخصية الحديثة بصورة الوجه في البطاقة الأمامية.</p>
<div style="overflow-x:auto">
<table class="table">
    <caption>نتائج التحقق الآلي من طلب التجديد</caption>
    <thead><tr><th scope="col">الفحص</th><th scope="col">النتيجة</th><th scope="col">التفاصيل</th></tr></thead>
    <tbody>
        @foreach(['renewal_national_id' => 'صحة الرقم الوطني', 'renewal_civil_match' => 'مطابقة الاسم والبيانات مع السجل المدني', 'renewal_civil_record' => 'وجود القيد المدني وصلاحيته', 'duplicate_request' => 'كشف الطلبات المكررة', 'previous_document' => 'أهلية التجديد'] as $code => $label)
            @php($check = $report->checks[$code] ?? null)
            <tr><th scope="row">{{ $label }}</th><td>{{ $check?->state->label() ?? 'لم يُجر الفحص' }}</td><td>{{ $check?->message ?? 'راجع نتيجة التحقق الحالية.' }}</td></tr>
        @endforeach
    </tbody>
</table>
</div>
<article class="card ops-card" style="padding:1.5rem;margin-block:1rem" aria-label="بيانات المواطن للتحقق من السجل المدني">
    <h3>بيانات المواطن للتحقق من محاكاة السجل المدني</h3>
    <dl class="review-photo-identity">
        <dt>اسم المواطن</dt><dd>{{ $registryIdentity?->name ?? (data_get($identityForm->data, 'applicant_name') ?: $application->citizen->name) }}</dd>
        <dt>الرقم الوطني</dt><dd><bdi>{{ $registryIdentity?->national_id ?: data_get($identityForm->data, 'national_id') ?: ($application->citizen->national_id ?: 'غير مسجل') }}</bdi></dd>
        @if($birthDate = $registryIdentity?->birth_date ?? data_get($identityForm->data, 'birth_date'))
            <dt>تاريخ الميلاد</dt><dd><bdi>{{ $birthDate }}</bdi></dd>
        @endif
        @if($birthPlace = $registryIdentity?->birth_place ?? data_get($identityForm->data, 'birth_place'))
            <dt>مكان الميلاد</dt><dd>{{ $birthPlace }}</dd>
        @endif
        @if($registryIdentity?->father_name)
            <dt>اسم الأب</dt><dd>{{ $registryIdentity->father_name }}</dd>
        @endif
        @if($registryIdentity?->mother_name)
            <dt>اسم الأم</dt><dd>{{ $registryIdentity->mother_name }}</dd>
        @endif
        @if($registryIdentity?->gender)
            <dt>الجنس</dt><dd>{{ $registryIdentity->gender }}</dd>
        @endif
        @if($registryIdentity?->nationality)
            <dt>الجنسية</dt><dd>{{ $registryIdentity->nationality }}</dd>
        @endif
        @if($previousCardNumber = $renewal->previous($identityForm)?->document_number)
            <dt>رقم البطاقة السابقة</dt><dd><bdi>{{ $previousCardNumber }}</bdi></dd>
        @endif
    </dl>
    @can('viewAnyDemoCivilRegistry', \App\Models\User::class)
        <p style="margin-block-start:1rem;margin-block-end:0"><button type="button" class="btn btn-outline" data-demo-registry-open data-ops-open="demo" aria-controls="operations-tools">فتح السجل المدني التجريبي</button></p>
    @endcan
</article>
@else
<p>{{ $lostReplacement ? 'راجع جودة الصورة الشخصية وبيانات المواطن وبلاغ الفقدان، ثم أكد المراجعة وحدد موعد الاستلام.' : 'ابدأ باستلام الطلب، ثم راجع الصورة الشخصية وبيانات الشاهدين. القبول المبدئي متاح بعد اكتمال المهام الثلاث.' }}</p>
@endif
@if($application->status === 'submitted')
@can('transition', [$application, \App\Enums\ServiceRequestStatus::UnderReview])
<form method="POST" action="{{ route('employee.applications.decisions', $reviewRouteParameters) }}">@csrf
<input type="hidden" name="action" value="start"><input type="hidden" name="decision_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="expected_version" value="{{ $application->review_version }}"><input type="hidden" name="expected_rules_version" value="{{ $application->service->rules_version }}"><input type="hidden" name="expected_fingerprint" value="{{ $fingerprint }}">
<button class="btn btn-primary">استلام الطلب وبدء المراجعة</button></form>
@else<p>الطلب مسند إلى موظف آخر؛ القرارات متاحة للمختص بالطلب.</p>@endcan
@endif
@foreach($initialTasks as $taskKey => $task)
<article class="card ops-card" style="padding:1.5rem;margin-block:1rem" id="identity-task-{{ $taskKey }}">
<h3>{{ $task['label'] }}</h3>
<p><strong>{{ $task['approved'] ? 'مكتملة' : ($task['ready'] ? 'بانتظار قرار الموظف' : 'أدلة ناقصة أو غير متطابقة') }}</strong></p>
<p>{{ $task['message'] }}</p>
@if($task['issues'])<ul>@foreach($task['issues'] as $issue)<li>{{ $issue }}</li>@endforeach</ul>@endif
@if($taskKey === 'photo')
    @if($renewal)
        <div class="renewal-card-previews renewal-photo-comparison">
            <figure class="renewal-card-preview">
                <figcaption>الصورة الشخصية الحديثة</figcaption>
                @if($identityForm->photo?->intact())
                    <x-review-image-dialog id="review-citizen-photo" :source="route('citizen.identity-card.photo', $identityForm)"
                                           title="الصورة الشخصية الحديثة" label="تكبير الصورة الشخصية" :thumbnail="true" />
                @else
                    <p>الصورة الشخصية غير متاحة.</p>
                @endif
            </figure>
            <figure class="renewal-card-preview">
                <figcaption>الوجه الأمامي للبطاقة السابقة</figcaption>
                @if($renewalCopy?->intact() && in_array($renewalCopy->mime_type, ['image/jpeg', 'image/png'], true))
                    <x-review-image-dialog id="review-renewal-reference" :source="route('attachments.preview', $renewalCopy)"
                                           title="الوجه الأمامي للبطاقة السابقة" label="تكبير صورة البطاقة الأمامية" :thumbnail="true" />
                @else
                    <p>صورة البطاقة الأمامية غير متاحة للمقارنة.</p>
                @endif
            </figure>
        </div>
    @else
    @if($identityForm->photo?->intact())
        <x-review-image-dialog id="review-citizen-photo" :source="route('citizen.identity-card.photo', $identityForm)"
                               title="الصورة الشخصية للمواطن" label="تكبير الصورة الشخصية" :thumbnail="true" />
    @endif
    <dl class="review-photo-identity">
        <dt>اسم المواطن</dt><dd>{{ $registryIdentity?->name ?? (data_get($identityForm->data, 'applicant_name') ?: $application->citizen->name) }}</dd>
        @if($nationalId = $registryIdentity?->national_id ?: $application->citizen->national_id)
            <dt>الرقم الوطني</dt><dd><bdi>{{ $nationalId }}</bdi></dd>
        @else
            <dt>اسم المستخدم</dt><dd><bdi>{{ $application->citizen->username ?: 'غير مسجل' }}</bdi></dd>
        @endif
    </dl>
    <p>قرار الموافقة هنا لجودة الصورة وملاءمتها. مطابقة صاحبها تُستكمل عند الحضور.</p>
    @endif
@endif
@if($taskKey === 'previous_card')
    <div class="renewal-card-previews">
        @foreach(['front' => ['الوجه الأمامي', $renewalCopy], 'back' => ['الوجه الخلفي', $renewalBack]] as $side => [$title, $file])
            <figure class="renewal-card-preview">
                <figcaption>{{ $title }}</figcaption>
                @if($file?->intact() && in_array($file->mime_type, ['image/jpeg', 'image/png'], true))
                    <x-review-image-dialog :id="'review-renewal-card-'.$side"
                        :source="route('attachments.preview', $file)"
                        :title="$title.' للبطاقة السابقة'" :label="'تكبير '.$title" :thumbnail="true" />
                @elseif($file?->mime_type === 'application/pdf' && $file->intact())
                    <a class="btn btn-outline" href="{{ route('attachments.download', $file) }}">تنزيل مرفق {{ $title }}</a>
                @else
                    <p>{{ $file ? 'تعذّر عرض المرفق.' : 'لم تُرفق صورة لهذا الوجه.' }}</p>
                @endif
            </figure>
        @endforeach
    </div>
@endif
@if($task['comparisons'])
<p>مرجع الوثيقة في سجل المحاكاة: {{ $task['source_id'] ?? 'غير موجود' }} — وقت المقارنة: {{ $task['source_checked_at'] }}</p>
<div style="overflow-x:auto"><table class="table"><thead><tr><th scope="col">البيان</th><th scope="col">المرفوع</th><th scope="col">سجل المحاكاة</th><th scope="col">النتيجة</th></tr></thead><tbody>
@foreach($task['comparisons'] as $comparison)<tr><th scope="row">{{ $comparison['label'] }}</th><td>{{ $comparison['submitted'] ?: 'ناقص' }}</td><td>{{ $comparison['source'] ?: 'غير متاح' }}</td><td>{{ $comparison['match'] ? 'متطابق' : 'ناقص أو مختلف' }}</td></tr>@endforeach
</tbody></table></div>
@php($witnessPosition = (int) substr($taskKey, -1))
@if($identityForm->witnesses->firstWhere('position', $witnessPosition)?->selfieIntact())
<x-review-image-dialog :id="'review-witness-photo-'.$witnessPosition"
                       :source="route('citizen.identity-card.witness-selfie', [$identityForm, $witnessPosition])"
                       :title="'صورة الشاهد '.$witnessPosition.' مع وثيقته'" label="عرض صورة الشاهد مع وثيقته" :side="true" />
@else<p>صورة الشاهد مفقودة أو تعذر التحقق من سلامتها.</p>@endif
<p>رقم التواصل في السجل: {{ $task['source_phone'] ?: 'غير متاح' }}. سجل الموظفين التجريبي منفصل، ولا توجد مطابقة تلقائية بين السجلين بالاسم.</p>
@endif
@if($task['decision'])<p>آخر قرار: {{ ($task['decision']->details['outcome'] ?? '') === 'approved' ? 'موافقة' : 'يحتاج استكمالًا' }} — {{ $task['decision']->actor?->name }} — {{ $task['decision']->decided_at?->format('Y-m-d H:i') }}</p>
@if(!empty($task['decision']->details['note']))<p>{{ $task['decision']->details['note'] }}</p>@endif
@if(!empty($task['decision']->details['consent_reference']))
<p>دليل موافقة الشاهد المسجل: {{ ($task['decision']->details['consent_method'] ?? '') === 'signed_statement' ? 'إقرار موقع' : 'تأكيد مستقل موثق' }} — المرجع: {{ $task['decision']->details['consent_reference'] }}</p>
@endif
@endif
@can('resolveReview', $application)
<form method="POST" action="{{ route('employee.applications.identity-step', $application) }}">@csrf
<input type="hidden" name="task" value="{{ $taskKey }}"><input type="hidden" name="decision_token" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="fingerprint" value="{{ $task['fingerprint'] }}">
@if(str_starts_with($taskKey, 'witness_'))
<label for="consent-method-{{ $taskKey }}">دليل موافقة الشاهد المستقل</label>
<select class="form-control" name="consent_method" id="consent-method-{{ $taskKey }}"><option value="">اختر بعد التحقق من الدليل</option><option value="signed_statement">إقرار شهادة موقع تم فحصه</option><option value="independent_confirmation">تأكيد مستقل من الشاهد تم توثيقه</option></select>
<label for="consent-reference-{{ $taskKey }}">مرجع الإقرار أو سجل التأكيد</label>
<input class="form-control" id="consent-reference-{{ $taskKey }}" name="consent_reference" maxlength="200" value="{{ old('task') === $taskKey ? old('consent_reference') : '' }}">
<p>هذا توثيق إداري من الموظف بعد فحص الدليل؛ النظام لا يرسل تأكيدًا للشاهد تلقائيًا. لا يُطلب حضوره افتراضيًا.</p>
@endif
<label for="note-{{ $taskKey }}">ملاحظة المراجع أو سبب الاستكمال (اختياري)</label><textarea class="form-control" name="note" id="note-{{ $taskKey }}" maxlength="1000">{{ old('task') === $taskKey ? old('note') : '' }}</textarea>
<label><input type="checkbox" name="confirmed" value="1"> {{ $renewal && $taskKey === 'photo' && $renewal->requiresCardBack($identityForm) ? 'أؤكد مطابقة الصورة الشخصية لصورة الوجه في البطاقة الأمامية' : 'أؤكد إتمام الفحص اليدوي للأدلة المذكورة' }}</label>
<div style="margin-block-start:1rem"><button class="btn btn-primary" name="outcome" value="approved" @disabled(!$task['ready'])>اعتماد مراجعة العنصر</button> <button class="btn btn-outline" name="outcome" value="correction_required">تسجيل نقص في العنصر</button></div>
</form>
@endcan
</article>
@endforeach
<p>تسجيل النقص يحفظ الملاحظة داخليًا. لإشعار المواطن وفتح تصحيح العنصر استخدم «إعادة الطلب للاستكمال» أدناه وحدد العنصر المطلوب فقط.</p>
</section>
