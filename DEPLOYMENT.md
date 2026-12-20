# دليل النشر والتشغيل — `DEPLOYMENT.md`

يغطي هذا الدليل تشغيل منصة `e-issuance` محليًا للعرض الأكاديمي (XAMPP)، والخطوات المقترحة للنشر الإنتاجي لاحقًا.

---

## 1. المتطلبات الفعلية للبيئة

| المكوّن | الإصدار المعتمد فعليًا |
| --- | --- |
| PHP | `8.2.12` (مع `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `intl`, `zip`) |
| قاعدة البيانات | `MariaDB 10.4.32` (عبر XAMPP) — أو SQLite للاختبارات السريعة |
| Composer | أحدث إصدار مستقر (2.x) |
| Node.js / NPM | لتجميع أصول Vite (`vite build`) |
| أدوات الاختبار | PHPUnit، Playwright، Laravel Pint |

---

## 2. التشغيل المحلي (Windows + XAMPP)

### الخيار أ: التشغيل التلقائي السريع (مُوصى به للمناقشة)
1. شغّل خدمة **MySQL/MariaDB** من لوحة XAMPP.
2. تأكد من وجود قاعدة البيانات `e_issuance` بترميز `utf8mb4_unicode_ci`.
3. شغّل الملف:
   ```bat
   setup-demo.bat
   ```
يقوم السكربت بالتحقق من الأدوات، إنشاء `.env` عند الحاجة، تثبيت الحزم (`composer install` و`npm ci`)، بناء Vite، تشغيل الترحيلات، زرع بيانات العرض (`DemoDataSeeder`)، ربط التخزين (`storage:link`)، وتشغيل الخادم على `http://127.0.0.1:8000`.

### الخيار ب: التشغيل اليدوي خطوة بخطوة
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

> **ملاحظة مهمة حول `server.php`:** يُنصح بتشغيل الخادم المدمج مع `server.php` (أو `php artisan serve`) لضمان تقديم الأصول الثابتة (`public/assets` و`public/build`) بشكل سليم.

---

## 3. الترحيلات والنسخ الاحتياطي الآمن

قبل تطبيق أي ترحيل جديد على قاعدة `e_issuance`:
```powershell
c:\xampp\mysql\bin\mysqldump.exe -u root --single-transaction --routines --triggers e_issuance --result-file=backup_e_issuance.sql
```

وللتحقق من حالة الترحيلات:
```powershell
php artisan migrate:status
```

راجع الخطة التفصيلية لترحيلات الإغلاق في [docs/MIGRATION_PLAN_2026-12-20.md](docs/MIGRATION_PLAN_2026-12-20.md).

---

## 4. النشر الإنتاجي المقترح (عند الانتقال لخادم حقيقي)

يستفيد المشروع من القالب الجاهز `.env.production.example`. عند النشر الفعلي:
1. **إعدادات البيئة (`.env`):**
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://your-domain.example`
   - ضبط `DB_*` لحساب قاعدة بيانات محدود الصلاحيات (ليس `root`).
   - ضبط `MAIL_MAILER=smtp` ومزود بريد فعلي لتفعيل `MailPasswordRecovery`.
   - تعطيل أنظمة المحاكاة التجريبية حسب سياسة الإطلاق (`CITIZEN_MOCK_SYSTEMS=false`).
2. **خادم الويب (Nginx / Apache):**
   - توجيه `DocumentRoot` إلى مجلد `public/` فقط.
   - تفعيل **HTTPS / SSL** وإعادة التوجيه من HTTP إلى HTTPS.
   - إبقاء ترويسات الأمان و`CSP` (`script-src 'self'`) مفعّلة.
3. **التحسينات والأذونات:**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   مع منح صلاحيات الكتابة لخادم الويب على `storage/` و`bootstrap/cache/` فقط.
4. **المجدول والنسخ الاحتياطي:**
   - إضافة مهمة Cron لتشغيل `php artisan schedule:run` كل دقيقة.
   - جدولة نسخ احتياطي يومي لقاعدة البيانات ومجلد `storage/app` خارج الخادم.
