# من وثيقة المشروع إلى زر يعمل على الهاتف

تحديث 17 ديسمبر 2026: يبقى هذا الدليل رحلة تعليمية للمشروع. بعد إعادة التنظيم صار التنسيق في Application والكتابة في Infrastructure داخل الوحدة المالكة. راجع [خريطة قبل/بعد ومسار الغرفة الفعلي](<docs/09-development-guide/Architecture-Review.md>) عند تتبّع الملف من الزر إلى قاعدة البيانات. شاشة Flutter منفصلة عن الشبكة، ولا يعني اتصال /up أن الدخول أو الحجز اكتمل.

دليل عملي للمبتدئ في مشروع حجز المواعيد الطبية · 13 ديسمبر 2026

افتح المشروع في المحرر والمتصفح بجانبه. سنمشي في الطريق الذي سلكه المشروع، ثم نتتبّع ثلاثة طلبات تعرفها من تجربتك: فتح فحص الخادم، حفظ غرفة، وظهور «خادم المركز متصل» في الهاتف. في النهاية ستكتب على الورق عقد API وتعرف أين تضع كل قطعة لو أردت تنفيذه. أوامر التشغيل والفحص في الدروس 1–6 تخص المشروع الحالي. كود الدرس 7 تمرين مستقل لفرع تعليمي.

## 1. قبل كتابة PHP: ماذا قرأنا، وماذا أنشأنا؟

| ما الذي أردنا معرفته؟ | ما الذي قرأناه؟ | أين ظهر أثر القرار؟ |
|---|---|---|
| كيف ننظّم الملفات؟ | [خريطة هيكل المشروع](<docs/الملفات الكامله/04-project-structure-map.docx>) | خادم Laravel داخل `backend` ووحدات العمل داخل `backend/app/Modules`، وتطبيق Flutter الحالي داخل `mobile`. |
| بأي ترتيب نبني الوظائف؟ | [خطة التنفيذ](<docs/الملفات الكامله/ملفات وخريطه هيكل المشروع/Medical_Appointment_Implementation_Plan.docx>) | بدأت PHASE-00 بفحص التشغيل والعزل. تبعتها PHASE-01 للحسابات والصلاحيات والبيانات الأساسية. |
| ماذا نخزّن وكيف نربطه؟ | [تصميم قاعدة البيانات](<docs/الملفات الكامله/تصميم قاعدة بيانات نظام حجز المواعيد الطبية.docx>) و[قاموس البيانات](<docs/04-database/Data-Dictionary.md>) | مركز واحد له أقسام وغرف. تشير `center_id` إلى المركز في كلا الجدولين. اخترت عرضهما في قائمتين مستقلتين. |
| ماذا سيرى المستخدم؟ | [خريطة الانتقال](<docs/08-ui-ux/Navigation-Flows.md>) | قوالب Blade للموظفين داخل Laravel وتطبيق Flutter للمريض. شاشة الصالة ضمن التصميم المحلي. |

تخيّل أنك تبدأ من مجلد فارغ. أول قرار هو أين يعيش كل برنامج. لدينا **تطبيق Laravel واحد** يُشغّل بدورين. على جهاز التطوير يستمع دور المركز على المنفذ 8000 ويتصل بـ`medical_local`، ودور السحابة التجريبي على 8001 ويتصل بـ`medical_cloud`. يشتركان في الكود وملفات ترحيل المخطط. في التصميم، السعة الواحدة لها مالك واحد في كل لحظة؛ تسليمها بين الخادمين والمصالحة عمل لاحق. وجود قاعدتين على جهازك وحده لا ينقل البيانات بينهما.

```mermaid
flowchart TD
    W["متصفح الموظف"] -->|"صفحات ونماذج"| L["Laravel بدور LOCAL · 8000"]
    L --> A[("medical_local")]
    M["هاتف المريض · Flutter"] -->|"فحص التشغيل الحالي"| C["Laravel بدور CLOUD · 8001"]
    C --> B[("medical_cloud")]
    S["الكود في backend"] --> L
    S --> C
```

افتح [README](<README.md>) لمعرفة كيفية تشغيل المشروع، و[AGENTS.md](<AGENTS.md>) لمعرفة مالك كل وحدة والقرارات المعتمدة. Git يحفظ تاريخ الكود والوثائق. تحفظ ملفات البيئة الخاصة تفاصيل الاتصال خارج النسخة المشتركة، وتصف ملفات النماذج الحقول التي يحتاجها المطوّر. عند مشاهدة مجلد فارغ لوحدة مستقبلية، ارجع إلى [خريطة الخادم](<docs/09-development-guide/maps/backend-map.md>) لتعرف ما نُفّذ داخله.

