# README · المخطط المشترك وترتيب الاعتماد

مرجع التأسيس الحالي هو [دليل المطور](../../docs/09-development-guide/Fresh-Clone.md). استخدم database-v1.php من deployment/scripts للفحص ثم التأسيس الصريح في بيئة تطوير فارغة فقط. تعليمات الاستيراد القديمة أدناه تاريخية. لا تشغل الترحيلات العامة أو تسوِّ سجلًا قائمًا.

## تنبيه القراءة الحالي · 17 ديسمبر 2026

هذه الصفحة تحتفظ بسرد تأسيس تاريخي. أوامر الإنشاء والاستيراد فيه مخصصة لقاعدة جديدة معزولة، ولا تُطبق على medical_local أو medical_cloud القائمتين. لم تُشغّل أوامر تغيير أثناء المراجعة.

الملفان `Local/medical_local_schema_v1.sql` و`Cloud/medical_cloud_schema_v1.sql` يمثلان baseline من 55 جدول أعمال. التشغيل يحوي 61 جدولًا بعد الإضافات التقنية والترحيلات. جميع أسماء أعمدة وجداول وعلاقات baseline المفحوصة موجودة؛ default UUID والترقيم والرموز تستند إلى تغييرات لاحقة. لا يعني ذلك التطابق الحرفي أو اكتمال فحص triggers/views. [نتيجة المراجعة](../../docs/09-development-guide/Architecture-Review.md).

المصدر المثبّت هو database/medical_appointment_system_v1_corrected.sql مع baseline-v1.json والترحيلات الأربعة اللاحقة. نسختا Local وCloud مشتقتان ولا تعدلان منفردتين. سجلات التأسيس السابقة أدناه للتاريخ، ولا تعاد خطواتها على التشغيل.

Status: Draft

## Purpose

يستهدف التصميم تعريفات ترحيل واحدة للمحلي والسحابة. تحدد ملكية العملية حق الكتابة على كل طرف، مع تتبع الإصدار عند انتقال ملكية السعة.

## Content

### قراءة خطة التنفيذ

| المرحلة | المجموعات الواردة في الخطة | الاعتمادية |
| --- | --- | --- |
| `00` | الأُسس التقنية و`sync_events` و`audit_logs` | إثبات الاتصال وحفظ التغيير وحدثه معًا. |
| `01–02` | الهوية والبيانات المرجعية والسياسات ثم المرضى والأطباء والخدمات | مرجع المستفيد والخدمة والسعر قبل الحجز. |
| `03–04` | الورديات والأحواض والملكية ثم المواعيد والتخصيص والمالية | يحتاج `capacity_allocations.appointment_id` إلى وجود مرجع الحجز. |
| `05–06` | الحضور والطوابير والزيارات | تستند إلى موعد مؤهل وحضور محدد. |
| `07–08` | الإشعارات والتقارير والمزامنة ونقل الملكية | قراءة أحداث العمليات واختبار المصالحة. |

### مطابقة النسخة الأولية

تحتوي نسخة التهيئة على ملفات ترحيل القالب للمستخدمين والتخزين المؤقت والمهام. تظل مطابقة مفاتيح جداول الأعمال وإصداراتها مع نسخة MySQL لاحقة بندًا مفتوحًا. يوضح دليل التأسيس كيف تُسجل نتيجة الفحص.

## References

[خطة الترتيب](../../docs/09-development-guide/Implementation-Order.md) · [مراجعة المخطط الحالي](../../docs/09-development-guide/PHASE-00-Step-by-Step.md) · [الكتابة والمزامنة](../../docs/03-architecture/Data-Ownership.md) · [فهرس البيانات](../README.md)

## Revision History

10 ديسمبر 2026 · تعبئة الدليل وفق مراجع المشروع وحالة التأسيس.
سنبدأ الآن بتنفيذ **مرحلة تأسيس بيئة التشغيل الهجينة محليًا (Hybrid Development Environment)**، خطوة بخطوة، بحيث نستطيع تطوير النظام واختباره دون الحاجة إلى استضافة سحابية.

سنقسم العمل إلى خمس مراحل، ولن نبدأ ببرمجة الوحدات قبل التحقق من البيئة.

1. إنشاء قاعدتي البيانات Local وCloud.
    
2. التحقق من سلامة وتطابق القاعدتين.
    
3. تهيئة بيئتي تشغيل Laravel.
    
4. فصل موارد وإعدادات السيرفرين.
    
5. اختبار الاتصال والاستقلالية والتواصل بين السيرفرين.
    

# **المرحلة الأولى: تجهيز قاعدتي البيانات**

## **1. البنية المستهدفة**

سنستخدم محرك MariaDB واحدًا، لكن بداخله قاعدتا بيانات مستقلتان، ولكل سيرفر اتصال خاص بقاعدته.

## **2. تحميل ملفات قواعد البيانات**

جهزت لك نسختين كاملتين من ملف SQL المصحح، وعدلت اسم قاعدة البيانات في كل نسخة فقط، وتحققت من المحافظة على جميع الجداول والعلاقات والتريجرات والتقارير.

**medical****_****local****_****schema****_****v1.sql**

قاعدة بيانات الخادم المحلي55 Tables · 49 Triggers · 7 Views

تحميل ملف قاعدة البيانات المحلية⁠

**medical****_****cloud****_****schema****_****v1.sql**

قاعدة بيانات محاكي الخادم السحابي55 Tables · 49 Triggers · 7 Views

تحميل ملف قاعدة البيانات السحابية⁠

الملفان ينشئان البنية نفسها، ولكنهما لا ينقلان البيانات الموجودة في القاعدة القديمة ولا يقومان بالمزامنة تلقائيًا.

## **3. ترتيب ملفات مجلد database**

داخل مشروعك، أنشئ المجلدات التالية واحفظ الملفات في أماكنها:

**Medical-Appointment-System/**

backend/

mobile/

**database/**

schema/

medical_appointment_system_v1_corrected.sql

البنية المرجعية المشتركة

local/

medical_local_schema_v1.sql

cloud/

medical_cloud_schema_v1.sql

tests/

seeds/

docs/

design/

deployment/

|المجلد|المسؤولية|
|---|---|
|`schema`|البنية المرجعية المشتركة|
|`local`|ملفات تهيئة قاعدة الخادم المحلي|
|`cloud`|ملفات تهيئة قاعدة الخادم السحابي|
|`tests`|اختبارات سلامة قاعدة البيانات|
|`seeds`|البيانات الأولية والتجريبية|

مستقبلًا، عند تعديل البنية، يجب المحافظة على توافق النسختين وعدم تطويرهما بصورة عشوائية ومستقلة.

## **4. إنشاء قاعدة البيانات المحلية**

اتبع الخطوات التالية:

1. افتح XAMPP Control Panel.
    
2. شغّل Apache وMySQL.
    
3. افتح [phpMyAdmin](http://localhost/phpmyadmin/?utm_source=chatgpt.com).
    
4. تأكد من عدم وجود قاعدة باسم `medical_local`.
    
5. اضغط على تبويب Import (استيراد).
    
6. اختر ملف `medical_local_schema_v1.sql`.
    
7. تأكد من اختيار تنسيق SQL وترميز UTF-8.
    
8. اضغط Import.
    

سيقوم الملف بإنشاء قاعدة البيانات والجداول وبقية العناصر تلقائيًا.

لا تحتاج إلى إنشاء القاعدة يدويًا.

## **5. إنشاء قاعدة بيانات محاكي السحابة**

كرر الخطوات السابقة، ولكن اختر الملف:

`medical_cloud_schema_v1.sql`

بعد نجاح الاستيراد، ستظهر لديك قواعد البيانات التالية:

**medical****_****appointment****_****system**

قاعدة البيانات الأصلية — نحتفظ بها احتياطيًا مؤقتًا

**medical****_****local**

قاعدة الخادم المحلي الفعلية في بيئة التطوير

**medical****_****cloud**

قاعدة الخادم السحابي المحاكى محليًا

اخترت الاحتفاظ بالقاعدة القديمة مؤقتًا لتجنب فقدان أي عمل سابق. لن تدخل ضمن تشغيل النظام الجديد.

# **المرحلة الثانية: التحقق من القاعدتين**

بعد استيراد الملفين، افتح تبويب SQL ونفذ الاستعلام التالي:

```
SELECT
    TABLE_SCHEMA AS database_name,
    SUM(TABLE_TYPE = 'BASE TABLE') AS total_tables,
    SUM(TABLE_TYPE = 'VIEW') AS total_views
FROM information_schema.TABLES
WHERE TABLE_SCHEMA IN (
    'medical_local',
    'medical_cloud'
)
GROUP BY TABLE_SCHEMA;
```

النتيجة المتوقعة:

|database_name|total_tables|total_views|
|---|---|---|
|medical_local|55|7|
|medical_cloud|55|7|

ثم نفذ استعلام التحقق من القيود:

```
SELECT
    TABLE_SCHEMA AS database_name,
    CONSTRAINT_TYPE AS constraint_type,
    COUNT(*) AS total
FROM information_schema.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA IN (
    'medical_local',
    'medical_cloud'
)
GROUP BY TABLE_SCHEMA, CONSTRAINT_TYPE;
```

ثم استعلام التحقق من التريجرات:

```
SELECT
    TRIGGER_SCHEMA AS database_name,
    COUNT(*) AS total_triggers
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA IN (
    'medical_local',
    'medical_cloud'
)
GROUP BY TRIGGER_SCHEMA;
```

## **النتائج المستهدفة**

|العنصر|Local|Cloud|
|---|---|---|
|Tables|55|55|
|Primary Keys|55|55|
|Foreign Keys|94|94|
|Unique Constraints|43|43|
|Check Constraints|77|77|
|Indexes|182|182|
|Triggers|49|49|
|Views|7|7|

هذه الأعداد هي نتائج التحقق الهيكلي المستهدفة، وليست إثباتًا على سلامة جميع قواعد العمل وظيفيًا.

# **المرحلة الثالثة: ما سننفذه بعد نجاح الاستيراد**

سنهيئ مشروع Laravel الحالي ليعمل بإعدادين مستقلين.

|الإعداد|Local Server|Cloud Server|
|---|---|---|
|ملف البيئة المقترح|`.env.local`|`.env.cloud`|
|SERVER_ROLE|`LOCAL`|`CLOUD`|
|DB_CONNECTION|`mysql`|`mysql`|
|DB_HOST|`127.0.0.1`|`127.0.0.1`|
|DB_PORT|`3306`|`3306`|
|DB_DATABASE|`medical_local`|`medical_cloud`|
|HTTP Port|`8000`|`8001`|
|Cache|مستقل|مستقل|
|Sessions|مستقلة|مستقلة|
|Storage|مستقل|مستقل|
|Queue|مستقلة|مستقلة|

وسنختبر تشغيل السيرفرين في الوقت نفسه، وإيقاف أحدهما دون إيقاف الآخر.

كذلك سنحتاج إلى تهيئة متغير اتصال MariaDB المسمى `@app_server` لكل سيرفر، لأن بعض التريجرات في تصميم قاعدة البيانات تعتمد عليه للتحقق من ملكية العمليات. مجرد إضافة `SERVER_ROLE` إلى ملف البيئة لا يكفي.

## **قائمة تنفيذ المرحلة الحالية**

### **Database Environment Setup**

### **0****/****8**

تحميل ملف قاعدة البيانات المحلية

تحميل ملف قاعدة البيانات السحابية

ترتيب الملفات داخل مجلد database

استيراد medical_local

استيراد medical_cloud

التحقق من الجداول والـ Views

التحقق من المفاتيح والقيود

التحقق من التريجرات

**المطلوب الآن:** إنشاء القاعدتين وتنفيذ استعلامات التحقق الثلاثة وإرسال نتائجها. بعدها نبدأ عمليًا بتهيئة بيئتي Laravel وتشغيل السيرفرين.

تحققت من محتويات الملفين برمجيًا، لكن لم أنفذ استيرادهما على خادمك. لذلك سنؤجل تعديل إعدادات Laravel إلى حين التأكد من نجاح هذه المرحلة.
ممتاز، بما أنك انتهيت من إنشاء قاعدتي البيانات `medical_local` و`medical_cloud` والتحقق من الجداول والعلاقات والقيود والتريجرات، فقد انتهينا من مرحلة **التهيئة الهيكلية لقواعد البيانات (Database Schema Setup)**.

ننتقل الآن إلى مرحلة **تهيئة البنية التحتية للتطبيق (Application Infrastructure Setup)**، والتي سنجعل فيها مشروع Laravel يعمل كسيرفرين مستقلين، كل واحد منهما مرتبط بقاعدة البيانات الخاصة به، دون تكرار الكود المصدري.

# **1. موقعنا في خطة تنفيذ المشروع**

Project Initialization

تهيئة المشروع والمجلدات والتقنيات

Project Documentation

إعداد الوثائق والمعمارية

Database Schema Setup

إنشاء قاعدتي البيانات والتحقق الهيكلي

