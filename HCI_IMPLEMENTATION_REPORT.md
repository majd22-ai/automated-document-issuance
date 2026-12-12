# تقرير تنفيذ تحسينات HCI/UX لأولوية P0

حُفظت الخارطة المرفقة كاملة في `HCI_IMPROVEMENT_ROADMAP.md` بحجم 48,034 بايت وبالأقسام الاثني عشر. تطابقت بصمتها مع بصمة المرفق. وثّق `HCI_BASELINE_AUDIT.md` نتائج الفحص قبل تنفيذ P0، بما فيها حالة الخدمات في البيئة المحلية والفرق بين الدليل ومساراتها الفعلية.

## التحسينات والملفات

| التحسين | الملفات |
| --- | --- |
| تعرض صفحة الاستعادة حالة عدم توفر الخدمة إذا تعطلت القناة المحلية، ويعيد الطلب المباشر رسالة صريحة بعدم إرسال بريد. يستمر المسار المحلي القائم للحساب المؤهل. | `routes/web.php`، `resources/views/auth/forgot-password.blade.php` |
| تُطابق أخطاء Laravel الحقول بحسب الاسم، بما في ذلك الأسماء المتداخلة والمصفوفات ومجموعات التاريخ المقسّم. تُربط الرسالة عبر `aria-describedby` مع الاحتفاظ بنص المساعدة، ويُضبط `aria-invalid`، وتُفتح خطوة أول حقل صالح للتركيز. تبقى الرسائل العامة في ملخص النموذج. | `public/js/form-errors.js`، `public/js/request-wizard.js`، `public/js/registration.js`، `resources/views/layouts/public.blade.php` |
| طُبّق ربط الأخطاء على نماذج الدخول والتسجيل والاستعادة، والطلب العام بما فيه الرخصة والميلاد، والهوية وتجديدها، والجواز وبدل الفاقد. | `resources/views/auth/{login,register,linked-register,forgot-password}.blade.php`، `resources/views/citizen/applications/create.blade.php`، `resources/views/citizen/identity-card/{wizard,renewal}.blade.php`، `resources/views/components/birth-details.blade.php`، `resources/views/passport/create.blade.php`، `resources/views/lost-cards/{citizen,form}.blade.php` |
| ارتبطت عشر تسميات في مجموعة ولي الأمر والقاصر بعناصر الإدخال عبر معرّفات فريدة. | `resources/views/passport/create.blade.php` |
| يظهر رابط تجاوز عربي عند تركيزه ويستهدف عنصر المحتوى الرئيسي. أضيف مؤشر تركيز للحقل غير الصالح وأزيل التركيز التلقائي عند فتح شاشات الدخول والتسجيل والاستعادة كي يظل رابط التجاوز ضمن مسار التبويب من أول الصفحة. | `resources/views/layouts/public.blade.php`، `public/css/portal-theme.css`، `resources/views/auth/{login,forgot-password}.blade.php`، `public/js/registration.js` |
| تحققت الاختبارات المعدلة من توحيد رسالة الاستعادة للحساب الموجود وغير الموجود عند تعطيل القناة، وحفظ نص عند خطأ حقل الميلاد، وربط تسميات الجواز والاحتفاظ ببيانات القاصر بعد خطأ التحقق. | `tests/Feature/{UserAuthenticationTest,BirthCertificateServiceTest,PassportFirstIssueTest}.php` |

اقتصر تغيير الخادم على نص الرد عند تعطيل الاستعادة. بقيت قواعد التحقق وCAPTCHA وOTP وقيود المحاولات والسياسات والإجراءات الحكومية كما كانت، ولم تُضف ترحيلات أو تُجرَ تغييرات على بيانات قاعدة المشروع.

## التحقق والنتائج

