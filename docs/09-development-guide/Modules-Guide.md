# مسؤوليات الوحدات والخدمات

[ملكية الكتابة](../03-architecture/Data-Ownership.md) · [الاعتماديات](../03-architecture/Module-Dependencies.md) · [المسارات](maps/api-map.md). تعني كلمة «محجوز» جذرًا بعلامة واحدة. لا تُستنتج جاهزية الوظيفة من الجدول.

## مصفوفة التنفيذ وواجهات الوحدات · 16 ديسمبر 2026

معرّفات ووظائف التحليل في [كتالوج الوحدات](../02-system-analysis/Modules-Guide.md) و01-requirements.docx. تبقى مطابقة جميع الوظائف الـ125 والفرعية الـ833 مسألة تتبع مفتوحة؛ الجدول يصف ما يمكن إثباته من الكود. أسماء الجداول ومالك الكتابة حرفيًا في [Data-Ownership](../03-architecture/Data-Ownership.md)، ولا يعني وجود جدول أن وظيفته مكتملة.

| الوحدة | العمل الرئيسي/الفرعي | البيانات المملوكة | التنفيذ ونقاط الدخول الحالية | التعاون/الأحداث والاختبارات |
| --- | --- | --- | --- | --- |
| Authentication | حساب، دخول، جلسة، أدوار وصلاحيات | users وRBAC وpersonal_access_tokens | جزئي: StaffSession، PatientSession، AccountStore، AuthorizationService؛ CLI تهيئة المدير | ينسق StaffAdministration مع MasterData/Audit؛ لا مزامنة هوية. PatientLogin/StaffSession/Bootstrap/StaffManagement tests |
| Patients | ملف المريض وربط الحساب/المستفيد | patients, patient_accounts | محجوز، لا endpoint فعلي | التصميم يتطلب Authentication؛ لا حدث أو اختبار وحدة منفذ |
| Doctors | الطبيب وتخصصاته وأقسامه وخدماته والأسعار | doctors, specialties, doctor_specialties, doctor_departments, services, doctor_services, service_prices | محجوز | قراءة MasterData ثم توفير خدمة للجدولة؛ تصميم، بلا تنفيذ/اختبارات |
| Scheduling | القوالب والورديات والاستراحات والاستثناءات وجدول المراجع | schedule_templates, shifts, shift_breaks, schedule_exceptions, financial_review_schedules | محجوز | Doctors/MasterData/Settings في التصميم؛ بلا أحداث عاملة |
| Capacity | حساب السعة وتخصيص/تثبيت/تحرير | daily_capacities, capacity_pools, capacity_allocations | جذر فقط، تخصيص السعة مؤجل | المالك الوحيد ونسخته قبل الكتابة؛ لا تخصيص/تسليم فعلي أو اختبار تنافس |
| Appointments | إنشاء/تأكيد/إلغاء/إعادة جدولة | appointments, appointment_changes | جذر فقط، انتهاء الحجز مؤجل | تنسيق Capacity/Finance حسب القرار؛ لا عقد أحداث منفذ |
| Finance | التزامات/تحصيل/إيصالات/استرداد/صندوق | الجداول المالية التسعة في مصفوفة الملكية | جذر فقط، التنفيذ مؤجل | يفصل اعتماد الدفع عن تأكيد الموعد؛ لا HTTP/أحداث/اختبارات مالية فعلية |
| Attendance | الوصول والجاهزية والمغادرة | attendance_records | محجوز | Appointments ثم Queue في التصميم |
| Queue | ترتيب/نداء/تخطي/إعادة إدراج | queues, queue_entries, call_attempts | محجوز | Attendance/Visits، لا شاشة انتظار أو نداء منفذ. QueueIsolationTest يختبر طابور Laravel التقني فقط |
| Visits | بدء/تعليق/استئناف/إكمال/متابعة | visits, visit_events | محجوز | يعتمد الأهلية التشغيلية والتدقيق؛ لا تنفيذ |
| Notifications | رموز الأجهزة والإشعارات والتذكيرات والتسليم | notifications, device_tokens | محجوز | FCM مستهدف، لا مفاتيح أو إرسال فعلي أُضيف |
| Reports | قراءة المؤشرات والحداثة والتصدير | لا ملكية كتابة لسجلات التشغيل | SQL يحوي views مرجعية، لا خدمة تقارير عاملة | قراءة مخولة للوحدات، لا تعديل سجلاتها؛ تعريف views الفعلي غير مرئي لحساب التطبيق |
| Synchronization | Outbox، تسليم/استقبال/مصالحة، ملكية السعة | sync_events, sync_conflicts, capacity_ownership, ownership_transfers | جزئي جدًا: OutboxService.append؛ النقل والمصالحة والتسليم مؤجلة | حدث foundation.connection.checked فقط PENDING؛ SyncTransactionTest لا يثبت انتقال حدث إلى الخادم الآخر |
| Settings | سياسات وإصدارات ونطاقات واعتماد | policies, policy_versions | جذر فقط، التنفيذ مؤجل | قيم المهلة/الأولوية/المخاطر تبقى حسب القرار، لا تفعّل من قالب |
| Audit | سجل العملية والمنفذ والمرجع | audit_logs | AuditLogWriter.record مستخدم فعليًا؛ لا شاشة سجل تدقيق كاملة | يستدعيه Application/Catalog داخل المعاملة؛ Bootstrap/StaffManagement/CenterCatalog/SyncTransaction/StaffWorkflowTransaction tests |
| MasterData | المركز/الأقسام/الغرف/الموظفون والقوائم | medical_centers, departments, rooms, employees, payment_methods, collection_accounts, reference_values | جزئي: CenterCatalog/CatalogStore/EmployeeDirectory؛ شاشتا القوائم والموظفين | قراءة RBAC للنطاق وكتابة عبر Authentication/Audit من المنسق؛ CenterCatalog/StaffManagement/Bootstrap tests |

كل وحدة تكتب بياناتها فقط، والتقارير قارئة. القراءة المشتركة موثقة في استعلامات المركز/الأدوار ومحدودة بالنطاق. لا تعتبر الاعتماديات المستقبلية في الجدول تسجيلًا لخدمات موجودة. حُفظت مسؤوليات القوالب المحذوفة في تقرير المعمارية. تُحدد أسماء الأحداث الجديدة وحمولاتها والإصدارات والتكرار في بطاقة وظيفتها قبل تنفيذها.

راجع المرجع أدناه عند إعداد هذا الجزء ضمن مرحلته.

[02-design.docx](<../الملفات الكامله/02-design.docx>)
