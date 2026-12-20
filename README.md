# منصة الإصدار الآلي للوثائق الرسمية (`e-issuance`)

منصة خدمات حكومية إلكترونية متكاملة مبنية بـ **Laravel 12 / PHP 8.2.12**، تمثّل **مشروع تخرج أكاديمي ومحاكاة تعليمية مستقلة** لإدارة وإصدار الوثائق الرسمية (البطاقة الشخصية، جواز السفر، رخصة القيادة، وشهادة الميلاد) عبر 4 بوابات متكاملة (المواطن، الموظف، المدير، ومحصل البريد) مع التحقق الإلكتروني عبر رمز QR.

> **تنبيه أكاديمي:** هذه المنصة محاكاة تعليمية مستقلة تمامًا وليست خدمة حكومية رسمية أو مرتبطة بأي جهة حكومية فعلية.

---

## 1. التقنيات المستخدمة (البيئة الفعلية)

| الطبقة | التقنية والإصدار الفعلي |
| --- | --- |
| **Backend** | PHP `8.2.12` • Laravel Framework `12.77.0` • Eloquent ORM • Policies & Gates |
| **Database** | MariaDB `10.4.32` (InnoDB / `utf8mb4_unicode_ci` عبر XAMPP) • SQLite للاختبارات السريعة |
| **Frontend** | Blade Templates • Tailwind CSS v4 • Vite `7.3.8` • Vanilla JS • RTL عربي كامل |
| **PDF & QR** | `mpdf/mpdf ^8.3` • `barryvdh/laravel-dompdf` • `endroid/qr-code` |
| **Testing & Quality** | PHPUnit `11.5` (655 Unit/Feature + 20 Integration) • Playwright E2E • Laravel Pint • GitHub Actions CI |

---

## 2. المتطلبات اللازمة للتشغيل

- **XAMPP (Windows)** مع Apache/MariaDB `10.4.32` و**PHP 8.2.12+** (الإضافات: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd`).
- **Composer 2.x**
- **Node.js 20+** و**npm**
- *(اختياري لفحص جودة الصور الحية)* Python 3.11 مع OpenCV (`cv2`) في `.venv-photo`.
- *(اختياري لبريد العرض المحلي)* Mailpit على المنفذ `1025` (SMTP) و`8025` (واجهة الويب).

---

## 3. التثبيت والتشغيل السريع (بضغطة واحدة)

بعد تشغيل **MySQL/MariaDB** من لوحة تحكم XAMPP وإنشاء قاعدة البيانات `e_issuance`:

```bat
setup-demo.bat
```

أو يدويًا خطوة بخطوة:

```powershell
# 1. إعداد ملف البيئة ومفتاح التطبيق
Copy-Item .env.example .env
php artisan key:generate

# 2. تثبيت التبعيات وبناء الأصول
composer install --no-interaction --prefer-dist
npm ci
npm run build

# 3. تشغيل الترحيلات وبذر بيانات العرض الأكاديمي (قابل للتكرار بأمان)
php artisan migrate --force
php artisan db:seed --class=DemoDataSeeder --force
php artisan storage:link

# 4. تشغيل الخادم المحلي (يدعم الترويسات التخزينية وملفات images/)
php -d variables_order=EGPCS -S 127.0.0.1:8000 server.php
```

---

## 4. حسابات العرض الأكاديمي (`DemoDataSeeder`)

جميع الحسابات التالية اختبارية ولا تحتوي أي بيانات مواطنين حقيقيين:

| الدور | البريد / اسم المستخدم | كلمة المرور | المسار |
| --- | --- | --- | --- |
| **مدير النظام (Admin)** | `demo_admin@e-issuance.local` (`demo_admin`) | `DemoAdmin123!` | `/admin/dashboard` |
| **موظف المراجعة والإصدار** | `demo_employee@e-issuance.local` (`demo_employee`) | `DemoEmp123!` | `/employee/dashboard` |
| **المواطن التجريبي** | `demo_citizen@e-issuance.local` (`demo_citizen` / `97000000003`) | `DemoCitizen123!` | `/citizen/dashboard` |
| **محصل البريد التجريبي** | `demo_postal` | `DemoPostal123!` | `/postal/login` |

**وثائق تجريبية مُصدرة وجاهزة للتحقق الفوري عبر `/verify`:**
- البطاقة الشخصية: `DEMO-ID-2026-0001`
- جواز السفر: `DEMO-PASS-2026-0001` (وجواز منتهٍ للتجديد: `DEMO-PASS-OLD-0001`)
- رخصة القيادة: `DEMO-LIC-2026-0001`
- شهادة الميلاد: `DEMO-BC-2026-0001`

---

## 5. تشغيل الاختبارات وفحوصات الجودة

```powershell
# 1. اختبارات الوحدة والميزات (SQLite)
php vendor/bin/phpunit --testsuite Unit,Feature

# 2. اختبارات التزامن Integration (على قاعدة MariaDB اختبارية معزولة تنتهي بـ _testing)
$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='e_issuance_integration_testing'
php -d variables_order=EGPCS vendor/bin/phpunit --testsuite Integration

# 3. اختبارات المتصفح الشاملة (Playwright — سطح المكتب والجوال 390×844)
npx playwright test e2e/smoke.spec.js
npx playwright test e2e/full-journeys.spec.js
npx playwright test e2e/closure-journeys.spec.js

# 4. جودة الكود والأمان والبناء
php vendor/bin/pint --test
php scripts/test_blade.php
composer audit --no-interaction
npm audit
npm run build
```

---

## 6. الوثائق المرجعية في المستودع

- [DEMO_SCRIPT.md](file:///c:/Users/w3h333/e-issuance/DEMO_SCRIPT.md) — سيناريو العرض أمام لجنة المناقشة (10 دقائق) وأسئلة اللجنة المتوقعة.
- [ARCHITECTURE.md](file:///c:/Users/w3h333/e-issuance/ARCHITECTURE.md) — المعمارية العامة للنظام ومخططات التدفق.
- [DESIGN_SYSTEM.md](file:///c:/Users/w3h333/e-issuance/DESIGN_SYSTEM.md) — نظام التصميم (Design Tokens) ومخطط قاعدة البيانات (ERD).
- [DEPLOYMENT.md](file:///c:/Users/w3h333/e-issuance/DEPLOYMENT.md) — دليل التشغيل المحلي والنشر الإنتاجي وMailpit والنسخ الاحتياطي.
- [FINAL_COMPLETION_REPORT.md](file:///c:/Users/w3h333/e-issuance/FINAL_COMPLETION_REPORT.md) و[BROWSER_E2E_REPORT.md](file:///c:/Users/w3h333/e-issuance/BROWSER_E2E_REPORT.md) — تقارير التحقق والاختبارات.
