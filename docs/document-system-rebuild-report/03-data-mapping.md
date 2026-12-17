# 03 — خريطة مصادر بيانات المواطنين (Data Mapping)

تستند خريطة البيانات في `App\Services\Pdf\DocumentDataPreparer` إلى البيانات المعتمدة في قاعدة البيانات فقط، مع إيقاف الإصدار عبر `ValidationException` عند نقص أي حقل إلزامي.

---

## 1. بطاقة الهوية الشخصية (`identity`)

| الحقل في القالب | مصدر البيانات الأساسي | الجدول / العلاقة / العمود الفعلي | إلزامي؟ |
|---|---|---|---|
| الاسم الكامل (`holder_name`) | لقطة الإصدار أو استمارة الهوية المعتمدة | `citizen_documents.holder_snapshot['name']` ← `identity_card_forms.data` (`first_name..surname` / `applicant_name`) ← `users.name` | نعم |
| الرقم الوطني / التعريفي (`display_identifier`) | سجل المواطن المعتمد أو القيد | `holder_snapshot['national_id']` ← `users.national_id` ← `identity_card_forms.data['national_id']` (وفي أول مرة بلا رقم وطني سابق يُعرض `citizen_documents.document_number` كمرجع منصة دون اختراع رقم وطني) | نعم للتجديد وبدل الفاقد |
| الصورة الشخصية (`photo_data_uri`) | مرفق الصورة المعتمد مع التحقق من SHA-256 | `holder_snapshot['identity_card_photo']` (`attachment_id`, `sha256`) ← `citizen_attachments` (عبر `identity_card_forms.citizen_attachment_id` أو `identity_visit_evidence` نوع `card_photo`) | نعم لمسار الهوية |
| تاريخ الميلاد (`birth_date`) | بيانات الاستمارة / السجل المدني المحاكي | `holder_snapshot['birth_date']` ← `identity_card_forms.data['birth_gregorian']` ← `mock_civil_persons.birth_date` | نعم لمسار الهوية |
| مكان الميلاد (`birth_place`) | بيانات الاستمارة / السجل المدني المحاكي | `holder_snapshot['birth_place']` ← دمج (`birth_governorate`, `birth_district`, `birth_place`) ← `mock_civil_persons.birth_place` | نعم لمسار الهوية |
| فصيلة الدم (`blood_group`) | نتيجة الفحص المخبري أو الاستمارة | `holder_snapshot['blood_group']` ← `identity_visit_evidence` (`kind='blood_result'`) ← `identity_card_forms.data['blood_group']` | اختياري عند التجديد/بدل الفاقد |
| جهة/مركز الإصدار (`issuing_center`) | مركز الحجز أو التسليم | `holder_snapshot['issuing_center']` ← `document_deliveries.center` ← `citizen_appointments.slot.center` | نعم (مع افتراضي المنصة) |
| تاريخ الإصدار والانتهاء | سجل الوثيقة | `citizen_documents.issued_at`, `citizen_documents.expires_at` | نعم (`expires_at` اختياري حسب السياسة) |
| الرقم التسلسلي (`document_number`) | سجل الوثيقة | `citizen_documents.document_number` | نعم |
| رمز التحقق الموحد (`qr_code`) | رمز الوثيقة المشفر | `citizen_documents.verification_token` ← رابط `documents.verify` | نعم عند التوليد |

---

## 2. شهادة الميلاد (`birth_certificate`)

| الحقل في القالب | مصدر البيانات | العمود الفعلي | إلزامي؟ |
|---|---|---|---|
| اسم المولود (`child_name`) | بيانات الشهادة المعتمدة | `birth_certificates.certificate_data['child_name']` ← `citizen_service_requests.request_data['child_name']` | نعم |
| الجنس (`child_gender`) | بيانات الشهادة | `certificate_data['child_gender']` | نعم |
| تاريخ الميلاد (`birth_date`) | بيانات الشهادة | `certificate_data['birth_date']` | نعم |
| مكان الميلاد (`birth_place`) | بيانات الشهادة | `certificate_data['birth_place']` | نعم |
| اسم الأب (`father_name`) | بيانات الشهادة | `certificate_data['father_name']` | نعم |
| رقم هوية الأب (`father_national_id`) | بيانات الشهادة | `certificate_data['father_national_id']` | اختياري |
| اسم الأم (`mother_name`) | بيانات الشهادة | `certificate_data['mother_name']` | نعم |
| رقم هوية الأم (`mother_national_id`) | بيانات الشهادة | `certificate_data['mother_national_id']` | اختياري |
| رقم واقعة الميلاد (`birth_record_number`) | بيانات الشهادة | `certificate_data['birth_record_number']` | نعم |
| المستشفى وتاريخ القيد | بيانات الشهادة | `certificate_data['hospital_name']`, `certificate_data['birth_record_date']` | اختياري |
| رقم الوثيقة والشهادة | سجل الوثيقة والشهادة | `citizen_documents.document_number`, `birth_certificates.certificate_number` | نعم |

