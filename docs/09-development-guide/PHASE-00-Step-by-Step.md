# الخطوة التالية في نظام حجز المواعيد الطبية

**المرحلة الحالية:** تأسيس المشروع `PHASE-00` · **تاريخ الفحص:** 9 ديسمبر 2026

**ابدأ من الخطوة 3 إذا كنت على جهاز المشروع نفسه.** أُنجزت الخطوتان 1 و2 أدناه. الاختبار العملي التالي هو أن تطلب من Laravel قراءة اسم قاعدة **MySQL تجريبية** وإصدار خادمها. لديك بالفعل تأكيد تشغيل Laravel وFlutter وإنشاء SQLite.

## 1. حدّد نسخة المشروع التي تعمل عليها

افتح PowerShell في Windows. يمكنك إعادة فحص المسارات بهذه الأوامر.

```powershell
Set-Location -LiteralPath 'D:\project_full\Medical-Appointment-System'
Test-Path -LiteralPath '.\backend\artisan'
Test-Path -LiteralPath '.\mobile\pubspec.yaml'
Test-Path -LiteralPath '.\backend\database\database.sqlite'
```

**النتيجة على الجهاز:** الملفات الثلاثة موجودة. جذر Flutter المستخدم هنا هو `mobile`. استجاب أمر الإصدار في `backend` بـ`Laravel Framework 12.76.0`. إصدار PHP لسطر الأوامر هو `8.2.12`، وامتدادا `pdo_mysql` و`pdo_sqlite` محمّلان.

## 2. تتبّع حجزًا واحدًا من التصميم إلى الملفات

تبدأ خطة التسليم بمراجعة مسار حجز واحد. تتبّع حجز مريض لنفسه أو لمستفيد مفوّض عبر الصفوف التالية. قورنت العلاقات بقاموس المشروع وبأسماء جداول SQLite وملفات migrations الموجودة. اقتصر فحص SQLite على بيانات المخطط. [خطة التسليم](../الملفات%20الكامله/03-delivery-plan.docx) · [قاموس البيانات](../04-database/Data-Dictionary.md)

| عند هذه الخطوة | ما تبحث عنه في التصميم | نتيجة المطابقة مع نسخة التطوير |
| --- | --- | --- |
| يختار صاحب الحساب المستفيد | يربط `patient_accounts` بين الحساب والمريض. ويحفظ الحجز `booked_by` و`patient_id` كلًّا على حدة. | يوجد `users` الخاص بالقالب. يستخدم ملف ترحيله `id()` وحقل `name`، بينما يصف القاموس معرّف UUID و`full_name` و`phone`. جدولا المرضى والتفويض غير موجودين في SQLite المفحوصة. |
| يختار الخدمة والوردية | يحتفظ `appointments` بمراجع الخدمة والوردية والسعر وإصدار السياسة، وبقيمة `agreed_price`. | العلاقة موصوفة في التصميم. جدول المواعيد والجداول المرجعية لهذه الخطوة غير موجودة في SQLite. |
| يحصل على تخصيص | يربط `capacity_allocations` الحوض بالحجز ويحفظ `ownership_version`. تحدد ملكية السعة من يحق له التخصيص. | جدول التخصيص وسجل الملكية غير موجودين. اختبار طلبين على آخر مقعد باقٍ عند تنفيذ السعة. [قرار الملكية](../07-synchronization/Capacity-Ownership.md) |
| يُراجع التحويل | يرتبط الالتزام بالحجز. وقد تُسجَّل دفعة قبل ربطها بالتزام. يظل اعتماد الدفع مستقلًا عن تأكيد الموعد في `FLOW-X04`. | جداول الالتزام والدفع والإيصال غير موجودة. لم تُجرَ حركة مالية. |
| يصل المريض ثم تبدأ الزيارة | في `FLOW-M07` تصف المراجع `attendance_records.appointment_id` بأنه مفتاح خارجي وفريد. يرتبط إدراج الطابور بالحضور، وتربط الزيارة بالحجز. | جداول الحضور والطابور والزيارة غير موجودة. تظل مطابقة قيد الحضور الفعلي معلّقة تحت `MOD-08` و`UGR-014`. |

