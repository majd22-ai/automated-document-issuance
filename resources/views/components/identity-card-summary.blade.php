@php
    $summaryGroups = config('identity_card.fields', []);
    $isLostReplacement = $identityForm->isLostReplacement();
    if ($identityForm->isRenewal()) $summaryGroups = [3 => $summaryGroups[3]];
    if ($isLostReplacement) $summaryGroups = [];
    $groupTitles = [1 => 'البيانات الشخصية', 2 => 'بيانات الميلاد', 3 => 'العنوان والحالة الاجتماعية'];
    $witnessLabels = ['name'=>'الاسم الكامل','document_type'=>'نوع البطاقة','document_number'=>'رقم البطاقة','issued_place'=>'محل صدورها','issued_at'=>'تاريخ صدورها','employer'=>'جهة العمل','work_address'=>'مقر جهة العمل','phone'=>'رقم التلفون','address'=>'عنوان السكن','nearby_landmark'=>'جوار / أقرب معلم'];
@endphp
<div class="identity-summary">
    @if(!$identityForm->isRenewal() && !$isLostReplacement)@include('components.identity-attestation-stamp', ['attestation' => $identityForm->attestation])@endif
    <section class="identity-panel"><h3>بيانات الطلب</h3><dl class="identity-details">
        <div><dt>نوع الطلب</dt><dd>{{ $isLostReplacement ? 'إصدار بطاقة شخصية بدل فاقد' : ($identityForm->isRenewal() ? 'تجديد البطاقة الشخصية' : 'إصدار البطاقة الشخصية') }}</dd></div>
        <div><dt>المرجع الداخلي</dt><dd dir="ltr">{{ $identityForm->application?->reference ?? $identityForm->reference }}</dd></div>
        <div><dt>تاريخ التقديم</dt><dd>{{ $identityForm->submitted_at?->format('Y-m-d H:i') ?? 'مسودة — لم تُقدّم بعد' }}</dd></div>
        <div><dt>الحالة</dt><dd>{{ $identityForm->statusLabel() }}</dd></div>
    </dl></section>
    @if($isLostReplacement)
        <section class="identity-panel"><h3>بيانات بلاغ الفقدان والهوية</h3>
            <dl class="identity-details">
                @foreach(['loss_reference'=>'رقم بلاغ الفقدان','applicant_name'=>'الاسم الكامل','national_id'=>'الرقم الوطني','phone'=>'رقم الجوال','birth_date'=>'تاريخ الميلاد','birth_place'=>'مكان الميلاد','lost_on'=>'تاريخ الفقدان','loss_place'=>'مكان الفقدان','lost_card_number'=>'رقم البطاقة المفقودة'] as $key => $label)
                    @if(filled(data_get($identityForm->data, $key)))
                        <div><dt>{{ $label }}</dt><dd>{{ data_get($identityForm->data, $key) }}</dd></div>
                    @endif
                @endforeach
            </dl>
        </section>
    @endif
    @foreach($summaryGroups as $number => $group)
        <section class="identity-panel" aria-labelledby="summary-group-{{ $number }}">
            <h3 id="summary-group-{{ $number }}">{{ $groupTitles[$number] ?? 'البيانات' }}</h3>
            <dl class="identity-details">
                @foreach($group as $key => $field)
                    @php($value = data_get($identityForm->data, $key))
                    <div><dt>{{ $field['label'] }}</dt><dd>{{ ($field['options'][$value ?? ''] ?? $value) ?: 'غير مسجل' }}@error('data.'.$key)<p class="identity-field-error">{{ $message }}</p>@enderror</dd></div>
                @endforeach
            </dl>
        </section>
    @endforeach
    <section class="identity-panel"><h3>الصورة الشخصية</h3>
        @error('photo')<p class="identity-field-error">{{ $message }}</p>@enderror
        @if($identityForm->photo)<a href="{{ route('citizen.identity-card.photo', $identityForm) }}" target="_blank" rel="noopener"><img class="identity-photo" src="{{ route('citizen.identity-card.photo', $identityForm) }}" alt="الصورة الشخصية المرفقة"></a>@else<p>غير مسجلة</p>@endif
    </section>
    @foreach(($identityForm->isRenewal() || $isLostReplacement) ? [] : [1, 2] as $position)
        @php($witness = $identityForm->witnesses->firstWhere('position', $position))
        <section class="identity-panel"><h3>الشاهد {{ $position === 1 ? 'الأول' : 'الثاني' }}</h3>
            <dl class="identity-details">@foreach($witnessLabels as $key => $label)<div><dt>{{ $label }}</dt><dd>{{ data_get($witness, $key) ?: 'غير مسجل' }}@error('witnesses.'.($position-1).'.'.$key)<p class="identity-field-error">{{ $message }}</p>@enderror</dd></div>@endforeach</dl>
            @if($witness?->selfie_path)<p>صورة الشاهد وهو يحمل بطاقته الشخصية — للمراجعة</p><a href="{{ route('citizen.identity-card.witness-selfie',['form'=>$identityForm,'position'=>$position]) }}" target="_blank" rel="noopener"><img class="identity-photo" src="{{ route('citizen.identity-card.witness-selfie',['form'=>$identityForm,'position'=>$position]) }}" alt="صورة سلفي الشاهد {{ $position }} مع بطاقته"></a>@else<p>صورة السلفي مع البطاقة غير مرفقة.</p>@endif
            @error('witnesses.'.($position-1).'.selfie')<p class="identity-field-error">{{ $message }}</p>@enderror
            <p>الحضور: {{ ['present'=>'حاضر','absent'=>'غائب','not_recorded'=>'غير مسجل'][$witness?->attendance_status ?? 'not_recorded'] ?? 'غير مسجل' }} · التحقق: {{ ['approved'=>'تم التحقق في المراجعة التجريبية','rejected'=>'لم يُقبل التحقق','not_verified'=>'لم يتم التحقق'][$witness?->verification_status ?? 'not_verified'] ?? 'لم يتم التحقق' }}</p>
            @if($witness?->reviewed_at)<p>وقت تسجيل المراجعة: {{ $witness->reviewed_at->format('Y-m-d H:i') }}</p>@endif
        </section>
    @endforeach
</div>