## 2. تشغيل Laravel: ما أول سطر يُنفّذ؟

شغّل MySQL من XAMPP. إذا كان خادم المركز يعمل بالفعل فاستخدم نافذته القائمة. لتشغيله من جديد افتح PowerShell واكتب:

```powershell
Set-Location -LiteralPath 'D:\project_full\Medical-Appointment-System\backend'
php artisan serve --env=local --host=127.0.0.1 --port=8000 --tries=1
```

اقرأ الأمر كلمة كلمة. `php` هو المفسّر، و`artisan` ملف موجود في المجلد الحالي، و`serve` أمر تشغيل خادم تطوير، و`--env=local` يحدد بيئة المركز. افتح نافذة ثانية لدور السحابة عند تجربة الهاتف:

```powershell
Set-Location -LiteralPath 'D:\project_full\Medical-Appointment-System\backend'
php artisan serve --env=cloud --host=127.0.0.1 --port=8001 --tries=1
```

| الترتيب | افتح الملف | ماذا تبحث عنه؟ |
|---|---|---|
| 1 | [artisan](<backend/artisan>) أو [public/index.php](<backend/public/index.php>) | الأمر يدخل من الأول وطلب المتصفح يدخل من الثاني. كلاهما يحمّل `vendor/autoload.php` ثم `bootstrap/app.php`. |
| 2 | [composer.json](<backend/composer.json>) | ضمن `autoload` يرتبط الاسم `App\` بمجلد `app/`. لذلك يستطيع PHP العثور على `App\Foundation\ServerHealth` داخل `app/Foundation/ServerHealth.php`. |
| 3 | [bootstrap/app.php](<backend/bootstrap/app.php>) | يجمع الإعدادات الأولى ويحدد موقع مسارات الويب، ويُسجّل `/up`، ويضيف وسيط معرّف الطلب. |
| 4 | [RoleApplication.php](<backend/app/Foundation/RoleApplication.php>) | يختار `.env.local` أو `.env.cloud` في هذين التشغيلين ويفصل التخزين والإعدادات المجمّعة بحسب الدور. |
| 5 | [config/server.php](<backend/config/server.php>) و[config/database.php](<backend/config/database.php>) | الأول يعطي التطبيق اسمًا موحّدًا لقراءة الدور، والثاني يجهّز الاتصال. عند الاتصال الحقيقي يضبط جلسة MySQL على دور الخادم وتوقيت UTC. |

جرب فتح [فحص التشغيل المحلي](http://127.0.0.1:8000/up). ظهور **Application up** يثبت أن طلب HTTP وصل إلى Laravel وحصل على رد. لمعرفة قاعدة البيانات التي اتصل بها التطبيق انتقل إلى التجربة التالية.

## 3. أول API تقرؤه بنفسك: رحلة GET /health

**API** واجهة يتّفق فيها طالب المعلومة ومقدّمها على عنوان الطلب وطريقته والمعطيات المطلوبة وشكل النتيجة. في مثالنا أنت العميل، والخادم Laravel، والسؤال «هل دور المركز متصل بالقاعدة الصحيحة؟». **JSON** طريقة لكتابة الإجابة كحقول لها أسماء وقيم. يمكن لبرنامج أو إنسان قراءتها.

افتح [‎/health من كمبيوتر الخادم](http://127.0.0.1:8000/health). لتقرأ أهم القيم في PowerShell افتح نافذة ثالثة:

```powershell
$health = Invoke-RestMethod -Method Get -Uri 'http://127.0.0.1:8000/health'
$health.status
$health.server.role
$health.database.name
```

القيم المتوقعة عند النجاح هي `ok` ثم `LOCAL` ثم `medical_local`. اقرأ الآن الكود من مدخل الطلب إلى الرد:

1. **العنوان يجد الدالة.** في [routes/web.php](<backend/routes/web.php>) السطر `Route::get('/health', [FoundationController::class, 'health']);` يربط الفعل والعنوان بدالة محددة. كتابة اسم الملف في المتصفح لن تستدعي الدالة.
2. **المتحكم يستلم الطلب.** في [FoundationController.php](<backend/app/Http/Controllers/FoundationController.php>) تستقبل `health(Request $request, ServerHealth $health)` معلومات الطلب وخدمة الفحص. يعرف Laravel من النوع `ServerHealth` أي كائن يمرّر للدالة. هذا مثال على «حقن الاعتماديات».
3. **الخدمة تسأل قاعدة البيانات.** تستدعي الدالة `$health->inspect()`. في [ServerHealth.php](<backend/app/Foundation/ServerHealth.php>) يقرأ الاستعلام اسم القاعدة ودور الجلسة وتوقيتها وإصدار المحرك. تقارن الخدمة الدور والقاعدة والتوقيت بالقيم المتوقعة. جلسة قاعدة البيانات تستخدم UTC، ويظل توقيت المركز المعروض للمستخدم توقيت صنعاء.
4. **المتحكم يصوغ الرد.** يعيد `response()->json(...)`. المطابقة تعطي HTTP 200، واكتمال الاستعلام مع اختلاف الإعداد يعطي 503. لأن المسار مخصص للتشخيص من الخادم نفسه، يتحقق المتحكم أولًا من العنوان المحلي.
5. **العميل يقرأ الرد.** المتصفح يعرض JSON، وPowerShell أعلاه يحوّله إلى كائن تستطيع قراءة حقوله. المنفذ نفسه يستطيع خدمة صفحة HTML أو بيانات JSON بحسب المسار المطلوب.

```mermaid
sequenceDiagram
    participant Client as المتصفح أو PowerShell
    participant Route as routes/web.php
    participant Controller as FoundationController
    participant Service as ServerHealth
    participant DB as MySQL
    Client->>Route: GET /health
    Route->>Controller: health
    Controller->>Service: inspect
    Service->>DB: قراءة اسم القاعدة ودور الجلسة وتوقيتها
    DB-->>Service: القيم الفعلية
    Service-->>Controller: نتيجة المقارنة
    Controller-->>Client: رمز HTTP وبيانات JSON
