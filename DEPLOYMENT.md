# دليل التشغيل والنشر (`DEPLOYMENT.md`)

**المشروع:** منصة الإصدار الآلي للوثائق الرسمية (`e-issuance`)  
**آخر تحديث:** 2026-12-21

---

## 1. التشغيل المحلي للعرض الأكاديمي (Windows + XAMPP)

### المتطلبات
- XAMPP (MariaDB `10.4.32`، PHP `8.2.12`)
- Composer 2.x • Node.js 20+ / npm

### الخطوات
1. شغّل **MySQL** من لوحة تحكم XAMPP وأنشئ قاعدة بيانات باسم `e_issuance` بترميز `utf8mb4_unicode_ci`.
2. شغّل سكربت التجهيز التلقائي:
   ```bat
   setup-demo.bat
   ```
3. لتهيئة البريد التجريبي المحلي عبر **Mailpit** (اختياري للعرض):
   - شغّل `mailpit` (يستمع على `127.0.0.1:1025` للـ SMTP و`http://127.0.0.1:8025` لواجهة استعراض الرسائل).
   - اضبط في `.env`:
     ```dotenv
     MAIL_MAILER=smtp
     MAIL_HOST=127.0.0.1
     MAIL_PORT=1025
     MAIL_FROM_ADDRESS="no-reply@e-issuance.local"
     LOCAL_PASSWORD_RECOVERY=false
     AUTH_MAIL_PASSWORD_RECOVERY=true
     ```
   - أعد تحميل الإعدادات: `php artisan config:clear`.

---

## 2. دليل النشر الإنتاجي (Production Checklist)

استخدم ملف [.env.production.example](file:///c:/Users/w3h333/e-issuance/.env.production.example) كقالب أساس وتأكد من الآتي:

### أ. متغيرات البيئة والأمان
- `APP_ENV=production` و`APP_DEBUG=false`
- `SESSION_SECURE_COOKIE=true` و`SESSION_HTTP_ONLY=true` و`SESSION_SAME_SITE=lax`
- `LOCAL_PASSWORD_RECOVERY=false` و`CITIZEN_MOCK_SYSTEMS=false`
- تفعيل `AUTH_MAIL_PASSWORD_RECOVERY=true` مع بيانات SMTP حقيقية (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME=tls`).
- تشغيل:
  ```bash
  composer install --no-dev --optimize-autoloader
  npm ci && npm run build
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```

### ب. قاعدة البيانات والنسخ الاحتياطي
- خذ نسخة احتياطية قبل أي ترحيل:
  ```powershell
  mysqldump -u root --single-transaction --routines --triggers e_issuance > backup_YYYY-MM-DD.sql
  ```
- راجع خطة الترحيل الموثقة في [docs/MIGRATION_PLAN_2026-12-20.md](file:///c:/Users/w3h333/e-issuance/docs/MIGRATION_PLAN_2026-12-20.md) قبل تطبيق `migrate --force` على قاعدة قائمة.
- للتراجع عن ترحيل `normalized_name` عند الحاجة:
  ```powershell
  php artisan migrate:rollback --path=database/migrations/2026_12_20_000001_add_normalized_name_columns.php --force
  ```

### ج. خادم الويب (Nginx / Apache) والمهام المجدولة
- وجّه `DocumentRoot` إلى مجلد `public/` فقط (عدم كشف `.env` أو `storage/`).
- فعّل HTTPS بشهادة SSL (Let's Encrypt) وترويسات الأمان (`HSTS`, `X-Content-Type-Options: nosniff`, `CSP`).
- أضف مهمة Cron لتشغيل مجدول Laravel كل دقيقة:
  ```cron
  * * * * * cd /path/to/e-issuance && php artisan schedule:run >> /dev/null 2>&1
  ```

### د. فحص الصحة بعد النشر
- تحقق من استجابة `GET /up` برمز `200 OK`.
- تحقق من عمل صفحة التحقق `/verify` وتوليد ملف PDF وتنزيله وسجل `storage/logs/laravel.log`.
