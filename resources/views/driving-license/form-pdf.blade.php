<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
@page { margin: 22px 25px 25px; } body { font-family: DejaVu Sans, sans-serif; direction:rtl; color:#182331; font-size:10px; }
.watermark { position:fixed; top:42%; left:8%; transform:rotate(-28deg); color:rgba(170,30,30,.16); font-size:28px; font-weight:bold; }
h1 { text-align:center; font-size:17px; margin:0 0 4px; } h2 { font-size:12px; background:#e9eef4; border:1px solid #64748b; padding:5px; margin:10px 0 0; }
table { width:100%; border-collapse:collapse; margin-bottom:7px; } th,td { border:1px solid #687789; padding:5px; text-align:right; } th { background:#f1f4f8; width:22%; }
.head { border:2px solid #24364b; padding:10px; } .muted { color:#5b6673; } .stamp { text-align:center; border:1px solid #aa3333; color:#9a2222; padding:5px; font-weight:bold; margin:8px 0; }
.blank { height:26px; } .footer { text-align:center; color:#566; font-size:8px; } .qr { width:64px; height:64px; }
</style></head><body>
<div class="watermark">نموذج تجريبي — محاكاة — غير صالح كوثيقة حكومية</div>
<div class="head"><div class="muted" style="text-align:center">نموذج محاكاة محايد</div><h1>نموذج طلب رخصة قيادة جديدة</h1>
<table><tr><th>رقم الطلب</th><td>{{ $application->reference }}</td><th>تاريخ التقديم</th><td>{{ $application->submitted_at?->format('Y-m-d') }}</td></tr><tr><th>حالة الطلب</th><td colspan="3">{{ $application->statusLabel() }}</td></tr></table></div>
@php($data = $application->request_data ?? [])
<div style="text-align:left"><img class="qr" src="{{ $qrCode }}" alt="رمز مرجعي للمحاكاة"></div>
@php($medical = $application->examinations->sortByDesc('id')->first())
@php($medicalFindings = $showMedicalDetails ? ($medical?->medical_findings ?? []) : [])
@php($theory = $application->drivingTestAttempts->where('test_type', 'theory')->sortByDesc('attempt_number')->first())
@php($practical = $application->drivingTestAttempts->where('test_type', 'practical')->sortByDesc('attempt_number')->first())
<h2>البيانات الشخصية</h2><table><tr><th>الاسم</th><td>{{ $application->citizen->name }}</td><th>الرقم الوطني</th><td>{{ $application->citizen->nationalIdentity() }}</td></tr><tr><th>البريد الإلكتروني</th><td>{{ $application->citizen->email }}</td><th>الهاتف</th><td>{{ $application->citizen->phone }}</td></tr><tr><th>مصدر البيانات</th><td colspan="3">حساب المواطن الموثق</td></tr></table>
@if($civilIdentity)<h2>بيانات الميلاد من السجل المدني التجريبي المرتبط</h2><table><tr><th>تاريخ الميلاد</th><td>{{ $civilIdentity->birth_date }}</td><th>مكان الميلاد</th><td>{{ $civilIdentity->birth_place }}</td></tr></table>@endif
<h2>العنوان وبيانات التواصل</h2><table><tr><th>المدينة/القرية</th><td>{{ $data['city'] ?? '—' }}</td><th>الشارع</th><td>{{ $data['street'] ?? '—' }}</td></tr><tr><th>عنوان السكن</th><td>{{ $data['residence_address'] ?? '—' }}</td><th>رقم المبنى</th><td>{{ $data['building_number'] ?? '—' }}</td></tr><tr><th>هاتف بديل</th><td>{{ $data['alternate_phone'] ?? '—' }}</td><th>فئة الرخصة المطلوبة</th><td>{{ $data['license_class'] ?? '—' }}</td></tr></table>
<h2>بيانات الأقارب</h2><table><tr><th>القريب الأول</th><td>{{ $data['relative_one_name'] ?? '—' }} / {{ $data['relative_one_relation'] ?? '—' }} / {{ $data['relative_one_phone'] ?? '—' }}</td></tr><tr><th>القريب الثاني</th><td>{{ $data['relative_two_name'] ?? '—' }} / {{ $data['relative_two_relation'] ?? '—' }} / {{ $data['relative_two_phone'] ?? '—' }}</td></tr></table>
<h2>الفحص الطبي (يسجله الموظف المختص)</h2><table><tr><th>النتيجة</th><td>{{ $medical?->resultLabel() ?? 'لم تسجل' }}</td><th>تاريخ الفحص</th><td>{{ $medical?->examined_at?->format('Y-m-d') ?? '—' }}</td></tr><tr><td class="blank" colspan="4"></td></tr></table>
<h2>تفاصيل الفحص الطبي</h2><table>@forelse($medicalFindings as $key=>$value)<tr><th>{{ ['physical_safety'=>'السلامة البدنية','limbs_safety'=>'سلامة الأطراف','disability'=>'حالة الإعاقة','vision'=>'فحص النظر','glasses'=>'استخدام النظارة','hearing'=>'اختبار السمع','psychological'=>'التقييم النفسي','additional_reason'=>'سبب الفحص الإضافي','follow_up_at'=>'موعد المتابعة'][$key] ?? $key }}</th><td colspan="3">{{ is_bool($value) ? ($value ? 'نعم' : 'لا') : $value }}</td></tr>@empty<tr><td colspan="4">لم تُسجل تفاصيل طبية.</td></tr>@endforelse</table>
<h2>نتائج الاختبارات النظرية والعملية</h2><table><tr><th>الاختبار النظري</th><td>{{ $theory ? ['passed'=>'ناجح','failed'=>'راسب','deferred'=>'مؤجل'][$theory->result] : 'لم تسجل' }}{{ $theory ? ' — '.$theory->tested_at->format('Y-m-d') : '' }}</td><th>الاختبار العملي</th><td>{{ $practical ? ['passed'=>'ناجح','failed'=>'راسب','deferred'=>'مؤجل'][$practical->result] : 'لم تسجل' }}{{ $practical ? ' — '.$practical->tested_at->format('Y-m-d') : '' }}</td></tr>
@if($practical?->vehicle_details)<tr><th>بيانات المركبة المستخدمة</th><td colspan="3">{{ implode(' — ', array_filter($practical->vehicle_details)) }}</td></tr>@endif
@foreach(['traffic_rules'=>'قواعد المرور','traffic_signs'=>'الإشارات','vehicle_mechanics'=>'ميكانيكا المركبات','first_aid'=>'الإسعافات الأولية','driving_skills'=>'مهارات القيادة','signals'=>'الالتزام بالإشارات','road_safety'=>'السلامة','vehicle_control'=>'التحكم في المركبة'] as $key=>$label)
  @if(isset($theory?->scores[$key]) || isset($practical?->scores[$key]))<tr><th>{{ $label }}</th><td colspan="3">{{ $theory?->scores[$key] ?? $practical?->scores[$key] }}</td></tr>@endif
@endforeach
</table>
<h2>نتيجة الطلب والاعتماد</h2><table><tr><th>القرار المسجل</th><td>{{ $application->statusLabel() }}</td><th>الفئة المعتمدة</th><td>{{ $application->status === 'approved' ? ($data['license_class'] ?? '—') : 'لم تعتمد' }}</td></tr>
@forelse($application->reviewDecisions->whereIn('action', ['accept','approve','reject']) as $decision)
<tr><th>{{ ['accept'=>'قبول أولي','approve'=>'قرار نهائي','reject'=>'رفض'][$decision->action] ?? $decision->action }}</th><td>{{ $decision->actor?->name ?? '—' }}</td><th>تاريخ الإجراء</th><td>{{ $decision->created_at?->format('Y-m-d H:i') ?? '—' }}</td></tr>
@empty<tr><td colspan="4">لا يوجد قرار اعتماد مسجل.</td></tr>@endforelse
</table>
<h2>اعتمادات المسؤولين</h2><table><tr><th>المختص بالقسم الفني</th><td>{{ $application->status === 'approved' ? ($application->reviewDecisions->where('action','approve')->last()?->actor?->name ?? 'غير موثق') : 'لم يعتمد' }}</td><th>التاريخ</th><td>{{ $application->reviewDecisions->where('action','approve')->last()?->created_at?->format('Y-m-d H:i') ?? '—' }}</td></tr><tr><th>رئيس القسم الفني</th><td class="blank"></td><th>رئيس قسم الرخص</th><td class="blank"></td></tr></table>
<div class="stamp">نموذج تجريبي — محاكاة — غير صالح كوثيقة حكومية</div><div class="footer">نسخة الطلب المؤرخة {{ now()->format('Y-m-d H:i') }} — لا تمثل رخصة قيادة أو موافقة رسمية</div>
</body></html>

