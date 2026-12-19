# تشغيل نسخة جديدة من GitHub على Windows

تعليمات التنزيل تخص نسخة منشورة معتمدة. لا تفترض وجود تغييرات الفرع المحلي في main. تأكد من المرجع المتفق عليه مع الفريق قبل تجهيز البيئة.

ثبّت Python 3 وGit وPHP 8.2 مع امتدادات Laravel وPDO MySQL وComposer وFlutter وAndroid SDK وXAMPP/MariaDB. المرجع التجريبي للمخطط MariaDB 10.4.32. من PowerShell اختر مجلدًا للعمل ثم نفّذ:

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

## أول تجهيز في نسخة تطوير جديدة فقط

أبقِ PowerShell داخل backend. لا تنسخ ملفات البيئة فوق ملفات موجودة ولا تعِد توليد مفاتيحها. شغّل XAMPP MariaDB 10.4.32 على 127.0.0.1 والمنفذ 3306. اطلب من مسؤول التطوير قاعدتين فارغتين medical_local وmedical_cloud بترميز utf8mb4_unicode_ci، وحساب تأسيس مستقلًا لكل واحدة، بصلاحيات ALL على تلك القاعدة وحدها دون GRANT OPTION أو أدوار أو منح عامة. يجب تهريب الشرطة السفلية في نمط المنح حتى لا تطابق أسماء أخرى. لا تستخدم root. يحتفظ حساب التأسيس بصفة منفّذ المشغلات والعروض، فلا تحذفه أو تسحب صلاحياته اللازمة بعد التأسيس. لا تمنح حساب التطبيق صلاحيات بنيوية.

ضع بيانات حساب التأسيس مؤقتًا في ملف البيئة الخاص بالدور على جهازك، دون مشاركتها. تأكد من SERVER_ROLE وDB_DATABASE والتخزين الملفي للجلسات والكاش وQUEUE_CONNECTION=database. استخدم نافذة نظيفة بلا متغيرات اتصال موروثة ولا إعدادات Laravel مخزنة مؤقتًا. لا تستورد SQL يدويًا. لا تستخدم هذه الخطوات على نسخة مأهولة.

```powershell
foreach ($profile in 'local','cloud') {
    foreach ($part in 'app/private','app/public','framework/cache/data','framework/sessions','framework/views','framework/testing','logs') {
        New-Item -ItemType Directory -Force "storage/$profile/$part" | Out-Null
    }
}
php ../deployment/scripts/database-v1.php local
php ../deployment/scripts/database-v1.php cloud
```

الفحص الافتراضي للقراءة فقط. رسالة Empty or invisible database تتطلب تأكيد الفراغ والمنح من المسؤول. بعد التأكد من أن القاعدتين جديدتان وفارغتان نفّذ التالي من backend. عند أي فشل توقف وسجّل آخر خطوة. لا تعِد الاستيراد لمعالجة قاعدة جزئية.

```powershell
foreach ($profile in 'local','cloud') {
    php ../deployment/scripts/database-v1.php $profile setup
    if ($LASTEXITCODE -ne 0) { throw "Setup stopped for $profile" }
    php ../deployment/scripts/database-v1.php $profile
    if ($LASTEXITCODE -ne 0) { throw "Audit stopped for $profile" }
}
```

النجاح لكل دور هو V1 verified مع 122 تعريفًا وأربعة ترحيلات. أعد بيانات حساب التطبيق المحدود لكل ملف قبل تشغيل الخوادم والعمال. لن يستطيع حساب التشغيل بالضرورة إظهار المشغلات والعروض. عند الحاجة للمقارنة يستخدم المسؤول حساب الفحص المخوّل في عملية منفصلة. شغّل بذور الموظفين المحلية صراحة في النسخة الجديدة فقط. لا تنسخ الأدوار إلى CLOUD أو تنشئ حساب مريض افتراضيًا.

```powershell
php artisan db:seed --class=StaffAccessSeeder --env=local
if ($LASTEXITCODE -ne 0) { throw "Seed failed" }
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

## استقبال عمل الفريق وتطوير المخطط

1. افحص git status واحفظ عملك قبل دمج تحديثات الفريق وفق إجراء الفرع. راجع فرق الترحيلات وملف القفل وثبّت التبعيات من القفل عند تغيّره. لا تعِد خطوات التجهيز أو البذور أو المفاتيح.
2. قارن القاعدتين بفحص الدورين أعلاه مع مسؤول مخوّل. اكتملت DB-08 على جهاز المشروع فقط. أي جهاز آخر بسجل ثنائي يحتاج مراجعة مستقلة. لا تتراجع عبر دفعة التبني 0. لا تستخدم migrate العام أو rollback ولا تضف سجلات يدويًا.
3. لإنشاء تغيير معتمد استخدم php artisan make:migration باسم وصفي داخل backend. اكتب ترحيلًا واحدًا للدورين وراجع المالك والقيود والاستعادة. لا تعدّل V1 أو ترحيلًا مطبقًا. اختبر الترقية من V1 والبناء من الصفر في نسختين مؤقتتين. قارن SHOW CREATE النهائي والترتيب وSQL_MODE وDEFINER، واختبر نجاح التطبيق والتكرار.
4. يرفض فاحص V1 أي مجموعة ترحيلات جديدة. قبل دمج أول ترحيل لاحق يلزم إصدار بيان جديد مع دعم الإصدار الجديد في الفاحص وخطة ترقية مختبرة. لا تعِد توليد البصمات من قاعدة مجهولة. بعد اعتماد الترقية والنسخ الاحتياطي يطبّق المسؤول مسار الترحيل الجديد وحده على كل دور ويتحقق من السجل والتعريفات. لا يوجد تحديث تلقائي للقواعد القائمة.

[نتائج القبول](../10-testing/Test-Results.md) · [حدود V1 وخطة DB-08](Architecture-Review.md)