- نجح فحص Edge على نموذج RTL معزول يستخدم JavaScript وCSS الفعليين. شمل Tab وEnter لرابط التجاوز، انتقال التركيز إلى المحتوى ثم إلى رابط داخله، فتح خطوة الخطأ، استبعاد حقل معطّل ومخفي، إسناد الخطأ إلى الحقل المركب والمصفوفة، الإبقاء على وصف المساعدة والنص المدخل، وعرض نص الخطأ كنص عادي. لم تظهر استثناءات JavaScript في هذا الفحص.
- اجتاز JavaScript فحص الصياغة للملفات الثلاثة، ونجح `php -l routes/web.php` و`php artisan view:cache` و`git diff --check`. تخصّ مطابقات سجل Laravel للقوالب المفحوصة أحداثًا سابقة.
- اختبارات JavaScript المركزة للتسجيل والاستعادة: 8 ناجحة. المجموعة الأوسع: 62 ناجحة و7 فاشلة وواحد متخطى. تتعلق الإخفاقات بمضاعفات DOM في اختبارات التسجيل المرتبط والسجل المدني ومعاينة صورة الهوية، ومطابقة بيانات الهاتف في اختبار استعلام الشهود. الملفات التنفيذية التي تختبرها تلك الإخفاقات خارج تعديلات P0. اختبار رؤوس تخزين الأصول الحي يحتاج عنوان خادم مناسب.
- استدعاء `php artisan test` أخفق في تشغيل العملية الفرعية على Windows بسبب تحقق Symfony من مسار العمل. شُغّل PHPUnit مباشرةً بعد ذلك.
- تشغيل اختبارات المصادقة والتقوية أعطى 41 اختبارًا و331 تأكيدًا وإخفاقين. تُرسل حالتا التسجيل الفاشلتان اسمًا لا يستوفي شرط الاسم الرباعي، فيتوقف التحقق قبل النتيجة التي يتوقعها الاختبار. يظهر الإخفاقان نفسيهما في سجل انحدار سابق للعمل الحالي، `storage/logs/identity-journey-full-final.log`.
- التشغيل المركّز الأول أعطى 90 اختبارًا و1,228 تأكيدًا و7 إخفاقات. ثلاثة إخفاقات مرتبطة بملفات اختبارات الهوية اختفت عند الإعادة في مجلد تخزين معزول. بقية الإخفاقات تتعلق بشرط مطابقة رقم الطلب عند تسليم الرخصة وبدل الفاقد، وظهور رابط التحقق في اختصارات الموظف. يستبعد قالب لوحة الموظف الحالي وحدة التحقق من الاختصارات.
- إعادة اختبار حالات الهوية الثلاث واختبار تحقق تسجيل الدخول في التخزين المعزول: 4 اختبارات ناجحة و112 تأكيدًا.
- جولة التحقق الأخيرة في تخزين معزول شملت الجواز والميلاد وتجديد الهوية وتقوية الأمان والاستعادة وعزل الصلاحيات. النتيجة 31 ناجحة وإخفاقان من 33 اختبارًا، و453 تأكيدًا. اجتازت حالة القاصر المعدلة تحقق التسميات وحفظ قيمة الحقل بعد الرفض. الإخفاقان في اختبارات الجواز هما فتح إشعار الموظف، إذ يوجّه `EmployeeNotificationController` إلى تفاصيل الجواز بدل نافذة الإشعار المتوقعة، ومقارنة استجابة محاولة دفع يتوقع الاختبار لها 422 بينما يعيد مسار حالة انتهاء الرمز 410.
- اكتمل تشغيل مجموعة PHPUnit الافتراضية `Unit` و`Feature` في 20 دقيقة و34 ثانية. النتيجة 637 اختبارًا و16,191 تأكيدًا، مع 31 إخفاقًا و8 أخطاء وواحد متخطى. من الأخطاء المسجلة عدم اكتمال بيانات الإصدار عند `CitizenServiceRequest.php:132`، واشتراط مرجع التسليم عند `ManageDocuments.php:106`، وغياب حقول الموعد في حالة التجديد، ومفتاح `attachment.photo` الغائب في اختبارات متطلبات الخدمة. شملت الإخفاقات أيضًا توقعات قوائم الحساب والأدلة المدنية وإعداد الخدمات وإشعارات الجواز وصلاحية رمز الدفع. اختبرت الحالات المرتبطة مباشرةً بـP0 أيضًا في الجولات المعزولة أعلاه، ويظل التشغيل الشامل غير ناجح.
- تخطّى PHPUnit اختبارات تكامل التزامن العشرين لأن الاتصال المستخدم SQLite داخل الذاكرة، بينما تشترط هذه الاختبارات قاعدة MySQL معزولة للاختبارات.

## المتبقي قبل اعتماد P0

