# Changelog

All significant project changes will be documented here.

## [Unreleased]

## baseline-v1.0.0 · PR 1

دُمج الفرع مع حفظ الالتزامات التسعة. مرجع التثبيت 89e3b00eb29586f4ac2421854e2947fcbcee8a64 مطابق لشجرة 3dea0ab.

- بقيت الالتزامات السبعة حتى df91287. أزال ab78f1a913 القوالب والحجوزات المعتمدة، ثم أضيفت المراجع ونسخ العرض المنقّحة. رأس طلب السحب يحدد معرّف التوثيق النهائي.
- راجع [تقرير القبول](09-development-guide/Architecture-Review.md) و[نقطة الاستئناف](09-development-guide/Codex-Handoff.md). لا تعديل للكود العامل أو الترحيلات. بقيت بيانات وصفية تاريخية في وثائق أصلية منشورة.
- فُحصت 56 صفحة بصريًا وتقنيًا. تقتصر كل صفحة على صورة عرض منقحة، بلا روابط أو مرفقات أو نص مخفي. لا تستخدم هذه النسخ لاستنباط مبالغ أو سياسات.

### Added

- Initial Monorepo project structure.
    
- Laravel application initialization.
    
- Flutter application initialization.
    
- Default SQLite development database.
    

### Verified

- Laravel development server starts successfully.
    
- Flutter application runs successfully.
    

### In Progress

- Project documentation initialization.
    
- Design directory organization.
    
- Database reference directory organization.
    
- Deployment directory organization.
    

### Pending

- MySQL configuration.
    
- Hybrid environment configuration.
    
- API integration.

## تحديث التوثيق · 9 ديسمبر 2026

أُضيفت إلى ملفات Markdown خلاصات مرتبطة بالمراجع الأصلية واعتمادات صاحب المشروع.

شمل التحديث فهرس الوثائق، وحدود النظام وكتالوج الوحدات والمسارات، ومعمارية المكونات والملكية، وسجلي القرارات والفجوات. أضيفت عقود التصميم وخرائط الشاشات ومعايير القبول وأهداف التعافي مع درجات اعتمادها.

احتُفظ بالنصوص السابقة في أدلة التشغيل والتقدم والفهرس. ينطبق مسار تشغيل Flutter الحالي على mobile/. حُفظ الملف الأصلي Module-Design.md بتنسيقه الداخلي Excel ووُضع الشرح النصي في Module-Design-Guide.md.

**المراجع** · [إفادة صاحب المشروع بالتشغيل والهيكل](README.md#setup-chat)

[سجل القرارات ودرجة اعتمادها](12-decisions/Decision-Log.md) · [موقف التنفيذ في 9 ديسمبر 2026](09-development-guide/Development-Progress.md) · [فهرس الوثائق](README.md)


## 9 ديسمبر 2026 · دليل تنفيذ التأسيس

أُضيفت مراجعة تطبيقية لمسار حجز واحد، وفحص قراءة لاتصال MySQL مع طريقة تفسير نتيجته، وسجل لحالة اختبارات PHASE-00 الخمسة. [وثيقة التنفيذ خطوة بخطوة · PHASE-00](09-development-guide/PHASE-00-Step-by-Step.md)

## 10 ديسمبر 2026 · أدلة المجلدات

وُثقت نسخة Laravel وتطبيق المريض، ومراجع قاعدة البيانات والتصميم، وخطوات التشغيل المحلي والسحابي. أُضيف نموذجا إعداد خاليان من بيانات الدخول. [فهرس الأدلة](README.md)

## 17 ديسمبر 2026 · مراجعة المعمارية

أضيف جرد الملفات وخريطة تغييرات المهمة وفحوص المعمارية. فصلت مسؤوليات المصادقة والموظفين والقوائم والتدقيق وOutbox والأخطاء وشاشة اتصال Flutter. حُدثت قواعد AGENTS والطبقات والملكية والصلاحيات وخطة الفريق. أضيف اختبارا تراجع المعاملة وحماية الأدوار وحاجز SQLite للاختبارات. وثقت فروق SQL عن التشغيل وحدود قراءة triggers/views. لم تُعدّل SQL أو migrations أو البيانات أو التبعيات. حُفظ الحذف السابق لـModule-Design.md وتعديلات معاينة الدخول المتزامنة.