```

**أين يدخل معرّف الطلب؟** يمر الطلب عبر [RequestId.php](<backend/app/Http/Middleware/RequestId.php>). يضع الوسيط معرّفًا على الطلب وفي سياق السجل، ثم يضيفه إلى الرد في `X-Request-ID`. تستطيع رؤيته في تبويب Network في أدوات المطوّر. يفيدك في تتبّع طلب واحد وسط طلبات كثيرة.

## 4. كيف انتقلنا من القراءة إلى زر يكتب في القاعدة؟

افتح [صفحة فحص الاتصال المحلية](http://127.0.0.1:8000/staff) في وضع التطوير. افتح أدوات المطوّر بـ F12، اختر Network ثم اضغط **فحص الاتصال وتسجيل النتيجة** مرة واحدة إذا أردت تسجيل فحص حقيقي. شاهد الطلبات بالترتيب:

| ما تفعله | ما يرسله المتصفح | ماذا ينفّذ Laravel؟ |
|---|---|---|
| تفتح الصفحة | `GET /staff` | `FoundationController::index` يطلب `view('technical.foundation')`. يحوّل Laravel النقطة إلى مجلد، ويفتح [قالب Blade](<backend/resources/views/technical/foundation.blade.php>). |
| تضغط الزر | `POST /staff/connection` | القالب يحتوي على نموذج عنوانه `route('foundation.record')`. يسجّل ملف المسارات هذا الاسم للدالة `record`. يضيف `@csrf` رمز حماية النموذج. |
| ينتهي الحفظ | إعادة توجيه ثم `GET /staff` | تعرض الصفحة رسالة النجاح ومعرّف الفحص، أو رسالة الخطأ من الجلسة. |

تستعمل `record()` خدمة الفحص نفسها. عند نجاحها تجمع في **معاملة واحدة** سجلًا في `audit_logs` وحدثًا في `sync_events` بحالة `PENDING`. إذا تعذرت كتابة الحدث تتراجع كتابة سجل التدقيق. تعني `PENDING` أن الحدث ينتظر المعالجة. في التأسيس اختبرنا أيضًا عزل عمال المهام وإعادة المحاولة بين الخادمين؛ تجد التفصيل في [اختبار العزل](<backend/tests/Feature/QueueIsolationTest.php>) و[سجل التأسيس](<docs/09-development-guide/PHASE-00-Step-by-Step.md>).

**اختبر الفشل وأنت تتعلم.** من نافذة داخل `backend` شغّل:

```powershell
php artisan test --filter=SyncTransactionTest
```

افتح [SyncTransactionTest.php](<backend/tests/Feature/SyncTransactionTest.php>). الاختبار الأول يرسل الطلب ويتأكد من وجود السجلين بالمعرّف نفسه. الثاني يفتعل رفض إدراج الحدث ويتأكد من بقاء الجدولين فارغين. يستخدم SQLite في الذاكرة وبديلًا تجريبيًا لخدمة الفحص. النتيجة المسجلة عند إعادة هذا الاختبار كانت اختبارين ناجحين و11 تحققًا. اختبار الاتصال الحقيقي بـ MySQL هو تمرين `/health` في الدرس السابق.

## 5. من التأسيس إلى حساب المدير وإدارة المركز

بعد إغلاق PHASE-00 بدأنا PHASE-01. تتبع العملية التي جرّبتها من قبل: تدخل بحساب المدير ثم تضيف غرفة. هنا تُضاف خطوة إلى كل عملية مهمة وهي سؤال الخادم «من المستخدم، وما مركزه، وهل يحق له هذا الإجراء؟».

```mermaid
flowchart TD
    L["تسجيل الدخول"] --> H["لوحة الموظفين"]
    H -->|مدير مخول| E["إدارة الموظفين والأدوار"]
    H -->|مدير المركز الفعّال| C["الأقسام والغرف"]
    H -->|صلاحية فنية| T["أخطاء التشغيل"]
    C --> F["إرسال نموذج الغرفة"]
    F --> X["التحقق من المدير والمركز والحقول"]
    X --> Y["حفظ الغرفة وتسجيل العملية"]
    Y --> Z["عودة إلى القائمة بالرقم المولّد"]
