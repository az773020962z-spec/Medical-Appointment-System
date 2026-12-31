# Project Setup Guide

## تجربة واجهات PHASE-01 على المرجع المشترك

النسخة الحالية a9fb14b تضم #11 و#12 و#13. يدعم Laravel عرض الهاتف عند طلبه وتعديل الاسم. شاشة «حسابي» في Flutter تنتظر #22. الصفوف الموسومة برقم طلب لا تصبح جزءًا من main إلا بعد دمجها. استخدم مختبرًا بقاعدتين منفصلتين وإعداد كل دور حسب [Fresh-Clone](Fresh-Clone.md). سجّل SHA مع نتيجة كل تجربة. من backend افتح نافذتي CMD لتشغيل الخادمين.

```cmd
cd /d "D:\project_full\Medical-Appointment-System\backend"
php artisan serve --env=local --host=127.0.0.1 --port=8000
```

```cmd
cd /d "D:\project_full\Medical-Appointment-System\backend"
php artisan serve --env=cloud --host=127.0.0.1 --port=8001
```

تحقق من [LOCAL /health](http://127.0.0.1:8000/health) و[CLOUD /health](http://127.0.0.1:8001/health) وتطابق اسم القاعدة المختبرية لكل دور قبل الكتابة. استخدم حسابات اصطناعية معدة مسبقًا بصلاحيات صريحة. لا تجرب كتابة القبول على قواعد التشغيل.

| الشاشة أو الوظيفة | المسار والحساب | ما يُجرّب |
|---|---|---|
| تهيئة الموظف واتصال المركز | [LOCAL /staff](http://127.0.0.1:8000/staff) أو [CLOUD /staff](http://127.0.0.1:8001/staff) | افحص حالة الاتصال ثم تابع إلى الدخول. |
| دخول الموظف والرئيسية والخروج | [LOCAL /staff/login](http://127.0.0.1:8000/staff/login) و[CLOUD /staff/login](http://127.0.0.1:8001/staff/login) ثم /staff/home | اسم مستخدم موظف نشط وكلمة مروره. جرّب رفض الحساب المعطل والخروج من الزر. |
| إدارة الموظفين | [LOCAL /staff/employees](http://127.0.0.1:8000/staff/employees) | موظف نشط له staff.manage وroles.manage ضمن مركزه. جرّب الإنشاء والتعديل، وفي #15 مجموعة الأدوار ومنع تعديل الحساب الإداري. |
| الأقسام والغرف | [LOCAL /staff/center-catalog](http://127.0.0.1:8000/staff/center-catalog) | مدير مركز مخول. أضف قسمًا وغرفة في المختبر وتحقق من استقلال القائمتين ونطاق المركز. |
| أخطاء التشغيل | [LOCAL /staff/technical/errors](http://127.0.0.1:8000/staff/technical/errors) | موظف له technical.errors.view. جرّب رفض موظف غير مخول. |
| سجل سياسات المركز #15 | [LOCAL /staff/policies](http://127.0.0.1:8000/staff/policies) | مدير المركز المخول يرى بيانات إصدارات مركزه دون قيم إعدادات المراكز الأخرى. |
| وسائل الدفع والتحصيل والمراجع #16 | [الوسائل](http://127.0.0.1:8001/staff/master-data/methods) · [التحصيل](http://127.0.0.1:8001/staff/master-data/accounts) · [المراجع](http://127.0.0.1:8001/staff/master-data/references) | central_admin مخوّل صراحة لصلاحية القسم في CLOUD، وكلمة المرور الحالية للكتابة. جرّب الرفض والحفظ والتدقيق دون قيمة رقم التحصيل. |
| اقتراح سياسة ونشرها #17 | [CLOUD /staff/policies/reviews](http://127.0.0.1:8001/staff/policies/reviews) | حسابان اصطناعيان مخولان بالاقتراح والاعتماد حسب الدور والصلاحية. أدخل كلمة المرور الحالية عند الكتابة. اختبر منع الاعتماد الذاتي والنشر المتداخل. يلزم تجهيز ترحيل سياسة المختبر لهذه التجربة وفق إعداده الحالي. |
| Flutter | من مجلد mobile بعد إعداد الخادم المختبري | جرّب دخول #11. بعد دمج #20 جرّب التسجيل ثم الدخول. بعد #21 و#22 جرّب تغيير كلمة المرور وحسابي على رأس الخادم الذي يضم #13 و#14. |

على هاتف Android موصول عبر USB شغّل من CMD في مجلد التطبيق.

```cmd
cd /d "D:\project_full\Medical-Appointment-System\mobile"
adb devices
adb reverse tcp:8001 tcp:8001
flutter run --dart-define=CLOUD_BASE_URL=http://127.0.0.1:8001
```

للمحاكي استخدم CLOUD_BASE_URL=http://10.0.2.2:8001. التفاصيل والأدلة المطلوبة في [قبول النسخة المشتركة](../10-testing/Acceptance-Criteria.md). في LOCAL لا توسّع حق تخصيص السعة أو نطاق المصادقة عند الانقطاع، وافصل تسجيل نتيجة الاتصال عن إثبات العمل المحلي المخول.


للتجهيز أول مرة أو بعد تحديث الفريق اتبع [Fresh-Clone](Fresh-Clone.md). الأوامر التالية للفحص بعد التجهيز.

## 1. Development Requirements

- PHP
    
- Composer
    
- Flutter SDK
    
- Android SDK
    
- Android Studio
    
- Git
    
- Node.js and NPM
    
- XAMPP / Database Server
    

## 2. Backend Setup

من backend شغّل الدور المحلي المجهز.

Backend development URL:

[http://127.0.0.1:8000](http://127.0.0.1:8000)

## 3. Mobile Setup

From the repository root:

```
cd mobile
flutter pub get
flutter devices
flutter run
```

## 4. Verification

Backend:

```
php artisan --version
php artisan about
php artisan route:list
```

Mobile:

```
flutter doctor
flutter analyze
flutter test
```

## 5. Database Status

اختبارات Laravel المعزولة تستخدم SQLite في الذاكرة.

يعتمد LOCAL وCLOUD على قاعدتين منفصلتين وفق SQL Baseline V1 والترحيلات المشتركة.

## 6. Integration Status

يتحقق Flutter من /up. عقد جلسة المريض منفذ في Laravel، وربط APP-02 مؤجل.

## 7. Troubleshooting

See [Troubleshooting.md](Troubleshooting.md).

## التحقق من نسخة التطوير الحالية

الأوامر الآتية تعيد فحص نسخة مجهزة انطلاقًا من جذر المشروع. أكد صاحب المشروع نجاح التشغيل. أوامر إعداد نسخة جديدة الواردة أعلاه تبقى مرجعًا منفصلًا.

### نافذة Laravel

```powershell
cd backend
php artisan --version
php artisan serve --env=local --port=8000
```

من نافذة أخرى افتح مسار `/up` على العنوان المحلي الذي يعرضه الخادم. في القالب الحالي يعرّف bootstrap/app.php هذا المسار، ويستخدمه اختبار استجابة التطبيق.

### نافذة Flutter

```powershell
cd mobile
flutter devices
flutter run
```

المسار أعلاه هو الذي يحتوي حاليًا على pubspec.yaml وlib/main.dart. عند وجود عدة أجهزة يُختار معرّف جهاز من القائمة.

### حدود نتيجة الفحص

نجاح التشغيل يثبت بدء كل تطبيق على حدة. نتيجة تكامل التطبيق مع API أو اعتماد بنية MySQL المحلية والسحابية تسجَّل في تجربة مستقلة.

**المراجع** · [إفادة صاحب المشروع بالتشغيل والهيكل](../README.md#setup-chat) · [خطة التنفيذ V1.0](../الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/Medical_Appointment_Implementation_Plan.docx)

[الهيكل الفعلي والهيكل المستهدف](Project-Structure.md) · [تفسير نتائج فحص التشغيل](Troubleshooting.md) · [نتائج التحقق المتاحة](../10-testing/Test-Results.md) · [فهرس الوثائق](../README.md)

## إعداد Laravel المجمّع في محاكاة الدورين

من backend استخدم `php artisan config:cache --env=local` أو `php artisan config:cache --env=cloud`. لمسح إعداد دور واحد استخدم `php artisan config:clear` مع خيار --env نفسه. شغّل كل خادم تطوير باستخدام `php artisan serve --env=local --port=8000` أو `php artisan serve --env=cloud --port=8001`. عند تشغيل HTTP خارج Artisan عيّن APP_ENV في بيئة عملية PHP إلى local أو cloud قبل بدء التطبيق ليختار ملف الدور. تحفظ ملفات التجميع إعدادات البيئة وقد تتضمن أسرارها، ويستبعدها Git.
