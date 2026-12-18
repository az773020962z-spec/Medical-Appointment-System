# خريطة تطبيق المرضى

## التنفيذ الفعلي · 16 ديسمبر 2026

```mermaid
flowchart TD
    Main["main.dart"] --> App["app/app.dart — MyApp والهوية والتنقل"]
    App --> Page["features/connectivity/presentation/connection_page.dart"]
    App --> Probe["core/network/cloud_health.dart"]
    Page -->|"دالة محقونة"| Probe
    Probe -->|"GET /up"| Cloud["خادم CLOUD"]
```

الشاشة لا تحتوي HttpClient. يحتفظ app.dart بتصدير الأسماء السابقة لتوافق main.dart والاختبارات. الاختبار يغطي الانتظار والفشل وإعادة المحاولة والنجاح. test/cloud_health_probe.dart أداة تجربة منفصلة على الهاتف بعقد منفذ مختلف، وليست شاشة إنتاج؛ لم تُدمج عشوائيًا.

authentication وnotifications هما الاسمان للعمل الجديد. auth/notification مجلدات محجوزة بلا تنفيذ يبرر دمجًا. booking لرحلة الإنشاء وappointments للعرض/الإدارة حسب بطاقة الوظيفة. core/widgets لمكوّن عام بلا معنى أعمال، ومكوّن الشاشة داخل ميزتها. لا تضف shared لمجرد إعادة تسمية core.

Cubit/BLoC هو التنظيم المستهدف لميزات العمل؛ pubspec الحالي لا يضم الحزمة، وفحص الاتصال يستعمل FutureBuilder. APP-02 لم ينفذ في Flutter بعد. [بطاقة زميل Flutter](../Three-Person-Plan.md) و[عقد الدخول](../../06-api/Patient-Login.md).

راجع المرجع أدناه عند إعداد هذا الجزء ضمن مرحلته.

[02-design.docx](<../../الملفات الكامله/02-design.docx>)
