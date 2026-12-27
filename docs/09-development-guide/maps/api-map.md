# خريطة مسارات الاتصال

## المسارات المسجلة فعليًا · تجميع BE-04 وصلاحيات الموظفين

استُخرجت القائمة من php artisan route:list --json. يحتوي التصميم في API-Endpoints على مسارات مستقبلية أكثر من هذه القائمة؛ internal.php غير مسجل ولا توجد واجهة انتظار أو مزامنة تشغيلية بعد. لم تغير إعادة التنظيم أسماء المسارات أو طرقها. أزال WEB-02 مساري المعاينة.

| الطريقة | المسار | الاسم | معالج الطلب | الحماية/الحالة |
| --- | --- | --- | --- | --- |
| POST | /api/v1/auth/change-password | — | Api\PatientSessionController@changePassword | CLOUD ومريض نشط ورمز patient وحدود الحساب والعنوان. [BE-04](../../06-api/Requests-Responses.md#be-04) |
| POST | /api/v1/auth/register | — | Api\PatientRegistrationController | CLOUD فقط، patient-register، [العقد](../../06-api/Requests-Responses.md#be-02) |
| POST | /api/v1/auth/login | — | Api\PatientSessionController@login | CLOUD؛ حد المحاولات |
| POST | /api/v1/auth/logout | — | Api\PatientSessionController@logout | CLOUD؛ Bearer Sanctum وPATIENT نشط وقدرة patient |
| GET / HEAD | /api/v1/auth/me | — | Api\PatientSessionController@me | CLOUD وBearer لمريض نشط بقدرة patient. الهاتف عند include=phone فقط |
| PATCH | /api/v1/auth/profile | — | Api\PatientSessionController@updateProfile | نفس شروط me. [الاسم فقط](../../06-api/Requests-Responses.md#be-03) |
| GET / HEAD | /health | — | FoundationController@health | loopback |
| GET / HEAD | /sanctum/csrf-cookie | sanctum.csrf-cookie | Laravel\Sanctum\Http\Controllers\CsrfCookieController@show | مسار يولّده Laravel/Sanctum؛ ليس شاشة أعمال مكتملة |
| GET / HEAD | /staff | foundation | FoundationController@index | loopback + debug + local/cloud |
| GET / HEAD | /staff/center-catalog | staff.catalog | CenterCatalogController@index | center_admin؛ حساب وموظف ومركز نشطون |
| POST | /staff/center-catalog/departments | staff.catalog.department | CenterCatalogController@department | center_admin؛ حساب وموظف ومركز نشطون |
| POST | /staff/center-catalog/rooms | staff.catalog.room | CenterCatalogController@room | center_admin؛ حساب وموظف ومركز نشطون |
| POST | /staff/connection | foundation.record | FoundationController@record | loopback + debug + local/cloud |
| GET / HEAD | /staff/employees | staff.employees | StaffManagementController@index | staff.manage + roles.manage؛ ACTIVE ومركز نشط؛ نطاق المركز |
| POST | /staff/employees | staff.employees.store | StaffManagementController@store | staff.manage + roles.manage؛ ACTIVE ومركز نشط؛ نطاق المركز |
| PATCH | /staff/employees/{employee}/role | staff.employees.role | StaffManagementController@updateRole | staff.manage + roles.manage؛ ACTIVE ومركز نشط؛ نطاق المركز |
| GET / HEAD | /staff/policies | staff.policies | CenterCatalogController@policies | مدير نشط ومركز فعال، إصدارات مركزه فقط |
| GET / HEAD | /staff/home | staff.home | StaffSessionController@home | staff session؛ حساب نشط وسجل موظف |
| GET / HEAD | /staff/login | staff.login | ViewController | صفحة عامة؛ POST محدود المحاولات ويشترط حسابًا نشطًا وسجل موظف |
| POST | /staff/login | staff.authenticate | StaffSessionController@login | صفحة عامة؛ POST محدود المحاولات ويشترط حسابًا نشطًا وسجل موظف |
| POST | /staff/logout | staff.logout | StaffSessionController@logout | إبطال جلسة staff وتجديد CSRF |
| GET / HEAD | /staff/technical/errors | staff.technical.errors | TechnicalDiagnosticsController@index | technical.errors.view؛ no-store |
| GET / HEAD | /storage/{path} | storage.local | Closure | مسار يولّده Laravel/Sanctum؛ ليس شاشة أعمال مكتملة |
| PUT | /storage/{path} | storage.local.upload | Closure | مسار يولّده Laravel/Sanctum؛ ليس شاشة أعمال مكتملة |
| GET / HEAD | /up | — | Closure | مسار يولّده Laravel/Sanctum؛ ليس شاشة أعمال مكتملة |

Web يعيد HTML أو redirect ورسائل validation للجلسة، وAPI الجلسة يعيد JSON وفق [عقد دخول المريض](../../06-api/Patient-Login.md). لا توحّد الردّين قسرًا. GET للقراءة، وPOST للإدخال أو الإجراء، وPATCH لتغيير الدور الحالي أو اسم الحساب حسب المسار. لا مسارات PUT/DELETE أعمال جديدة في هذه الدفعة؛ المسارات المولدة تتبع Laravel.

التفويض داخل التطبيق موضح في [مصفوفة الأمن](../../03-architecture/Security-Architecture.md). إشارات middleware في route:list وحدها لا تسرد جميع فحوص controller/application. pagination الموظفين 25، وAPI login يختبر 200/401/422/429؛ لا idempotency key عام أو pagination API مخترع.

راجع المرجع أدناه عند إعداد هذا الجزء ضمن مرحلته.

[Medical_Appointment_Implementation_Plan.docx](<../../الملفات الكامله/ملفات وخريطه هيكل المشروع/Medical_Appointment_Implementation_Plan.docx>)