- استكمال التحقق بقارئ شاشة على تدفقات فعلية وبأجهزة محمولة. فحص DOM ولوحة المفاتيح يغطي الربط والتركيز، بينما يبقى قياس تجربة الاستخدام ومؤشرات الخارطة مع المستخدمين مطلوبًا.
- مراجعة إخفاقات الانحدار المسجّلة في التدفقات الحالية مع أصحابها. تتطلب اختبارات التزامن قاعدة اختبار MySQL معزولة. اختيارات الملفات التي لم تُحفظ بعد تحتاج إلى إعادة اختيار بعد إعادة العرض في المتصفح، وتناقش الخارطة معالجة ذلك للجواز في P1.

## مقترحات P1 للمراجعة

بعد مراجعة نتائج P0، تبدأ الأولوية التالية بعرض حالة الطلب والإجراء التالي على خدمات محددة، وتحضير المواطن قبل تدفقات الهوية والجواز والفاقد الطويلة، وتحسين قوائم المراجعة وتوضيح سبب عدم إتاحة الإجراء بحسب التفويض. تُراجع مع مالكي الخدمات آلية استئناف المرفقات، وتُقاس نتائج الإكمال والزمن وسهولة العثور على الإجراء التالي مقارنة بخط الأساس. لم يبدأ تنفيذ P1.

## مراجعة إغلاق P0

أُعيد بناء خط أساس للمقارنة في مجلد مؤقت من نسخة العمل. أُزيلت منه تغييرات P0 وحدها مع الاحتفاظ بالتعديلات التي سبقتها، بما فيها مسار طباعة استلام التجديد وتغييرات إجراءات الإصدار. استُخدمت نسخة مؤقتة ثانية للتحقق بعد الإصلاح ومقارنة أثر مسار Windows، مع SQLite في الذاكرة ومسارات تخزين وقوالب معزولة.

### مشكلة الوصول المثبتة وإصلاحها

كان حدث `pageshow` في التسجيل يعيد فحص صياغة المدخلات، فيحوّل `aria-invalid` إلى `false` لحقل صحيح الصياغة رفضه الخادم. أثبت اختبار الانحدار الجديد الخطأ قبل الإصلاح ونجح بعده. يميّز `public/js/form-errors.js` الحقل الذي رفضه الخادم، ويحافظ `public/js/registration.js` على حالته عند إعادة فحص الصياغة. أضيفت حالة الاختبار في `tests/frontend/registration.test.cjs`.

توسّعت تأكيدات `tests/Feature/UserAuthenticationTest.php` للتحقق من النص الصريح عن عدم إرسال بريد حتى عند توليد رمز محلي. وتتحقق `tests/Feature/PassportFirstIssueTest.php` باستخدام DOM من فرادة كل معرّف في الصفحة ووجود تسمية واحدة لكل حقل مقصود داخل مجموعة القاصر وولي الأمر.

### JavaScript

| الاختبار | الدليل والتصنيف |
| --- | --- |
| تبديل التسجيل المرتبط بين حقول الهوية والأسرة | إخفاق سابق. عنصر الإدخال في نموذج DOM المصطنع يفتقر إلى `addEventListener` الذي تستخدمه `linked-registration.js`. |
| إغلاق نافذة السجل المدني بـ Escape وإعادة التركيز | إخفاق سابق. عنصر الحوار المصطنع يفتقر إلى `matches`. |
| بحث السجل المدني وربط أفراد الأسرة | إخفاق سابق. يتوقف تهيئة الحوار المصطنع عند `matches`. |
| خطأ شبكة السجل المدني وسحب النافذة | إخفاق سابق. يتوقف الاختبار عند تهيئة الحوار المصطنع قبل الوصول إلى الشبكة والسحب. |
| منع نتيجة بحث أقدم من استبدال المواطن المختار | إخفاق سابق. يتوقف الاختبار عند تهيئة الحوار المصطنع قبل اختبار ترتيب النتائج. |
| معاينة صورة الهوية واستعادة الصورة المحفوظة | إخفاق سابق. عنصر تفاصيل الميلاد المصطنع يفتقر إلى `querySelector` الذي تستخدمه تهيئة القالب. |
| تعبئة حقول الشاهد المطلوبة فقط | إخفاق سابق. يكتب السكربت الاسم ثم يحاول إرسال حدث `change` عبر `Event` و`dispatchEvent`، وهما غير معرّفين في بيئة المحاكاة. يتوقف التدفق قبل تعبئة الهاتف، وفشل التأكيد نفسه في نسخة ما قبل P0. |

