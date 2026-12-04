# توثيق بنية النظام (System Documentation)

## 1. النظرة المعمارية العامة
يعتمد المشروع على نمط **MVC + Service Layer + Policies** باستخدام **Laravel**:
- **طبقة العرض (Views):** قوالب Blade متجاوبة تدعم RTL واللغة العربية وتستخدم نظام التصميم الموحد (`portal-theme.css`، `operations-workspace.css`).
- **طبقة التوجيه والتحكم (Routes & Controllers):** 338 مسارًا موزعة حسب الأدوار (`public`، `citizen`، `employee`، `admin`، `postal`).
- **طبقة الخدمات (Services Layer):**
  - `IssueDocuments`: محرك إصدار الوثائق الموحد مع أقفال التزامن (`LockedRequest`) ومنع التكرار (`operation_token`).
  - `ServiceEligibility` و`ApprovalReadiness`: التحقق الآلي من أهلية المواطن والمستندات والفحوصات والاختبارات والمدفوعات.
  - `LostCardWorkflow`: مسار بلاغ الفقدان (المواطن → الشرطة → نشر الصحيفة → طلب بدل فاقد → الإصدار).
  - `MockPaymentGateway` و`RequestCharges`: المحفظة التجريبية وإدارة الفواتير والإيصالات.
  - `CitizenUpdates` و`OperationalNotifications`: إرسال الإشعارات داخل صندوق الوارد.
  - `AuditTrail` و`DocumentAudit`: تسجيل جميع الأحداث الحساسة ومحاولات الوصول غير المخولة.

## 2. الأدوار والصلاحيات
- **المواطن (`citizen`):** إدارة ملفه الشخصي والتواصل، التابعين، المركبات وسداد المخالفات، تقديم الطلبات، حجز المواعيد، الاطلاع على الوثائق الرقمية QR، والتقارير.
- **الموظف (`employee`):** الوصول المقيد بالتفويض لكل خدمة (`can_review`, `can_approve`, `can_issue`, `can_deliver`, `can_manage_medical`, `can_manage_tests`, `can_manage_finance`).
- **المدير (`admin`):** إدارة المستخدمين والموظفين وتفويضات الخدمات وإعدادات الكتالوج ومراقبة سجل التدقيق والتقارير.
- **محصل البريد (`postal`):** بوابة مستقلة لتحصيل الرسوم في رحلة الهوية.

## 3. الضوابط الأمنية
- فرض `Content-Security-Policy` (`script-src 'self'`) عبر `SecurityHeaders` Middleware.
- حماية CSRF على جميع النماذج، وتشفير كلمات المرور، وتقييد معدل الطلبات (`throttle`).
- أقفال التزامن (`lockForUpdate()`) والمعاملات (`DB::transaction`) لمنع الإصدار أو السداد المكرر.