```

| المحطة | أين تنظر؟ | لماذا احتجناها؟ |
|---|---|---|
| تهيئة أول مدير | [BootstrapCenterAdmin.php](<backend/app/Console/Commands/BootstrapCenterAdmin.php>) | أمر تفاعلي لمركز فعّال موجود، يهيّئ هوية المدير ويربطها بالدور ويسجل الحدث. في نسختك الحالية سبق تنفيذ هذه الخطوة؛ ادخل بالحساب الموجود. |
| الدخول والخروج | [StaffSessionController.php](<backend/app/Http/Controllers/StaffSessionController.php>) و[نموذج الحساب](<backend/app/Models/MedicalAccount.php>) | يتحقق الخادم من بيانات الدخول ومن تفعيل الحساب وارتباطه بموظف، ثم يجدد الجلسة. الجلسة تتيح له تذكّر الحساب في الطلب التالي. |
| إظهار المهام | [قالب الرئيسية](<backend/resources/views/dashboard/home.blade.php>) | تظهر روابط إدارة الموظفين والأقسام والتشخيص وفق الدور والصلاحية. يعيد المتحكم فحص الوصول حتى عند كتابة العنوان مباشرة. |
| إنشاء موظف أو فني وتغيير دوره | [StaffManagementController.php](<backend/app/Http/Controllers/StaffManagementController.php>) | يحصر العملية في مركز المدير. اختبرت بنفسك أن تحويل الفني إلى موظف يزيل الرابط وأن فتح التشخيص بعد التغيير يعطي 403. |
| شاشة الأخطاء | [TechnicalDiagnosticsController.php](<backend/app/Http/Controllers/TechnicalDiagnosticsController.php>) | للفني المخوّل عرض أحدث 50 خطأ متاحًا خلال سبعة أيام من الخادم المفتوح. خلو الجدول حالة عرض عادية. |
| إضافة قسم أو غرفة | [قالب الإدارة](<backend/resources/views/admin/center-catalog.blade.php>) ثم [متحكم الإدخال](<backend/app/Http/Controllers/CenterCatalogController.php>) ثم [خدمة MasterData](<backend/app/Modules/MasterData/Application/CenterCatalog.php>) | يرسل القالب النموذج، ويتحقق المتحكم من مدخلاته، وتستخرج الخدمة المركز من هوية المدير وتحفظ السجل وأثر التدقيق. القائمتان مستقلتان. |

**كيف اختفى حقل رقم الغرفة؟** طلبت أن يُولّد الرقم تلقائيًا. أصبح نموذج الغرفة يرسل الاسم الاختياري فقط. يُنفّذ الخادم الإدراج، وتُخصّص القاعدة الرقم ضمن المركز، ثم تقرأ الخدمة الرقم المولّد للتدقيق. تختلف هوية السجل الداخلية `id` عن الرقم الذي يقرؤه الموظف على الباب. أضيفت قيم UUID افتراضية في 51 جدولًا؛ يستطيع الكود أيضًا تمرير UUID معروف عند ربط السجلات. جرّبنا على القاعدتين معاملة تضم غرفة رقمها 101 فحصلت الغرفتان التاليتان على 102 و103، ثم أُلغيَت المعاملة التجريبية. [ترحيل رقم الموظف](<backend/database/migrations/2026_12_12_000001_generate_employee_number.php>) · [ترحيل أرقام السجلات](<backend/database/migrations/2026_12_13_000001_generate_record_numbers.php>)

**تمرين قراءة دون تغيير بياناتك:** افتح الرابط [الأقسام والغرف](http://127.0.0.1:8000/staff/center-catalog) بحساب المدير. ابحث في القالب عن `staff.catalog.room`، ثم عن الاسم نفسه في `routes/web.php`، ثم افتح الدالة `room()`، وتتبّع استدعاء `addRoom()`. أنت الآن تستطيع الوصول من زر عربي في المتصفح إلى سطر الحفظ المسؤول عنه. لتجربة الإضافة ببيانات مؤقتة شغّل `php artisan test --filter=CenterCatalogTest`.

## 6. كيف وصل الهاتف فعليًا إلى السيرفر؟

يبدأ Flutter من [main.dart](<mobile/lib/main.dart>). افتح [app.dart](<mobile/lib/app/app.dart>) ثم [cloud_health.dart](<mobile/lib/core/network/cloud_health.dart>) وابحث عن `checkCloudConnection`. تقرأ الدالة `CLOUD_BASE_URL` الذي أعطيته لأمر `flutter run`، وتضيف إليه `/up`، وترسل `GET` وتنتظر الرد. تحكم على النجاح من الرمز 200. عند تعذّر الاتصال يعرض التطبيق حالة الفشل وإعادة المحاولة. هذه هي الرحلة التي انتهت عندك برسالة **«خادم المركز متصل»**.

```mermaid
sequenceDiagram
    participant U as المستخدم
    participant F as Flutter على الهاتف
    participant A as تحويل USB
    participant L as Laravel على الكمبيوتر
    U->>F: اضغط اتصال المركز
    F->>A: GET http://127.0.0.1:8001/up
    A->>L: تمرير الطلب إلى المنفذ 8001
    L-->>F: HTTP 200 عبر الاتصال نفسه
    F-->>U: خادم المركز متصل
