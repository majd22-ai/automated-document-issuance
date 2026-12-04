# توثيق قاعدة البيانات (Database Documentation)

## 1. ملخص البنية
- **إجمالي الجداول الفعلية عبر الترحيلات:** 87 جدولًا (منها الجداول الأساسية في [`database/schema.sql`](../database/schema.sql)).
- **المحرك والترميز لبيئة MySQL:** `InnoDB` بترميز `utf8mb4_unicode_ci`.
- **الوضع الحالي في بيئة التطوير المحلية:** `sqlite` (`database/database.sqlite`)؛ ملفات الترحيل و`schema.sql` جاهزة بالكامل للعمل على MySQL فور تشغيل خدمته وتفعيل `pdo_mysql`.

## 2. الجداول الأساسية والعلاقات

| الجدول | الغرض | المفاتيح والعلاقات الرئيسية |
|---|---|---|
| `users` | حسابات المواطنين والموظفين والمديرين | `PK(id)`، `UNIQUE(email, username, national_id)`، أعمدة `nationality`, `national_address`, `residency_number` |
| `government_services` | كتالوج الخدمات (20 خدمة نشطة) | `PK(id)`، `UNIQUE(code)`، قواعد JSON للتحقق والإصدار والرسوم |
| `citizen_service_requests` | طلبات الخدمات والمعاملات | `FK(user_id -> users.id)`، `FK(government_service_id -> government_services.id)`، `UNIQUE(reference, submission_token)` |
| `review_decisions` | سجل قرارات المراجعة وتغيير الحالات | `FK(citizen_service_request_id -> citizen_service_requests.id)`، `FK(actor_id -> users.id)`، `UNIQUE(decision_token)` |
| `citizen_documents` | الوثائق الصادرة والرقمية | `FK(user_id)`، `FK(citizen_service_request_id)`، `FK(previous_document_id -> citizen_documents.id)`، `UNIQUE(document_number)` |
| `document_deliveries` | تتبع حالة تسليم الوثائق | `FK(citizen_document_id -> citizen_documents.id)` |
| `document_events` | سجل تدقيق الوثيقة ومنع التكرار | `FK(citizen_document_id)`، `UNIQUE(operation_token)` |
| `request_charges` و`mock_wallet_payments` | الفواتير وسجلات الدفع التجريبي | `FK(citizen_service_request_id)`، `FK(request_charge_id)` |
| `citizen_appointments` و`appointment_slots` | المواعيد والحجوزات | `FK(user_id)`، `FK(citizen_service_request_id)`، `FK(slot_id)` |
| `citizen_dependents` | التابعون وأفراد الأسرة | `FK(user_id -> users.id)` (Cascade Delete) |
| `citizen_vehicles` و`traffic_violations` | المركبات والمخالفات المرورية | `FK(user_id -> users.id)`، `FK(citizen_vehicle_id -> citizen_vehicles.id)`، `UNIQUE(violation_number)` |
| `lost_card_cases` و`mock_police_loss_reports` و`mock_newspaper_loss_notices` | مسار بلاغات فقدان البطاقة | ربط متسلسل `LostCardCase -> Police -> Notice` و`application_id` |
| `notifications` و`audit_events` | الإشعارات وسجل التدقيق الشامل | فهارس على `(notifiable_type, notifiable_id)` و`(event, subject_type, subject_id)` |
