# مراجعة المعمارية وإعادة التنظيم · 16–17 ديسمبر 2026

## تسليم الخصوصية بعد df91287

التنظيف في ab78f1a913، يتبعه توثيق التسليم ونسخ العرض فقط. راجع [سجل التسليم](../CHANGELOG.md) و[بصمات العرض](../../design/README.md). بصمات النقل التاريخية لا تصف النسخ المنقحة. أُعيد بناء السلسلة من الأب المنشور دون إدخال الالتزامين المحليين السابقين. تمت استعادة نسخة احتياطية مستقلة وفحص Git لها.
في مراجع Word المنشورة سابقًا حقول مؤلف وآخر محرر قد تكشف هوية، وفي التاريخ السابق مثال بريد شخصي. لم تُعدّل المراجع الأصلية أو الصلاحيات أو التاريخ المنشور. لا تعِد توزيعها خارج نطاق الفريق دون مراجعة إذن المشاركة.

## MODULE-CLEANUP · على release/baseline-v1 بعد df91287
أزيلت 33 فئة غير منفذة و15 علامة من app و8 من views و27 من mobile/lib. أضيفت أربع علامات للجذور. الوحدات المنفذة Audit وAuthentication وMasterData وSynchronization، وتبقى 12 بعلامة واحدة. الملفات/المجلدات الفرعية في app من 84/75 إلى 40/36 وفي views من 16/12 إلى 8/4 وفي mobile/lib من 31/39 إلى 4/6. بقي design عند 14/10. تطابقت بصمات ملفات التصميم الثلاثة بعد النقل.
تطابقت بيانات 23 مسارًا وأسماء 126 أمرًا في نسختي Git ضمن testing. نجح PHPUnit على SQLite بالذاكرة 14 اختبارًا و141 تحققًا، والفحص المعماري، وFlutter analyze وFlutter test باختبار واحد بعد تثبيت محلي بالقفل. لم تُختبر أجهزة فعلية ولا قواعد التشغيل.
نقطة الاستئناف PHASE-01 بلا انتقال. راجع [بطاقات التصميم](../08-ui-ux/Screen-Navigator.html#review16) قبل برمجة الوظائف، بدءًا باستعادة الحساب وصحة النظام. لا تبدأ APP-02 دون إذن. الجرد السابق للتنظيف أدناه تاريخي.

### متطلبات مؤجلة محفوظة من القوالب المحذوفة

الأسماء السابقة للتتبع فقط. راجع القواعد قبل التنفيذ.

- Console/Commands/ExpirePendingBookings.php — معالجة الحجوزات المؤقتة التي انتهت مهلتها.
- Modules/Authentication/Middleware/CheckPermission.php — فحص الإذن عند استقبال الطلب.
- Modules/Authentication/Policies/AppointmentPolicy.php — الوصول إلى سجل الحجز.
- Modules/Authentication/Policies/PaymentPolicy.php — الوصول إلى سجل الدفعة.
- Modules/Authentication/Policies/QueuePolicy.php — صلاحية إجراء التغيير في الطابور.
- Modules/Authentication/Policies/VisitPolicy.php — صلاحيات إجراء العمليات على زيارة.
- Modules/Capacity/Services/CapacityService.php — التحقق من السعة وملكيتها عند التخصيص.
- Modules/Finance/Jobs/EscalatePendingReceiptsJob.php — تصعيد الإيصالات التي تنتظر المراجعة.
- Modules/Finance/Services/CashSessionService.php — متابعة جلسات الصندوق.
- Modules/Finance/Services/FinancialLedgerService.php — تسجيل الحركات في السجل المالي.
- Modules/Finance/Services/ObligationService.php — إدارة الالتزام المالي للحجز.
- Modules/Finance/Services/PatientCreditService.php — إدارة أرصدة المرضى.
- Modules/Finance/Services/PaymentService.php — معالجة المدفوعات.
- Modules/Finance/Services/ReceiptVerificationService.php — مراجعة إيصال الدفع والتحقق منه.
- Modules/Finance/Services/ReconciliationService.php — مصالحة الحركات المالية.
- Modules/Finance/Services/RefundService.php — معالجة الاسترداد.
- Modules/Settings/Services/PolicyResolver.php — تحديد السياسة المطبقة في السياق.
- Modules/Settings/Services/PolicyService.php — إتاحة سياسات التشغيل للوحدات.
- Modules/Settings/Services/PolicyValidationService.php — التحقق من صحة إعدادات السياسة.
- Modules/Settings/Services/PolicyVersionService.php — التعامل مع إصدارات السياسة.
- Modules/Synchronization/Controllers/SyncController.php — استقبال طلبات المزامنة وإرجاع نتيجتها.
- Modules/Synchronization/Jobs/PullSyncEventsJob.php — تشغيل مهمة جلب الأحداث.
- Modules/Synchronization/Jobs/PushSyncEventsJob.php — تشغيل مهمة إرسال الأحداث.
- Modules/Synchronization/Jobs/RetryFailedEventsJob.php — إعادة محاولة إرسال الأحداث المتعثرة.
- Modules/Synchronization/Services/ConflictResolver.php — معالجة تعارضات المزامنة.
- Modules/Synchronization/Services/EventApplyService.php — تطبيق التغييرات المستلمة.
- Modules/Synchronization/Services/OwnershipService.php — متابعة المالك الحالي للسعة.
- Modules/Synchronization/Services/OwnershipTransferService.php — تنسيق تسليم ملكية السعة.
- Modules/Synchronization/Services/OwnershipValidator.php — التحقق من الملكية قبل التعديل.
- Modules/Synchronization/Services/ReconciliationService.php — مصالحة البيانات بين الخادمين.
- Modules/Synchronization/Services/SyncPullService.php — سحب الأحداث الواردة.
- Modules/Synchronization/Services/SyncPushService.php — دفع الأحداث إلى الخادم الآخر.
- Modules/Synchronization/Services/TransferRecoveryService.php — متابعة تسليم تعثر قبل اكتماله.

## BASELINE-RELEASE · قرار التسليم قبل اعتماد Git

**النسخة اجتازت اختبارات الشجرة الحالية. النشر معلّق لمراجعة الخطة واستبعاد الملف التنفيذي والتعامل مع أثر الجلسة التاريخي.** انتهى تأسيس المعمارية وقاعدة V1 وDB-08 على جهاز المشروع. PHASE-01 مفتوحة. لا بدء لميزة جديدة.

- الفرع main، وHEAD وorigin/main ومرجع GitHub البعيد عند الفحص 0651a372001c350584f917f066cc683c99137ce6. لا ملفات في الفهرس بانتظار الالتزام. التغييرات 61 تعديلًا و36 جديدًا و6 حذوفات سابقة. الملفات الجديدة لا تصل عبر clone حتى تضمينها ونشرها.
- قورنت لقطة ما قبل V1 بالشجرة. الفروق في ملفات التأسيس والتوثيق المعروفة والنقلين. لم يظهر فقد جديد. لا يثبت Git ملكية أشخاص لمحتوى غير ملتزم ولا يكشف عملًا لم يصل من أجهزة الزملاء. خريطة origin تخص التنظيم فقط، مع استثناءات الصفوف الـ11 المبيّنة أدناه.
- العمل الوظيفي السابق يشمل Sanctum وCloudApi وواجهات المريض والعقد والترحيل والاختبارات وتحديث التبعيات. التنظيم يشمل Application وكتّاب الوحدات والواجهات المتأثرة وفصل Flutter. تتداخل في MedicalAccount وbootstrap/app.php ومتحكم المريض وخدمته وComposer والأدلة. ملفات المعاينة في المجموعة 3 للعمل المتزامن مع إصلاح الاستيراد المعتمد. لا تنسب كامل ملفات المسارات والأدلة لفرد واحد.
- الحذوفات الستة تعني ثلاثة مسارات خدمات استُبدلت في المجموعة 1 ونقلَي القالب في 2 وحذف Module-Design.md السابق في 6. راجع الأخير مع صاحبه قبل تضمينه. لا إجراء حذف أو استرداد في هذه المراجعة.

### حماية التسليم

فُحصت أسماء ومواد مرشحة من 459 ملفًا و410 كائنات محتوى تاريخية فريدة عبر التاريخ المتاح محليًا، مع فحص نصوص Word وملفات SQL وأنماط المفاتيح والاعتمادات. لم يظهر مفتاح فعلي مؤكد أو صفوف تشغيل SQL. مؤشرات كلمات المرور كانت قواعد تحقق وأمثلة اختبار وقيمة null. لا يشمل الضمان الصور بصريًا أو الأسرار غير النمطية أو تاريخًا بعيدًا غير متاح.

1. **قبل الإصدار** backend/curl.exe متتبع أصلًا وفارغ. تجاهله في دفعة جديدة لا يخرجه من HEAD. اقترح بعد موافقة مستقلة التزام chore(repo): untrack empty curl artifact and ignore local backups يقتصر على إخراجه من الفهرس مع حفظ النسخة المحلية وتحديث .gitignore للمسار وملفات *.dpapi. التحقق بغيابه عن شجرة الإصدار وبقاء الملف محليًا. Gradle wrapper وأقفال Composer وFlutter مطلوبة.
2. **سجل سابق** f735ff7 يحوي ملف جلسة و41 عرضًا مترجمًا وملفي isolation-probe. لا تظهر حاليًا. عومل ملف الجلسة كتعرض محتمل دون إثبات جلسة مصادق عليها. قبل توسيع الوصول راجع صلاحية الجلسة في بيئتها وأبطلها إن بقيت صالحة. عند ثبوت اعتماد مكشوف ألغِه ودوّره ثم افحص سجلات الاستخدام. أي تنقية تاريخ تتطلب خطة مستقلة وموافقة وتنسيق إعادة المزامنة. لم يتغير التاريخ.
3. استبعد ملفات البيئة الحقيقية والنسخ والمفاتيح والإيصالات وSQLite وstorage التشغيلي وbootstrap/cache وvendor وnode_modules وbuild و.dart_tool والسجلات. أبق قوالب البيئة المنزوعة الأسرار و.env.testing وملفات حفظ المجلدات وSQL البنيوي. اختُبر التجاهل لعينات، و*.dpapi لا تشملها القواعد العامة حاليًا. لا تستخدم إضافة جماعية.
4. **حدود إعادة الإنتاج** MariaDB 10.4.32 وPHP 8.2 وPython 3 وFlutter مع الاعتمادات المقفلة. طابقت بصمات SQL والترحيلات V1. فحص القبول السابق شمل التأسيس والاستعادة، دون إعادة تشغيل قاعدة في هذه الجولة. اختبارات الشجرة الحالية نجحت على الاعتمادات المحلية، ولم يُختبر تنزيل نظيف من GitHub أو كل نقطة Git وسيطة. بعد الاعتماد اختبر نسخة نظيفة من مرشح الإصدار قبل تسليمه، دون استخدام بيانات التشغيل.

### خطة الالتزامات المقترحة

القائمة التالية تغطي حالة العمل عند المراجعة. M تعديل، A ملف غير متتبّع مقترح، D غياب سابق. افحص فرق كل مجموعة قبل اعتمادها. لا تستخدم أرقام الأسطر لفصل عمل مشترك.

#### 1 · feat(backend): integrate patient sessions and owner-scoped workflows

تبدأ من HEAD. اجمع العقد والتبعيات وقفلها مع التحويلات المرتبطة لتجنب مراجع مفقودة. تضم أيضًا تعطيل ترحيل Composer مبكرًا. تحقق عبر composer validate وPHP lint واختبارات Laravel بما فيها المنع والتراجع.

~~~text
A backend/app/Application/RecordConnectionCheck.php
A backend/app/Application/StaffAdministration.php
M backend/app/Console/Commands/BootstrapCenterAdmin.php
A backend/app/Http/Controllers/Api/PatientSessionController.php
M backend/app/Http/Controllers/CenterCatalogController.php
M backend/app/Http/Controllers/FoundationController.php
M backend/app/Http/Controllers/StaffManagementController.php
M backend/app/Http/Controllers/StaffSessionController.php
M backend/app/Http/Controllers/TechnicalDiagnosticsController.php
A backend/app/Http/Middleware/CloudApi.php
M backend/app/Models/MedicalAccount.php
A backend/app/Modules/Audit/Infrastructure/AuditLogWriter.php
A backend/app/Modules/Authentication/Application/PatientLoginService.php
A backend/app/Modules/Authentication/Infrastructure/AccountStore.php
A backend/app/Modules/Authentication/Infrastructure/AuthorizationService.php
A backend/app/Modules/Authentication/Presentation/StaffAccountRules.php
D backend/app/Modules/Authentication/Services/AuthorizationService.php
A backend/app/Modules/MasterData/Application/CenterCatalog.php
D backend/app/Modules/MasterData/CenterCatalog.php
A backend/app/Modules/MasterData/Infrastructure/CatalogStore.php
A backend/app/Modules/MasterData/Infrastructure/EmployeeDirectory.php
A backend/app/Modules/Synchronization/Infrastructure/OutboxService.php
D backend/app/Modules/Synchronization/Services/OutboxService.php
M backend/app/Providers/AppServiceProvider.php
A backend/app/Shared/Infrastructure/TechnicalErrorLog.php
M backend/bootstrap/app.php
M backend/composer.json
M backend/composer.lock
A backend/database/migrations/2026_12_15_000001_create_personal_access_tokens_table.php
M backend/routes/api.php
A backend/tests/Feature/PatientLoginTest.php
A backend/tests/Feature/StaffWorkflowTransactionTest.php
M backend/tests/TestCase.php
M docs/06-api/API-Endpoints.md
A docs/06-api/Patient-Login.md
~~~

#### 2 · build(db): pin V1 and isolate Laravel defaults

بعد 1 لاكتمال الترحيلات الأربع. انقل القالبين معًا واحفظ ملفات المصدر والبصمات. راجع تطابق V1 واسمَي النقل واختبار التأسيس في مختبر فارغ فقط.

~~~text
D backend/database/migrations/0001_01_01_000000_create_users_table.php
D backend/database/migrations/0001_01_01_000001_create_cache_table.php
A backend/database/reference/laravel-defaults/0001_01_01_000000_create_users_table.php
A backend/database/reference/laravel-defaults/0001_01_01_000001_create_cache_table.php
M backend/database/seeders/DatabaseSeeder.php
M database/README.md
M database/schema/README.md
A database/schema/baseline-v1.json
M deployment/cloud/setup-guide.md
M deployment/local/setup-guide.md
A deployment/scripts/database-v1.php
A deployment/scripts/inspect-schema.php
~~~

#### 3 · feat(web): isolate the staff login preview

بعد 1. راجع مع الزميل قالب المعاينة ومساريها وأصولها كحزمة. تحقق من POST محلي فقط وغياب جلسة staff ومن الدخول الحقيقي منفصلًا.

~~~text
A backend/app/Http/Controllers/StaffLoginPreviewController.php
A backend/public/css/design-system.css
A backend/public/css/staff-login.css
A backend/public/js/staff-login.js
A backend/resources/views/auth/staff-login-preview.blade.php
M backend/routes/web.php
M دليل تشغيل الواجهات والسيرفرات.md
~~~

#### 4 · refactor(mobile): separate connectivity UI and transport

مستقلة عن 2 و3. التصديرات والشاشة والشبكة تتغير معًا. شغّل flutter analyze وflutter test من mobile.

~~~text
M mobile/README.md
M mobile/lib/app/app.dart
A mobile/lib/core/network/cloud_health.dart
A mobile/lib/features/connectivity/presentation/connection_page.dart
~~~

#### 5 · docs(project): align scope and operating references

بعد عقد 1 وتأسيس 2. وثائق الفريق السابقة وقرارات النطاق والتشغيل. راجع الادعاءات مقابل الكود والروابط.

~~~text
M deployment/cloud/scheduler-guide.md
M docs/01-project-initiation/Problem-Statement.md
M docs/01-project-initiation/Project-Objectives.md
M docs/01-project-initiation/Project-Overview.md
M docs/01-project-initiation/Project-Scope.md
M docs/01-project-initiation/Stakeholders.md
M docs/02-system-analysis/Requirements-Traceability.md
M docs/07-synchronization/Offline-Operation.md
M docs/07-synchronization/Synchronization-Design.md
M docs/08-ui-ux/Patient-App.md
M docs/08-ui-ux/Waiting-Display.md
M docs/11-deployment/Disaster-Recovery.md
~~~

#### 6 · docs(architecture): publish team handoff and verification tools

بعد 1–5. يجمع المراجع المشتركة وأدوات الفحص والخرائط وتقرير التسليم. راجع روابط Markdown وفحص المعمارية والتجهيز من دليل المطور. انتظر هذه الدفعة قبل تسليم الأدلة.

~~~text
M AGENTS.md
M README.md
M backend/README.md
M deployment/scripts/README.md
A deployment/scripts/architecture_inventory.py
A deployment/scripts/check_architecture.py
M docs/03-architecture/Data-Ownership.md
M docs/03-architecture/Module-Dependencies.md
M docs/03-architecture/Module-Design-Guide.md
D docs/03-architecture/Module-Design.md
M docs/03-architecture/Security-Architecture.md
M docs/04-database/Database-Design.md
A docs/09-development-guide/Architecture-Review.md
M docs/09-development-guide/Codex-Handoff.md
M docs/09-development-guide/Coding-Standards.md
M docs/09-development-guide/Development-Progress.md
A docs/09-development-guide/File-Placement-Guide (1).md
M docs/09-development-guide/Fresh-Clone.md
M docs/09-development-guide/Modules-Guide.md
M docs/09-development-guide/Project-Structure.md
M docs/09-development-guide/Three-Person-Plan.md
M docs/09-development-guide/maps/api-map.md
A docs/09-development-guide/maps/architecture-changes.csv
A docs/09-development-guide/maps/architecture-inventory.csv
M docs/09-development-guide/maps/backend-map.md
M docs/09-development-guide/maps/mobile-map.md
M docs/09-development-guide/رحلة المشروع من البداية إلى واجهة API.md
M docs/10-testing/Test-Results.md
M docs/12-decisions/Decision-Log.md
M docs/12-decisions/Pending-Decisions.md
M docs/CHANGELOG.md
M docs/README.md
M رحلة المشروع من البداية إلى واجهة API.md
~~~

[نقطة الاستئناف والبطاقات](Codex-Handoff.md) · [تجهيز المطور](Fresh-Clone.md) · [خطة الفريق](Three-Person-Plan.md)


## إغلاق DB-08 · قبول LOCAL وCLOUD على جهاز المشروع

تسري النتيجة على هاتين القاعدتين فقط. كل إشارة لاحقة إلى انتظار DB-08 أو سجل ثنائي تخص الحالة التاريخية. لم تتغير ملفات SQL أو الترحيلات أو منح التشغيل.

- أُثبتت هوية الاتصال وقورنت 122 بصمة V1 لكل أصل ونسخة مستعادة. لا عمال PHP نشطون ولا اتصالات أخرى بالقاعدتين عند الفحص. استُخدمت أقفال READ على جداول الأعمال والتقنية الأخرى وWRITE للسجل أثناء كل معاملة، ثم حُررت. بقي Apache وMariaDB على حالهما.
- حُفظ التفريغ الكامل وسجل كل قاعدة تحت %LOCALAPPDATA%/MedicalDB08-V1 خارج Git بتشفير Windows DPAPI للمستخدم الحالي. يحوي ملف sha256 بصمتي النص المفكوك ثم المشفر. الاستعادة تتطلب حساب Windows ومفاتيحه. جُرّبت الاستعادة قبل التسوية على 34189 ثم جُرّبت التسوية على النسختين. أُوقف خادم الاختبار، وتبقى بياناته المستعادة في مجلد restore المقيد محليًا. محضر DB08.json يثبت بصمات ما قبل وما بعد.
- اعتمدت المعاملة أثر 0001_01_01_000002_create_jobs_table و2026_12_12_000001_generate_employee_number الموجود مسبقًا، دون تشغيل up أو تسجيل Users أو Cache. صفان جديدان بمعرفي 3 و4 ودفعة 0 في كل قاعدة. بقي الترقيم العام في 1 وSanctum في 2. الدفعة 0 تسبق الدفعات المنفذة، ولا تمنع rollback بالخطوات أو reset من بلوغها. يُحظر الرجوع عبرها، استخدم خطة استعادة مراجعة. هذا قيد إجرائي وليس منعًا تقنيًا.
- نُفذت LOCAL ثم CLOUD بعد قبول الأولى. نجح verifyV1 مرتين لكل دور باتصال مخول، 61 جدولًا و54 مشغلًا و7 عروض وأربعة أسماء. تطابق التفريغ مع التجربة واقتصر الفرق الأصلي على INSERT للسجل وعداده التلقائي. تطابقت بصمة بيانات الأعمال. Laravel المعزول 14 اختبارًا و141 تحققًا، ونجح check_architecture.py.
- نقطة التوقف قبول سجل V1 لهذا الجهاز. لا تعمم التسوية على أجهزة الزملاء. الخطة أدناه سجل سابق.


## قرار قبول V1 ونقطة الاستئناف

مقبول لتأسيس تطوير جديد بالمحرك المختبر وفق [Fresh-Clone](Fresh-Clone.md) و[نتائج الاختبار](../10-testing/Test-Results.md). سجل الدفعات في نهاية التقرير. فحص V1 يثبّت تعريفات SHOW CREATE بعد استبعاد اسم القاعدة وDEFINER وعداد AUTO_INCREMENT الجاري. راجع صلاحية المنفّذ وسياق المشغلات وترتيبها مستقلًا. لا يضمن الفحص صحة بيانات التشغيل. DB-08 معلقة. لم تبدأ APP-02.

### DB-08 المقترحة بعد اعتماد مستقل

1. افحص كل دور منفردًا قبل أي كتابة. سجّل اسم الهدف وإصدار المحرك وHEAD وبصمات SQL والأربعة ونسخة سجل migration وbatch محمية. قارن كل تعريف مع القاعدة النظيفة بما فيه سياق التنفيذ وترتيب المشغلات. سجل DB-VERIFY يثبت أثر jobs والترقيم ولا يثبت تاريخ تشغيلهما.
2. اشترط تطابق jobs وjob_batches وfailed_jobs بأعمدتها وأنواعها وفهارسها وقيودها وUUID الفريد، وتعبير employee_number مع EMP- وUPPER/LEFT/SHA2 وUUID وطول 20، ووجود ترحيلي الترقيم العام وSanctum دون تكرار. أي اختلاف يوقف التسوية ويستدعي خطة تصحيح مستقلة. لا اعتماد لـ users أو cache.
3. أوقف الكتابات والعمال والجدولة والتغييرات البنيوية بتنسيق المالك. خذ نسخة كاملة مشفرة لكل قاعدة تشمل البيانات والسجل والتعريفات والمشغلات والعروض والروتينات والأحداث إن وجدت. تحقق من إمكانية الاتساق للمحركات المستخدمة، واحفظ SHA-256 وبيانات إصدار المحرك والمنفذين خارج Git. استعد كل نسخة على خادم منفصل وتحقق من البصمات وأعداد الصفوف وسلامة العلاقات واختبارات التطبيق قبل أي موافقة تنفيذ.
4. اعرض فرق السجل وخطة الدفعات قبل التنفيذ. بعد إذن خاص فقط يستخدم المسؤول إجراء تسوية مدققًا بقفل حصري ومعاملة للسجل فقط، يعيد فحص الشروط ويعتمد الاسمين الغائبين مع محضر خارجي يميز التبني عن التنفيذ. لا DDL أو down. حظر الرجوع عبر دفعة التبني شرط قبل التنفيذ لأن Laravel لا يميزها تلقائيًا.
5. تحقق من ثبات التعريفات والبيانات ووجود أربعة أسماء فريدة، ثم نفّذ فحصًا للقراءة مرتين قبل إعادة العمال. عند خطأ قبل الاعتماد تراجع عن المعاملة. بعد الاعتماد أوقف العمل وراجع استعادة سجل ما قبل التسوية فقط إن ثبت انحصار الأثر، أو الاستعادة المعزولة والتحويل المنسق عند تلف أوسع. لا تعِد نسخة فوق تحديثات لاحقة. لا تبدأ الدور الثاني قبل قبول الأول.


## DB-VERIFY · نتيجة المطابقة الحية ونقطة التوقف

**القاعدتان متطابقتان بنيويًا ضمن الفحص، ويمكن تثبيت الهيكل الحالي كمرجع للتطوير.** يبقى تسليم قاعدة قابلة للبناء من الصفر مشروطًا بتسوية سجل التأسيس. تحل هذه النتيجة محل حالة تعذّر الاتصال وغياب تعريفات المشغلات والعروض الواردة في السجل التاريخي أدناه. لم يُنفذ تثبيت في Git.

أُعيد الاتصال بعد توفر XAMPP. تحقق inspect-schema.php من اسم القاعدة الفعلي لكل ملف بيئة عبر mysql على 3306. LOCAL اتصل بـ medical_local وCLOUD بـ medical_cloud على MariaDB 10.4.32. الدوران على جهاز التطوير. استخدم الفحص الإداري المحلي SELECT لبيانات التعريف وSHOW CREATE فقط. لم تتغير المنح ولم تُقرأ سجلات مرضى. قورن سجل migrations دون تنفيذ ترحيلات. استُبعدت قيمة عداد AUTO_INCREMENT الجارية من مقارنة تعريف الجدول.

### متطابق

| موضع المقارنة | الدليل لكل قاعدة |
|---|---|
| المرجع | تطابق ملفا Local وCloud وmedical_appointment_system_v1_corrected.sql بعد توحيد اسم القاعدة. لا جدول أعمال مفقود. تطابق SHOW CREATE للجداول الـ61 بين الدورين بعد التطبيع. |
| الأعمدة | 478 عمود أعمال، 40 عمودًا تقنيًا و35 عمود عرض، بمجموع 553. تطابقت الأنواع وقابلية NULL بعد تفسير أسماء أنواع MariaDB، وظهرت القيم الافتراضية المرجعية. فروق الترقيم موضحة أدناه. |
| المفاتيح | 61 PRIMARY KEY منها 55 وظيفية. تطابقت 94 علاقة بالاسم والجدول والعمود والطرف المرجعي. 45 UNIQUE منها 43 مرجعية واثنتان لرمز Sanctum ومعرف failed_jobs. |
| الفهارس | 193 فهرسًا مستقلًا تضم 271 مكوّنًا. طابقت أسماء وأعمدة وترتيب 142 مفتاحًا وفهرسًا صريحًا في SQL، و40 فهرسًا مساندًا للعلاقات و11 تقنيًا. |
| CHECK | 77 قيدًا. تطابقت أسماء القيود المرجعية الـ71. منها 10 أعاد المحرك صياغة أقواس AND داخل OR دون اختلاف في الأولوية، وستة إضافية للتحقق من JSON. مجموع قيود الجداول بكل أنواعها 277. |
| المشغلات | 54 تعريفًا في كل دور. تطابقت أجسام الـ49 مع SQL بعد تطبيع التنسيق، والخمسة مع قالب ترحيل الترقيم بعد تعويض الجدول والنطاق والعمود. تطابقت تعريفات الدورين وسياق SQL_MODE. في policy_versions وqueue_entries يسبق فحص الأعمال الترقيم ولا يتوقف الفحص على الرقم الجديد. |
| العروض | تطابقت تعريفات العروض السبعة بين الدورين بما فيها سياق المنفذ وSQL SECURITY DEFINER. روجعت الإسقاطات والربط والتصفية والتجميع مقابل SQL للمواعيد اليومية والقيود اليومية والاسترداد والانتظار وعمليات الطبيب واستغلال السعة وأرصدة جلسات الصندوق. ظهرت صيغ المحرك مثل COUNT(0) وCAST للتاريخ دون فرق وظيفي ظاهر. |
| ملكية الجداول | طابقت [مصفوفة الملكية](../03-architecture/Data-Ownership.md) الأسماء الـ55 دون تكرار أو غياب. بالترتيب MOD-01 إلى MOD-08 المصادقة 5، المرضى 2، الأطباء 7، الجدولة 5، السعة 3، المواعيد 2، المالية 9، الحضور 1. ومن MOD-09 إلى MOD-16 الطوابير 3، الزيارات 2، الإشعارات 2، التقارير 0 للقراءة، المزامنة 4، الإعدادات 2، التدقيق 1، البيانات الأساسية 7. |
| توافق التنفيذ | البنية تدعم AccountStore والأدوار وEmployeeDirectory وCatalogStore والقوائم المستقلة وAuditLogWriter وOutboxService. معرّف tokenable_id من نوع char(36) يلائم MedicalAccount. لا نقص بنيوي ظاهر في هذه المسارات. الملكية هنا تعاقدية على مستوى الكود ولا تثبت فرضها بمنح مستقلة لكل وحدة. |

### اختلاف مقصود وموثق

- تضيف طبقة التشغيل jobs وjob_batches وfailed_jobs للطوابير وmigrations للسجل وpersonal_access_tokens للمصادقة وrecord_number_counters للترقيم المشترك. الأخير خاص بالمشروع. لا تدخل هذه الستة في ملكية جداول الأعمال الـ55.
- تطابقت قائمة 51 معرّف id بقيمة UUID() مع ترحيل 2026_12_13. يشمل الترقيم أيضًا رمز المريض والحجز والدرج ورقم الموظف وفق ترحيل 2026_12_12. تستعمل مشغلات rooms وqueue_entries وcall_attempts وpayment_receipts وpolicy_versions قيمة أولية فارغة أو صفرًا قبل توليد الرقم بنطاقه. تمثيل BOOLEAN هو tinyint(1) وJSON هو longtext مع JSON_VALID.
- تتطابق البيئتان في اختلاف سياق إنشاء المشغلات. حُفظت الـ49 الأساسية مع NO_AUTO_VALUE_ON_ZERO والخمسة اللاحقة مع الوضع الصارم وONLY_FULL_GROUP_BY ضمن إعداداتها. لم يحدد SQL الأساسي وضعًا صريحًا. سجّل السياق عند إعادة البناء ولا تفترض أن اختلافه بلا أثر.

### اختلاف يحتاج إصلاحًا قبل اعتماد البناء من الصفر

**P1 · سجل الترحيلات** وجد في القاعدتين من ملفات المشروع الستة اسما 2026_12_13_000001_generate_record_numbers و2026_12_15_000001_create_personal_access_tokens_table فقط. جداول jobs وأثر generate_employee_number موجودة دون قيد مقابل. لا يثبت ذلك كيفية تطبيقها. قالب create_users_table لا يطابق users الطبي، وترحيل create_cache_table غير مسجل وجداول cache غير موجودة. لا تُعامل القوالب تلقائيًا كترحيلات ناقصة واجبة التشغيل. لا دليل على حاجة لإعادة استيراد جداول الأعمال.

### تعذر التحقق منه ونقطة الاستئناف

لم يختبر الفحص سلوك المشغلات والعدادات عند الكتابة أو التنافس، أو نتائج العروض على بيانات فعلية، أو إعادة تأسيس نسخة فارغة. لا يثبت التطابق البنيوي مزامنة البيانات أو جاهزية الإنتاج. لم تُعد اختبارات التطبيقات في هذه الجولة المخصصة للمخطط.

**التوقف بعد DB-VERIFY.** البطاقة المقترحة التالية لمسؤول البيانات هي توثيق خط أساس واحد يميّز التأسيس السابق عن الترحيلات اللاحقة، وتحديد سياق إنشاء المشغلات واستخدام cache ثم إثبات قابلية التكرار في بيئة منفصلة بعد موافقة مستقلة. معيار القبول تطابق التعريفات والأعداد وسجل متسق دون تشغيل قوالب متعارضة. لا إجراء على القاعدتين الحاليتين ضمن هذه المراجعة.

---


## نقطة الاستئناف بعد إصلاح المعاينة

**الهيكل مقبول لتوازي التطوير ضمن PHASE-01. أُغلق عائق المعاينة البرمجي. يبقى اعتماد تطابق قواعد التشغيل وتسليم Git مفتوحين.** يحل هذا التحديث محل قرار الإيقاف السابق وتبقى بقية الأقسام سجلًا تاريخيًا. لم تبدأ APP-02.

| البند | النتيجة الحالية |
|---|---|
| P0 المعاينة | بموافقة المالك نُقل استيراد StaffLoginPreviewController من قبل namespace إلى routes/web.php بدل Request غير المستخدم. نجح php -l للملفين. لم يتغير StaffSessionController أو مسار الدخول الحقيقي. |
| فصل الوصول | نجحت 24 حالة عبر Laravel HTTP Kernel بقاعدة SQLite في الذاكرة. GET المعاينة 200، وPOST ببيانات اصطناعية محليًا 200 مع بقاء guard الموظف ضيفًا وخارج local في testing أعاد 404. بقي GET عامًا، وشرط local يصف بيئة التطبيق ولا يقيّد عنوان العميل. استخدم بيانات وهمية فقط. لم يُختبر متصفح حقيقي. |
| بقية المداخل | أعادت عمليات الموظفين والقوائم والتشخيص للزائر 403، والرئيسية 302، وme/logout دون رمز 401، والدخول الفارغ 422. رُفض التخزين غير الموقّع وhealth من خارج الجهاز. لم تُحفظ الحالات الإضافية ضمن اختبارات المشروع. |
| الاختبارات بعد الإصلاح | php artisan test في بيئة معزولة نجح 14/14 و141 تحققًا. من mobile نجح flutter analyze --no-pub بلا ملاحظات وflutter test --no-pub باختبار واحد. نجح python deployment/scripts/check_architecture.py. تظل فجوات الفحص النصي واختبارات التزامن أدناه مفتوحة. |
| P1 قواعد البيانات | تطابق ملفا SQL تحت database/schema بعد توحيد اسم القاعدة، ولم يظهر فرق SQL عن HEAD. تعذّرت قراءة LOCAL وCLOUD بواسطة inspect-schema.php، وظهر QueryException محليًا ولم تظهر عملية mysqld أو mariadbd. لم يُشغّل الخادم أو يُغيّر المخطط. أعداد 61 جدولًا و94 زوج علاقات أدناه تخص الفحص السابق. لا إثبات حي جديد للجداول أو القيود أو المشغلات أو العروض. |

### تصنيف الملفات دون حذف

- لم تظهر مخالفة جديدة تستدعي نقل المكونات المنفذة بين الطبقات الأربع. المتحكم في Http مناسب لاستقبال بيانات المعاينة. متغير password المحلي في المتحكم غير مستعمل بعد إسناده. يبقى التحقق من الحقل مستقلًا عنه.
- تتضمن ملفات Modules عدد 32 ملف PHP يطابق نص abstract class. راجع التسجيل والمستدعين قبل اعتبار أي منها زائدًا. مجلدات الميزات المحجوزة و67 ملف .gitkeep في الجرد تحفظ المسارات. لا تنشئ طبقات فرعية مسبقًا.
- backend/config/medical.php وsync.php وroutes/internal.php فارغة. لم يظهر استعمال مباشر لمفاتيح الإعداد في البحث المحدود. ملف backend/curl.exe متتبع بحجم صفر ولا يصلح كأداة تشغيل، وهو مرشح لمراجعة منفصلة. لا تعتمد على Software-Requirements.docx وSystem-Analysis.docx الفارغين في التحليل، وارجع لأصول Word المرقمة.
- تطابقت بصمات Patient-App وStaff-Dashboard وWaiting-Display بصيغة Word مع أصول الواجهات المرقمة المناظرة. هذا تكرار محتوى موثق، وقد تعتمد الروابط على النسختين.

### التسليم وبطاقة التحقق التالية

على main تظهر 58 حالة تعديل و4 حذف سابقة و32 ملفًا غير متتبع قبل الإصلاح وبعده. لا يحدد Git مؤلف العمل غير الملتزم. اتبع تقسيم الدفعات الخمس أدناه مع فصل وثائق القبول عن أدوات الفحص. ضمّن إصلاح الاستيراد مع دفعة المعاينة كاملة بعد مراجعة الزميل، ولا تنسب بقية ملف web.php للإصلاح. يراجع مسؤول Laravel المسارات المشتركة، ومسؤول Blade المعاينة، ومسؤول Flutter الاتصال دون بدء APP-02. لا توجد نسخة Git مثبتة بهذه المراجعة.

**DB-VERIFY · مسؤول Laravel وقواعد البيانات** عند توفر الخادمين شغّل من الجذر php deployment/scripts/inspect-schema.php --env=local ثم الأمر نفسه مع --env=cloud للقراءة فقط. قارن تعريفات الأعمدة والقيود والفهارس والعلاقات وسجل الترحيلات بالمرجع والترحيلات، ثم طبّق خطة التعريفات المستقلة أدناه. المخرج جدول فروق لكل دور يميز النقص عن تعذر الرؤية. لا تعتمد التطابق حتى تفسير كل فرق وفحص أجسام المشغلات والعروض. لا تغيّر صلاحيات التطبيق أو تشغّل ترحيلات. راجع بعد ذلك فرق كل دفعة واختبر نسخة فريق نظيفة قبل التثبيت.

---


## مراجعة قبول المعمارية بعد التنظيم

**قبول مشروط للتنظيم القائم. أوقف تثبيت النسخة الحالية حتى مراجعة معاينة الموظفين.** هذه النتيجة تحدّث وصف المعاينة ونتيجة الفحص السابقة أدناه. PHASE-01 مفتوحة.

### Architecture Acceptance Checklist

| البند | الحكم والدليل |
|---|---|
| التعليمات وموضع الملفات | متوافقة. [الدليل العملي](File-Placement-Guide%20%281%29.md) في الأقسام 2–6 و11–12 يطابق AGENTS ودليل الوحدات. HTTP وConsole مركزيان، StaffAccountRules داخل Presentation، وDomain عند وجود قاعدة خالصة. القوالب لا تثبت التنفيذ. |
| حدود Application | PatientLoginService وCenterCatalog يتبعان مالك العملية، واستدعاء التدقيق وحده لا ينقل ملكيتها. StaffAdministration وRecordConnectionCheck ينسقان عدة ملاك في app/Application. توجد استثناءات Laravel موثقة مثل إصدار وإبطال Sanctum في المتحكم وثبات MedicalAccount. |
| الكتابة والمعاملات | AccountStore للحسابات والأدوار، EmployeeDirectory للموظفين، CatalogStore للأقسام والغرف، AuditLogWriter للتدقيق، OutboxService للأحداث. راجعت المستدعين والأسماء الديناميكية الحالية. لا كتابة عابرة مخالفة ظهرت في العمليات المنفذة. بقية القوالب غير قابلة للقبول الوظيفي بعد. |
| الذرية | اتصال واحد داخل معاملات الإنشاء والتهيئة وتغيير الدور والقوائم وفحص الاتصال. StaffWorkflowTransactionTest يثبت تراجع التهيئة عند فشل التدقيق وحماية الأدوار، وSyncTransactionTest يثبت تراجع التدقيق عند فشل Outbox. يبقى اختبار فشل التدقيق للإنشاء العادي وتغيير الدور والقوائم وأقفال MariaDB. |
| العقود والصلاحيات | لم يظهر تغيير سببه التنظيم. تطابقت بصمات routes/api.php وAppServiceProvider وترحيل Sanctum مع لقطة البداية. PatientLoginTest يغطي 200/401/422/429 والمنع المحلي وإبطال الرمز الحالي. StaffSessionTest وStaffManagementTest وCenterCatalogTest تغطي الدخول والمنع وعزل المركز. |
| نقاط الدخول | راجعت Web وAPI وCLI ومداخل الإطار أدناه. معاينة POST الجديدة معطلة. لم يكتمل الفحص الإضافي بطلبات الزائر ولا تحقق CSRF بالمتصفح. |
| الاختبارات | قبل آخر تغييرات المعاينة نجح php artisan test على SQLite في الذاكرة وملفات اختبار مؤقتة، 14 اختبارًا و141 تحققًا. من mobile نجح flutter analyze --no-pub وflutter test --no-pub باختبار اتصال واحد. لا يشمل ذلك هاتفًا فعليًا أو جلسة مريض من Flutter. |
| الفحص الآلي | نجح python deployment/scripts/check_architecture.py من المشروع ومن خارجه باستخدام مسار السكربت الكامل. يحتاج Python 3 بلا حزم إضافية، وهو غائب عن Fresh-Clone. يلزم تضمين السكربت ومصدري backend/app وmobile/lib. |
| التسليم والرجوع | لم تظهر أسماء تشغيل متتبعة أو أنماط أسرار معروفة في 425 ملفًا نصيًا ووثائق مفحوصة في اللقطة الأولى. لا يشمل الفحص التاريخ أو كل صيغة ممكنة. نجح فحص سلامة before.zip ومطابقة SHA-256 لكل الملفات الـ423 دون استعادة. TEMP مؤقت ولا يشمل البيانات أو عمل المعاينة اللاحق. |
| التجهيز والمرحلة | قبول جزئي وفق الفجوات أدناه. لم يُنفذ بناء قاعدة جديدة أو تغيير منح أو بيانات. |

### ما يمنع التثبيت وما يتبعه

1. **P0 قبل التثبيت** تغيّر web.php وملف JS وقالب المعاينة بعد الاختبارات. أصبح النموذج يرسل بيانات إلى POST /preview/staff-login. يستخدم [المسار](../../backend/routes/web.php) StaffLoginPreviewController بلا استيراد، وفشل php -l على [المتحكم الجديد](../../backend/app/Http/Controllers/StaffLoginPreviewController.php) في السطر 3 لوجود use قبل namespace. شرط local داخل الدالة لا يحمي عرض GET العام. النجاح المكتوب في الدالة يعني استقبال حقول فقط ولا ينشئ جلسة. لا تستخدم بيانات حقيقية. يراجع صاحب المعاينة نطاق عرضها وإرسالها ثم يختبر الصياغة والمسارات والمنع خارج التطوير وعدم إنشاء جلسة ويعيد الحزمة. لم يُعدّل الكود.
2. **P1 قبل التسليم** راجع المصدر المختلط أدناه واحفظ نقطة رجوع دائمة تشمل العمل الأحدث. أعد فحص ملفات التسليم وأكمل اختبار الزائر. فحص Python مرّ رغم خطأ PHP. التقط في عينات منفصلة SQL بالمتحكم وكتابة حرفية لمالك آخر واعتماد Domain على Laravel ودورة imports وشبكة داخل الشاشة. مرّر جدولًا باسم مستعار وكتابة Eloquent ومشروعًا بلا مصادر. لا يغطي routes أو seeders أو SQL الخام أو التفويض والمعاملات. أضف تحققًا من وجود المصادر وفحص PHP مستقلًا عند تطوير الأداة.
3. **P1 قبل اعتماد تجهيز الفريق** اختبر البناء ومطابقة التعريفات وفق الخطة التالية. **P2** أضف اختبارات التراجع المتبقية وراجع حصر أسماء CatalogStore والتفويض عند أي مستدعٍ جديد. تحقق من توافق نص المعاينة مع قبول username فقط.

الدخول والرئيسية يشترطان حسابًا نشطًا وسجل موظف. إدارة الموظفين تتحقق من صلاحيتين وموظف ACTIVE ومركز نشط قبل التنفيذ، وتقيّد التعديل بالمركز المشتق على الخادم. القوائم لمدير المركز والفني يتطلب technical.errors.view. لا تعيد خدمات الكتابة تفويض المستدعي بنفسها. API السحابي يتحقق في me/logout من Bearer ومريض نشط ورمز شخصي بقدرة patient. health محلي، وفحص الاتصال يتطلب أيضًا بيئة تطوير وdebug. up عام، والتخزين الخاص يتطلب توقيعًا والرفع يتطلب علامة upload، وcsrf-cookie يهيئ الجلسة. التهيئة أمر مشغل لمركز نشط مع منع مدير ثانٍ، وinternal.php غير مسجل. لم يظهر تجاوز في المسارات القائمة المفحوصة.

### خطة Git وحماية عمل الفريق

قارن HEAD عند 0651a37 بلقطة البداية ثم بالعمل الحالي. عمود origin في [الخريطة](maps/architecture-changes.csv) يصف توقيت العمل ولا يثبت هوية المؤلف. من 77 صفًا نُسب 71 للتنظيم، بينها 10 ملفات .gitignore في backend/storage وmobile/lib/core/storage/.gitkeep لم تتغير. الستة المتزامنة هي design-system.css وstaff-login.css وstaff-login.js وقالب staff-login-preview وweb.php ودليل تشغيل الواجهات والسيرفرات. المتحكم اللاحق خارج الخريطة. الدليل العملي وتحديث القبول لاحقان أيضًا.

ترتيب commits المقترح بعد مراجعة المقاطع المشتركة مع أصحابها، مع اختبار كل دفعة وعدم إضافة الشجرة دفعة واحدة.

1. العمل السابق للحسابات وCloudApi وSanctum ومسارات API والترحيل والاختبار والعقد وcomposer.json مع lock المتوافق. راجع حذف Module-Design.md السابق منفصلًا. إن تعذر فصل خدمة المريض القديمة غير المتتبعة عن نقلها فاجمعها مع الدفعة التالية.
2. تنظيم Laravel مع الكتّاب والمتحكمات والاختبارات والمسارات القديمة المستبدلة. راجع خصوصًا المقاطع المختلطة في PatientSessionController وMedicalAccount وbootstrap/app.php.
3. فصل شبكة وشاشة Flutter وواجهات التصدير واختبار الاتصال.
4. معاينة الزميل كاملة بعد معالجة P0، بما فيها المتحكم والمسار والأصول والدليل.
5. أدوات deployment/scripts والخرائط والمراجع وAGENTS والفهرس والدليل باسمه الفعلي والتقرير. راجع مقاطع الأدلة المشتركة مع العمل السابق.

احتفظ بملفات القفل ونماذج البيئة المنزوعة الأسرار وSQL البنيوي والترحيلات والتصميم. استبعد البيئة الفعلية والمفاتيح والإيصالات والبيانات والنسخ التشغيلية والسجلات وvendor وnode_modules وbuild و.dart_tool والكاش وملفات TEMP. الملفات الجديدة الظاهرة في git ls-files --others --exclude-standard ومنها الدليل والمتحكم متاحة للإضافة ولا تصل للزميل تلقائيًا.

### تجهيز عضو جديد والتحقق المستقل من MariaDB

يرشد [Fresh-Clone](Fresh-Clone.md) إلى SQL من 55 جدولًا ثم ترحيلات jobs ورقم الموظف والترقيم العام وSanctum بالمسارات المحددة. سجل التشغيل السابق يُظهر الأخيرين فقط. افصل حساب التأسيس عن حساب التطبيق ووثّق انتقال الاتصال واختبر على قاعدتين فارغتين معزولتين بعد الإذن. قارن أثر كل ترحيل بسجله قبل أي إعادة. تجنب migrate العام وDatabaseSeeder لتعارض قالب users مع UUID وfull_name. StaffAccessSeeder محلي، RoleSeeder قالب، وتجهيز المركز يدوي. ينقص حساب مريض اصطناعي قابل للتكرار والتحقق من اتساق معرفات الأدوار بين الدورين.

1. يزوّد مسؤول مخوّل مسبقًا الفريق بتعريفات فقط لكل دور مع إصدار الخادم وSQL_MODE. لا تغيّر حساب التطبيق. تتطلب [قراءة المشغّل](https://mariadb.com/docs/server/reference/sql-statements/administrative-sql-statements/show/show-create-trigger) صلاحية [TRIGGER](https://mariadb.com/docs/server/reference/sql-statements/account-management-sql-statements/grant) التي تسمح أيضًا بالإنشاء والحذف. لذلك يقتصر عمل المسؤول على استخراج التعريفات.
2. احصر SHOW TRIGGERS ثم SHOW CREATE TRIGGER لكل اسم و[SHOW CREATE VIEW](https://mariadb.com/docs/server/reference/sql-statements/administrative-sql-statements/show/show-create-view) لكل عرض بصلاحيتي SHOW VIEW وSELECT. لا تستخرج سجلات. المتوقع للمقارنة 49 مشغلًا أساسيًا وخمسة للترقيم و7 عروض. العدد الفعلي للمشغلات غير مثبت.
3. قارن الدورين بالمرجع مع الترحيلات. وحّد أسماء القواعد والتنسيق فقط، وراجع الجسم والجدول والحدث والتوقيت والترتيب وDEFINER وSQL SECURITY والترميز. سجّل لكل كائن مطابقًا أو مختلفًا أو غير مرئي دون إصلاح تلقائي.

### PHASE-01 والبطاقة التالية

وفق Medical_Appointment_Implementation_Plan.docx واختبارات الهوية أعلاه، تبقى المرحلة مفتوحة.

| المجال | المنفذ | المتبقي |
|---|---|---|
| المريض | دخول وme وخروج عبر API | Flutter والتسجيل ومنع تكرار الهاتف وتغيير كلمة المرور والملف |
| الموظفون | تهيئة المدير والدخول وإضافة موظف والتحقق من username وتغيير دور محدود | الإدارة الشاملة للأدوار المتعددة واختبارات النطاق والسياق الطبي |
| MasterData | عرض وإضافة الأقسام والغرف المستقلة | إدارة المراكز ووسائل الدفع وحسابات التحصيل والقيم المرجعية |
| Settings والحماية | فحوص صلاحية وتدقيق لعمليات محددة | السياسات وإصداراتها وقرارات أهلية الموظف وانتهاء الرموز والاستعادة وPIN وMFA والثقة دون اتصال واختبار منع تعديل التدقيق |

**APP-02 المقترحة بعد التثبيت** يجهز مسؤول Laravel حسابًا اصطناعيًا معزولًا ويثبت [عقد الدخول](../06-api/Patient-Login.md). يتولى المصمم ومطور Flutter شاشة RTL وحالة Cubit في mobile/lib/features/authentication/presentation ومصدر البيانات في data والشبكة والتخزين الآمن في core والتنقل في app بعد اعتماد الحزم. يراجع مطور الويب استقلال جلسة الموظف. لا تشمل البطاقة التسجيل أو تغيير السياسات.

أرسل الهاتف وكلمة المرور إلى POST /api/v1/auth/login على CLOUD فقط. امنع الإرسال المكرر، واحفظ الرمز بأمان دون تسجيله أو حفظ كلمة المرور، وتحقق عبر GET me ثم ارجع للوجهة المطلوبة. اختبر 200 و401 و422 و429 مع Retry-After والمهلة وإعادة المحاولة. امسح الرمز المرفوض واختبر إبطال الجلسة الحالية فقط عبر POST logout. التسليم باختبارات الحالة والواجهة والعميل وتجربة هاتف اصطناعية وتحديث نتائج الاختبار.

## خطة التنفيذ قبل التعديل

حُفظت لقطة source-only خارج Git في مجلد TEMP/medical-architecture-20261216 مع hashes.json وworktree.patch وindex.patch وstatus.txt وhead.txt. تعيد اللقطة الملفات القائمة قبل هذه المهمة، وتتضمن التعديلات غير الملتزم بها. تحفظ قائمة الحالة حذف Module-Design.md السابق. تحتوي اللقطة على الكود والوثائق والنماذج المنزوعة الأسرار. ملفات البيئة الفعلية والبيانات التشغيلية خارج نطاق التغيير.

1. جرد جميع الملفات التي يطورها الفريق مع قراءة وثائق Word ونصوص Markdown، وتشغيل baseline على SQLite المعزول وFlutter.
2. Pilot Authentication. استخراج السياسة الحالية للصلاحيات وخدمة إنشاء الحسابات والقواعد المكررة، مع إبقاء MedicalAccount باسمه حتى تبقى قيم tokenable_type في الرموز القديمة صالحة.
3. نقل تنسيق عمليات الموظفين من HTTP/Console إلى Application وتوجيه الكتابة إلى الوحدات المالكة مع المعاملة نفسها. الخدمة المالكة للتدقيق تشترك في الاتصال والمعاملة القائمة.
4. فصل استدعاء شبكة Flutter عن التطبيق وفصل شاشة الاتصال عن bootstrap مع الحفاظ على واجهات الاستيراد المتاحة.
5. تحديث المراجع وإضافة تحقق معماري وإعادة الاختبارات وتوثيق القرار الوظيفي المفتوح قبل أي تعميم.

يتبع هذا التكليف طلب المراجعة المؤرخ 16 ديسمبر. تبقى فروق شروط أهلية الموظف ومدة رموز Sanctum وPIN/MFA وهوية الأدوار عبر الخادمين قرارات مستقلة. تبقى ملفات SQL والترحيلات وقواعد التشغيل كما كانت عند بدء هذه المهمة.

## الجرد

[ملف CSV لكل ملفات الفريق](maps/architecture-inventory.csv). يتضمن المسار والنوع والوحدة والطبقة والتصريحات والاعتماديات والمستدعين والجداول والحالة والمشكلة والإجراء. تستخرج أداة الجرد العلاقات النصية المباشرة؛ الاستدعاءات الديناميكية وتوليد إطار العمل تحتاج القراءة اليدوية والاختبارات. تُسرد ملفات المنصات المولدة الموجودة في المصدر كمولدة، وتُستبعد مجلدات vendor/build/.dart_tool/storage والكاش والسجلات والأسرار. تحديثه عبر python deployment/scripts/architecture_inventory.py. عمود tables يشمل أسماء read/write في الاستعلام؛ يحدّد تقرير الملكية أدناه مسؤولية الكتابة.

## نتيجة المراجعة

نُفّذت إعادة تنظيم للكود القائم على دفعات، دون بناء وظائف المرحلة التالية. المعمارية الفعلية تطبيق Laravel واحد في دوري LOCAL وCLOUD وتطبيق Flutter في `mobile/`. لم تتحول الوحدات إلى خدمات مستقلة. بقيت ملفات routes وعقود JSON وقواعد البيانات والمهل والأدوار وأسماء الأحداث كما كانت.

مرجع هذه المهمة هو طلب صاحب المشروع بتاريخ 16 ديسمبر. فُحصت مصادر الفريق وإعداداته واختباراته وملفات SQL ووثائق Markdown، واستُخرج النص من 18 ملف Word للجرد ومراجعة المراجع ذات الصلة. لم تُعدّل أصول Word أو مخططات SQL أو ملفات التصميم. يضم CSV الملفات الفردية؛ مسؤوليات المكونات الفعلية والقيود التي لا يحسمها الاستخراج الآلي موضحة هنا وفي دليل الوحدات. ليست هذه مراجعة قبول لكل المتطلبات الـ833 أو شهادة جاهزية للنشر.

### نقطة البداية وحفظ التغييرات

الفرع `main`، وآخر التزام قبل المهمة `0651a37`. كانت هناك تغييرات قائمة في الحسابات وSanctum والتبعيات والوثائق، ومجلد API غير متتبّع وحذف سابق لـ`docs/03-architecture/Module-Design.md`. احتُفظ بها ولم يُستعد الملف المحذوف. مرجع التصميم النصي الحالي `Module-Design-Guide.md`.

يحوي `TEMP/medical-architecture-20261216/before.zip` لقطة 423 ملفًا من المصدر المتتبّع والجديد غير المتجاهل. تحفظ `hashes.json` و`status.txt` وملفا patch الفرق السابق، ويحفظ `inventory-before.csv` الجرد الأول. هذه نقطة رجوع للكود والوثائق وليست نسخة احتياطية لبيانات التشغيل. للرجوع، قارن الملف المطلوب باللقطة ثم أعده انتقائيًا واحذف فقط الملف الجديد المثبت في خريطة التغييرات. لا تستعمل reset/clean ولا تسترجع المجلد كاملًا فوق عمل لاحق. الملفات الحساسة خارج اللقطة.

### أدلة المشكلات والإجراء

| الدليل قبل التنظيم | التقييم | النتيجة |
| --- | --- | --- |
| StaffManagementController يجمع الصلاحيات وSQL وإنشاء الحساب والموظف والدور والتدقيق | تداخل مؤكد في المسؤوليات | HTTP يستدعي `app/Application/StaffAdministration`؛ كل كاتب في وحدة مالكة. |
| BootstrapCenterAdmin يكرر إدراج users/employees وقواعد المدخلات | تكرار مؤكد | توحيد AccountStore وEmployeeDirectory وStaffAccountRules مع حفظ اختلاف uniqueness بين CLI وWeb. |
| MedicalAccount ينفذ joins الصلاحيات وAuthorizationService فارغ | سياسة مبعثرة | خدمة قراءة الصلاحيات في Authentication/Infrastructure؛ النموذج يحتفظ بواجهته ويتحقق من نشاطه. لا تعتمد الخدمة على النموذج عكسيًا. |
| login يشترط حسابًا نشطًا وسجل موظف، بينما إدارة الموظفين تشترط ACTIVE ومركزًا نشطًا | فرق أمني حقيقي في الشروط | موثق ومحفوظ؛ توحيده يغير سياسة الوصول ويحتاج موافقة. |
| إدارة القوائم تتحقق من center_admin، وإدارة الموظفين تتحقق من صلاحيتين، والفني من صلاحية واحدة | سياسات مختلفة حسب العملية، ليست خطأ آليًا | جدول صريح في Security-Architecture؛ لم تُبدّل الأدوار بصلاحيات جديدة. |
| CenterCatalog يكتب مباشرة في audit_logs | تجاوز لملكية الكتابة | AuditLogWriter يعمل داخل المعاملة نفسها؛ CatalogStore يكتب الأقسام والغرف. |
| FoundationController يكتب التدقيق وsync_events | تنسيق أعمال داخل HTTP | RecordConnectionCheck يجمع AuditLogWriter وOutboxService داخل معاملة واحدة. |
| TechnicalDiagnosticsController يلتقط الأخطاء ويقرأ ملفاتها ويعرضها | تداخل العرض والتخزين | TechnicalErrorLog للبنية التحتية المشتركة، والمتحكم للصلاحية والاستجابة. |
| app.dart يحوي HttpClient والتطبيق وشاشة الحالة | تداخل مؤكد | core/network/cloud_health.dart للشبكة وfeatures/connectivity/presentation للشاشة. |
| User وMedicalAccount يشيران إلى users بهيكل مختلف | خطر مؤكد عند استخدام قالب User، وليس دليلًا على ازدواج حساب فعلي | أُبقي User لأن config/auth ما زال يعرف web provider. لا تستعمل DatabaseSeeder العام على مخطط الطب. |
| RoleSeeder والسياسات وCheckPermission ومعظم الخدمات والمهام abstract/فارغة | قوالب وليست وظيفة منفذة | أُبقيت محجوزة، ولا تُسجل في container أو routes قبل التنفيذ. استُبدل قالبا AuthorizationService وOutboxService بعملهما الفعلي المحدود. |
| ملفات UI Word مكررة بالبايت، ودليل رحلة المشروع في مكانين | تكرار مرجعي مثبت | لم تُحذف؛ حُفظت الوثائق، وحُدّثت نسختا الشرح النصي مع تصحيح الروابط النسبية لنسخة الجذر. |
| auth/authentication وnotification/notifications | فروع محجوزة لا تحتوي تنفيذين متنافسين | سمّي التنفيذ القادم authentication وnotifications؛ لا نقل أو حذف بناءً على الاسم. |
| booking/appointments | حدود تصميمية مختلفة محتملة | booking لإنشاء الحجز وappointments لعرضه وإدارته حسب عقد المهمة؛ لا دمج تلقائي. |
| Tailwind وwelcome.blade.php من قالب Laravel، وواجهات العمل Blade بتنسيقها الحالي | فرق عن استهداف Bootstrap | لم تُحذف تبعيات أو يتغير التصميم. اختيار توحيد الأصول البصرية في مهمة الواجهات. |
| خرائط قديمة تصف API فارغًا وmobile/medical | انحراف توثيقي مؤكد | أضيفت حالة التنفيذ بتاريخها وروابط الخرائط الحالية؛ المراجع الأصلية محفوظة. |

لم يثبت وجود God Class في الوحدات المحجوزة لأنها لا تحتوي منطقًا أصلًا. لم يكشف فحص الاعتماديات النصية عن دورة مباشرة بين الوحدات المنفذة بعد التعديل. لا يثبت هذا غياب دورات الاستدعاء الديناميكية أو صحة الاعتماديات المستقبلية في مخطط التصميم.

## الشجرة قبل التنظيم وبعده

### قبل

```text
backend/app/
  Http/Controllers/    HTTP + SQL + transactions + audit + log files
  Console/Commands/BootstrapCenterAdmin.php   input + account creation + audit
  Models/MedicalAccount.php                  account + permission query
  Modules/
    Authentication/Services/                 PatientLoginService + empty AuthorizationService
    MasterData/CenterCatalog.php             scope + SQL + audit
    Synchronization/Services/OutboxService.php  empty template
    ... other reserved modules
mobile/lib/app/app.dart                      app + network + connection screen
```

### بعد، وهو النموذج المستهدف للعمل الحالي

```text
backend/
  routes/                         web.php, api.php; internal.php reserved
  app/
    Http/Controllers/             HTTP, validation, HTML/JSON responses
    Http/Middleware/              RequestId, CloudApi
    Console/Commands/             console input/output
    Application/                  cross-module transaction coordination
      StaffAdministration.php
      RecordConnectionCheck.php
    Modules/
      Authentication/
        Application/PatientLoginService.php
        Infrastructure/AccountStore.php
        Infrastructure/AuthorizationService.php
        Presentation/StaffAccountRules.php
        Policies/, Middleware/    existing unimplemented templates
      MasterData/
        Application/CenterCatalog.php
        Infrastructure/CatalogStore.php
        Infrastructure/EmployeeDirectory.php
      Audit/Infrastructure/AuditLogWriter.php
      Synchronization/Infrastructure/OutboxService.php
      Patients/, Doctors/, Scheduling/, Capacity/, Appointments/
      Finance/, Attendance/, Queue/, Visits/, Notifications/, Reports/, Settings/
                                  reserved or template source, not completed features
    Models/                       stable account model names + retained framework User
    Foundation/                   role selection and database health
    Shared/Infrastructure/TechnicalErrorLog.php
  database/                       existing migrations/seeders/factories, unchanged
  resources/views/                existing staff Blade screens
  tests/                          isolated regression tests
mobile/lib/
  main.dart
  app/app.dart                    composition/theme/navigation
  core/network/cloud_health.dart
  features/connectivity/presentation/connection_page.dart
  features/authentication/        future patient login UI
  ... other reserved features
database/                         reference SQL/ERD/dictionary, unchanged schema
docs/                             current guides + historical references
design/                           design source/placeholder; no visual redesign
deployment/scripts/               inventory, architecture checks, read-only schema inspection
```

الطبقات الأربع قواعد للمسؤولية. لا يُنشأ Domain فارغ داخل كل وحدة. توضع قواعد المجال الخالصة أو transitions فيه عندما توجد وظيفة فعلية تتطلبها. يستخدم Application خدمات Infrastructure الملموسة في هذا التطبيق الصغير؛ لم تُضف واجهات Repository أو DTO بلا احتياج. تبقى متحكمات Laravel في app/Http كنقاط دخول موحدة بدل تكرار متحكم يعمل في مكانين. app/Shared للبنية المشتركة فقط، وليس لقواعد الحجز أو المالية.

## خريطة التغيير والاعتماديات

[قائمة الملفات المتغيرة قياسًا إلى لقطة بداية هذه المهمة](maps/architecture-changes.csv) تميّز تغييرات هذه المهمة عن التعديلات الأقدم التي تظهر أيضًا في git status.

| المصدر القديم | المكان الحالي/الفصل | المستدعون والتحقق | المخاطرة |
| --- | --- | --- | --- |
| Authentication/Services/AuthorizationService.php، واستعلام MedicalAccount | Authentication/Infrastructure/AuthorizationService.php؛ MedicalAccount يحتفظ بواجهته | حسابات المدير والموظف والفني، BootstrapCenterAdminTest وStaffSessionTest | متوسطة، استعلام الصلاحية محفوظ |
| Authentication/Services/PatientLoginService.php | Authentication/Application/PatientLoginService.php + Infrastructure/AccountStore.php | PatientSessionController، PatientLoginTest | متوسطة، عقد API والـTimebox محفوظان |
| SQL في StaffManagementController وBootstrapCenterAdmin | app/Application/StaffAdministration.php + AccountStore + EmployeeDirectory + AuditLogWriter | Web وArtisan بالحقول والرسائل نفسها؛ اختبارات الإدارة والتهيئة والتراجع | متوسطة |
| MasterData/CenterCatalog.php | MasterData/Application/CenterCatalog.php + Infrastructure/CatalogStore.php | CenterCatalogController وStaffSessionController؛ CenterCatalogTest | متوسطة |
| قالب Synchronization/Services/OutboxService.php + SQL في FoundationController | Synchronization/Infrastructure/OutboxService.php + app/Application/RecordConnectionCheck.php | FoundationController؛ SyncTransactionTest | متوسطة، لا إرسال أحداث أو replay جديد |
| capture/قراءة الملفات في TechnicalDiagnosticsController | Shared/Infrastructure/TechnicalErrorLog.php | bootstrap/app.php وTechnicalDiagnosticsController؛ StaffSessionTest | متوسطة، بيانات الأخطاء المنزوعة المحتوى كما هي |
| شبكة وشاشة app.dart | core/network/cloud_health.dart وfeatures/connectivity/presentation/connection_page.dart | app.dart يستورد ويصدر الأسماء السابقة؛ widget_test.dart | منخفضة |
| قواعد تحقق الحساب المتكررة | Authentication/Presentation/StaffAccountRules.php | المدخلان Web وCLI | منخفضة |

حذف مسارات الخدمات القديمة أعلاه يمثل نقلًا/استبدال قالب، وليس حذف وظيفة. PatientLoginService كان غير متتبّع قبل المهمة. بقيت MedicalAccount وUser وقوالب الملحق والمجلدات المحجوزة. لم يتم تغيير bindings أو guards أو morph map؛ Laravel يحل الخدمات الملموسة بحقن البناء. Bootstrap ينادي ملتقط الأخطاء في موقعه الجديد.

## مسار التنفيذ والتعاون

```mermaid
flowchart TD
    Web["Blade / Controller"] --> UseCase["Application: StaffAdministration"]
    CLI["Artisan: BootstrapCenterAdmin"] --> UseCase
    UseCase --> Auth["Authentication: AccountStore"]
    UseCase --> Master["MasterData: EmployeeDirectory"]
    UseCase --> Audit["Audit: AuditLogWriter"]
    Auth --> DB[("نفس الاتصال ونفس المعاملة")]
    Master --> DB
    Audit --> DB
    Flutter["Flutter screen"] --> Network["core/network"]
    Network --> HTTP["REST /api/v1 أو /up"]
    HTTP --> API["Laravel Presentation"]
    API --> Login["Authentication Application"]
```

| الاتصال الفعلي | المدخل/المخرج | الشروط والأخطاء | المعاملة/التكرار/التزامن |
| --- | --- | --- | --- |
| HTTP → StaffAdministration.center | MedicalAccount → center UUID | الصلاحيتان + ACTIVE + مركز نشط، وإلا 403 | يستدعى قبل validation؛ لا يؤخذ center_id من النموذج |
| StaffAdministration.create → AccountStore/EmployeeDirectory/Audit | حقول متحقق منها ومعرف المنفذ والمركز → لا قيمة | role staff/technician؛ unique ينتج خطأ username؛ الدور غير المهيأ 503 | transaction بثلاث محاولات، UUID/رقم DB، uniqueness؛ لا idempotency key جديد |
| StaffAdministration.updateRole → المالكين | employee/role ضمن المركز → لا قيمة | 404 خارج المركز، 403 لدور محمي | lockForUpdate للموظف، الدور نفسه no-op، audit مع التغيير |
| Bootstrap → StaffAdministration.bootstrap | مركز موجود ومدخلات متحققة وبصمة كلمة المرور | قفل مركز نشط، رفض مدير ثانٍ بـDomainException | transaction بثلاث محاولات؛ لا كلمات مرور في التدقيق |
| CenterCatalog → CatalogStore/Audit | اسم قسم أو اسم غرفة اختياري | مدير المركز، تكرار القسم ValidationException | insert/audit في معاملة واحدة؛ الغرف مستقلة عن الأقسام |
| RecordConnectionCheck → Audit/Outbox | الدور وrequest_id → حدث PENDING | QueryException يعيد خطأ واجهة عام | معاملة واحدة؛ فشل outbox يرجع audit؛ لا sender/receiver فعلي |
| Flutter → /up | GET → bool | مهلة 8 ثوانٍ، لا redirects، HTTP في debug فقط | لا DB مباشر ولا اعتماد على /up لإثبات نجاح المصادقة |

عقود هذه الخدمات داخلية وتتطلب المدخلات المتحقق منها والنطاق الذي أعادته خدمة التفويض. لا تستدعِ create/updateRole بإدخال center_id مأخوذ من المستخدم. أي نقطة دخول جديدة ملزمة بتطبيق شروط العملية نفسها واختبار رفض تجاوز النطاق.

Domain Events وJobs للتنفيذ اللاحق عند وجود مستهلك حقيقي. حدث `foundation.connection.checked` سجل Outbox تجريبي، وليس دليلًا على اكتمال المزامنة أو نقل الملكية. لا HTTP بين وحدات العملية نفسها. لا ترسل إشعارًا أو حدثًا خارجيًا قبل نجاح المعاملة.

## مراجعة قاعدة البيانات

فُحصت القاعدتان عبر إعدادات التطبيق للقراءة فقط. الخادم MariaDB 10.4.32، مع اتصال Laravel من نوع mysql. تطابقت metadata المرئية للدورين بعد توحيد اسم القاعدة: 61 جدولًا و7 views، و553 صف تعريف عمود، و94 زوجًا من أعمدة العلاقات، و277 قيدًا، و271 صفًا من مكونات الفهارس. العدد 271 ليس عدد الفهارس المستقلة.

ملفا Local وCloud متطابقان نصيًا بعد استبدال اسم القاعدة، ويحتوي كل منهما 55 جدول أعمال و49 تعريف trigger و7 views. جميع أسماء جداولهما وأعمدتهما وأزواج مفاتيحهما الأجنبية موجودة في التشغيل. لا يثبت ذلك التطابق الحرفي للأنواع/defaults وCHECK وتعريفات views/triggers مع SQL.

الجداول التقنية الإضافية في التشغيل هي `jobs, job_batches, failed_jobs, migrations, record_number_counters, personal_access_tokens`. يوجد default UUID في 51 عمود id. تظهر في سجل migrations ترحيلات الترقيم العام وSanctum. رقم الموظف له ترحيل أقدم لكنه لا يظهر في سجل التطبيق الحالي؛ يلزم تمييز أثر التهيئة المرجعية عن سجل الترحيلات قبل محاولة إعادة تشغيله.

حساب التطبيق يملك SELECT/INSERT/UPDATE/DELETE ولا يملك TRIGGER أو SHOW VIEW على مستوى القاعدة. أعادت metadata صفر مشغلات وdefinitions فارغة للـviews، لذلك **لم يمكن إثبات عدد المشغلات الفعلي أو مطابقة أجسامها وتعريفات views**. لا تعني النتيجة أنها مفقودة. يلزم فحص metadata بحساب مخوّل في مهمة منفصلة. لم تُقرأ سجلات أشخاص ولم تُغير منح الصلاحيات.

المصدر التنفيذي الحالي هو SQL التأسيسي مع migrations اللاحقة، وليس تشغيل migrations القالب من الصفر. `0001_create_users` وUserFactory وDatabaseSeeder يتوقعون users/name وid عدديًا، وهو غير متوافق مع مخطط UUID/full_name الطبي. هذا نقص في قابلية بناء قاعدة جديدة بمجرّد migrate، وليس مبررًا لتشغيل migrate:fresh. أُضيف التحذير إلى أدلة قاعدة البيانات. يلزم اعتماد خطة baseline موحدة قبل تعديل migrations أو تحديث snapshots SQL. تستمر كل تغييرات البنية المستقبلية كمجموعة migrations واحدة للخادمين بعد الاعتماد.

اختبارات SQLite الحالية تُنشئ مخططًا مصغرًا؛ لا تختبر CHECK/trigger وأقفال MariaDB أو التنافس على آخر مقعد أو استعادة مخطط كامل. مخاطر عدادات الترقيم تحت التزامن وتبادل الأرقام بين الخادمين ما زالت ضمن اختبار التكامل المطلوب، ولم تُعدّل في هذه المهمة.

## تحقق الدفعات

| الفحص | البداية | بعد الدفعة |
| --- | --- | --- |
| Laravel | 12 اختبارًا، 127 تحققًا | 14 اختبارًا، 141 تحققًا، بعد إضافة اختباري المعاملة والأدوار |
| Pilot Authentication | ضمن baseline | 5 اختبارات، 62 تحققًا |
| تنسيق إدارة الموظفين | ضمن baseline | 6 اختبارات، 85 تحققًا مع Catalog |
| Flutter analyze --no-pub | ناجح، بلا مشاكل | ناجح |
| Flutter test --no-pub | اختبار واحد ناجح | الاختبار نفسه ناجح |
| الفحص المعماري | لم يكن موجودًا | يراجع namespaces وSQL في Presentation وDomain وملكية الكتابة ودورات imports وشبكة Flutter |
| Pint | لم تسجل نتيجة baseline مستقلة | يقتصر على ملفات المصدر التي تغيرت؛ النتيجة النهائية في Test-Results |
| مخطط التشغيل | قراءة metadata فقط | لا DDL ولا migrations ولا seed على التشغيل |

بقيت ملفات lockfiles كما كانت عند بداية هذه المهمة. كان Laravel 12.77.0 وPint 1.30.7 مثبتين من التحديث السابق، ولم يُجر تحديث تبعيات جديد في هذه المراجعة. لا commit أو push أو نشر.

أثناء تنسيق الملفات شملت القائمة ملفي bootstrap/cache المولّدين خطأ؛ أُعيد تمثيلهما بصيغة Laravel الأصلية من المصفوفات نفسها واستُبعد cache من قائمة التنسيق. لم يُغيّر محتواهما المنطقي، وليسَا من ملفات التسليم.

## ما يحتاج قرارًا أو تحققًا إضافيًا

1. تحديد هل تُمنع جلسة الموظف عند تعليق employment_status أو المركز، وما أثر ذلك على جلسة الفني. بقي السلوك الحالي.
2. اعتماد دورة حياة رموز الهاتف وانتهاء الصلاحية وrecovery وPIN/MFA والاعتماد المحلي 24 ساعة قبل تنفيذها. الدخول الحالي لا يمثل اكتمالها.
3. اعتماد هوية ثابتة للأدوار والصلاحيات عبر الخادمين وآلية مزامنتها. upsert باسم الدور محليًا لا يوحد UUID بين قواعد مستقلة.
4. خطة توحيد SQL baseline وترحيلات القالب مع مقارنة كاملة للمشغلات وviews على MariaDB وبصلاحية قراءة التعريفات. لا تغيّر schema في هذه الدفعة.
5. تنفيذ APP-02 وربطه فعليًا من الهاتف واعتماد حزم Cubit والتخزين الآمن عندما تبدأ مهمة Flutter. الموجود الآن فحص الاتصال فقط.
6. اختيار توحيد أصول Blade/Bootstrap ومعالجة بقايا Tailwind ضمن مهمة واجهات محددة، دون حذف المكتبات استنادًا إلى التخمين.
7. مراجعة الروابط التاريخية والمقترحات في المراجع الأصلية عند تحديث إصداراتها. بقي حذف Module-Design.md السابق محفوظًا.

تغيير هذه السياسات ليس جزءًا من التنظيم الآمن المنفذ. لم تُطرح موافقة عامة لتعطيل العمل؛ اكتمل ما يمكن تنفيذه والتحقق منه دون تغييرها.

## مثال عملي لإضافة وظيفة بالطريقة الحالية

ابدأ بمثال الغرفة الموجود، ولا تنشئ وظيفة تجريبية جديدة. النموذج `resources/views/admin/center-catalog.blade.php` يرسل اسم الغرفة إلى route باسم `staff.catalog.room`. يستدعي `CenterCatalogController.room` خدمة `managedCenter` ثم يتحقق من شكل المدخل. يستدعي `CenterCatalog.addRoom` الذي ينسق المعاملة، ثم `CatalogStore.insert` لكتابة rooms، ثم `AuditLogWriter.record` لكتابة audit_logs في الاتصال نفسه. عند فشل التدقيق تتراجع العملية. عند النجاح يعيد HTTP التوجيه ورسالة الحالة. اختباره `CenterCatalogTest`.

عند بدء وظيفة جديدة معتمدة، اكتب بطاقة متطلب وصلاحية ونطاق ومدخل/مخرج وأخطاء قبل الكود. حدّد مالك كل جدول. ضع التنسيق في Application، وقاعدة المجال الخالصة في Domain عندما توجد، وSQL/التكامل في Infrastructure، وعقد HTTP في Presentation. أضف اختبار نجاح ومنع وفشل ذري وتكرار/تزامن حسب المخاطر. حدّث عقد API والخريطة والجرد وسجل الاختبار مع PR صغير.

## توزيع العمل بعد التنظيم

- مسؤول Laravel والبيانات يعمل في Modules وApplication وroutes وtests وdocs/06-api. يملك تغييرات المخطط المشتركة بعد موافقة محددة، ويراجع المصادقة والمعاملات.
- المصمم ومطوّر Flutter يعمل في design/figma وmobile/lib/features وcore وapp واختبارات الهاتف. يستلم عقد JSON ومعرّف الشاشة وحالات التحميل والفراغ والخطأ. لا يبني URL أو سياسة صلاحيات مستقلة عن العقد.
- مطوّر Blade يعمل في resources/views/assets واختبارات العرض بالتنسيق مع الأول. يستلم تصميم الويب من الثاني، ويستخدم أسماء routes القائمة ويتحقق من 403 على الخادم.

ابدؤوا من [خطة الثلاثة](Three-Person-Plan.md) و[دليل الطبقات](../03-architecture/Module-Design-Guide.md) و[عقد الدخول](../06-api/Patient-Login.md). فرع لكل بطاقة، وتنسيق قبل تعديل ملف مشترك. لا يُعدّل أحد نسخة SQL محلية مستقلة. التسليم يتضمن الفرق والاختبارات والوثائق، ولا ينشر GitHub تلقائيًا.


## استئناف 17 ديسمبر وحفظ عمل الفريق

توقفت دفعة تحديث الوثائق بسبب تعذر المراجعة الآلية عند حد الاستخدام، ولم تُنفّذ الدفعة المرفوضة. استؤنف العمل بطلب صاحب المشروع بعد قراءة الحالة مجددًا. ظهرت تعديلات مستقلة على routes/web.php وصفحة preview/staff-login وCSS/JavaScript الخاص بها ودليل التشغيل. حُفظت كما هي، وسُجلت بصماتها عند الاستئناف لتمييزها عن هذه المهمة. لذلك أضيف مسار معاينة من عمل آخر إلى القائمة الحالية؛ إعادة التنظيم نفسها لم تغيّر عقود المسارات القائمة.

حُفظت المراجع الأصلية والمؤرخة، وحدّثت الأدلة التشغيلية وخطة الفريق والأسماء الحالية. لا تزال خرائط medical_project_map الأصلية وأصول Word تحوي أسماء الشجرة المقترحة تاريخيًا؛ ليست بديلًا عن الشجرة الحالية في هذا التقرير والجرد. اسم Module-Design.md المحذوف قبل المهمة قد يبقى داخل خريطة أصلية مؤرخة، بينما الفهرس الحالي يشير إلى Module-Design-Guide.md.

## نتيجة التسليم النهائية · 17 ديسمبر 2026

نجحت الحزمة النهائية 14 اختبارًا و141 تحققًا، وPint للملفات المتأثرة الـ24، وصياغة 88 ملف PHP، وcomposer validate. نجح Dart format للملفات الثلاثة وFlutter analyze واختبار الاتصال. نجح الفحص المعماري، ولم تظهر أهداف محلية مفقودة في روابط الوثائق المحدّثة. [أوامر الفحص ونتائجها](../10-testing/Test-Results.md).

تحققت مقارنة العلاقات فعليًا من 94 زوج عمود مستخرج من ALTER TABLE في SQL مع الدورين، دون نقص أو زيادة. قورنت أسماء 478 عمودًا في الجداول المرجعية الـ55. لم تُعتمد نتيجة مطابقة أجسام triggers/views لأن صلاحيات التطبيق لا تكشفها.

ملفات قاعدة البيانات والترحيلات والتبعيات الموجودة في لقطة البداية بقيت بنفس البصمات. حُفظت بصمات ملفات المعاينة والعمل المتزامن كما كانت عند الاستئناف. لم يحدث commit/push. قائمة Git تشمل تعديلات سابقة وهذه المهمة وعمل المعاينة؛ استخدم عمود origin في خريطة التغييرات لتمييزها قبل التسليم.

أُغلقت دفعة التنظيم الآمنة. لا تعد هذه النتيجة اكتمال PHASE-01 أو موافقة على السياسات المفتوحة أو جاهزية إنتاجية. لم تُشغّل واجهات المستخدم يدويًا في هذه المهمة، ولم تختبر مزامنة أو نقل ملكية أو معاملات تنافسية على MariaDB.

## سجل توحيد V1

- DB-01 · حفظت لقطة مصادر الفريق خارج Git وفُحص الأرشيف. ثُبّت المصدر في database/schema/baseline-v1.json مع SHA-256 بعد توحيد LF وبصمات الترحيلات الأربعة. التالي عزل القالب.

- DB-02 · نقل create_users وcreate_cache من migrations إلى backend/database/reference/laravel-defaults لتعارض الأول وعدم حاجة التخزين الملفي للثاني. أزيل الترحيل التلقائي وإنشاء SQLite من backend/composer.json. تطابقت بصمات الأربعة. التالي فحص V1.

- DB-03 · deployment/scripts/database-v1.php يقارن بصمات SHOW CREATE النهائية وسجل الترحيلات. تطابقت 122 بصمة من الدورين بالقراءة فقط. استُبعد اسم المخطط والمنفذ وعداد الزيادة الجاري. التالي حارس التأسيس.

- DB-04 · أضيف setup صريح إلى أداة الفحص، بقفل اتصال وفحص الهدف والبصمات وحذف مقدمة توجيه SQL من الذاكرة فقط. لا تسوية تلقائية. التالي البذور ثم الاختبار.

- DB-05 · أوقف DatabaseSeeder توليد مستخدم القالب. بقي StaffAccessSeeder صريحًا وRoleSeeder محجوزًا. التالي فحص التكرار بمعرفات تجريبية فقط.

- DB-06 · على خادمين مؤقتين متعاقبين خارج المستودع و3306، أُنشئت قواعد مستقلة بحساب لكل قاعدة. اكتشف الاختبار الأول كلمة use داخل رسالة، فصُحح فحص الأوامر في database-v1.php وأضيف تقييد المنح والإصدار. نجح بناء الدورين النهائي بعد التصحيح. بقيت ملفات التجارب خارج المشروع. التالي القبول.
- DB-07 · نجح التحقق من التعريفات الـ122 والسجل الرباعي، ورفض الانحراف. نجحت الاستعادة المعزولة. حدود الاختبار في Test-Results. التالي DB-09، مع تجاوز DB-08 دون تنفيذها.

- DB-09 · حُدث Fresh-Clone وAGENTS وفهارس قاعدة البيانات ودليلا الدورين وREADME وأدلة السكربتات والاختبارات والتقرير لتوحيد التجهيز. تبقى مراجعة DB-08 المنفصلة، دون كتابة على التشغيل.