```

لماذا فشلت المحاولة الأولى ثم نجحت؟ `10.0.2.2` عنوان يصل به **محاكي Android** إلى الكمبيوتر. هاتفك Samsung جهاز فعلي. وصلناه بـ USB واستخدمنا `adb reverse` لتمرير منفذ الهاتف إلى منفذ الكمبيوتر. اختبرت المتصفح على الهاتف أولًا فظهرت **Application up**، ثم اختبرت Flutter. تجد الأوامر المناسبة للهاتف والمحاكي في [دليل التشغيل](<دليل تشغيل الواجهات والسيرفرات.md>).

## 7. كيف أصمّم وأنفّذ API من أول فكرة إلى اختبار العميل؟

**ابدأ بتحديد ما هو موجود.** اليوم يرد `/health` بـ JSON للتشخيص المحلي، ويستعمل Flutter مسار `/up`. نماذج الإدارة ترسل طلبات ويب بجلسة موظف. عند إعداد هذا الدليل كان [routes/api.php](<backend/routes/api.php>) فارغًا، و[bootstrap/app.php](<backend/bootstrap/app.php>) يسجّل مسارات الويب و`/up`. واجهات الحجز والدفع الموثّقة تحت `/api/v1` هي عقود التصميم للمراحل القادمة. يمكنك التأكد من جدول المسارات في نسختك:

```powershell
php artisan route:list --path=staff
php artisan route:list --path=api
```

### تمرين تعليمي: اسأل Laravel عن نسخة واجهة الاتصال

في الخطوات التالية سنفترض أنك تعمل على **نسخة تدريبية أو فرع تجربة**. المثال مقترح للتعلّم ولم نضفه إلى كود النظام. اخترنا معلومة عامة لتركّز على حركة الطلب. لا يحتاج هذا التمرين إلى بيانات أشخاص أو جداول أو حزم إضافية.

**أ. اكتب الاتفاق قبل الكود.** العميل يرسل `GET /api/v1/version`، والترويسة `Accept: application/json`، دون جسم طلب. يتوقع HTTP 200 ونتيجة يمكن قراءتها من `data.version`:

```json
{"success": true, "message": "OK", "data": {"version": "v1"}}
```

**ب. أخبر Laravel أين يجد مسارات API.** في `backend/bootstrap/app.php` أضف وسيط `api` إلى استدعاء `withRouting` الحالي مع الإبقاء على إعداداته الموجودة. هذا شكل الجزء المعني بعد الإضافة:

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

يضيف Laravel البادئة `api` عند تسجيل هذا الملف. لذلك سنكتب داخله `/v1/version` مرة واحدة.

**ج. اربط الفعل والعنوان بالمتحكم.** هذا محتوى `backend/routes/api.php` للتمرين:

```php
<?php

