# خريطة المجلدات الخلفية

## شجرة التطبيق بعد مراجعة 12 ديسمبر 2026

| المسار داخل backend | الاستخدام |
| --- | --- |
| app/Modules | الوحدات الست عشرة. بعضها محجوز بملف تتبّع، وبعضها يحوي قوالب الملحق. التفاصيل في [دليل الوحدات](../Modules-Guide.md). |
| app/Http وapp/Console | متحكمات الويب ووسيط معرّف الطلب وأوامر Artisan. |
| app/Foundation وapp/Providers وapp/Models | تشغيل الخادم وفحصه، تسجيل الخدمات، ونماذج الحسابات. |
| app/Shared | قوالب مشتركة للتعدادات والاستثناءات والخدمات. |
| bootstrap وconfig وpublic | إقلاع Laravel وإعداداته ونقطة دخول الويب. |
| routes | web.php لمسارات الويب وconsole.php للأوامر. api.php وinternal.php محجوزان. |
| resources | مصادر CSS وJavaScript وقوالب Blade. مجلدات العرض الأخرى محجوزة حسب خريطة التصميم. |
| database | ملفات migrations المشتركة للخادمين، وseeders وfactories. |
| storage | ملفات التطبيق والإطار والسجلات، مع مساحتي local وcloud لعزل التشغيل. |
| tests | Unit وFeature للاختبارات، Integration للتحقق من إعداد الخوادم والطوابير، وFixtures لبيانات وأدوات الاختبار. |
| vendor | تبعيات يديرها Composer. |

## مكان كل شاشة

| مسار المتصفح | القالب داخل resources/views |
| --- | --- |
| /staff/login | auth/login.blade.php |
| /staff/home | dashboard/home.blade.php |
| /staff/employees | admin/employees.blade.php |
| /staff/technical/errors | technical/technical-errors.blade.php |
| /staff | technical/foundation.blade.php |

حُلّ التداخل بنقل القوالب من مجلد staff إلى المجلدات المعتمدة بحسب وظيفة الشاشة. تبقى أسماء مسارات Laravel مثل staff.login مرجعًا للروابط وإعادة التوجيه.

[02-design.docx](<../../الملفات الكامله/02-design.docx>)

### الأقسام والغرف

من لوحة المدير افتح [الأقسام والغرف](http://127.0.0.1:8000/staff/center-catalog). أضف القسم باسمه، وأضف الغرفة باسم اختياري ويُخصّص لها رقم تلقائي. القائمتان تتبعان مركز المدير مباشرة. يعرض القالب admin/center-catalog.blade.php النموذجين، ويتحقق CenterCatalogController من الإدخال. تحدد وحدة MasterData/CenterCatalog مركز المدير وتكتب السجل وأثر التدقيق في معاملة واحدة.