ظهرت الحالات السبع نفسها قبل P0 وبعد إصلاح الإغلاق. النتيجة قبل P0 هي 62 ناجحة و7 فاشلة وواحد متخطّى من 70. النتيجة بعد الإصلاح هي 63 ناجحة و7 فاشلة وواحد متخطّى من 71. نجحت المجموعة المركّزة كلها، 9 من 9. يتطلب اختبار رؤوس التخزين الحي خادم نشر يطبّق السياسات و`BANDWIDTH_TEST_URL`.

### MariaDB والتزامن

أُنشئت مثيلتان مؤقتتان من MariaDB 10.4.32، كل منهما بملفات بيانات جديدة ومنفذ محلي مستقل وربط على `127.0.0.1` فقط. تحقّق المشغّل من `@@datadir` قبل إنشاء قاعدة `eissuance_p0_isolated_testing` ومنح حساب مؤقت صلاحية عليها وحدها. أُوقفت المثيلتان بعد الاختبارات. لم تُستخدم قاعدة التطوير أو الإنتاج.

- على مسار العمل الأصلي، شُغّلت الحالات العشرون. نجحت واحدة وتعذر إطلاق العامل الفرعي في 19 حالة لأن PHP/Symfony لم يستطع التحقق من مسار العمل. أثبت فحص مباشر أن `is_dir(getcwd())` يعيد `false` من موقع المشروع في هذه البيئة.
- بعد نقل التشغيل إلى نسخة مؤقتة، شُغّلت الحالات العشرون مجددًا. نجحت 18، وفشل `RequestOperationsConcurrencyTest::test_concurrent_receipt_reuse_cannot_pay_two_different_requests` بسبب `AuthorizationException` من العامل، وحدث خطأ في `IdentityAttestationConcurrencyTest::test_racing_approval_and_rejection_save_exactly_one_decision_and_notice` لأن حساب العاقل في بيانات الحالة لا يستوفي شرط الربط بموظف مخوّل. لم تُغيّر تفويضات أي من التدفقين.

### قبول P0 المباشر وإمكانية الوصول

- نجحت 16 حالة Laravel معزولة و254 تأكيدًا، بما فيها الاستعادة المحلية للحساب المؤهل ورفض الحساب المفقود أو المعطّل، وتعطيل القناة في وضع الإنتاج للحساب الموجود وغير الموجود، والأمان والصلاحيات، والقاصر، والاحتفاظ بقيم الميلاد. لم يُختبر إرسال بريد استعادة فعلي، فالصفحة تستخدم رمزًا محليًا عند تفعيله ولا يوجد في هذا التدفق فرع إرسال بريد.
- اجتاز Edge فحص خمس صفحات Blade فعلية مقدّمة محليًا من لقطات خرج Laravel. فُحص RTL في الرئيسية والدخول والاستعادة والتسجيل والجواز، وظهر رابط التجاوز عند Tab ونقل Enter التركيز إلى المحتوى. في عرض هاتف محاكى بعرض 390 بكسل، اجتاز نموذج الجواز حالة رسالة خطأ الخادم والتركيز وبقاء النص الصحيح، والتحقق من التسميات العشر وفرادة المعرّفات. أظهرت شجرة الوصول اسمًا ووصفًا وحالة عدم الصلاحية للحقل الذي نُقل إليه التركيز.
- اجتاز سكربت المشروع `scripts/check-responsive-browser.cjs` الحالات الأربع على Edge عبر CDP، بما فيها اختيار AVIF وWebP حسب الدعم وكثافة الشاشة، وتحميل الصور وتفعيل عنصر الخريطة عند اقترابه من العرض. استُخدمت نسخة تشغيل في مجلد مؤقت لتوجيه السكربت إلى المنفذين المحليين وحفظ ناتجه خارج المشروع. تحقق الاختبار من تعيين عنوان الخريطة في DOM، وكان الاتصال الخارجي محجوبًا أثناء الفحص.
- يبقى النطق الفعلي باستخدام NVDA أو Narrator، وتجربة اللمس وقارئ الشاشة على جهاز محمول فعلي، خارج ما أثبته الفحص الآلي.

### مصفوفة تشخيص PHPUnit لكل حالة

