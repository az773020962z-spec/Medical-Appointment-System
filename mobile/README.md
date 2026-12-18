# تطبيق المريض · Flutter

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

يستهدف التصميم تنظيم الميزات باستخدام BLoC/Cubit. في النسخة المفحوصة تشمل `lib/features/` مجلدات `auth` و`home` و`doctors` و`appointments` و`payments` و`queue` و`notification` و`profile`. وقت المراجعة كان `main.dart` ملف Dart الوحيد داخل `lib/`.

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
