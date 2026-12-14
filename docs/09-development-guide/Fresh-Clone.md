# تشغيل نسخة جديدة من GitHub على Windows

ثبّت Git وPHP 8.2 مع امتدادات Laravel وPDO MySQL وComposer وFlutter وAndroid SDK وXAMPP/MariaDB. المرجع التجريبي للمخطط MariaDB 10.4.32. من PowerShell اختر مجلدًا للعمل ثم نفّذ:

```powershell
git clone https://github.com/az773020962z-spec/Medical-Appointment-System.git
Set-Location Medical-Appointment-System
$projectRoot = (Get-Location).Path
Set-Location backend
composer install
Copy-Item ../deployment/local/.env.local.example .env.local
Copy-Item ../deployment/cloud/.env.cloud.example .env.cloud
php artisan key:generate --env=local
php artisan key:generate --env=cloud
```

شغّل MySQL ثم استورد عبر تبويب Import في phpMyAdmin الملفين داخل database/schema/Local وdatabase/schema/Cloud على **خادم تطوير جديد**. يحتوي كل ملف على اسم القاعدة وأوامر إنشاء الجداول والقيود والمشغلات. الملف العام في database مرجع بديل. النسخة تبدأ ببيانات تشغيل فارغة. في ملفي البيئة المحليين اضبط DB_USERNAME وDB_PASSWORD لحسابَي اتصال خاصّين بقاعدتي جهازك. يحتاج مستخدم إعداد المخطط إلى صلاحيات إنشاء الجداول وتعديلها وإنشاء المشغلات، ثم استخدم حساب التشغيل الخاص بالدور. نموذج APP_DEBUG مضبوط على false؛ فعّل true على جهاز التطوير إذا أردت تجربة صفحة فحص التأسيس.

من backend أنشئ مجلدات التشغيل ثم طبّق الترحيلات المحددة فقط على القاعدتين الجديدتين. ملف SQL يعرّف بالفعل جدول users الطبي. الجلسات والكاش يستخدمان الملفات في النموذجين.

```powershell
foreach ($profile in 'local','cloud') {
    foreach ($part in 'app/private','app/public','framework/cache/data','framework/sessions','framework/views','framework/testing','logs') {
        New-Item -ItemType Directory -Force "storage/$profile/$part" | Out-Null
    }
    foreach ($file in '0001_01_01_000002_create_jobs_table.php','2026_12_12_000001_generate_employee_number.php','2026_12_13_000001_generate_record_numbers.php') {
        php artisan migrate --env=$profile --path="database/migrations/$file"
        if ($LASTEXITCODE -ne 0) { throw "Migration failed for $profile" }
    }
}
php artisan db:seed --class=StaffAccessSeeder --env=local
php artisan test
php artisan serve --env=local --host=127.0.0.1 --port=8000
```

في نافذة ثانية من backend شغّل خادم السحابة:

```powershell
php artisan serve --env=cloud --host=127.0.0.1 --port=8001
```

افتح /health لكل خادم من جهازك. لتهيئة أول مدير في نسخة فارغة أنشئ مركزًا تجريبيًا مفعّلًا في medical_local.medical_centers باسم تجريبي وتوقيت Asia/Aden وعملة YER. يُولّد المعرّف تلقائيًا بعد الترحيل. انسخ id ثم اتبع [دليل التشغيل](<../../دليل تشغيل الواجهات والسيرفرات.md>) لاختيار اسم مدير وكلمة مرور خاصين بجهازك.

لتجهيز الموبايل افتح PowerShell من جذر النسخة:

```powershell
Set-Location mobile
flutter pub get
flutter test
flutter devices
```

اتبع دليل التشغيل لتحديد عنوان المحاكي أو تحويل USB للهاتف. لأي تعديل، أنشئ فرعًا باسم المهمة. يحتاج رفع الفروع إلى صلاحية كتابة في مستودع الفريق.

## كيف تتحقق من اكتمال المخطط؟

في كل قاعدة ينشئ استيراد SQL عدد 55 جدولًا. بعد الترحيلات الثلاثة أعلاه يُتوقع وجود 60 جدولًا و94 مفتاحًا خارجيًا. اختُبر هذا التسلسل على قاعدتين فارغتين وطابقت النتيجة بنية قاعدتي التطوير في 14 ديسمبر 2026. [نتائج مقارنة المخطط](../10-testing/Test-Results.md)
