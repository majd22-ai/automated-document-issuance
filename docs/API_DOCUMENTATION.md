# توثيق المسارات وواجهات البرمجة (API & Routes Documentation)

إجمالي المسارات المسجلة في النظام: **338 مسارًا**، وفيما يلي أهم المسارات الرئيسية والخدمية:

## 1. المسارات العامة (`/`)
| الطريقة | المسار | الوصف | الصلاحية |
|---|---|---|---|
| `GET` | `/` | الصفحة الرئيسية للمنصة | عام |
| `GET` | `/services` | دليل الخدمات الحكومية (20 خدمة) | عام |
| `GET` | `/services/catalog/{code}` | عرض متطلبات وحقول خدمة محددة | عام |
| `GET` / `POST` | `/verify` | بوابة التحقق الإلكتروني الموحد برقم الوثيقة أو الرمز | عام |
| `GET` | `/inquiry/reference` | الاستعلام عن طلب بالرقم المرجعي | عام |
| `GET` | `/appointments/book` | صفحة إرشادات وحجز المواعيد | عام |

## 2. مسارات المواطن (`/citizen/*` — محمية بـ `auth`, `role:citizen`)
| الطريقة | المسار | الوصف |
|---|---|---|
| `GET` | `/citizen/dashboard` | لوحة التحكم الرئيسية (ملخص، تنبيهات انتهاء الوثائق، إشعارات) |
| `GET` / `PATCH` | `/profile` و`/citizen/contact-profile` | عرض الملف الشخصي وتحديث بيانات التواصل والعنوان الوطني |
| `GET` | `/citizen/digital-documents` | محفظة الوثائق الرقمية مع رمز QR |
| `GET` | `/citizen/family` | عرض أفراد الأسرة والتابعين |
| `POST` / `DELETE` | `/citizen/family/dependents` و`/{id}` | إضافة وحذف تابع تجريبي |
| `GET` / `POST` | `/citizen/vehicles` | عرض المركبات والمخالفات وتسجيل مركبة جديدة |
| `POST` | `/citizen/vehicles/violations/{id}/pay` | سداد مخالفة مرورية تجريبيًا وإصدار إيصال |
| `GET` | `/citizen/reports` | تقارير المواطن الرسمية |
| `GET` | `/citizen/applications` و`/{id}` | قائمة الطلبات وتفاصيل الطلب والسجل الزمني |
| `GET` | `/citizen/appointments` | المواعيد المحجوزة وإدارتها |
| `GET` | `/citizen/payments` | الرسوم والمدفوعات التجريبية |
| `GET` | `/citizen/notifications` | سجل الإشعارات وتحديدها كمقروءة |
| `GET` / `POST` | `/citizen/lost-cards` | بلاغ فقدان البطاقة وطلب بدل فاقد |

## 3. مسارات الموظف والإدارة (`/employee/*`, `/admin/*`)
- مراجعة الطلبات واعتمادها: `POST /employee/applications/{id}/status`
- تسجيل الفحص الطبي: `POST /employee/applications/{id}/examinations`
- تسجيل اختبارات القيادة (النظري والعملي): `POST /employee/applications/{id}/driving-tests`
- إصدار الوثائق وتحديث التسليم: `POST /employee/issuance/{id}`, `POST /employee/documents/{id}/delivery-status`
- إدارة الخدمات والصلاحيات والمستخدمين والتقارير: `/admin/services`, `/admin/users`, `/admin/review-permissions`, `/admin/reports`, `/admin/audit-logs`
