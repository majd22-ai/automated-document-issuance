# خطة ترحيل قاعدة البيانات الآمنة (Safe Migration Plan)

**التاريخ:** 2026-12-20  
**الهدف:** قاعدة البيانات الفعلية `e_issuance` (**لم يُنفّذ أي تغيير عليها دون موافقة صريحة**)  
**النسخة الاحتياطية (للقراءة فقط):**  
`C:\Users\w3h333\.gemini\antigravity\brain\fcab755d-c514-4f52-9791-f82eeeae7271\scratch\backup_e_issuance_2026-12-20.sql`  
(`2,964,724` بايت، عبر `mysqldump --single-transaction --routines --triggers`، رمز الخروج `0`).

> [!IMPORTANT]
> يُنصح عند تنفيذ الخطة في نافذة الصيانة بأخذ نسخة احتياطية جديدة مباشرةً قبل التعديل وحفظها خارج مجلد المشروع، والتحقق من استرجاعها على قاعدة مؤقتة.

---

## 1. الحالة المرصودة فعليًا (قراءة فقط) على `e_issuance`

| الخدمة | `id` | `renewal_statuses` الحالية | المشكلة المرصودة | القيمة المعتمدة الصحيحة |
| --- | ---: | --- | --- | --- |
| `identity-renewal` | 2 | `["valid","expired"]` | غياب `"active"` ووجود `"valid"` القديمة | `["active","expired"]` |
| `passport-renewal` | 5 | `["active","valid","expired"]` | وجود `"valid"` القديمة + أكواد `doc_1/doc_2` بدل `renewal_photo` | `["active","expired"]` + `renewal_photo` (بمراجعة يدوية) |
| `license-renewal` | 7 | `["active","valid","expired"]` | وجود `"valid"` القديمة + أكواد `doc_1/doc_2` بدل `renewal_medical` | `["active","expired"]` + `renewal_medical` (بمراجعة يدوية) |

**عمود `normalized_name`:**
- غير موجود حاليًا في `e_issuance.users` ولا `e_issuance.mock_civil_persons`.
- العمود `name` (`varchar(255) NOT NULL`) موجود في الجدولين، لذا فإن الترحيل `2026_12_20_000001_add_normalized_name_columns.php` متوافق تمامًا.
- **ملاحظة التوافق (Expand/Contract):** الكود الحالي يتحقق عبر `ArabicNameNormalizer::hasNormalizedColumn()` ويعود تلقائيًا إلى البحث الاحتياطي إذا لم يُطبّق الترحيل بعد — لذا لا يحدث أي توقف عند النشر قبل الترحيل.

---

## 2. خطوات التنفيذ المقترحة (عند الموافقة الصريحة فقط)

1. **النسخ الاحتياطي والتحقق:**
   ```powershell
   c:\xampp\mysql\bin\mysqldump.exe -u root --single-transaction --routines --triggers e_issuance > backup_before_closure.sql
   ```
2. **تطبيق ترحيل `normalized_name` القابل للعكس:**
   ```powershell
   php artisan migrate --path=database/migrations/2026_12_20_000001_add_normalized_name_columns.php --force
   ```
3. **تصحيح `renewal_statuses` (مع التحقق من عدد الصفوف = 3):**
   ```sql
   START TRANSACTION;
   UPDATE government_services
   SET renewal_statuses = '["active","expired"]', updated_at = NOW()
   WHERE code IN ('identity-renewal', 'passport-renewal', 'license-renewal');
   -- تحقق من: SELECT id, code, renewal_statuses FROM government_services WHERE code IN ('identity-renewal','passport-renewal','license-renewal');
   COMMIT;
   ```
4. **مراجعة أكواد مستندات التجديد (`passport-renewal` و`license-renewal`):**
   - قبل استبدال `doc_1/doc_2` بـ `renewal_photo` / `renewal_medical`، يجب التأكد أولًا من عدم وجود مرفقات مفتوحة قيد المراجعة تعتمد `doc_1/doc_2` عبر:
     ```sql
     SELECT government_service_id, document_code, COUNT(*) FROM citizen_attachments
     WHERE government_service_id IN (5, 7) GROUP BY government_service_id, document_code;
     ```
5. **خطة التراجع (Rollback):**
   - لـ `normalized_name`:
     ```powershell
     php artisan migrate:rollback --path=database/migrations/2026_12_20_000001_add_normalized_name_columns.php --force
     ```
   - لبيانات `renewal_statuses`: استرجاع القيم السابقة الموثقة أعلاه أو استيراد النسخة الاحتياطية `backup_before_closure.sql`.

---

## 3. ما تم التحقق منه فعليًا على القواعد الاختبارية

- تم اختبار `migrate:rollback` ثم `migrate` لملف `2026_12_20_000001_add_normalized_name_columns.php` على `e_issuance_integration_testing` (MariaDB 10.4.32) — **نجح دون أخطاء**.
- قاعدة البيانات الفعلية `e_issuance` بقيت دون أي تعديل (`users=216, citizen_service_requests=12, citizen_documents=11`).
