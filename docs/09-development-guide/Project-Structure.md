# Project Structure

## الشجرة الحالية بعد MODULE-CLEANUP

مرجع الوضع الحالي [قبل التنظيم وبعده](Architecture-Review.md) و[جرد جميع ملفات الفريق](maps/architecture-inventory.csv) و[خريطة النقل](maps/architecture-changes.csv). تُحفظ الفقرات المؤرخة أدناه كسجل لتطور الهيكل، ولا تعتمد عبارتها القديمة عن API الفارغ للحالة الحالية.

- backend/app/Http وConsole لنقاط الدخول، وapp/Application لتنسيق أكثر من مالك.
- في app/Modules تظهر 16 وحدة. Authentication وMasterData وAudit وSynchronization لها تنفيذ جزئي. بقية الجذور تحمل .gitkeep فقط. أنشئ Presentation أو Application أو Domain أو Infrastructure عند وجود مسؤولية فعلية. راجع [حالة كل وحدة](Modules-Guide.md).
- app/Models/MedicalAccount ثابت لتوافق الرموز؛ Shared/Infrastructure للملفات التقنية العامة.
- Flutter في mobile/، وشاشة الاتصال في features/connectivity/presentation وشبكتها في core/network.
- routes/api.php يحوي جلسة المريض السحابية. internal.php محجوز ولا توجد قناة مزامنة تشغيلية.

Status: Draft

## Purpose

فُحصت مسارات المستودع في 9 ديسمبر 2026. تقارن هذه الصفحة الهيكل الموجود بخريطة المشروع المعتمدة تنظيمياً.

## Content

### الهيكل الفعلي والهيكل المستهدف

| المسار من الجذر | ما وجد أو ما يخصه |
| --- | --- |
| backend/ | Laravel واحد للدورين. Blade في resources/views وCSS وJS المباشران في public. تبقى إعدادات Vite وتبعياته. لا تعدّل الملفات المولدة في storage. |
| mobile/ | [دليل التطبيق](../../mobile/README.md). الجذر بجوار pubspec.yaml. تهيئة lib/app، شبكة lib/core، عرض الاتصال lib/features/connectivity، وأصول assets حسب الاستخدام. |
| docs/ | اثنا عشر قسمًا، فهرس وسجل تغييرات، ومجلد الملفات الكامله الذي يحوي المراجع الأصلية. |
| design/ | [صادرات العرض المنقّحة](../../design/README.md) في exports/UI-Screens. تحفظ المصادر الخاصة خارج Git. |
| database/ | SQL Baseline V1 وبصماته. الترحيلات اللاحقة في backend/database/migrations. راجع [التأسيس والترقية](Fresh-Clone.md). |
| deployment/ | أدلة local وcloud وshared ومجلد scripts. تتطلب جاهزية التشغيل دليل نشر واختبارًا. |

## سجل تاريخي قبل التنظيف · 12 ديسمبر 2026

أُضيفت مجلدات وحدات Laravel الست عشرة وميزات Flutter وفق الخريطة، مع إبقاء التطبيق تحت `mobile/`. قوالب الملحق تحت Authentication وSettings وSynchronization حسب أسماء الوحدات المعتمدة. تشير مجلدات Figma الحالية إلى مواقع مراجع التصميم. يحفظ ملف StarUML مشروعًا أوليًا لتجميع النماذج.

## References

[خريطة الهيكل المقترح](../الملفات%20الكامله/04-project-structure-map.docx) · [خطة التنفيذ V1.0](../الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/Medical_Appointment_Implementation_Plan.docx) · [إفادة صاحب المشروع بالتشغيل والهيكل](../README.md#setup-chat)

[التحقق من نسخة التطوير الحالية](Setup-Guide.md) · [موقف التنفيذ في 9 ديسمبر 2026](Development-Progress.md) · [فهرس الوثائق](../README.md)

## Revision History

9 ديسمبر 2026 · تعبئة المسودة من المراجع المبينة أعلاه.

تسرد [خريطة backend](maps/backend-map.md) فروع الخادم وموقع قالب كل شاشة بعد تنظيم واجهات الموظفين في 12 ديسمبر 2026.
