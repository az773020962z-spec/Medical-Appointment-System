# نظام حجز المواعيد الطبية

## دليل النسخة بعد MODULE-CLEANUP

ابدأ من [فهرس الفريق](docs/README.md) ثم [الشجرة الحالية](docs/09-development-guide/Project-Structure.md) و[حالة التنفيذ](docs/09-development-guide/Codex-Handoff.md). راجع AGENTS.md قبل تعديل الكود. لا تنشر سجلًا يضم تصديرات أصلية دون تسوية الخصوصية.

Laravel في backend وFlutter في mobile. كانت التبعيات الحالية مثبتة قبل مراجعة التنظيم ولم تُحدّث خلالها. مخطط التشغيل هو SQL التأسيسي مع migrations اللاحقة؛ لا تُنشئ قاعدة الطب بتشغيل migrations القالب وحدها.

لتهيئة نسخة جديدة بعد التنزيل اتبع [دليل بدء العمل للفريق](docs/09-development-guide/Fresh-Clone.md).

مشروع جامعي لمركز طبي واحد. يحجز المريض موعده قبل زيارة المركز، ويتعامل الاستقبال مع الحجز الحضوري والإلكتروني ضمن السعة نفسها. يغطي التصميم مراجعة الدفع والحضور والدور والزيارة. تقتصر الزيارة على متابعة تقديم الخدمة، وتبقى الاستشارات عن بُعد والسجل السريري خارج النطاق المعتمد.

**الحالة الحالية — اكتملت PHASE-00، وPHASE-01 قيد التنفيذ.** يحتوي المستودع على تطبيق Laravel وشاشة بداية Flutter عربية وصفحة حالة الاتصال. يبدأ دخول الموظفين من `/staff/login` وتعرض `/staff/home` روابط إدارة الموظفين وأخطاء التشغيل حسب الصلاحيات. خُصص `/staff` لفحص الاتصال أثناء التطوير. راجع [دليل التشغيل وروابط الشاشات](<دليل تشغيل الواجهات والسيرفرات.md>) و[دليل الحسابات والصلاحيات](docs/09-development-guide/Accounts-and-Permissions.md). يتيح Laravel فحص التشغيل على `/up`، وفحص إعداد الدور وقاعدة البيانات من الجهاز نفسه على `/health`. يتابع [دليل المرحلة](docs/09-development-guide/PHASE-00-Step-by-Step.md) نتائج التأسيس، ويحدّد [ملف الاستئناف](docs/09-development-guide/Codex-Handoff.md) الخطوة التالية. مسارات جلسة المريض login وme وlogout تحت /api/v1/auth منفذة على السحابة. بقية واجهات الأعمال وتكامل FCM ضمن التصميم المستهدف. تجد أسماء الوحدات الست عشرة، وفهرس الوثائق، والفروق بين التصميم والملفات الفعلية في [دليل العمل داخل المستودع](AGENTS.md).

[دليل الحسابات والصلاحيات في XAMPP والتطبيق](docs/09-development-guide/Accounts-and-Permissions.md)

## أين أجد الملفات؟

| المسار الفعلي من جذر المستودع | المحتوى |
| --- | --- |
| `backend/` | تطبيق Laravel. نقطة الأوامر `artisan`، والمسارات الحالية في `routes/web.php` و`routes/console.php`، وتسجيلها في `bootstrap/app.php`. |
| backend/database/migrations/ | أربعة ترحيلات مشتركة بعد SQL Baseline V1. ملفات Users وCache معزولة في backend/database/reference/laravel-defaults/. |
| `mobile/` | جذر تطبيق Flutter للمرضى. هنا `pubspec.yaml` و`pubspec.lock`، ونقطة الدخول `lib/main.dart`، والاختبارات في `test/`. |
| `docs/` | [فهرس الوثائق](docs/README.md) يربط الأقسام الاثني عشر. المراجع الأصلية تحت `الملفات الكامله/` ومجلدها الفرعي، وملاحظات Git في `خطووات الاولى.txt`. |
| `database/`، `design/`، `deployment/` | تضم أدلة مراجع البيانات والتصميم والنشر ومجلداتها الفرعية. نسخة تصميم قاعدة البيانات الحالية موجودة تحت `docs/`. |
| `خريطة المشروع.png` | صورة إضافية في جذر المستودع. |

## كيف يتصل النظام؟

تستخدم النسختان المحلية والسحابية تطبيق Laravel واحدًا وفق **Modular Monolith + Layered Architecture**، وقاعدة MySQL ضمن XAMPP (المحرّك المفحوص MariaDB 10.4.32) على كل خادم بالمخطط نفسه. يتصل تطبيق المرضى بالسحابة عبر HTTPS وREST/JSON تحت `/api/v1`. تنظَّم ميزات Flutter باستخدام BLoC/Cubit. لوحة الموظفين وشاشة الانتظار مبنيتان في التصميم على Blade وBootstrap، وتُرسل إشعارات التطبيق عبر FCM.