أعيد تشغيل الحالات الـ39 منفردة عن بقية المجموعة في خط أساس ما قبل P0 وفي النسخة بعد الإصلاح، بنفس إعداد SQLite ومسارات تخزين مؤقتة مستقلة. تكررت كل حالة بنفس نوع النتيجة في النسختين، 31 إخفاقًا و8 أخطاء من 39 حالة في كل تشغيل. لذلك صُنّفت النتائج في الجدول «سابقة». يوضح العمود الأخير موضع اختلاف السلوك عن توقع الحالة دون افتراض أن التوقع هو القاعدة المعتمدة حاليًا.

| رقم | حالة الاختبار | التصنيف | الدليل على سبب النتيجة |
| --- | --- | --- | --- |
| 1 | `CitizenActivationTest::test_employee_dropdown_contains_actions_but_notifications_and_profile_stay_outside` | إخفاق سابق | داخل قائمة حساب الموظف رابط تتوقع الحالة وجوده خارجها. |
| 2 | `CitizenActivationTest::test_citizen_dropdown_only_shows_own_actions` | إخفاق سابق | أحد روابط المواطن المتوقع داخل قائمة الحساب غائب عنها. |
| 3 | `CivilRegistryGuidesTest::test_each_image_has_its_own_page_with_all_transcribed_sections` | إخفاق سابق | نص مدة المعاملة «من ٥ إلى ١٠ أيام» غائب عن صفحة الدليل. |
| 4 | `CivilRegistryGuidesTest::test_guides_live_in_identity_services_without_duplicating_them_on_home` | إخفاق سابق | الرئيسية تحتوي رابط دليل الميلاد الذي تتوقع الحالة غيابه. |
| 5 | `DocumentIssuanceTest::test_new_mandatory_medical_and_attachment_rules_are_rechecked` | خطأ سابق | بيانات تجهيز الإصدار ناقصة أو غير صالحة قبل إعادة فحص المستندات والفحص الطبي. |
| 6 | `DocumentIssuanceTest::test_document_templates_support_all_existing_types_and_explicit_no_expiry` | خطأ سابق | يُرفض نموذج تجهيز أحد أنواع الوثائق قبل اختبار القالب وعدم انتهاء الصلاحية. |
| 7 | `DocumentIssuanceTest::test_issuance_delivery_grants_are_admin_only_and_queue_is_scoped` | إخفاق سابق | التفويض المرسل من المدير لا ينتج صلاحية `can_issue` التي يتوقعها التأكيد. |
| 8 | `DocumentRenewalTest::test_renewal_uses_postal_payment_and_ends_at_pickup #0` | إخفاق سابق | الإصدار الأول اللازم لتجهيز حالة التجديد مرفوض لعدم تعريف نوع المستند أو اعتماد قواعده. |
| 9 | `DocumentRenewalTest::test_renewal_uses_postal_payment_and_ends_at_pickup #1` | إخفاق سابق | يرفض تجهيز الوثيقة السابقة السبب نفسه في مجموعة البيانات الثانية. |
| 10 | `DrivingLicenseJourneyTest::test_blocks_issuance_until_medical_tests_training_and_payment_are_complete` | إخفاق سابق | التسليم يرفض الإثبات دون رقم الطلب المطابق عند `ManageDocuments.php:106`. |
| 11 | `EmployeeReportingTest::test_empty_real_reports_and_csv_are_available_to_admin` | إخفاق سابق | صفحة التقارير لا تعرض النص المتوقع «تعريف المؤشرات». |
| 12 | `GovernmentServicesTest::test_home_agency_requirement_menus_link_to_each_service_requirements` | إخفاق سابق | قائمة متطلبات الجهات لا تعرض النص المتوقع «المواعيد والاستعلام والمتابعة». |
| 13 | `GovernmentServicesTest::test_birth_certificate_is_listed_with_civil_registry_services_only_when_active` | إخفاق سابق | اسم إصدار شهادة الميلاد يبقى ظاهرًا بعد تعطيل الخدمة في الموضع الذي يفحصه التأكيد. |
| 14 | `GovernmentServicesTest::test_service_catalog_separates_starting_a_service_from_viewing_its_details` | إخفاق سابق | الصفحة تعرض «بدء الخدمة أو متابعة المسودة» في حالة يتوقع الاختبار غيابها. |
| 15 | `GovernmentServicesTest::test_unapproved_disabled_or_unassessed_service_cannot_start` | إخفاق سابق | مسار بدء الخدمة يعيد 302، والاختبار ينتظر 422. |
| 16 | `GovernmentServicesTest::test_eligible_handoff_rechecks_server_and_never_creates_request` | إخفاق سابق | مسار تسليم الخدمة من الدليل يعيد 302، والاختبار ينتظر صفحة 200. |
| 17 | `IdentityJourneyTest::test_visit_evidence_fingerprint_retry_final_approval_issuance_and_delivery_cycle` | خطأ سابق | التسليم يرفض إثباتًا لا يحمل رقم الطلب المطابق عند `ManageDocuments.php:106`. |
| 18 | `IdentityJourneyTest::test_renewal_completes_payment_visit_fingerprint_issuance_and_delivery_without_witnesses` | خطأ سابق | بيانات تجهيز زيارة التجديد تفتقر إلى حقل بداية الزيارة وحقل إلزامي آخر. |
| 19 | `LinkedRegistrationTest::test_mock_portrait_button_and_private_image_require_admin_and_preserve_no_photo_scenario` | إخفاق سابق | واجهة السجل المحاكى لا تعرض زر «عرض الصورة» المتوقع قبل فحص تفويض تنزيلها. |
| 20 | `LocalServicePreparationTest::test_preparation_preserves_existing_values_and_is_idempotent` | إخفاق سابق | حالة بدء الأمر تتوقع صفر خدمات نشطة بينما تهيئة المخطط تنتج 19. الإخفاق يتطابق على النسختين. |
| 21 | `LocalServicePreparationTest::test_wrong_database_and_production_are_refused_without_changes` | إخفاق سابق | بعد رفض الهدف غير الصحيح وبيئة الإنتاج، يؤكد الاختبار صفر خدمات نشطة بينما تظل القيمة التي جهزها المخطط 19. |
| 22 | `LocalServicePreparationTest::test_existing_issuance_rules_are_preserved_and_required_payment_without_fee_aborts_all_changes` | إخفاق سابق | الأمر ينتهي برمز 0 مع تجهيز قواعد دفع دون رسم، بينما يتوقع الاختبار رمز إخفاق. |
| 23 | `LostCardWorkflowTest::test_citizen_and_staff_complete_loss_publication_and_replacement_review #0` | إخفاق سابق | ينجح التدفق حتى التسليم ثم يُرفض لعدم تقديم رقم الطلب المطابق في حالة المحفظة. |
| 24 | `LostCardWorkflowTest::test_citizen_and_staff_complete_loss_publication_and_replacement_review #1` | إخفاق سابق | يرفض التسليم بالمطابقة نفسها في حالة البريد. |
| 25 | `PassportFirstIssueTest::test_employee_and_citizen_notification_modals_corrections_and_delivery_permissions` | إخفاق سابق | توجّه `EmployeeNotificationController.php:52` إلى تفاصيل الجواز والاختبار يتوقع نافذة ملخص الإشعار. |
| 26 | `PassportFirstIssueTest::test_admin_office_lifecycle_fee_freezing_day_blocking_and_failed_payments` | إخفاق سابق | محاكاة الرمز المنتهي تعيد `STATUS_EXPIRED` ثم 410 في `MockWalletPaymentController.php:182`، والاختبار يتوقع 422. |
| 27 | `ServiceRequirementsTest::test_missing_source_is_unverifiable_and_absent_upload_from_available_source_is_unmet` | خطأ سابق | نتيجة الفحص لا تحتوي المفتاح `attachment.photo` المتوقع لمصدر المستند. |
| 28 | `ServiceRequirementsTest::test_uploaded_file_requires_correct_type_and_authorized_review` | خطأ سابق | نتيجة فحص نوع الملف والمراجعة لا تحتوي المفتاح `attachment.photo`. |
| 29 | `ServiceRequirementsTest::test_foreign_evidence_and_foreign_request_context_cannot_satisfy_requirements` | إخفاق سابق | محرك الأهلية يرجع مؤهلًا في تجهيز يتوقع رفض الدليل التابع لمستخدم آخر. |
| 30 | `ServiceRequirementsTest::test_pending_mandatory_file_blocks_direct_final_post_and_recheck_updates_snapshot` | إخفاق سابق | صفحة البدء لا تعرض «غير مستوفى» للمستند المعلّق في تجهيز الاختبار. |
| 31 | `ServiceRequirementsTest::test_future_acceptance_hook_rechecks_mandatory_requirements_without_granting_permissions` | إخفاق سابق | إعادة التحقق في مسار الاعتماد لا ترمي `ValidationException` المتوقعة. |
| 32 | `ServiceRequirementsTest::test_unconfigured_or_untrusted_document_rules_do_not_implicitly_pass` | إخفاق سابق | محرك الأهلية يرجع مؤهلًا رغم توقع الرفض عند المستند غير المصنف. |
| 33 | `ServiceRequirementsTest::test_admin_rules_validation_and_existing_role_boundaries_are_preserved` | إخفاق سابق | إعادة الفحص في نطاق الموظف تسجل `eligible=true` بدل `false` في حالة الاختبار. |
| 34 | `ServiceRequirementsTest::test_malformed_supplied_expiry_cannot_pass_even_when_expiry_is_optional` | خطأ سابق | نتيجة تقييم صيغة الانتهاء لا تحتوي `attachment.photo`، فيتعذر بلوغ التأكيد على الصيغة. |
| 35 | `TrackingNotificationsTest::test_document_issuance_ready_and_delivery_events_notify_and_replays_do_not` | خطأ سابق | يرفض التسليم إثباتًا دون رقم الطلب المطابق قبل اختبار إشعار التسليم وتكراره. |
| 36 | `UserAuthenticationTest::test_citizen_registration_hashes_password_and_preserves_session_login` | إخفاق سابق | تتوقف المصادقة عند الاسم غير الرباعي قبل الانتقال إلى صفحة التحقق. |
| 37 | `UserAuthenticationTest::test_registration_rejects_duplicate_email_and_national_id` | إخفاق سابق | يرفض الاسم غير الرباعي قبل بلوغ تأكيد رسالة تكرار البريد. |
| 38 | `WorkspaceExperienceTest::test_admin_pages_have_workspace_navigation_and_keep_real_forms` | إخفاق سابق | إحدى صفحات الإدارة المتوقعة تعيد 404 قبل تأكيد وجود قائمة التنقل. |
| 39 | `WorkspaceIsolationTest::test_workspace_shows_each_module_once_in_navigation_and_shortcuts_and_filters_users` | إخفاق سابق | رابط التحقق غائب عن اختصارات الموظف. يستبعد `employee/dashboard.blade.php` وحدة التحقق من قائمة الاختصارات. |

