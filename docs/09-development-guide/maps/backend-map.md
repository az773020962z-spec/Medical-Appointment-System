# خريطة المجلدات الخلفية

## التنظيم الحالي · 22 ديسمبر 2026

المتحكم يستقبل HTTP، ثم يستدعي Application الذي ينسق العملية، ثم Infrastructure في الوحدة المالكة. راجع [الشجرة وخريطة النقل](../Architecture-Review.md) و[الجرد](architecture-inventory.csv).

| العمل | المسار الحالي تحت app/ |
| --- | --- |
| إدارة/تهيئة الموظف | Application/StaffAdministration.php |
| تغيير كلمة المرور | Application/ChangePatientPassword.php ينسق AccountStore والتدقيق. يقفل PatientLoginService الحساب حتى إصدار الرمز. |
| حساب المريض [BE-03](../../06-api/Requests-Responses.md#be-03) | Http/Controllers/Api/PatientSessionController.php للقراءة والتحقق. Application/UpdatePatientProfile.php يجمع قفل الحساب وتعديل الاسم عبر AccountStore وتسجيل الحدث عبر AuditLogWriter في معاملة واحدة. |
| تسجيل المريض | Http/Controllers/Api/PatientRegistrationController.php وModules/Authentication/Application/PatientRegistrationService.php |
| كتابة الحسابات والأدوار | Modules/Authentication/Infrastructure/AccountStore.php |
| صلاحية الحساب | Modules/Authentication/Infrastructure/AuthorizationService.php |
| التحقق من كلمة مرور المريض | Modules/Authentication/Application/PatientLoginService.php |
| الموظف والمركز | Modules/MasterData/Infrastructure/EmployeeDirectory.php |
| الأقسام والغرف | Modules/MasterData/Application/CenterCatalog.php وInfrastructure/CatalogStore.php |
| التدقيق | Modules/Audit/Infrastructure/AuditLogWriter.php |
| حدث فحص التأسيس | Application/RecordConnectionCheck.php وModules/Synchronization/Infrastructure/OutboxService.php |
| ملفات الأخطاء | Shared/Infrastructure/TechnicalErrorLog.php |

route `/staff/center-catalog` يعرض `resources/views/admin/center-catalog.blade.php`. API الجلسة في api.php منفذ؛ internal.php محجوز. السجل التالي مؤرخ بالهيكل السابق.

## مسؤوليات الخادم بعد التنظيف

| المسار داخل backend | الاستخدام |
| --- | --- |
| app/Modules | [16 وحدة](../Modules-Guide.md)، أربع ذات تنفيذ جزئي و12 بعلامة واحدة للجذر. |
| app/Http وapp/Console | متحكمات الويب ووسيط معرّف الطلب وأوامر Artisan. |
| app/Foundation وapp/Providers وapp/Models | تشغيل الخادم وفحصه، تسجيل الخدمات، ونماذج الحسابات. |
| app/Shared | Infrastructure/TechnicalErrorLog.php لقراءة أخطاء التشغيل. |
| bootstrap وconfig وpublic | إقلاع Laravel وإعداداته ونقطة دخول الويب. |
| routes | web.php للويب وconsole.php للأوامر وapi.php لجلسة المريض. internal.php غير مسجل. |
| resources وpublic | Blade في resources/views. الأصول الحالية مباشرة في public/css وpublic/js. يُحتفظ بـ Vite. |
| database | ملفات migrations المشتركة للخادمين، وseeders وfactories. |
| storage | ملفات التطبيق والإطار والسجلات، مع مساحتي local وcloud لعزل التشغيل. |
| tests | Unit وFeature للاختبارات، Integration للتحقق من إعداد الخوادم والطوابير، وFixtures لبيانات وأدوات الاختبار. |
| vendor | تبعيات يديرها Composer. |

## مكان كل شاشة

| مسار المتصفح | القالب داخل resources/views |
| --- | --- |
| /staff/login | auth/login.blade.php |
| /staff/center-catalog | admin/center-catalog.blade.php |
| /staff/home | dashboard/home.blade.php |
| /staff/employees | admin/employees.blade.php |
| /staff/technical/errors | technical/technical-errors.blade.php |
| /staff | technical/foundation.blade.php |

حُلّ التداخل بنقل القوالب من مجلد staff إلى المجلدات المعتمدة بحسب وظيفة الشاشة. تبقى أسماء مسارات Laravel مثل staff.login مرجعًا للروابط وإعادة التوجيه.

[02-design.docx](<../../الملفات الكامله/02-design.docx>)

### الأقسام والغرف

من لوحة المدير افتح [الأقسام والغرف](http://127.0.0.1:8000/staff/center-catalog). أضف القسم باسمه، وأضف الغرفة باسم اختياري ويُخصّص لها رقم تلقائي. القائمتان تتبعان مركز المدير مباشرة. يعرض القالب admin/center-catalog.blade.php النموذجين، ويتحقق CenterCatalogController من الإدخال. تحدد MasterData/Application/CenterCatalog مركز المدير وتنسق مع CatalogStore وAuditLogWriter حفظ السجل والتدقيق في معاملة واحدة.