use App\Http\Controllers\Api\VersionController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/version', VersionController::class);
```

**د. أنشئ المتحكم الذي ينتج الرد** في `backend/app/Http/Controllers/Api/VersionController.php`. الدالة `__invoke` تعني أن هذا المتحكم مخصص لعملية واحدة؛ يستطيع المسار استدعاءه باسمه مباشرة.

```php
<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;

class VersionController
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => ['version' => 'v1'],
        ]);
    }
}
```

**هـ. جرّبه من الخارج.** بعد تنفيذ الخطوات على نسختك التدريبية وتشغيل خادمها على 8000، نفّذ من PowerShell:

```powershell
php artisan route:list --path=api/v1/version
$headers = @{ Accept = 'application/json' }
$r = Invoke-RestMethod -Uri 'http://127.0.0.1:8000/api/v1/version' -Method Get -Headers $headers
$r.data.version
```

المتوقع `v1`. إذا ظهر 404 ابدأ بجدول المسارات. إذا غاب المسار فراجع تسجيل `api.php`، وإذا كان موجودًا فقارن الطريقة والعنوان والمنفذ مع الأمر.

**و. اكتب اختبارًا يحفظ الاتفاق.** في نسخة التدريب أنشئ `backend/tests/Feature/ApiVersionTest.php`:

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiVersionTest extends TestCase
{
    public function test_client_can_read_the_api_version(): void
    {
        $this->getJson('/api/v1/version')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.version', 'v1');
    }
}
```

شغّل `php artisan test --filter=ApiVersionTest` من `backend`. اختبار Laravel يُرسل طلبًا داخليًا عبر المسار والمتحكم دون تشغيل المتصفح. أما PowerShell في الخطوة السابقة فيختبر أيضًا أن عملية الخادم تستمع على المنفذ الصحيح.

**ز. اقرأ النتيجة من Flutter.** في تمرين الإصدار يحتاج العميل إلى **قراءة جسم الرد**. دالة فحص الاتصال الحالية تتخلص من الجسم لأنها تحتاج رمز الحالة فقط. في كود التدريب يمكنك استعمال `HttpClient` و`dart:convert` هكذا بعد تجهيز عنوان خادم يمكن للهاتف الوصول إليه:

```dart
import 'dart:convert';
import 'dart:io';

Future<String> readApiVersion(Uri base) async {
  final client = HttpClient();
  try {
    final request = await client.getUrl(base.resolve('/api/v1/version'));
    request.headers.set(HttpHeaders.acceptHeader, 'application/json');
    final response = await request.close();
    if (response.statusCode != HttpStatus.ok) {
      throw HttpException('HTTP ${response.statusCode}');
    }
    final text = await utf8.decoder.bind(response).join();
    final body = jsonDecode(text) as Map<String, dynamic>;
    return body['data']['version'] as String;
  } finally {
    client.close(force: true);
  }
}
```

إذا كان الهاتف يصل عبر USB إلى المنفذ 8001 فشغّل **نسخة التدريب نفسها** بدور السحابة على 8001، ومرّر `Uri.parse('http://127.0.0.1:8001')` إلى الدالة. عند ربطها بواجهة، اجعل حالة العرض «جارٍ التحميل» قبل الانتظار، ثم اعرض النسخة بعد النجاح، ورسالة مع إعادة المحاولة عند الخطأ. في ميزة التطبيق الفعلية توضع قراءة الشبكة في طبقة البيانات وتوصل النتيجة إلى الواجهة عبر Cubit أو BLoC بحسب تصميم الميزة.

