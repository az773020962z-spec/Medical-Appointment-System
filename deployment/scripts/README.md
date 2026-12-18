# README · إجراءات النشر القابلة للأتمتة

مرجع التأسيس الحالي هو [دليل المطور](../../docs/09-development-guide/Fresh-Clone.md). استخدم database-v1.php من deployment/scripts للفحص ثم التأسيس الصريح في بيئة تطوير فارغة فقط. تعليمات الاستيراد القديمة أدناه تاريخية. لا تشغل الترحيلات العامة أو تسوِّ سجلًا قائمًا.

Status: Draft

## Purpose

لم تظهر برامج نشر تنفيذية داخل هذا المجلد وقت المراجعة. تحفظ الأدلة المجاورة خطوات التحقق إلى حين تحديد الاستضافة واختيار طريقة إدارة الخدمات.

## Content

### ما يمكن فحصه الآن

من جذر المشروع استخدم أوامر الجرد التالية على نسخة التطوير المجهزة.

```powershell
Set-Location -LiteralPath '.\backend'
php artisan --version
php artisan route:list
php artisan schedule:list
```

تبيّن النتائج إصدار Laravel ومساراته وجدول المهام. تحتاج تجربة العامل أو النسخ أو النشر إلى بيئة اختبار محددة وتوثيق أثرها.

### عند توثيق إجراء آلي لاحقًا

يمكن تسجيل غرض الإجراء، وبيئته المستهدفة، والمدخلات دون أسرار، وما يغيّره، وكيفية التحقق من النتيجة، وطريقة التعامل مع الفشل الجزئي أو تكرار التشغيل. ترجع مسؤولية كتابة البيانات إلى وحدتها ومالكها الحالي حتى عند تشغيل الإجراء تلقائيًا.

## References

[جرد المهام](../cloud/scheduler-guide.md) · [عامل المهام](../cloud/queue-worker-guide.md) · [التعافي من الإخفاق](../shared/rollback-guide.md) · [فهرس النشر](../README.md)

## Revision History

10 ديسمبر 2026 · تعبئة الدليل وفق مراجع المشروع وحالة التأسيس.

## الأدوات المتاحة بعد مراجعة 17 ديسمبر 2026

من جذر المستودع:

```powershell
python deployment/scripts/check_architecture.py
python deployment/scripts/architecture_inventory.py
php deployment/scripts/inspect-schema.php --env=local
php deployment/scripts/inspect-schema.php --env=cloud
```

الأول فحص نصي لا يغيّر الملفات أو يتصل بقاعدة. الثاني يحدث CSV ويستبعد المكتبات والكاش والتشغيل والأسرار؛ يقرأ Word دون تعديل. الثالث يقرأ metadata عبر إعدادات الدور ويتحقق من اسم قاعدة التطوير، ويعرض أسماء privileges دون حسابات أو مفاتيح. لا ينفذ DDL/DML. صفر triggers أو definitions فارغة لا تثبت غيابها عند نقص صلاحية القراءة.

الفحص يغطي namespaces وSQL في Presentation واعتماد Domain وملكية الكتابة ودورات imports المباشرة وشبكة Flutter. لا يفهم جميع aliases أو الاستدعاءات الديناميكية أو SQL الخام؛ المراجعة البشرية واختبارات المعاملات لازمة. حقول reads/writes في الجرد استدلال نصي قد لا يشمل كل الوصول عبر Eloquent. [التقرير](../../docs/09-development-guide/Architecture-Review.md).