**حصيلة المراجعة:** ظهرت تسعة جداول تخص Laravel وترحيلاته، إضافة إلى جدول SQLite الداخلي `sqlite_sequence`. يحتوي مجلد `backend/database/migrations` على ثلاثة ملفات تخص القالب. تسجّل هذه المقارنة نقطة البداية لأي ترحيل لاحق. الحقول المقترحة في القاموس، ومنها بعض تفاصيل إصدارات السياسات، تحتفظ بصفتها المقترحة. [سياسات البيانات](../04-database/Database-Policies.md) · [سجل الفجوات](../02-system-analysis/Gap-Register.md)

## 3. حدّد خادم MySQL التجريبي

1. ابحث عن اسم قاعدة اختبار مخصصة للمشروع، وعنوان خادمها، والمنفذ، وحساب لديه صلاحية قراءة معلوماتها. أدخل كلمة المرور في جهازك عند ظهور نافذة الاعتماد.
2. إذا كانت الخدمة الوحيدة التي تعرفها هي زر **MySQL** في XAMPP، فالمحرّك المرفق بهذه النسخة من XAMPP عرّف نفسه بأنه **MariaDB 10.4.32**. هذا الفحص يخص البرنامج المثبت، ولا يحدد محرّك أي خادم آخر.
3. إذا لم تتوفر قاعدة MySQL تجريبية بعد، فالعمل التالي هو **توفير قاعدة اختبار مستقلة على خادم MySQL** والحصول على بيانات اتصالها. اترك نتيجة الاتصال «بانتظار بيئة الاختبار». تظل SQLite الحالية مرجع التهيئة القابل للتشغيل.

**علامة الجاهزية للخطوة 4:** تعرف اسم قاعدة الاختبار وعنوانها ومنفذها، ويمكنك تمييزها عن قواعد تشغيل المركز. يعتمد تصميم المشروع MySQL محليًا وسحابيًا. [تصميم النشر](../11-deployment/Deployment-Architecture.md)

## 4. اختبر الاتصال من Laravel للقراءة فقط

افتح **نافذة PowerShell جديدة** وانسخ الكتلة التالية. ستطلب عنوان الخادم والمنفذ واسم قاعدة الاختبار ثم بيانات حسابها. يفتح Laravel اتصالًا مؤقتًا للقراءة ويعرض ثلاثة حقول فقط. ويظل بإمكانك تشغيل مشروعك بإعداد SQLite الحالي بعد إغلاق النافذة.

```powershell
Set-Location -LiteralPath 'D:\project_full\Medical-Appointment-System\backend'
$testServer = Read-Host 'MySQL test server (host name or IPv4 address)'
$testPort = Read-Host 'MySQL test port'
$testDatabase = Read-Host 'Exact name of the test database'
if (!$testServer -or !$testDatabase -or $testPort -notmatch '^[0-9]+$') {
    throw 'Enter the test host, port and database name.'
}
$testLogin = Get-Credential -Message 'Enter the MySQL test account'
if (!$testLogin) { throw 'No test account entered.' }
try {
    $env:PHASE00_TEST_DB = @{
        driver = 'mysql'
        host = $testServer
        port = $testPort
        database = $testDatabase
        username = $testLogin.UserName
        password = $testLogin.GetNetworkCredential().Password
    } | ConvertTo-Json -Compress
    @'
<?php
require 'vendor/autoload.php';
try {
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $config = json_decode(getenv('PHASE00_TEST_DB'), true, 512, JSON_THROW_ON_ERROR);
    $connection = $app['db']->build($config);
    $result = $connection->selectOne('SELECT DATABASE() AS test_db, VERSION() AS server_version, @@version_comment AS engine');
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $error) {
    $cause = $error->getPrevious() ?: $error;
    $code = $cause->errorInfo[1] ?? $cause->getCode();
    fwrite(STDERR, 'Database check failed. Error code: ' . $code . PHP_EOL);
    exit(1);
}
'@ | php
    if ($LASTEXITCODE -ne 0) { throw 'Laravel could not inspect the test database.' }
} finally {
    Remove-Item Env:PHASE00_TEST_DB -ErrorAction SilentlyContinue
    Remove-Variable testLogin -ErrorAction SilentlyContinue
}
```

