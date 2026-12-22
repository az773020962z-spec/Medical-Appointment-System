# API Endpoints

**دليل تصميم.** يضم فرع BE-04 على CLOUD مسارات register وlogin وme وlogout وprofile وchange-password تحت /api/v1/auth. راجع [العقد](Patient-Login.md) و[الجرد الفعلي](../09-development-guide/maps/api-map.md). لا تستدعِ بقية العناوين اعتمادًا على هذا الجدول وحده.

Status: Draft

## Purpose

اعتمد صاحب المشروع تصميم REST API في محادثة المراجعة المالية. الأسماء التالية من التصميم والخطة. نُفّذت مسارات جلسة المريض login وme وlogout في خادم السحابة. راجع حالة BE-02 وBE-03 في سجل التقدم. بقية القائمة مرجع للتصميم.

## Content

### مسارات الاتصال

تضاف البادئة `/api/v1` إلى المسارات أدناه. واجهات internal للخادمين. منصة Blade تستطيع استدعاء الخدمات محليًا. مسار الصحة الداخلي المخطط مستقل عن فحص Laravel الحالي.

### MOD-01 — الحسابات والمصادقة

[عقد دخول المريض وأمثلة Flutter](Patient-Login.md)

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| POST | `/auth/register` | [إنشاء حساب برقم محمول يمني عبر CLOUD](Requests-Responses.md#be-02) · عقد BE-02 |
| POST | `/auth/login` | تسجيل الدخول |
| POST | `/auth/logout` | تسجيل الخروج |
| GET | `/auth/me` | [القراءة الحالية](Patient-Login.md) · [خيار الهاتف للقراءة](Requests-Responses.md#be-03) |
| PATCH | `/auth/profile` | [تعديل الاسم فقط · BE-03](Requests-Responses.md#be-03) |
| POST | `/auth/change-password` | [تغيير كلمة المرور · BE-04 على CLOUD](Requests-Responses.md#be-04) |

### MOD-02 — المرضى والمستفيدون

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| GET | `/patients/beneficiaries` | عرض المستفيدين |
| POST | `/patients/beneficiaries` | إضافة مستفيد مصرح به |
| PATCH | `/patients/beneficiaries/{id}` | تعديل بيانات المستفيد المسموح بها |
| DELETE | `/patients/beneficiaries/{id}` | إزالة ارتباط المستفيد بالحساب |
| GET | `/staff/patients` | البحث عن المرضى |
| POST | `/staff/patients` | تسجيل مريض حضوريًا |
| PATCH | `/staff/patients/{id}` | تحديث بيانات المريض |

### MOD-03 و04 و05 — الأطباء والجدولة والسعة

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| GET | `/departments` | عرض الأقسام |
| GET | `/specialties` | عرض التخصصات |
| GET | `/doctors` | عرض الأطباء والبحث والتصفية |
| GET | `/doctors/{id}` | تفاصيل الطبيب |
| GET | `/doctors/{id}/services` | الخدمات والأسعار |
| GET | `/doctors/{id}/availability` | المواعيد والسعة المتاحة |

### MOD-06 — الحجوزات

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| POST | `/appointments/preview` | مراجعة تفاصيل الحجز والسعر والأهلية |
| POST | `/appointments` | إنشاء حجز مؤقت |
| GET | `/appointments` | عرض حجوزات المريض |
| GET | `/appointments/{id}` | تفاصيل الحجز |
| POST | `/appointments/{id}/cancel` | إلغاء الحجز |
| POST | `/appointments/{id}/reschedule` | إعادة الجدولة |
| GET | `/appointments/{id}/qr` | رمز تسجيل الحضور |
| GET | `/appointments/{id}/queue` | متابعة الدور |

### MOD-07 — المدفوعات والعمليات المالية

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| GET | `/payment-methods` | وسائل الدفع المتاحة |
| GET | `/appointments/{id}/payment` | تفاصيل الالتزام والدفع |
| POST | `/appointments/{id}/receipts` | رفع الإيصال أو تصحيحه |
| GET | `/payments/{id}` | متابعة حالة الدفع |
| GET | `/appointments/{id}/refunds` | متابعة الاستردادات |
| GET | `/staff/receipts` | الإيصالات بانتظار المراجعة |
| GET | `/staff/receipts/{id}` | تفاصيل الإيصال |
| POST | `/staff/receipts/{id}/review` | اعتماد أو رفض الإيصال أو تسجيل النقص |
| POST | `/staff/payments` | تسجيل تحصيل حضوري |
| POST | `/staff/refunds` | إنشاء عملية استرداد |
| POST | `/staff/refunds/{id}/approve` | اعتماد الاسترداد |
| POST | `/staff/refunds/{id}/complete` | توثيق تنفيذ الاسترداد |
| POST | `/staff/cash-sessions` | فتح الصندوق |
| GET | `/staff/cash-sessions/current` | تفاصيل الجلسة الحالية |
| POST | `/staff/cash-sessions/{id}/close` | إغلاق الصندوق والجرد |
| POST | `/staff/cash-sessions/{id}/settle` | اعتماد التسليم |

### MOD-08 — الحضور والجاهزية

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| POST | `/staff/appointments` | إنشاء حجز حضوري |
| POST | `/staff/check-in` | تسجيل حضور المريض |
| PATCH | `/staff/attendance/{id}/readiness` | تحديث الجاهزية |
| POST | `/staff/attendance/{id}/leave` | تسجيل مغادرة مؤقتة |
| POST | `/staff/attendance/{id}/return` | تسجيل العودة |
| POST | `/staff/appointments/{id}/no-show` | اعتماد عدم الحضور |

### MOD-09 — الطوابير والاستدعاء

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| GET | `/staff/queues` | عرض طوابير الأطباء |
| GET | `/staff/queues/{id}` | تفاصيل طابور |
| POST | `/staff/queues/{id}/call-next` | استدعاء المريض التالي |
| POST | `/staff/queue-entries/{id}/respond` | تسجيل الاستجابة |
| POST | `/staff/queue-entries/{id}/skip` | تخطي المريض |
| POST | `/staff/queue-entries/{id}/requeue` | إعادة إدراج المريض |
| PATCH | `/staff/queue-entries/{id}/priority` | تعديل الأولوية بصلاحية معتمدة |
| GET | `/display/queues/{id}` | بيانات شاشة الانتظار |

### MOD-10 — إدارة الزيارات

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| GET | `/staff/visits/current` | الزيارة الحالية للطبيب |
| POST | `/staff/visits` | بدء الكشف |
| POST | `/staff/visits/{id}/pause` | تعليق الكشف |
| POST | `/staff/visits/{id}/resume` | استئناف الكشف |
| POST | `/staff/visits/{id}/complete` | إنهاء الكشف |
| POST | `/staff/visits/{id}/follow-up` | إنشاء موعد متابعة |

### MOD-11 — الإشعارات

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| GET | `/notifications` | جلب الإشعارات |
| PATCH | `/notifications/{id}/read` | تحديد الإشعار كمقروء |
| POST | `/notifications/read-all` | قراءة جميع الإشعارات |
| POST | `/devices` | تسجيل رمز Firebase للجهاز |
| DELETE | `/devices/{id}` | إزالة ارتباط الجهاز |

### MOD-13 — المزامنة ونقل الملكية

| الطريقة | المسار بعد /api/v1 | الغرض |
| --- | --- | --- |
| GET | `/internal/health` | التحقق من حالة الاتصال |
| POST | `/internal/sync/push` | إرسال دفعة أحداث |
| GET | `/internal/sync/pull` | استلام الأحداث الجديدة |
| POST | `/internal/sync/ack` | تأكيد معالجة الأحداث |
| GET | `/internal/ownership` | التحقق من ملكية السعة |
| POST | `/internal/ownership/prepare` | التحضير للتسليم |
| POST | `/internal/ownership/commit` | تثبيت انتقال الملكية |

### مجموعات الإدارة

| المجموعة | الوظيفة |
| --- | --- |
| `/admin/employees` | الموظفون |
| `/admin/roles` | الأدوار والصلاحيات |
| `/admin/doctors` | الأطباء |
| `/admin/departments` | الأقسام |
| `/admin/rooms` | الغرف |
| `/admin/specialties` | التخصصات |
| `/admin/services` | الخدمات والأسعار |
| `/admin/schedule-templates` | قوالب الدوام |
| `/admin/shifts` | الورديات |
| `/admin/schedule-exceptions` | استثناءات الدوام |
| `/admin/review-schedules` | جداول المراجعة المالية |
| `/admin/collection-accounts` | حسابات التحصيل |
| `/admin/policies` | إعدادات وسياسات النظام |
| `/admin/reports/{type}` | التقارير |
| `/admin/audit-logs` | سجل التدقيق |

## References

[اقتراح آلية المراجعة المالية — قرارات التصميم والاعتماد](../README.md#design-chat) · [خطة التنفيذ V1.0](../الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/Medical_Appointment_Implementation_Plan.docx)

[حقول الطلب والاستجابة](Requests-Responses.md) · [رموز الاستجابة والأخطاء](Error-Codes.md) · [الصلاحيات عبر الواجهات](Permissions.md) · [فهرس الوثائق](../README.md)

## Revision History

9 ديسمبر 2026 · تعبئة المسودة من المراجع المبينة أعلاه.
