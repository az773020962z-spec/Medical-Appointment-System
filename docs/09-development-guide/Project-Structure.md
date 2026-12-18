# Project Structure

## الشجرة الحالية · 16 ديسمبر 2026

مرجع الوضع الحالي [قبل التنظيم وبعده](Architecture-Review.md) و[جرد جميع ملفات الفريق](maps/architecture-inventory.csv) و[خريطة النقل](maps/architecture-changes.csv). تُحفظ الفقرات المؤرخة أدناه كسجل لتطور الهيكل، ولا تعتمد عبارتها القديمة عن API الفارغ للحالة الحالية.

- backend/app/Http وConsole لنقاط الدخول، وapp/Application لتنسيق أكثر من مالك.
- Modules/Authentication وMasterData يضمان Application/Infrastructure منفذة؛ Audit/Synchronization يضمان كاتبين فعليين. بقية الوحدات محجوزة أو قوالب حسب Modules-Guide.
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
| backend/ | تطبيق Laravel ويضم artisan وملفات المسارات. ملفا routes/api.php وroutes/internal.php فارغان عند الفحص. |
| mobile/ | يحتوي مباشرة على pubspec.yaml وlib/main.dart. تظهر المجلدات app وcore وfeatures وshared تحت lib. ذُكر mobile/medical/ في دليل الجذر الأقدم، ويحتوي الآن على مجلد build فقط عند الفحص. |
| docs/ | اثنا عشر قسمًا، فهرس وسجل تغييرات، ومجلد الملفات الكامله الذي يحوي المراجع الأصلية. |
| design/ | تنظيم ملفات Figma وStarUML والصادرات. وجود المجلد وحده لا يثبت اكتمال التصميم البصري. |
| database/ | المراجع التصميمية على مستوى المشروع. ملفات migrations التنفيذية تخص backend/database/. |
| deployment/ | أدلة local وcloud وshared ومجلد scripts. تتطلب جاهزية التشغيل دليل نشر واختبارًا. |

## تحديث الهيكل في 12 ديسمبر 2026

أُضيفت مجلدات وحدات Laravel الست عشرة وميزات Flutter وفق الخريطة، مع إبقاء التطبيق تحت `mobile/`. قوالب الملحق تحت Authentication وSettings وSynchronization حسب أسماء الوحدات المعتمدة. تشير مجلدات Figma الحالية إلى مواقع مراجع التصميم. يحفظ ملف StarUML مشروعًا أوليًا لتجميع النماذج.

## References

[خريطة الهيكل المقترح](../الملفات%20الكامله/04-project-structure-map.docx) · [خطة التنفيذ V1.0](../الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/Medical_Appointment_Implementation_Plan.docx) · [إفادة صاحب المشروع بالتشغيل والهيكل](../README.md#setup-chat)

[التحقق من نسخة التطوير الحالية](Setup-Guide.md) · [موقف التنفيذ في 9 ديسمبر 2026](Development-Progress.md) · [فهرس الوثائق](../README.md)

## Revision History

9 ديسمبر 2026 · تعبئة المسودة من المراجع المبينة أعلاه.

تسرد [خريطة backend](maps/backend-map.md) فروع الخادم وموقع قالب كل شاشة بعد تنظيم واجهات الموظفين في 12 ديسمبر 2026.