Application Infrastructure

تهيئة بيئتي Laravel والاتصالات

الآن

Database Integrity Testing

اختبار القيود والتريجرات وقواعد البيانات وظيفيًا

Core Foundation

تهيئة الطبقات والخدمات المشتركة للوحدات

Module Implementation

تنفيذ الوحدات الـ16 وفق اعتمادياتها

System Integration

ربط Flutter ولوحة الموظفين والمزامنة

System Testing

اختبارات النظام المتكاملة والانقطاع والاستعادة

# **2. ما الذي نريد الوصول إليه في هذه المرحلة؟**

سنحتاج إلى إعداد الاتصال بقواعد البيانات، وتحديد هوية كل سيرفر، وفصل الجلسات والتخزين والذاكرة المؤقتة، ثم التحقق من استقلال كل سيرفر عن الآخر.

# **3. الخطوة الأولى: التحقق من بيئة Laravel**

افتح مشروعك في VS Code، ثم افتح Terminal وانتقل إلى مجلد `backend`:

```
cd backend
```

نفذ الأوامر التالية:

```
php -v
php artisan --version
composer --version
php -m
```

تأكد من وجود الإضافات التالية ضمن نتيجة الأمر الأخير:

- `PDO`
    
- `pdo_mysql`
    
- `mbstring`
    
- `openssl`
    
- `fileinfo`
    

وجود `pdo_mysql` ضروري حتى يتمكن Laravel من الاتصال بقاعدة بيانات MariaDB.

# **4. الخطوة الثانية: إعداد ملفات البيئة**

داخل مجلد `backend` ستجد ملف `.env` الذي استخدمناه سابقًا لتشغيل Laravel مع SQLite.

أنشئ نسختين منه بالأسماء التالية:

**backend/**

app/

bootstrap/

config/

database/

public/

resources/

routes/

storage/

tests/

.env

.env.example

.env.local

إعدادات الخادم المحلي

جديد

.env.cloud

إعدادات محاكي السحابة

جديد

artisan

composer.json

يدعم Laravel تحميل ملفات بيئة مختلفة باستخدام الخيار `--env` عند تشغيل أوامر Artisan.

Laravel PHP 13.x+1

## **إعداد ملف** `.env.local`

عدّل المتغيرات التالية في النسخة الأولى، مع إبقاء باقي المتغيرات الموجودة:

```
APP_NAME="Medical Local Server"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

SERVER_ROLE=LOCAL
SERVER_ID=local-01
PEER_SERVER_URL=http://127.0.0.1:8001

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medical_local
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=array
SESSION_COOKIE=medical_local_session

CACHE_STORE=array
CACHE_DRIVER=array
CACHE_PREFIX=medical_local_

QUEUE_CONNECTION=sync
```

## **إعداد ملف** `.env.cloud`

عدّل المتغيرات التالية في النسخة الثانية:

```
APP_NAME="Medical Cloud Simulator"
APP_ENV=cloud
APP_DEBUG=true
APP_URL=http://127.0.0.1:8001

SERVER_ROLE=CLOUD
SERVER_ID=cloud-01
PEER_SERVER_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medical_cloud
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=array
SESSION_COOKIE=medical_cloud_session

CACHE_STORE=array
CACHE_DRIVER=array
CACHE_PREFIX=medical_cloud_

QUEUE_CONNECTION=sync
```

**ملاحظات مهمة:**

- احتفظ بقيمة `APP_KEY` الموجودة عند نسخ الملف.
    
- إعدادات `root` وكلمة المرور الفارغة تفترض إعداد XAMPP الافتراضي، وهي مؤقتة للتطوير فقط. سننشئ مستخدم قاعدة بيانات مستقلًا لكل سيرفر لاحقًا.
    
- احذف أو علّق `DB_URL` إذا كانت تحتوي على اتصال سابق.
    
- اخترت `array` للجلسات والـ Cache و`sync` للطوابير مؤقتًا حتى نختبر الاتصال دون الحاجة إلى إنشاء جداول Laravel الإضافية. هذه ليست الإعدادات التشغيلية النهائية.
    
- متغيرات `SERVER_ROLE` و`SERVER_ID` و`PEER_SERVER_URL` إعدادات خاصة بمشروعنا، وسنربطها بالكود في الخطوة التالية.
    

# **5. فهم الفرق بين إعدادات السيرفرين**

|الإعداد|Local|Cloud|
|---|---|---|
|APP_ENV|local|cloud|
|SERVER_ROLE|LOCAL|CLOUD|
|SERVER_ID|local-01|cloud-01|
|HTTP Port|8000|8001|
|DB_DATABASE|medical_local|medical_cloud|
|Peer Server Port|8001|8000|
|Session Cookie|medical_local_session|medical_cloud_session|

لاحظ أن المنفذ `3306` خاص بمحرك قواعد البيانات، بينما المنفذان `8000` و`8001` خاصان بتشغيل تطبيق Laravel.

# **6. الخطوة الثالثة: تعريف إعدادات هوية السيرفر**

داخل مجلد:

```
backend/config/
```

أنشئ ملفًا جديدًا باسم:

```
server.php
```

وضع فيه الكود التالي:

```
<?php

return [

    'role' => env('SERVER_ROLE'),

    'id' => env('SERVER_ID'),

    'peer_url' => env('PEER_SERVER_URL'),

];
```

### **ما وظيفة هذا الملف؟**

يسمح لجميع وحدات النظام بمعرفة هوية السيرفر الذي تعمل عليه باستخدام:

```
config('server.role');
```

ومعرفة معرف السيرفر:

```
config('server.id');
```

ومعرفة عنوان السيرفر الآخر:

```
config('server.peer_url');
```

سنحتاج إلى هذه الإعدادات مستقبلًا في وحدات الحجز والسعة والمزامنة والتدقيق والصلاحيات.

# **7. الخطوة الرابعة: ربط هوية السيرفر بالتريجرات**

هذه خطوة أساسية في مشروعنا، لأن بعض التريجرات تعتمد على متغير جلسة MariaDB التالي:

```
@app_server
```

نريد أن تكون قيمته:

- `LOCAL` عند اتصال السيرفر المحلي.
    
- `CLOUD` عند اتصال محاكي السحابة.
    

افتح الملف:

```
backend/config/database.php
```

وابحث داخل مصفوفة `connections` عن الاتصال `mysql`.

ثم أضف الخيار التالي إلى مصفوفة `options` الموجودة، مع الاحتفاظ بالخيارات الأخرى:

```
PDO::MYSQL_ATTR_INIT_COMMAND =>
    env('SERVER_ROLE') === 'LOCAL'
        ? "SET @app_server = 'LOCAL', time_zone = '+00:00'"
        : (
            env('SERVER_ROLE') === 'CLOUD'
                ? "SET @app_server = 'CLOUD', time_zone = '+00:00'"
                : "SET @app_server = NULL, time_zone = '+00:00'"
        ),
```

وظيفة هذا الإعداد هي تهيئة هوية الاتصال عند إنشاء اتصال PDO بقاعدة البيانات، وكذلك ضبط المنطقة الزمنية للجلسة على UTC.

هذا المتغير يساعد التريجرات على التحقق من اتساق العمليات مع هوية السيرفر، لكنه ليس بديلًا عن المصادقة أو الصلاحيات أو بروتوكول نقل ملكية السعة.

# **8. الخطوة الخامسة: اختبار الاتصال قبل تشغيل السيرفرين**

نفذ أولًا:

```
php artisan config:clear
```

لا تستخدم `config:cache` حاليًا، لأننا نشغّل بيئتين من نفس مجلد Laravel، وقد يؤدي ملف إعدادات مخزن مشترك إلى تحميل إعدادات السيرفر الخطأ.

Laravel PHP 13.x+1

### **اختبار الخادم المحلي**

نفذ:

```
php artisan tinker --env=local
```

ثم داخل Tinker:

```
config('server.role');
```

```
DB::selectOne('SELECT DATABASE() AS db, @@version AS version, @app_server AS server_role');
```

النتيجة المتوقعة:

```
db: "medical_local"
version: "10.4.32-MariaDB"
server_role: "LOCAL"
```

ثم اخرج باستخدام:

```
exit
```

### **اختبار الخادم السحابي**

نفذ:

```
php artisan tinker --env=cloud
```

ثم:

```
config('server.role');
```

```
DB::selectOne('SELECT DATABASE() AS db, @@version AS version, @app_server AS server_role');
```

النتيجة المتوقعة:

```
db: "medical_cloud"
version: "10.4.32-MariaDB"
server_role: "CLOUD"
```

إذا حصلنا على هذه النتائج فهذا يؤكد أن كل بيئة تستطيع الاتصال بقاعدتها الصحيحة وأن متغير جلسة قاعدة البيانات مضبوط.

# **9. الخطوة السادسة: إنشاء مسار للتحقق من السيرفر**

افتح الملف:

```
backend/routes/web.php
```

وأضف الكود التالي:

```
\Illuminate\Support\Facades\Route::get(
    '/health',
    function () {

        abort_unless(
            app()->environment(['local', 'cloud'])
                && config('app.debug'),
            404
        );

        $database = \Illuminate\Support\Facades\DB::selectOne(
            'SELECT DATABASE() AS db,
                    @app_server AS server_role'
        );

        return response()->json([
            'status' => 'ok',
            'application' => config('app.name'),
            'environment' => app()->environment(),
            'server_role' => config('server.role'),
            'server_id' => config('server.id'),
            'database' => $database->db,
            'database_server_role' => $database->server_role,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
);
```

هذا المسار مؤقت لأغراض التطوير، وسنستخدمه للتأكد من أن السيرفر يعمل ويتصل بقاعدة البيانات المطلوبة.

# **10. الخطوة السابعة: تشغيل السيرفرين**

افتح نافذتي Terminal داخل مجلد `backend`.

**Terminal 1 — Local Server**

php artisan serve --env=local --host=127.0.0.1 --port=8000 --no-reload

INFO Server running on [[http://127.0.0.1:8000](http://127.0.0.1:8000?utm_source=chatgpt.com)]

**Terminal 2 — Cloud Simulator**

php artisan serve --env=cloud --host=127.0.0.1 --port=8001 --no-reload

INFO Server running on [[http://127.0.0.1:8001](http://127.0.0.1:8001?utm_source=chatgpt.com)]

استخدمت `--no-reload` لتقليل تداخل إعادة تحميل البيئة أثناء التشغيل. أعد تشغيل السيرفر يدويًا عند تعديل ملف البيئة.

إذا لم يدعم إصدار Laravel لديك هذا الخيار، يمكن التحقق من الخيارات المتاحة باستخدام:

```
php artisan serve --help
```

# **11. الخطوة الثامنة: اختبار السيرفرين من المتصفح**

**Local Server**

127.0.0.1:8000

اختبار

النتيجة المتوقعة

{  
"status": "ok",  
"application": "Medical Local Server",  
"environment": "local",  
"server_role": "LOCAL",  
"server_id": "local-01",  
"database": "medical_local",  
"database_server_role": "LOCAL"  
}

**Cloud Simulator**

127.0.0.1:8001

اختبار

النتيجة المتوقعة

{  
"status": "ok",  
"application": "Medical Cloud Simulator",  
"environment": "cloud",  
"server_role": "CLOUD",  
"server_id": "cloud-01",  
"database": "medical_cloud",  
"database_server_role": "CLOUD"  
}

تحقق خصوصًا من أن `database` و`database_server_role` مختلفان في السيرفرين.

ثم أوقف السيرفر السحابي باستخدام `Ctrl + C` في نافذته، وأعد فتح رابط السيرفر المحلي. يجب أن يستمر في العمل.

كرر الاختبار بالعكس.

# **12. ما لا يجب تنفيذه حاليًا**

لا تنفذ الأوامر التالية على قواعد بيانات المشروع:

```
php artisan migrate
php artisan migrate:fresh
php artisan migrate:refresh
php artisan db:wipe
```

لأننا أنشأنا الجداول مسبقًا باستخدام ملف SQL، وبعض هذه الأوامر قد يحذف الجداول أو يحاول إنشاء جداول موجودة بالفعل.

وتأكد أيضًا من وجود هذه الأسطر في `.gitignore` لمنع رفع إعدادات السيرفرين الحساسة إلى GitHub:

```
.env
.env.local
.env.cloud
```

# **13. قائمة التحقق من المرحلة الحالية**

### **Application Infrastructure Setup**

### **13****/****14**

نسبة الإنجاز: 93%

التحقق من PHP وLaravel وComposer

التحقق من إضافة pdo_mysql

إنشاء ملف .env.local

إنشاء ملف .env.cloud

إنشاء config/server.php

تهيئة @app_server داخل اتصال قاعدة البيانات

اختبار اتصال Local باستخدام Tinker

اختبار اتصال Cloud باستخدام Tinker

إنشاء Health Check

تشغيل السيرفر المحلي على 8000

تشغيل السيرفر السحابي على 8001