**كيف تعرف النتيجة؟** طابق `test_db` مع اسم قاعدة الاختبار، واقرأ `server_version` و`engine`. إذا ظهر الاسم المقصود وهوية خادم MySQL، سجّل «نجح اتصال القراءة» مع التاريخ والإصدار. إذا ظهر `MariaDB` فسجّل المحرّك الفعلي واترك بند MySQL مفتوحًا. يكفي تسجيل النتيجة والنسخة.

| ما ظهر لك | ماذا تفعل؟ |
| --- | --- |
| تعذر الوصول إلى الخادم، مثل `2002` أو `2003` | راجع تشغيل خدمة الاختبار وعنوانها والمنفذ. أعد اختبار القراءة بعد تصحيح الاتصال. |
| رفض حساب الاتصال، مثل `1045` | تحقق من حساب الاختبار وكلمة مروره وصلاحياته. |
| قاعدة غير معروفة، مثل `1049` | طابق اسم القاعدة مع الاسم الذي أُنشئ على خادم الاختبار. |

## 5. أكمل فحوص التأسيس بالترتيب وسجّل الدليل

تحدّد خطة التنفيذ خمسة اختبارات للمرحلة. نتائج الجدول أدناه تخص **9 ديسمبر 2026**. حدّث النتيجة عند تنفيذ كل تجربة واحفظها في [سجل نتائج الاختبار](../10-testing/Test-Results.md). [خطة التنفيذ، قسم PHASE-00](../الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/Medical_Appointment_Implementation_Plan.docx)

| الاختبار | الإجراء الذي يثبت الإنجاز | الحالة الحالية |
| --- | --- | --- |
| 01 · تشغيل Laravel وFlutter | افتح خادم التطوير من `backend` والتطبيق من `mobile`. احتفظ باسم الجهاز ونتيجة بدء التطبيق عند إعادة التجربة. | نجح التشغيل المستقل بحسب إفادة صاحب المشروع. |
| 02 · MySQL والترحيلات التجريبية | نفّذ اختبار القراءة في الخطوة 4. بعد تخصيص قاعدة تجريبية فارغة والتأكد من هويتها، يُختبر تشغيل ترحيلات القالب فيها وتُسجّل حالتها. | امتداد PHP متاح. الاتصال الفعلي بقاعدة MySQL والترحيلات عليها معلّقان. |
| 03 · طلب من Flutter إلى Laravel | شغّل Laravel، ثم نفّذ طلب الفحص **من داخل تطبيق Flutter** إلى عنوان خادم الاختبار القابل للوصول من الجهاز. سجّل الجهاز والمسار ورمز الاستجابة. | `/up` معرّف في قالب Laravel. لا توجد نتيجة موثقة لطلب صادر من Flutter. فتح الصفحة في متصفح الحاسوب يختبر الخادم فقط. |
| 04 · الحدث والتغيير وحماية الإعدادات | عند تجهيز أساس الأحداث، تحقّق في قاعدة اختبار من حفظ التغيير وحدثه في معاملة واحدة، ومن تراجعهما معًا عند الفشل. سجّل نتيجة فحص Git للأسرار بصورة مستقلة. | تحققنا أن `backend/.env` وملف SQLite متجاهَلان وغير متتبَّعين حاليًا. اختبار المعاملة والفحص الأشمل للأسرار معلّقان. |
| 05 · اتصال المحلي بالسحابة | عند توفر بيئتي الاختبار، أرسل فحصًا من المحلي إلى السحابة وسجّل النتيجة. إذا تعذّر، دوّن بيئة الاختبار الناقصة أو خطأ الاتصال. | لا توجد نتيجة اتصال موثقة بين بيئتين. |

**صيغة تسجيل تجربة واحدة:** تاريخ التجربة، رقم الاختبار، البيئة، الإجراء، النتيجة الفعلية، وموضع الدليل. يبقى المشروع في `PHASE-00` حتى تُراجع نتائج التأسيس وشرط الانتقال الوارد في الخطة. [سجل التقدم](Development-Progress.md)
