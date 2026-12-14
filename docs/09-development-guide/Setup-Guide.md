# Project Setup Guide

**Status:** Initial draft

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

Enter the backend directory:

```
cd backend
composer install
```

For a fresh copy without an environment file:

```
Copy-Item .env.example .env
php artisan key:generate
```

Configure the development database before running migrations.

```
php artisan migrate
php artisan serve
```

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

SQLite is currently used for initial Laravel verification.

MySQL local and cloud databases will be configured during the database initialization stage.

## 6. Integration Status

Backend and mobile applications have been verified independently. API integration is pending.

## 7. Troubleshooting

See [Troubleshooting.md](Troubleshooting.md).

## التحقق من نسخة التطوير الحالية

الأوامر الآتية تعيد فحص نسخة مجهزة انطلاقًا من جذر المشروع. أكد صاحب المشروع نجاح التشغيل. أوامر إعداد نسخة جديدة الواردة أعلاه تبقى مرجعًا منفصلًا.

### نافذة Laravel

```powershell
cd backend
php artisan --version
php artisan serve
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