التحقق من هوية وقاعدة بيانات كل سيرفر

اختبار إيقاف كل سيرفر بصورة مستقلة

استبعاد ملفات البيئة من Git

# **14. ماذا سنعمل بعد هذه المرحلة؟**

بعد التأكد من تشغيل السيرفرين، سيكون ترتيب العمل كالتالي:

|المرحلة|المسؤولية|
|---|---|
|Infrastructure Isolation|فصل Storage وLogs وCache وSessions وQueues وصلاحيات قواعد البيانات|
|Database Integrity Testing|اختبار العلاقات والقيود والتريجرات عمليًا|
|Core Foundation|تهيئة المكونات المشتركة بين الوحدات|
|Module Structure|بناء هيكل مجلدات الوحدات والطبقات الأربع|
|Base Models|تهيئة UUID والتعامل مع الجداول|
|API Foundation|توحيد الاستجابات والأخطاء والتحقق|
|Audit Foundation|تأسيس تسجيل العمليات|
|Synchronization Foundation|تأسيس البنية المشتركة للمزامنة|
|MOD-01 Authentication|البدء بتنفيذ وحدة المصادقة|

**المطلوب منك الآن هو تنفيذ الخطوات من 3 إلى 13 فقط.** ثم أرسل نتيجة `/health` من السيرفرين.

لم أفحص ملفات Laravel الموجودة على جهازك مباشرة، لذلك قد تختلف بعض إعدادات `config/database.php` بحسب إصدار Laravel المثبت لديك. كذلك فإن إعدادات هذه المرحلة مخصصة لاختبار الاتصال الأولي، وليست فصلًا تشغيليًا كاملًا للموارد أو تنفيذًا للمزامنة بعد.
ظهور صفحة `404 Not Found` في كلا السيرفرين يعني أن Laravel يستقبل الطلبات، ولكن إما أن مسار `/health` غير مسجل، أو أن شرط التحقق الذي أضفناه سابقًا يمنع الوصول إليه.

تحديدًا، في الكود السابق أضفنا هذا الشرط:

```
abort_unless(
    app()->environment(['local', 'cloud'])
        && config('app.debug'),
    404
);
```

إذا لم يتم تحميل ملف البيئة الصحيح، أو كانت قيمة `APP_DEBUG=false`، فسوف يعرض Laravel صفحة 404 حتى لو كان المسار موجودًا.

سنحدد السبب أولًا، ثم نصلحه دون تغيير إعدادات قاعدة البيانات.

## **الخطوة الأولى: التحقق من تسجيل المسار**

افتح Terminal ثالثًا في VS Code، دون إغلاق السيرفرين، ونفذ:

```
cd /d D:\project_full\Medical-Appointment-System\backend
```

ثم نفذ:

```
php artisan route:list --path=health --env=local
```

النتيجة المطلوبة تشبه:

```
GET|HEAD    health    Closure
```

إذا ظهرت رسالة:

```
ERROR  Your application doesn't have any routes matching the given criteria.
```

فهذا يعني أن المسار غير مسجل.

## **الخطوة الثانية: إنشاء مسار اختبار بسيط**

افتح الملف:

`backend/routes/web.php`

أضف الكود التالي في نهاية الملف دون حذف المسارات السابقة:

```
\Illuminate\Support\Facades\Route::get('/health-test', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Laravel is running',
        'environment' => app()->environment(),
        'debug' => config('app.debug'),
        'server_role' => config('server.role'),
        'database' => config('database.connections.mysql.database'),
    ]);
});
```

هذا المسار مؤقت، ويهدف إلى تشخيص إعدادات البيئة دون الاتصال بقاعدة البيانات.

احفظ الملف باستخدام `Ctrl + S`.

## **الخطوة الثالثة: تنظيف الإعدادات المؤقتة**

أوقف السيرفرين باستخدام `Ctrl + C`، ثم نفذ:

```
php artisan config:clear
php artisan route:clear
```

لا تستخدم `config:cache` في بيئة التشغيل المشتركة حاليًا.

## **الخطوة الرابعة: التحقق من ملفات البيئة**

تأكد من وجود الملفات التالية داخل `backend`:

