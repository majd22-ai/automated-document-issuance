# منصة الإصدار الآلي للوثائق الرسمية (`e-issuance`)

منصة خدمات حكومية إلكترونية متكاملة مبنية بـ **Laravel 12 / PHP 8.2** و**MariaDB 10.4**، تمثّل **محاكاة أكاديمية مستقلة** لإدارة وإصدار الوثائق الرسمية (البطاقة الشخصية، جواز السفر، رخصة القيادة، وشهادة الميلاد) عبر 4 بوابات: **المواطن، الموظف، المدير، ومحصّل البريد التجريبي**.

> **تنبيه:** هذه المنصة نموذج لمشروع تخرج أكاديمي وليست خدمة حكومية رسمية أو مرتبطة بأي جهة حكومية فعلية.

---

## التقنيات المستخدمة
- **Backend:** PHP `8.2.12`، Laravel `12`، Eloquent ORM، Policies & Gates، Form Requests.
- **Frontend:** Blade Templates، Vite، Vanilla JS (متوافق مع `CSP script-src 'self'`)، RTL كامل.
- **قواعد البيانات:** MariaDB `10.4.32` (XAMPP / InnoDB / `utf8mb4_unicode_ci`) عبر Laravel Migrations.
- **الوثائق والرموز:** `mpdf/mpdf` (`^8.3`) لملفات PDF العربية، و`endroid/qr-code` لتوليد رموز QR.

---

## المتطلبات اللازمة للتشغيل
- Windows + XAMPP (`PHP 8.2.12` مع `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `intl`, `zip`، و`MariaDB 10.4.32`).
- Composer (2.x).
- Node.js وNPM (لبناء أصول Vite).

---

## التشغيل السريع (بضغطة واحدة)
1. شغّل **MySQL/MariaDB** من لوحة XAMPP وأنشئ قاعدة البيانات `e_issuance` بترميز `utf8mb4_unicode_ci`.
2. شغّل السكربت:
   ```bat
   setup-demo.bat
   ```
3. افتح المتصفح على: `http://127.0.0.1:8000`

### التشغيل اليدوي
```powershell
copy .env.example .env
php artisan key:generate
composer install --no-interaction --prefer-dist
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --class=DemoDataSeeder --force
php artisan storage:link
php artisan optimize:clear
php -d variables_order=EGPCS -S 127.0.0.1:8000 server.php
```

---

## الحسابات التجريبية (للأغراض الأكاديمية فقط)

| الدور | اسم المستخدم / البريد | كلمة المرور |
| --- | --- | --- |
| مدير النظام | `demo_admin@e-issuance.local` | `DemoAdmin123!` |
| الموظف المختص | `demo_employee@e-issuance.local` | `DemoEmp123!` |
| المواطن | `demo_citizen@e-issuance.local` | `DemoCitizen123!` |
| محصّل البريد | `demo_postal` | `DemoPostal123!` |

---

## الاختبارات وفحوصات الجودة
```powershell
# اختبارات PHPUnit (Unit + Feature)
php artisan test

# اختبارات التزامن (MariaDB Integration)
php artisan test --testsuite=Integration

# فحص تنسيق الكود
vendor/bin/pint --test

# بناء الأصول
npm run build

# فحص ثغرات التبعيات
composer audit
npm audit
```

---

## ملفات التوثيق والتسليم
- [`DEMO_SCRIPT.md`](DEMO_SCRIPT.md) — سيناريو العرض أمام لجنة المناقشة (10 دقائق) والأسئلة المتوقعة.
- [`DEPLOYMENT.md`](DEPLOYMENT.md) — دليل التشغيل المحلي والنشر الإنتاجي المقترح.
- [`DESIGN_SYSTEM.md`](DESIGN_SYSTEM.md) — نظام التصميم الموحد (الألوان، الخطوط، المكونات، وقواعد RTL).
- [`PROJECT_COMPLETION_MATRIX.md`](PROJECT_COMPLETION_MATRIX.md) — مصفوفة اكتمال المشروع.
- [`DEFENSE_READINESS_ROADMAP.md`](DEFENSE_READINESS_ROADMAP.md) — خارطة طريق الجاهزية للمناقشة.
- [`docs/MIGRATION_PLAN_2026-12-20.md`](docs/MIGRATION_PLAN_2026-12-20.md) — خطة الترحيل الآمن لقاعدة البيانات.
- [`docs/SYSTEM_DOCUMENTATION.md`](docs/SYSTEM_DOCUMENTATION.md) — التوثيق الفني للنظام.
- [`docs/DATABASE_DOCUMENTATION.md`](docs/DATABASE_DOCUMENTATION.md) — توثيق قاعدة البيانات.
- [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md) — توثيق المسارات والواجهات.
