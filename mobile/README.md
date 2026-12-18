# تطبيق المريض · Flutter

[فهرس الصفحات](../docs/08-ui-ux/Screen-Navigator.html#ux) يستخدم نسخًا منقحة. ارجع إلى [عقد الجلسة](../docs/06-api/Patient-Login.md) للحقول. لا تعتمد قيم العرض أو تحولها إلى بيانات اختبار حقيقية. APP-02 غير منفذة في Flutter.

التنظيم الحالي بعد فصل الملفات في 16 ديسمبر: `lib/app/app.dart` يهيئ التطبيق والتنقل، `lib/core/network/cloud_health.dart` ينفذ GET /up، و`lib/features/connectivity/presentation/connection_page.dart` يعرض حالته. واجهة الاستيراد والاختبارات محفوظة. [الخريطة](../docs/09-development-guide/maps/mobile-map.md).

شاشة دخول المريض وCubit والتخزين الآمن تسليم تالٍ حسب [بطاقة الفريق](../docs/09-development-guide/Three-Person-Plan.md). من mobile: `flutter analyze --no-pub` و`flutter test --no-pub`.

يحتوي هذا المجلد على مشروع Flutter المسمى `medical`. يقع `pubspec.yaml` بجوار `lib/` مباشرة. نقطة الدخول هي `lib/main.dart`، وقيد Dart في الملف هو `^3.12.2`.

### التشغيل من جذر المستودع

1. شغّل الأوامر التالية على نسخة التطوير المجهزة.

```powershell
Set-Location -LiteralPath '.\mobile'
Test-Path -LiteralPath '.\pubspec.yaml'
flutter devices
flutter run --no-pub
```

2. يفترض أن يعيد فحص الملف `True`. عند ظهور أكثر من جهاز، اختر الجهاز المقصود من القائمة. يتطلب `--no-pub` توفر تبعيات النسخة مسبقًا.
3. عند ظهور التطبيق، سجّل الجهاز ونتيجة التشغيل. للتحقق من النسخة المجهزة تستطيع تشغيل `flutter analyze --no-pub` ثم `flutter test --no-pub` من هذا المجلد.

### من شاشة المريض إلى الخادم

| الرحلة في التصميم | نتيجة التحقق المقصودة |
| --- | --- |
| `APP-03` إلى `APP-06` | يمكن للزائر استعراض التوفر. يعيد الخادم فحصه عند التخصيص. |
| `APP-07` ثم `APP-08` | يلزم تسجيل الدخول وتفويض المستفيد. يبدأ العداد بعد نجاح التخصيص ويستند إلى وقت الخادم. |
| `APP-09` و`APP-11` | تظهر حالة المراجعة بعد رفع الإيصال. يظهر رمز الحضور عند تأكيد الحجز. |
| `APP-14` | يرى المريض رقمه والغرفة وحداثة البيانات. يحافظ العرض على خصوصية بقية المنتظرين. |

توجد أربعة ملفات Dart في lib. يحمّل main.dart التطبيق من app/app.dart الذي يربط features/connectivity/presentation/connection_page.dart بفحص core/network/cloud_health.dart. لا يوجد عميل لجلسة المريض بعد.

### أول دليل مطلوب للتكامل

يختبر طلب صادر من التطبيق قدرة الجهاز على الوصول إلى Laravel. تُسجل بيئة الجهاز والمسار ورمز الاستجابة. يشير `127.0.0.1` في الهاتف إلى الهاتف نفسه، لذا يُستخدم عنوان خادم الاختبار المتاح من الجهاز. يظل الخادم السحابي وجهة التطبيق في تصميم النشر.

[مساحات تطبيق المريض](../docs/08-ui-ux/Patient-App.md) · [مسارات التنقل](../docs/08-ui-ux/Navigation-Flows.md) · [فحص التأسيس](../docs/09-development-guide/PHASE-00-Step-by-Step.md) · [دليل الخادم](../backend/README.md)

---

# medical

A new Flutter project.

## Getting Started

This project is a starting point for a Flutter application.

A few resources to get you started if this is your first Flutter project:

- [Learn Flutter](https://docs.flutter.dev/get-started/learn-flutter)
- [Write your first Flutter app](https://docs.flutter.dev/get-started/codelab)
- [Flutter learning resources](https://docs.flutter.dev/reference/learning-resources)

For help getting started with Flutter development, view the
[online documentation](https://docs.flutter.dev/), which offers tutorials,
samples, guidance on mobile development, and a full API reference.

## خريطة الميزات المستقبلية
تبقى main.dart نقطة الدخول وapp للتهيئة والتنقل والهوية وcore للشبكة والتخزين والمكونات التقنية المشتركة. توضع الأصول المستعملة في assets وتُسجل في pubspec.yaml. تظل واجهة connectivity منفصلة عن فحص core/network. لا تنشئ shared أو نسخ auth وnotification.
داخل features تُضاف presentation للعرض وحالة Cubit/BLoC وdomain للقواعد المستقلة وdata للوصول للبيانات عند الحاجة فقط. لا تفترض وجود حزمة BLoC أو تقسيمات فرعية مسبقة.

|الميزة|مسؤوليتها في دليل الشاشات|
|---|---|
|connectivity|حالة الاتصال ضمن APP-01|
|authentication|الدخول والتسجيل APP-02|
|home وdoctors|الرئيسية والبحث والطبيب APP-03 إلى APP-05|
|booking|إنشاء الحجز واختيار الفترة ومراجعتها APP-06 وAPP-07|
|payments|الدفع ومتابعة المراجعة والسجل APP-08 وAPP-09 وAPP-18|
|appointments|المواعيد القائمة والتفاصيل وإعادة الجدولة والإلغاء APP-10 إلى APP-13|
|queue وnotifications|الدور والإشعارات APP-14 وAPP-15|
|profile وbeneficiaries وsupport|الحساب والمستفيدون والمساعدة APP-16 وAPP-17 وAPP-19|

[راجع التصميم وحالات القبول](../docs/08-ui-ux/Screen-Navigator.html#gaps). ظهور الميزة هنا لا يعني تنفيذها.