### كيف يتغير المثال عندما يصبح الطلب حجزًا؟

هنا تظهر قيمة «العقد قبل الكود». يحتاج طلب حجز فعلي إلى تحديد المستفيد وخدمة الطبيب والوردية، والتحقق من الجلسة والتفويض وملكية السعة. يرسل العميل مفتاحًا ثابتًا لنفس المحاولة عند إعادة الإرسال حتى لا يُحتسب الحجز مرتين. تنفّذ الوحدات قواعدها، وتكتب لدى المرجع المخوّل، ثم يعيد الخادم حالة الحجز والسعر والمهلة. يعرض Flutter النتيجة التي أقرّها الخادم. رفع الإيصال، والتحقق المالي، وتأكيد الموعد محطات منفصلة. هذه رحلة تصميم مستقبلية تتطلب اختبارات للمسار الناجح، والمدخلات المرفوضة، ومنع الوصول إلى مستفيد آخر، والتنافس على المقعد الأخير، وإعادة المحاولة بعد انقطاع الشبكة. [عقود الطلبات والردود](<docs/06-api/Requests-Responses.md>) · [مسارات الواجهات المصممة](<docs/06-api/API-Endpoints.md>)

## 8. أين وصلنا، وكيف أراجع ما فهمته؟

انتهى تأسيس PHASE-00، ويستمر تنفيذ PHASE-01. صار لديك تشغيل للدورين، وفحص من الهاتف، وجلسة موظف، وإدارة حسابات ضمن مركز المدير، وتشخيص فني، وأقسام وغرف، وترقيم تلقائي. وثّقنا كذلك 19 شاشة للمريض و23 مساحة عمل للموظفين وشاشة انتظار عامة، ورتبنا التسليمات بين مسؤول Laravel، والمصمم الذي يبرمج Flutter، ومطوّر الويب المقترح. لتمييز الشاشة العاملة عن المقترحة افتح [دليل الشاشات التفاعلي](<docs/08-ui-ux/Screen-Navigator.html>). ولتحديد عمل كل شخص افتح [خطة الفريق](<docs/09-development-guide/Three-Person-Plan.md>).

| اسأل نفسك | تمرين قصير | كيف أعرف أنني فهمته؟ |
|---|---|---|
| من أين يبدأ خادم المركز؟ | تتبّع `artisan` ثم `bootstrap/app.php` ثم `RoleApplication.php`. | تستطيع تفسير لماذا تشير نسختان من الكود نفسه إلى قاعدتين مختلفتين. |
| كيف يتصل ملفان؟ | تتبّع `/health` من المسار إلى المتحكم ثم الخدمة. | تستطيع الإشارة إلى السطر الذي ينفّذ الاستعلام والسطر الذي يعيد JSON. |
| كيف يكتب الزر؟ | راقب طلب الفحص عبر Network وشغّل اختبار المعاملة. | تستطيع شرح سبب ظهور POST ثم GET وسبب كتابة سجلين معًا. |
| كيف يحمي الخادم مركز المدير؟ | تتبّع `POST /staff/center-catalog/rooms` واختبار المركز. | تعرف من يحدد المركز ومن يخصّص الرقم ومن يعرضه. |
| كيف أميّز خلل الهاتف عن خلل الخادم؟ | افحص `/up` من الكمبيوتر، ثم من متصفح الهاتف، ثم من التطبيق. | تحدد أي جزء من الطريق نجح قبل ظهور الخطأ. |
| كيف أبني API جديدة؟ | اكتب العقد ثم المسار والمتحكم والاختبار وقراءة JSON في تمرين الإصدار. | تصل إلى القيمة نفسها من اختبار Laravel وPowerShell والعميل. |

**النتائج الموثقة عند هذه المحطة:** نجحت حزمة Laravel في تسعة اختبارات و99 تحققًا بعد تغيير ترقيم الغرف. أكد صاحب المشروع الدخول وإضافة قسم وغرفة قبل تغيير نموذج الترقيم، وأكد اتصال الهاتف وفحص صلاحية الفني. نتائج تمرين الإصدار أعلاه متوقعة لمن ينفّذه في فرع تدريبي. [سجل النتائج الفعلية](<docs/10-testing/Test-Results.md>) · [نقطة استئناف العمل](<docs/09-development-guide/Codex-Handoff.md>)
