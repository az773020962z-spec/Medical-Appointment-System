# Project Documentation

[دورة التعاون V1](09-development-guide/Workflows.md) · [بطاقات الأعضاء](09-development-guide/Three-Person-Plan.md) · [الاستئناف](09-development-guide/Codex-Handoff.md)

## اختر مهمتك

|أريد أن|أبدأ هنا|ثم أتحقق من|
|---|---|---|
|أفهم المشروع|[الفكرة](01-project-initiation/Project-Overview.md)|[النطاق](01-project-initiation/Project-Scope.md) و[القرارات](12-decisions/Decision-Log.md)|
|أدرس وحدة|[حالة الوحدات](09-development-guide/Modules-Guide.md)|[مالك الكتابة](03-architecture/Data-Ownership.md) و[الاعتماديات](03-architecture/Module-Dependencies.md)|
|أبرمج شاشة|[فهرس التصاميم والحالات](08-ui-ux/Screen-Navigator.html#ux)|[المهام الناقصة](08-ui-ux/Screen-Navigator.html#review16) و[Flutter](../mobile/README.md) أو [Blade](09-development-guide/maps/backend-map.md)|
|أنفذ API|[المسارات المسجلة](09-development-guide/maps/api-map.md)|[دخول المريض](06-api/Patient-Login.md) و[تسجيل BE-02](06-api/Requests-Responses.md#be-02) و[التصميم المستهدف](06-api/API-Endpoints.md)|
|أضيف ملفًا أو أعدّله|[توزيع المسؤوليات](09-development-guide/File-Placement-Guide%20%281%29.md)|[الشجرة](09-development-guide/Project-Structure.md) و[الطبقات](03-architecture/Module-Design-Guide.md)|
|أضيف ترحيلًا|[التجهيز والترقية](09-development-guide/Fresh-Clone.md)|[مرجع المخطط](../database/schema/README.md) واختبار القاعدتين المعزولتين|
|أختبر وظيفة|[معايير القبول](10-testing/Acceptance-Criteria.md)|[النتائج وحدودها](10-testing/Test-Results.md)|
|أستأنف عمل الفريق|[نقطة التوقف](09-development-guide/Codex-Handoff.md)|[توزيع العمل والفروع](09-development-guide/Three-Person-Plan.md) و[تعليمات Codex](../AGENTS.md)|

المنفذ له كود. المختبر له نتيجة محددة النطاق. المخطط متطلب مستهدف. المقترح ينتظر قرارًا. المؤجل خارج العمل الحالي. لا تعني تغطية صفحة قبول رحلتها.

[بدء العمل](09-development-guide/Fresh-Clone.md) · [نقطة الاستئناف](09-development-guide/Codex-Handoff.md) · [تسليم الفريق وخطة Git](09-development-guide/Architecture-Review.md). روابط المحادثات التاريخية قد تتطلب وصول صاحبها، وللفريق [سجل القرارات](12-decisions/Decision-Log.md) و[القرارات المفتوحة](12-decisions/Pending-Decisions.md).

قبل تنفيذ أي وظيفة جديدة أو تعديل وظيفة قائمة، راجع [دليل تحديد مكان الملفات](09-development-guide/File-Placement-Guide%20%281%29.md) مع دليل الوحدات. حدّد مسؤولية الملف ومالك البيانات، وتتبع المستدعين والعقود والاختبارات وافحص إمكانية إعادة الاستخدام. أنشئ Presentation وApplication وDomain وInfrastructure عند الحاجة الفعلية فقط، دون فرض تقسيمات فرعية أو طبقات فارغة. اعرض أي تعارض على صاحب المشروع قبل حسمه.

## نقطة الدخول بعد MODULE-CLEANUP

[تقرير المعمارية وإعادة التنظيم](09-development-guide/Architecture-Review.md) · [جرد الملفات](09-development-guide/maps/architecture-inventory.csv) · [تغييرات المهمة](09-development-guide/maps/architecture-changes.csv) · [النمط المطبق للوحدات](03-architecture/Module-Design-Guide.md) · [تسليم الفريق](09-development-guide/Three-Person-Plan.md).

المراجع الأصلية وثائق تحليل وتصميم ذات حالات اعتماد مختلفة. الأوصاف المؤرخة لملفات فارغة أو مسارات قديمة سجل تاريخي؛ حالة التنفيذ الحالية في الخرائط والتقرير.

المرجع المركزي لجميع وثائق نظام حجز المواعيد الطبية.

للتجهيز استخدم [Fresh-Clone](09-development-guide/Fresh-Clone.md). [سجل PHASE-00](09-development-guide/PHASE-00-Step-by-Step.md) يوثق التجارب الأولى.

## أدلة مجلدات المشروع

| المجلد | أين تبدأ؟ |
| --- | --- |
| [backend](../backend/README.md) | تشغيل Laravel وفحص مساراته. |
| [mobile](../mobile/README.md) | تشغيل تطبيق المريض وتتبع التكامل. |
| [database](../database/README.md) | العلاقات والحقول والقيود ومطابقة التصميم. |
| [design](../design/README.md) | نماذج الواجهات ومخططات UML ومواقع الصادرات. |
| [deployment](../deployment/README.md) | تجهيز بيئتي التشغيل، فحوص الشبكة، الاستعادة والتسليم. |

## Documentation Index

|Section|Description|
|---|---|
|[01 - Project Initiation](01-project-initiation/)|تأسيس المشروع والنطاق والأهداف|
|[02 - System Analysis](02-system-analysis/)|تحليل النظام والمتطلبات|
|[03 - Architecture](03-architecture/)|المعمارية والتصميم التقني|
|[04 - Database](04-database/)|تصميم قاعدة البيانات|
|[05 - UML](05-uml/)|شرح مخططات النظام|
|[06 - API](06-api/)|واجهات الاتصال البرمجية|
|[07 - Synchronization](07-synchronization/)|المزامنة والعمل دون إنترنت|
|[08 - UI/UX](08-ui-ux/)|تصميم الواجهات وتجربة المستخدم|
|[09 - Development Guide](09-development-guide/)|دليل التطوير والتنفيذ|
|[10 - Testing](10-testing/)|الاختبارات والجودة|
|[11 - Deployment](11-deployment/)|النشر والتشغيل|
|[12 - Decisions](12-decisions/)|سجل القرارات الهندسية|

## Documentation Rules

- يجب تحديث الوثائق عند تغيير التصميم أو تنفيذ وظيفة.
    
- يجب التمييز بين القرارات المعتمدة والمقترحة والمؤجلة.
    
- يجب ربط الوثائق المرتبطة باستخدام الروابط النسبية.
    
- لا يجوز تضمين كلمات المرور أو الأسرار داخل التوثيق.
    
- تحفظ الملفات الأصلية للتصاميم داخل مجلد design.
    
- تحفظ مراجع تصميم قاعدة البيانات داخل مجلد database.
    

## Change History

راجع [CHANGELOG.md](CHANGELOG.md).

## دليل القراءة والمصادر

ابدأ بفكرة المشروع ونطاقه، ثم راجع الوحدات والمسارات وملكية السعة قبل قراءة قرارات التأكيد والدفع. آخر إفادة تشغيل تخص Laravel وFlutter وSQLite في مرحلة التأسيس.

### حالة المعلومة

| الصفة | ما تدل عليه |
| --- | --- |
| معتمد | وجود اختيار صريح أو قرار مرجعي منسوب إلى صاحبه في المجال المحدد. |
| مبدئي | اتجاه أو حصر أو هدف قُبل للمراجعة ويحتاج مطابقة أو قياسًا. |
| معلّق أو مؤجل | تنقصه نتيجة أو حسم، أو أُرجئ في مصدره. |
| مقترح | خيار أو صيغة اختبار أو تفصيل تصميمي مطروح. |
| منفّذ | عمل تؤيده إفادة تنفيذ أو مشاهدة محددة. يذكر السجل مصدر الإثبات. |

### الوثائق بحسب مسار القراءة

| القسم | الملفات |
| --- | --- |
| 01 · التأسيس | [فكرة المشروع وحالته](01-project-initiation/Project-Overview.md) · [المشكلة التي يعالجها النظام](01-project-initiation/Problem-Statement.md) · [أهداف المشروع](01-project-initiation/Project-Objectives.md) · [حدود المشروع](01-project-initiation/Project-Scope.md) · [أصحاب المصلحة](01-project-initiation/Stakeholders.md) |
| 02 · التحليل | [دليل الوحدات الست عشرة](02-system-analysis/Modules-Guide.md) · [المتطلبات الوظيفية](02-system-analysis/Functional-Requirements.md) · [متطلبات الجودة والأداء](02-system-analysis/Non-Functional-Requirements.md) · [قواعد الحجز والتشغيل](02-system-analysis/Business-Rules.md) · [مسارات العمل المتكاملة](02-system-analysis/Workflows.md) · [تتبع القرار والمتطلب والشاشة والاختبار](02-system-analysis/Requirements-Traceability.md) · [سجل الفجوات والتعارضات](02-system-analysis/Gap-Register.md) |
| 03 · المعمارية | [معمارية النظام](03-architecture/System-Architecture.md) · [كيف تتعاون الوحدات داخل Laravel](03-architecture/Module-Design-Guide.md) · [اعتماديات الوحدات](03-architecture/Module-Dependencies.md) · [ملكية البيانات وحق الكتابة](03-architecture/Data-Ownership.md) · [تكامل المكونات](03-architecture/Integration-Design.md) · [المصادقة والصلاحيات والخصوصية](03-architecture/Security-Architecture.md) |
| 12 · القرارات | [سجل القرارات ودرجة اعتمادها](12-decisions/Decision-Log.md) · [القرارات المعلقة والمقترحات](12-decisions/Pending-Decisions.md) · [قراءة سجلات القرارات المعمارية](12-decisions/ADR/README.md) |
| 04 · البيانات | [تصميم قاعدتي البيانات](04-database/Database-Design.md) · [قاموس الجداول والحقول](04-database/Data-Dictionary.md) · [قيود البيانات وسياساتها](04-database/Database-Policies.md) |
| 05 · UML | [حالات الاستخدام](05-uml/Use-Case.md) · [مخططا نشاط الحجز والزيارة](05-uml/Activity.md) · [تسلسل رسائل الحجز والمراجعة](05-uml/Sequence.md) · [الكائنات وعلاقاتها في مسار الحجز](05-uml/Class.md) · [حالات الكيانات وشروط الانتقال](05-uml/State.md) · [حزم الوحدات](05-uml/Package.md) · [عُقد النشر والاتصال](05-uml/Deployment.md) |
| 07 · المزامنة | [المزامنة بين الخادمين](07-synchronization/Synchronization-Design.md) · [مصالحة التعارضات](07-synchronization/Conflict-Resolution.md) · [تسليم ملكية السعة](07-synchronization/Capacity-Ownership.md) · [التشغيل عند انقطاع الاتصال](07-synchronization/Offline-Operation.md) |
| 08 · الواجهات | [تطبيق المريض](08-ui-ux/Patient-App.md) · [منصة الموظفين](08-ui-ux/Staff-Dashboard.md) · [شاشة الانتظار](08-ui-ux/Waiting-Display.md) · [مسارات التنقل](08-ui-ux/Navigation-Flows.md) · [لغة الواجهات وحالاتها](08-ui-ux/Design-System.md) |
| 09 · التطوير | [الهيكل الفعلي والهيكل المستهدف](09-development-guide/Project-Structure.md) · [التحقق من نسخة التطوير الحالية](09-development-guide/Setup-Guide.md) · [قواعد التنظيم المتفق عليها](09-development-guide/Coding-Standards.md) · [ترتيب التنفيذ](09-development-guide/Implementation-Order.md) · [موقف التنفيذ في 9 ديسمبر 2026](09-development-guide/Development-Progress.md) · [تفسير نتائج فحص التشغيل](09-development-guide/Troubleshooting.md) |
| 06 · API | [مسارات الاتصال](06-api/API-Endpoints.md) · [حقول الطلب والاستجابة](06-api/Requests-Responses.md) · [رموز الاستجابة والأخطاء](06-api/Error-Codes.md) · [الصلاحيات عبر الواجهات](06-api/Permissions.md) |
| 10 · الاختبار | [استراتيجية الاختبار](10-testing/Testing-Strategy.md) · [حالات الاختبار](10-testing/Test-Cases.md) · [معايير القبول](10-testing/Acceptance-Criteria.md) · [نتائج التحقق المتاحة](10-testing/Test-Results.md) |
| 11 · النشر | [تصميم النشر](11-deployment/Deployment-Architecture.md) · [بيئات التطوير والتشغيل](11-deployment/Environment-Guide.md) · [متابعة تشغيل النظام](11-deployment/Operations-Guide.md) · [الاستعادة بعد فقد الخادم المحلي](11-deployment/Disaster-Recovery.md) |

### المراجع المحفوظة في المشروع

- [تحليل المتطلبات والنطاق](الملفات%20الكامله/01-requirements.docx)
- [التصميم المعماري ومسارات العمل](الملفات%20الكامله/02-design.docx)
- [خطة التسليم والتحقق](الملفات%20الكامله/03-delivery-plan.docx)
- [خريطة الهيكل المقترح](الملفات%20الكامله/04-project-structure-map.docx)
- [تصميم قاعدة البيانات وقاموسها](الملفات%20الكامله/تصميم%20قاعدة%20بيانات%20نظام%20حجز%20المواعيد%20الطبية.docx)
- [تحليل النظام SAD 0.2](الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/01_System_Analysis.docx)
- [مواصفات المتطلبات SRS 0.2](الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/02_Software_Requirements.docx)
- [مواصفات الواجهات والشاشات](الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/03_Interface_Specifications.docx)
- [تصميم تطبيق المريض](الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/01_Patient_App_UI_UX.docx)
- [تصميم منصة الموظفين](الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/02_Staff_Dashboard_UI_UX.docx)
- [تصميم شاشة الانتظار](الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/03_Public_Waiting_Display_UI_UX.docx)
- [خطة التنفيذ V1.0](الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/Medical_Appointment_Implementation_Plan.docx)

### مصادر قرارات صاحب المشروع

<a id="setup-chat"></a>

خطوات تنفيذ المشروع (محادثة تاريخية خاصة) — إفادة صاحب المشروع بإنشاء SQLite وتشغيل التطبيقين، ثم تأكيد إنشاء الهيكل.

<a id="baseline-chat"></a>

مراجعة وتصميم النظام (محادثة تاريخية خاصة) — مراجعة حدود الوحدات والاعتماديات وتغطية المسارات، ثم توحيد السجلات ومراجعة النسخة المرجعية. اعتماد السجلات مبدئي.

<a id="design-chat"></a>

اقتراح آلية المراجعة المالية (محادثة تاريخية خاصة) — نص صاحب المشروع لاستكمال GAP-001، واعتماد المعمارية والتقنيات وتصميم API ثم المزامنة والواجهات وهيكل المشروع وخطة مراحله.

### موضع ملف تصميم الوحدات

كان Module-Design.md ملفًا بتنسيق داخلي مختلف، وهو محذوف من مساحة العمل قبل المراجعة. لم تتم استعادته. المرجع الموجود هو [Module-Design-Guide.md](03-architecture/Module-Design-Guide.md).

[تحديث التوثيق · 9 ديسمبر 2026](CHANGELOG.md) · [موقف التنفيذ في 9 ديسمبر 2026](09-development-guide/Development-Progress.md)
