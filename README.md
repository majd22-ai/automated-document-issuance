# منصة الإصدار الآلي للوثائق الرسمية (محاكاة تعليمية مستقلة)

منصة خدمات حكومية إلكترونية متكاملة مبنية بـ **Laravel 12 / PHP 8.3**، تمثّل محاكاة أكاديمية مستقلة لإدارة وإصدار الوثائق الرسمية (الأحوال المدنية، الجوازات، المرور والمركبات، والأمن العام) مع بوابة مواطن متكاملة وبوابة موظفين وإدارة.

> **تنبيه:** هذه المنصة محاكاة تعليمية مستقلة تمامًا وليست خدمة حكومية رسمية أو مرتبطة بأي جهة حكومية فعلية.

---

## التقنيات المستخدمة
- **Backend:** PHP 8.3، Laravel Framework، Eloquent ORM، Policies & Gates، Form Requests.
- **Frontend:** Blade Templates، HTML5، CSS3 (`portal-theme.css`، `operations-workspace.css`)، Vanilla JS، RTL كامل.
- **قواعد البيانات:** MySQL 8 (InnoDB / `utf8mb4_unicode_ci`) عبر Laravel Migrations أو SQLite للتشغيل المحلي السريع.
- **الوثائق والرموز:** `barryvdh/laravel-dompdf` لإنشاء ملفات PDF، و`endroid/qr-code` لتوليد رموز QR.

---

## المتطلبات اللازمة للتشغيل
- PHP >= 8.2 مع الإضافات: `pdo_mysql` (أو `pdo_sqlite`)، `mbstring`، `openssl`، `fileinfo`، `gd`.
- Composer
- MySQL 8.0+ (أو MariaDB 10.6+) أو SQLite 3.

---

## خطوات التثبيت والتشغيل

### 1. تثبيت الاعتماديات
```bash
composer install
```

### 2. إعداد ملف البيئة (`.env`)
انسخ `.env.example` إلى `.env` ثم ولّد مفتاح التطبيق:
```bash
cp .env.example .env
php artisan key:generate
```

### 3. إعداد قاعدة بيانات MySQL
1. فعّل `extension=pdo_mysql` في ملف `php.ini`.
2. أنشئ قاعدة بيانات `automated_document_issuance` بترميز `utf8mb4_unicode_ci` (أو نفّذ [`database/schema.sql`](database/schema.sql)).
3. اضبط إعدادات الاتصال في `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=automated_document_issuance
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```
4. نفّذ الترحيلات والبيانات الأولية:
```bash
php artisan migrate --seed
```
*(أو للتشغيل الفوري محليًا على SQLite: `DB_CONNECTION=sqlite` ثم `php artisan migrate --force`)*.

### 4. تشغيل الخادم المحلي (Backend & Frontend)
```bash
php artisan serve --host=127.0.0.1 --port=8000
```
ثم افتح المتصفح على: `http://127.0.0.1:8000`

### 5. الحسابات التجريبية الآمنة
لا يضع المشروع كلمات مرور إدارية مكشوفة في الكود؛ يمكنك إنشاء حساب مواطن من صفحة التسجيل (`/register`) أو إنشاء حساب اختباري/إداري محلي عبر `DatabaseSeeder` أو `php artisan tinker` في بيئتك المحلية فقط.

---

## تشغيل الاختبارات
```bash
php artisan test tests/Feature/CitizenAbsherFeaturesTest.php tests/Feature/LostCardWorkflowTest.php tests/Feature/LostCardReplacementIssuanceTest.php tests/Feature/DrivingLicenseJourneyTest.php
```

---

## ملفات التوثيق الإضافية
- [`docs/SYSTEM_DOCUMENTATION.md`](docs/SYSTEM_DOCUMENTATION.md)
- [`docs/DATABASE_DOCUMENTATION.md`](docs/DATABASE_DOCUMENTATION.md)
- [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md)
- [`docs/TEST_REPORT.md`](docs/TEST_REPORT.md)
- [`docs/FINAL_REPORT.md`](docs/FINAL_REPORT.md)