**backend/**

.env

.env.example

.env.local

.env.cloud

وتحقق من القيم التالية:

|المتغير|`.env.local`|`.env.cloud`|
|---|---|---|
|APP_ENV|local|cloud|
|APP_DEBUG|true|true|
|SERVER_ROLE|LOCAL|CLOUD|
|DB_CONNECTION|mysql|mysql|
|DB_DATABASE|medical_local|medical_cloud|

تأكد أيضًا من عدم وجود متغيرات مكررة داخل الملف نفسه.

وفق آلية Laravel، إذا لم يجد ملف البيئة المحدد، فقد يعود إلى استخدام ملف `.env` الافتراضي.

Laravel PHP 13.x+1

## **الخطوة الخامسة: إعادة تشغيل السيرفرين**

نفذ في Terminal الأول (CMD):

```
set APP_ENV=local
php artisan serve --env=local --host=127.0.0.1 --port=8000 --no-reload
```

وفي Terminal الثاني (CMD):

```
set APP_ENV=cloud
php artisan serve --env=cloud --host=127.0.0.1 --port=8001 --no-reload
```

أضفنا `set APP_ENV` لضمان تمرير هوية البيئة إلى عملية تشغيل السيرفر.

## **الخطوة السادسة: اختبار المسار الجديد**

**Local Server**

127.0.0.1:8000/health-test

اختبار

```
{
  "status": "ok",
  "message": "Laravel is running",
  "environment": "local",
  "debug": true,
  "server_role": "LOCAL",
  "database": "medical_local"
}
```

**Cloud Server**

127.0.0.1:8001/health-test

اختبار

```
{
  "status": "ok",
  "message": "Laravel is running",
  "environment": "cloud",
  "debug": true,
  "server_role": "CLOUD",
  "database": "medical_cloud"
}
```

## **الخطوة السابعة: تحديد السبب بناءً على النتيجة**

|النتيجة|تشخيص المشكلة|
|---|---|
|`/health-test` يعرض 404|مشكلة في تسجيل المسارات أو تحميل `web.php`|
|`server_role: null`|مشكلة في إعداد `config/server.php` أو تحميل البيئة|
|`database: sqlite`|لم يتم تحميل إعدادات الاتصال الجديدة بصورة صحيحة|
|`debug: false`|شرط الحماية السابق قد يمنع `/health`|
|السيرفران يعرضان البيئة نفسها|مشكلة في فصل ملفات البيئة|
|جميع القيم صحيحة|ننتقل إلى فحص الاتصال الفعلي بقاعدة البيانات ومسار `/health`|

**المطلوب منك الآن:** أرسل نتيجة أمر `route:list` ونتيجة صفحة `/health-test` من كلا السيرفرين.

لم نحدد السبب النهائي بعد، لأنني لم أطلع على ملفات Laravel الفعلية لديك. لكن بهذه الاختبارات سنعزل المشكلة بين نظام المسارات (Routing)، وتحميل البيئة (Environment Configuration)، والاتصال بقاعدة البيانات (Database Connection)، دون حذف أو تعديل أي جدول. وبعد انتهاء التشخيص سنحذف مسار `/health-test` المؤقت.
ممتاز، الآن نجحنا في إصلاح إعدادات هوية السيرفر، وتأكدنا أيضًا من أن كلا السيرفرين يتصل فعليًا بقاعدة البيانات المخصصة له. بقيت مشكلة واحدة في **تهيئة جلسة الاتصال بقاعدة البيانات (Database Session Initialization)**.

## **1. تحليل نتائج الاختبارات**

|العنصر|Local Server|Cloud Server|الحالة|
|---|---|---|---|
|SERVER_ROLE|LOCAL|CLOUD||
|Server ID|local-01|cloud-01||
|Peer URL|Port 8001|Port 8000||
|Laravel Config|LOCAL|CLOUD||
|اتصال قاعدة البيانات|medical_local|medical_cloud||
|`@app_server`|null|null||
|Timezone|SYSTEM|SYSTEM||

المطلوب أن تصبح قيمة `@app_server` هي `LOCAL` أو `CLOUD` حسب السيرفر، وأن تصبح المنطقة الزمنية لجلسة الاتصال `+00:00`.

المشكلة المحتملة الآن في إعدادات PDO داخل ملف `config/database.php`، وليس في ملفات البيئة أو قواعد البيانات نفسها.

## **2. إصلاح إعدادات اتصال PDO**

افتح الملف التالي في VS Code:

```
backend/config/database.php
```

ابحث باستخدام `Ctrl + F` عن:

```
'mysql' => [
```

داخل إعدادات `mysql` ستجد مصفوفة باسم `options`، تشبه هذه:

```
'options' => extension_loaded('pdo_mysql') ? array_filter([
    PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
]) : [],
```

استبدل مصفوفة `options` الخاصة باتصال `mysql` بالكود التالي، مع المحافظة على أي خيارات إضافية موجودة لديك:

```
'options' => extension_loaded('pdo_mysql') ? array_filter([

    PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),

    PDO::MYSQL_ATTR_INIT_COMMAND => match (env('SERVER_ROLE')) {

        'LOCAL' => "SET @app_server = 'LOCAL', time_zone = '+00:00'",

        'CLOUD' => "SET @app_server = 'CLOUD', time_zone = '+00:00'",

        default => "SET @app_server = NULL, time_zone = '+00:00'",

    },

]) : [],
```

صيغة `SET` تدعم تعيين متغيرات المستخدم ومتغيرات جلسة الاتصال في MariaDB.

MariaDB Documentation+1

### **أين يوضع الكود بالضبط؟**

هذا مثال على الشكل المتوقع لإعدادات اتصال `mysql` بعد التعديل:

```
'mysql' => [

    'driver' => 'mysql',
    'url' => env('DB_URL'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'laravel'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'unix_socket' => env('DB_SOCKET', ''),
    'charset' => env('DB_CHARSET', 'utf8mb4'),
    'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    'prefix' => '',
    'prefix_indexes' => true,
    'strict' => true,
    'engine' => null,

    'options' => extension_loaded('pdo_mysql') ? array_filter([

        PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),

        PDO::MYSQL_ATTR_INIT_COMMAND => match (env('SERVER_ROLE')) {

            'LOCAL' => "SET @app_server = 'LOCAL', time_zone = '+00:00'",

            'CLOUD' => "SET @app_server = 'CLOUD', time_zone = '+00:00'",

            default => "SET @app_server = NULL, time_zone = '+00:00'",

        },

    ]) : [],

],
```

لا تستبدل ملف `database.php` بالكامل، وإنما عدّل الجزء المطلوب فقط.

## **3. كيف يعمل هذا الإعداد داخل معمارية النظام؟**

عندما ينشئ Laravel اتصالًا جديدًا بقاعدة البيانات، ينفذ PDO أمر التهيئة تلقائيًا، وبذلك تستطيع التريجرات معرفة هوية السيرفر الذي ينفذ العملية.

هذا مهم بصورة خاصة لوحدات:

|الوحدة|سبب الحاجة إلى هوية السيرفر|
|---|---|
|MOD-05 Capacity|التحقق من ملكية السعة|
|MOD-06 Appointments|ضبط العمليات المرتبطة بالحجز والسعة|
|MOD-13 Synchronization|تمييز مصدر العمليات|
|MOD-15 Audit|تحديد السيرفر الذي نفذ العملية|

أما توحيد التوقيت على UTC فيساعد على اتساق التواريخ عند المزامنة والمقارنة بين الأحداث.

## **4. تنظيف الإعدادات والتحقق منها**

احفظ الملف، وأوقف السيرفرين، ثم نفذ في CMD:

```
php -l config\database.php
```

يجب أن تظهر رسالة تفيد بعدم وجود أخطاء نحوية.

ثم نفذ:

```
php artisan config:clear
```

**تحقق من تحميل خيارات PDO:**

```
php artisan tinker --env=local --execute="dump(config('database.default'), config('database.connections.mysql.options'));"
```

يجب أن تجد ضمن النتيجة أمر `SET` الذي أضفناه وقيمة `LOCAL`.

## **5. إعادة اختبار الاتصال الفعلي**

**اختبار Local Server**

php artisan tinker --env=local --execute="dump(DB::selectOne('SELECT DATABASE() AS db, @app_server AS server_role, @@session.time_zone AS timezone'));"

نسخ أمر الاختبار المحليالنتيجة المتوقعة

```
db: "medical_local"
server_role: "LOCAL"
timezone: "+00:00"
```

**اختبار Cloud Server**

php artisan tinker --env=cloud --execute="dump(DB::selectOne('SELECT DATABASE() AS db, @app_server AS server_role, @@session.time_zone AS timezone'));"

نسخ أمر الاختبار السحابيالنتيجة المتوقعة

```
db: "medical_cloud"
server_role: "CLOUD"
timezone: "+00:00"
```

## **6. نسبة إنجاز مرحلة Dual Server Setup**

### **Dual Server Setup**

# **64****%**

إنشاء قاعدتي البيانات

التحقق من الجداول والعلاقات والتريجرات

فصل ملفات البيئة

تشغيل السيرفرين

قراءة متغيرات البيئة

تسجيل إعدادات هوية السيرفر

التحقق من الاتصال الفعلي بقواعد البيانات

تهيئة @app_server

تهيئة توقيت UTC

اختبار Health Check الكامل

اختبار استقلالية السيرفرين

**المطلوب الآن:** تعديل `config/database.php` وتنفيذ اختباري الاتصال وإرسال نتائجهما.

لا نحتاج إلى تعديل التريجرات أو إعادة إنشاء قواعد البيانات. ولم أفحص محتوى ملف `database.php` الموجود لديك مباشرة، ولذلك إذا بقيت المشكلة، سنراجع مصفوفة الاتصال الفعلية.

كذلك فإن `@app_server` أداة للتحقق من اتساق العمليات، وليست وسيلة مصادقة أمنية بحد ذاتها. سنعالج فصل صلاحيات الاتصال عند الانتقال إلى مرحلة **Infrastructure Isolation**.

سؤالك مهم؛ لأننا قبل أن نعدل هيكل Laravel يجب أن نفهم لماذا نحتاج إلى هذا التعديل، وكيف سيؤثر على طريقة تطوير المشروع وتشغيله.

**نحن لا نقسم مشروع Laravel نفسه إلى مشروعين، وإنما نفصل موارد التشغيل الخاصة بكل سيرفر، مع الإبقاء على الكود المصدري مشتركًا.**

# **1. فهم هيكل Laravel الأصلي**

عندما أنشأنا مشروع Laravel، حصلنا على الهيكل التالي:

**backend/**

app/

الكود والمنطق البرمجي للنظام

bootstrap/

تهيئة التطبيق عند التشغيل

config/

إعدادات النظام

database/

Migrations وSeeders

public/

نقطة دخول الطلبات والملفات العامة

resources/

واجهات Blade ومواردها

routes/

مسارات Web وAPI

storage/

الملفات الناتجة أثناء تشغيل النظام

tests/

الاختبارات البرمجية

vendor/

مكتبات Laravel والحزم الخارجية

.env.local

.env.cloud

artisan

توجد داخل هذا الهيكل ثلاثة أنواع من الموارد:

|النوع|أمثلة|هل نحتاج إلى فصله؟|
|---|---|---|
|الكود المصدري|`app`, `routes`, `resources`|لا|
|إعدادات التشغيل|`.env.local`, `.env.cloud`|نعم|
|البيانات الناتجة أثناء التشغيل|قواعد البيانات، الملفات، السجلات، الجلسات|نعم|

لاحظ أن مجلد `storage` ليس المكان الذي نبرمج فيه وحدات النظام، وإنما المكان الذي يستخدمه Laravel لتخزين الملفات والبيانات الناتجة عن التشغيل.

# **2. كيف سيعمل Laravel مع سيرفرين؟**

في المشاريع العادية، يكون لدينا مشروع Laravel واحد وسيرفر واحد وقاعدة بيانات واحدة.

أما في مشروع نظام حجز المواعيد الطبية، فلدينا معمارية هجينة تتضمن سيرفرين، ولكننا قررنا استخدام كود مصدري واحد لتجنب تكرار البرمجة والصيانة.

مشروع Laravel واحد، وعمليتا تشغيل مستقلتان، ولكل منهما إعداداتها وبياناتها وموارد تخزينها.

عندما نبرمج وحدة المصادقة أو الحجز أو الأطباء أو المالية، سنكتب الكود مرة واحدة داخل `app`، ويستخدمه السيرفران بحسب مسؤولياتهما والصلاحيات التي سنحددها.

لن نكرر كتابة Controllers أو Models أو Services لكل سيرفر لمجرد أنه يعمل على منفذ مختلف.

# **3. ما المشكلة في استخدام Storage الأصلي؟**

افترض أننا تركنا مجلد `storage` الأصلي مشتركًا بين السيرفرين دون أي تعديل.

السيرفران سيستخدمان المجلد نفسه فعليًا؛ لأنهما يعملان من المشروع نفسه على الجهاز نفسه.

وهذا قد يؤدي إلى تداخل البيانات والملفات، كما أنه يجعل بعض اختبارات المزامنة غير واقعية.

## **مثال عملي من مشروعنا: رفع إيصال الدفع**

لنفترض أن المريض حجز موعدًا باستخدام تطبيق Flutter، ثم رفع صورة إيصال التحويل المالي.

### **الحالة الأولى: Storage مشترك**

تطبيق المريض يرفع الإيصال

Cloud Server

**storage/app/private/receipt.jpg**

مساحة تخزين مشتركة

Local Server

يستطيع الوصول إلى الملف مباشرة دون مزامنة

هنا قد تظن أن المزامنة تعمل، بينما السيرفر المحلي يقرأ الملف نفسه من القرص المشترك دون أن يتم نقله إليه أصلًا.

في الواقع، عندما ننشر النظام على سيرفرين حقيقيين منفصلين مستقبلًا، لن يستطيع السيرفر المحلي الوصول مباشرة إلى القرص الصلب الخاص بالسيرفر السحابي.

### **الحالة الثانية: Storage منفصل**

الإيصال يبقى في مساحة السيرفر السحابي، ويحتاج السيرفر المحلي إلى آلية تكامل للوصول إليه أو الحصول على نسخة منه.

بهذه الطريقة نستطيع اختبار سلوك النظام كما لو أن السيرفرين موجودان في مكانين مختلفين.

# **4. لماذا قسمنا المجلدات الداخلية أيضًا؟**

هيكل `storage` الأصلي يتضمن عدة موارد، وليس ملفات الإيصالات فقط.

|المجلد|استخدامه في مشروعنا|سبب الفصل|
|---|---|---|
|`app/private`|الإيصالات والمرفقات الخاصة|استقلال ملفات كل سيرفر|
|`app/public`|الصور والملفات العامة|استقلال الملفات العامة|
|`logs`|تسجيل الأخطاء والأحداث|معرفة مصدر الأخطاء|
|`framework/sessions`|جلسات المستخدمين|منع مشاركة الجلسات عند استخدام File Driver|
|`framework/cache`|البيانات المخزنة مؤقتًا|منع مشاركة Cache عند استخدام File Driver|
|`framework/views`|واجهات Blade المترجمة|استقلال ملفات التشغيل المؤقتة|
|`framework/testing`|موارد الاختبارات|منع تداخل الاختبارات|

## **مثال آخر: سجلات الأخطاء**

إذا حدث خطأ في مراجعة إيصال على السيرفر السحابي، وخطأ آخر في تسجيل حضور مريض على السيرفر المحلي، فإننا نريد معرفة الأخطاء التي حدثت في كل بيئة بصورة مستقلة.

**Local Log**

storage/local/logs/laravel.log

local.INFO

Patient checked in

local.ERROR

Queue operation failed

**Cloud Log**

storage/cloud/logs/laravel.log

cloud.INFO

Receipt uploaded

cloud.ERROR

Verification failed

هذه أمثلة توضيحية لسجلات قد ينتجها النظام مستقبلًا.

# **5. ماذا سيحدث لمجلد Laravel الأصلي؟**

لن نحذفه، ولن نغير وظيفته الأساسية.

سيصبح الهيكل المقترح كالتالي:

**storage/**

app/

أصلي

framework/

أصلي

logs/

أصلي

**local****/**