تتشارك قناتا الحجز حوض السعة. أثناء الدوام يطلب المسار الإلكتروني التخصيص من المالك المحلي. خارج الدوام تتولى السحابة السعة المفوّضة بعد تصريف العمليات ومصالحتها ومنع المالك السابق من الكتابة. تتبع العودة صباحًا التسليم نفسه. عند غموض الملكية تتوقف التخصيصات للنطاق المتأثر، ويستمر ما تسمح به ملكية العمليات المحلية.

## التشغيل المحلي على Windows

تُنفّذ الأوامر التالية من PowerShell في نسخة تطوير مجهّزة. الإصدارات في النسخة المفحوصة هي Laravel **12.77.0**، وPHP **8.2.12**، وComposer **2.11.1**. يطلب التطبيق Dart `^3.12.2`. يحتاج تشغيل الموبايل إلى Flutter وجهاز Android أو محاكي متصل. يستخدم المشروع Git لإدارة الإصدارات.

### خادم Laravel

في نافذة PowerShell افتح مجلد الخادم وشغّل خادم التطوير على الجهاز نفسه. تفترض هذه الخطوات وجود `vendor/` وملف الإعداد المحلي `.env.local`. عند تهيئة بيئة مستقلة لاحقًا، استعمل `backend/.env.example` قالبًا بلا أسرار، واحتفظ بمفتاح التطبيق وبيانات اتصال MySQL الخاصة بتلك البيئة في إعدادها الخاص. تستخدم المحاكاة المحلية ملفَي `.env.local` و`.env.cloud` للدورين. أزيل الترحيل التلقائي من Composer. اتبع [تأسيس V1](docs/09-development-guide/Fresh-Clone.md).

```powershell
Set-Location -LiteralPath 'D:\project_full\Medical-Appointment-System\backend'
php -v
composer --version
php artisan --version
php artisan serve --env=local --host=127.0.0.1 --port=8000
```

في نافذة ثانية، تحقّق من استجابة التطبيق. النتيجة المتوقعة هي `200`. عنوان [فحص التشغيل المحلي](http://127.0.0.1:8000/up) هو مسار التحقق بعد تشغيل الخادم. يثبت فحص `/up` أن Laravel يستجيب، ويتطلب التحقق من MySQL والمزامنة اختبارات مستقلة.

```powershell
(Invoke-WebRequest -Uri 'http://127.0.0.1:8000/up' -UseBasicParsing).StatusCode
```

### تطبيق Flutter

افتح نافذة أخرى في مجلد التطبيق الذي يحتوي على `pubspec.yaml`. تفترض هذه الأوامر توفر تبعياته مسبقًا. عند توصيل أكثر من جهاز، يتيح `flutter run -d` اختيار معرّف الجهاز الذي عرضه `flutter devices`، مثل `flutter run --no-pub -d emulator-5554` إذا ظهر بهذا المعرّف.

```powershell
Set-Location -LiteralPath 'D:\project_full\Medical-Appointment-System\mobile'
flutter --version
flutter devices
flutter run --no-pub
```

### التحقق من النسخة المجهّزة

| من أين؟ | الأمر | ما يفحصه |
| --- | --- | --- |
| backend/ | php artisan route:list | قارن طرق HTTP والعناوين مع [خريطة المسارات المسجّلة](docs/09-development-guide/maps/api-map.md). |
| `backend/` | `php artisan test` | اختبارات Laravel الموجودة في `tests/Unit` و`tests/Feature`. يحدد `phpunit.xml` قاعدة SQLite في الذاكرة للاختبارات الافتراضية. |
| `mobile/` | `flutter analyze --no-pub` ثم `flutter test --no-pub` | التحليل الساكن واختبار واجهة الاتصال في `test/widget_test.dart`. |
| جذر المستودع | `git check-ignore -v -- backend/.env backend/database/database.sqlite` | القاعدة التي تستبعد كل مسار، دون قراءة محتواه. |
| جذر المستودع | `git status --short --branch` | الفرع وحالة الملفات المتتبعة وغير المتتبعة. |

استخدم بيانات اصطناعية فقط عند الاختبار والعرض. تبدأ مراجعة أي مرحلة من [خطة التنفيذ 00–09](<docs/الملفات الكامله/ملفات وخريطه هيكل المشروع/Medical_Appointment_Implementation_Plan.docx>) و[دليل المراجع وحدود العمل](AGENTS.md). يتطلب الانتقال من PHASE-00 إذنًا صريحًا من صاحب المشروع.