مسار إشعار الموظف ومسار انتهاء رمز الدفع متطابقان بين نسختي المقارنة. في الدفع، يُرجع فرع المحاكاة `888888` حالة انتهاء الصلاحية صراحةً، ويحوّلها المتحكم إلى 410. بقي كلا السلوكين قائمًا بعد التحقق. لم يظهر اختبار سابق من الحالات التسع والثلاثين يفشل بسبب تغيير صياغة الاستعادة أو ربط الأخطاء أو تسميات القاصر أو رابط التجاوز.

### نتيجة الانحدار الشامل وقرار الإغلاق

| التشغيل | إجمالي الحالات | ناجحة | إخفاقات | أخطاء | متخطّاة | التأكيدات |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| إعادة تشغيل المجموعة قبل إصلاح الإغلاق | 637 | 597 | 31 | 8 | 1 | 16,223 |
| بعد إصلاح الإغلاق، مجموعة PHPUnit كاملة في ست دفعات معزولة | 637 | 597 | 31 | 8 | 1 | 16,282 |

أكدت مقارنة JUnit عدم تكرار أي حالة في الدفعات الست، وتطابق أسماء الحالات الـ39 الفاشلة وأنواع نتائجها، وتطابق الاختبار المتخطّى. بعد اكتمال المقارنة، أُوقف تشغيلان تسلسليان إضافيان كانا يكرران العمل. اختبار OpenCV الحي يتطلب تفعيل `PHOTO_QUALITY_LIVE_TEST` ومفسّر Python صالحًا. تعذّر تشغيل المفسّر المرجعي المرتبط ببيئة المشروع الافتراضية عند التحقق منه.

**قرار الإغلاق** اجتاز كود P0 اختبارات القبول المباشرة ولم يضف إخفاقًا إلى مجموعة الانحدار عند مقارنة النتائج. يبقى الاعتماد النهائي معلّقًا إلى حين فحص النطق بقارئ شاشة فعليًا وتجربة جهاز محمول فعلي، ومراجعة قبول الإخفاقات السابقة والحالتين المفتوحتين في اختبارات التزامن. لم يبدأ P1 أو P2.