app/private/

app/public/

framework/cache/

framework/sessions/

framework/views/

framework/testing/

logs/

**cloud****/**

app/private/

app/public/

framework/cache/

framework/sessions/

framework/views/

framework/testing/

logs/

|حالة تشغيل Laravel|مجلد التخزين المستخدم|
|---|---|
|تشغيل البيئة المحلية `LOCAL`|`storage/local/`|
|تشغيل البيئة السحابية `CLOUD`|`storage/cloud/`|
|تشغيل البيئة الافتراضية دون `SERVER_ROLE` صالح|`storage/` الأصلي وفق الكود المقترح|

نحتفظ بالمجلد الأصلي للتوافق مع بيئة Laravel الافتراضية وبعض أدوات التطوير والاختبارات عند إعدادها لاستخدامه.

أما عند تشغيل السيرفر المحلي أو السحابي، فسيستخدم كل منهما مساره المخصص.

# **6. كيف سنكتب الكود مستقبلًا؟**

وهنا تكمن فائدة هذا التصميم.

لنفترض أننا نبرمج وظيفة رفع إيصال الدفع داخل وحدة المالية.

سنكتب الكود باستخدام Laravel بصورة طبيعية:

```
Storage::disk('local')->put(
    'receipts/receipt-001.jpg',
    $fileContent
);
```

لاحظ أننا لم نحدد اسم السيرفر داخل الكود، ولم نكتب مسارًا مختلفًا لكل سيرفر.

### **جرب كيفية اختيار مسار التخزين**

Local ServerCloud Server

**Finance Service**

نفس الكود البرمجي في السيرفرين

`Storage::disk('local')->put(...)`

**Laravel Filesystem Configuration**

SERVER_ROLE = CLOUD

**مسار حفظ الملف تلقائيًا**

backend/storage/cloud/app/private/receipts/receipt-001.jpg

المسار الفعلي يعتمد على إعداد Filesystem في Laravel ومسار التخزين الذي خصصناه عند التشغيل.

**ملاحظة:** كلمة `local` في `Storage::disk('local')` تعني قرص التخزين المحلي بالنسبة إلى تطبيق Laravel الجاري تشغيله، ولا تعني السيرفر المسمى Local Server.

حتى السيرفر السحابي يمكنه استخدام `disk('local')` لتخزين الملفات على قرصه الخاص.

# **7. هل توجد طرق أخرى لتنفيذ ذلك؟**

نعم، توجد أربعة خيارات يمكن استخدامها.

|المقارنة|Storage مشترك|Storage منفصل|نسختان من Laravel|Docker|
|---|---|---|---|---|
|الكود المصدري|واحد|واحد|نسختا تشغيل|يمكن أن يكون واحدًا|
|فصل الملفات|لا|منطقي|مستقل حسب الإعدادات|مستقل حسب الإعدادات|
|سهولة التطوير|عالية|عالية|متوسطة|متوسطة|
|استهلاك موارد الجهاز|منخفض|منخفض|أعلى قليلًا|أعلى عادةً|
|محاكاة السيرفرين|ضعيفة|جيدة|جيدة|أقوى|
|العزل الأمني|ضعيف|ضعيف|يعتمد على الصلاحيات|أقوى عند ضبطه|

بالنظر إلى إمكانيات جهازك وطبيعة المشروع الجامعي، أرى أن استخدام **مشروع Laravel واحد مع فصل موارد التشغيل** هو الخيار المتوازن حاليًا.

# **8. ماذا سيحدث عند النشر السحابي مستقبلًا؟**

عندما ننقل النظام إلى بيئة تشغيل حقيقية، يمكن نشر الكود المصدري نفسه في مكانين مختلفين.

في تلك الحالة سيكون لكل سيرفر نظام ملفات مستقل بصورة طبيعية، ويمكن استخدام مجلد `storage` الافتراضي الخاص بكل نسخة منشورة، أو الإبقاء على المسارات المخصصة حسب إعداد النشر.

لا نحتاج إلى إعادة كتابة منطق الوحدات.

# **9. الخلاصة المعمارية**

المبدأ الذي نطبقه يسمى **Shared Codebase, Isolated Runtime**، أي كود مصدري مشترك وموارد تشغيل منفصلة.

|المكون|مشترك أم منفصل؟|
|---|---|
|Laravel Source Code|مشترك|
|الوحدات الـ16|مشتركة|
|الطبقات المعمارية الأربع|مشتركة|
|Models|مشتركة|
|Controllers|مشتركة|
|Services|مشتركة|
|Routes|مشتركة، مع تقييد الوظائف بحسب دور السيرفر|
|ملفات البيئة|منفصلة|
|قواعد البيانات|منفصلة|
|Storage|منفصل منطقيًا|
|Logs|منفصلة|
|Sessions|ستُفصل|
|Cache|ستُفصل|
|Queue|ستُفصل|

**فصل Storage ليس شرطًا لكي يعمل Laravel، وإنما هو قرار معماري مقترح لتحسين محاكاة بيئة السيرفرين واختبار المزامنة بصورة صحيحة.**

كما أنه لا يمنع السيرفرين أمنيًا من الوصول إلى مجلدات بعضهما على Windows؛ لأنهما يعملان على الجهاز نفسه وبصلاحيات نظام التشغيل نفسها.

لا نحتاج إلى إنشاء مشروع Laravel جديد أو تقسيم مجلد `app` أو تكرار الوحدات. سنواصل تطوير المشروع الأصلي كما هو، مع تخصيص موارد التشغيل لكل سيرفر فقط.

ولن ننتقل إلى تنفيذ هذا التعديل قبل أن تتضح لك فكرته.![[download.svg]]