---

## 3. جواز السفر (`passport`)

| الحقل في القالب | مصدر البيانات | العمود الفعلي | إلزامي؟ |
|---|---|---|---|
| الاسم الكامل (`holder_name`) | السجل المدني الموثق لطلب الجواز / اللقطة | `passport_applications.holder_civil_snapshot['name']` ← `citizen_documents.holder_snapshot['name']` ← `users.name` | نعم |
| الرقم الوطني (`national_id`) | لقطة السجل المدني / حساب المواطن | `holder_civil_snapshot['national_id']` ← `users.national_id` | حسب السجل |
| تاريخ ومكان الميلاد | لقطة السجل المدني | `holder_civil_snapshot['birth_date']`, `holder_civil_snapshot['birth_place']` | نعم في `passport-first-issue` |
| الجنس والجنسية | لقطة السجل المدني | `holder_civil_snapshot['gender']`, `holder_civil_snapshot['nationality']` | اختياري |
| الصورة الشخصية (`photo_data_uri`) | مرفق `personal_photo` أو `renewal_photo` | `passport_application_attachments` (`document_kind='personal_photo'`) ← `holder_snapshot['identity_card_photo']` | حسب توفر المرفق |
| مكتب الإصدار (`office_name`) | مكتب الجوازات المختار | `passport_applications.office.name` ← `document_deliveries.center` | نعم |
| رقم الجواز والطلب وتواريخه | سجل الوثيقة والطلب | `citizen_documents.document_number`, `passport_applications.application_number`, `issued_at`, `expires_at` | نعم |
| رمز الباركود والتحقق (`barcode_code`, `qr_code`) | رقم الجواز ورمز التحقق | `citizen_documents.document_number` و`verification_token` | تلقائي |

---

## 4. رخصة القيادة (`driving_license`)

| الحقل في القالب | مصدر البيانات | العمود الفعلي | إلزامي؟ |
|---|---|---|---|
| الاسم الكامل (`holder_name`) | لقطة الإصدار / المواطن | `citizen_documents.holder_snapshot['name']` ← `users.name` | نعم |
| الرقم الوطني (`national_id`) | لقطة الإصدار / المواطن / السجل المدني | `holder_snapshot['national_id']` ← `users.national_id` ← `mock_civil_persons.national_id` | حسب الحساب |
| فئة الرخصة (`license_class`) | الطلب المعتمد / الرخصة السابقة | `holder_snapshot['license_class']` ← `citizen_service_requests.request_data['license_class']` | نعم عند توفر بيانات الطلب |
| الجنسية (`nationality`) | لقطة الإصدار / الطلب / حساب المواطن | `holder_snapshot['nationality']` ← `request_data['nationality']` ← `users.nationality` | اختياري |
| فصيلة الدم (`blood_group`) | لقطة الإصدار / بيانات الطلب | `holder_snapshot['blood_group']` ← `request_data['blood_group']` / `request_data['blood_type']` | اختياري |
| تاريخ الميلاد (`birth_date`) | لقطة الإصدار / السجل المدني | `holder_snapshot['birth_date']` ← `mock_civil_persons.birth_date` | اختياري |
| الصورة الشخصية (`photo_data_uri`) | لقطة الصورة أو مرفق صورة معتمد في الطلب | `holder_snapshot['identity_card_photo']` ← `citizen_attachments` (`review_status='approved'`) | اختياري |
| مرجع الفحص والباركود (`technical_ref`, `barcode_code`) | سجل الفحص الطبي ورقم الوثيقة | `holder_snapshot['medical_exam_id']` و`citizen_documents.document_number` | تلقائي |
| رقم الرخصة وتواريخها وجهة الإصدار | سجل الوثيقة والتسليم | `citizen_documents.document_number`, `issued_at`, `expires_at`, `document_deliveries.center` | نعم |

- **ملاحظة حقل الاسم الإنجليزي:** ظاهر في الصورة المرجعية للرخصة، ولم يُخترع أو يُترجم آليًا لعدم وجود عمود `name_en` في جدول `users`.
