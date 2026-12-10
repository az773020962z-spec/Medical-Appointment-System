# Requests Responses

Status: Draft

## Purpose

العقد المعروض مأخوذ من تصميم REST API. الحقول ونموذج الرد مرجع لتطوير العميل والخادم. لا توجد هنا نتيجة اتصال من Flutter بواجهة أعمال منفّذة.

## Content

### حقول الطلب والاستجابة

### إنشاء حجز مؤقت · POST /appointments

| الحقل | المعنى في التصميم |
| --- | --- |
| patient_id | معرّف المستفيد المصرح به (UUID). |
| doctor_service_id وshift_id وpool_id | معرّفات خدمة الطبيب والوردية والحوض. |
| scheduled_at | وقت الموعد عند انطباق النموذج، ويقبل قيمة فارغة في التصميم. |
| Idempotency-Key | معرّف فريد للطلب في الترويسة لمنع تكرار أثر إعادة الإرسال. |

تعيد المعاينة التوفر والأهلية والسعر. بعد التخصيص ترجع بيانات الحجز المؤقت مثل booking_code وstatus وagreed_price وcurrency وexpires_at وserver_time. يعتمد العداد على الخادم المالك.

### رفع إيصال · POST /appointments/{id}/receipts

يستخدم التصميم multipart/form-data لحقول collection_account_id وreference_number وamount وreceipt_image. استلام الملف، والتحقق من التحويل، وتأكيد الموعد ثلاث نتائج منفصلة.

### غلاف الرد

للنجاح حقول success وmessage وdata. للخطأ success وmessage وerror_code وerrors عند وجود تفاصيل تحقق. الرموز الوظيفية موثّقة في سجل الأخطاء.

## References

[اقتراح آلية المراجعة المالية — قرارات التصميم والاعتماد](../README.md#design-chat) · [خطة التنفيذ V1.0](../الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/Medical_Appointment_Implementation_Plan.docx) · [مواصفات الواجهات والشاشات](../الملفات%20الكامله/ملفات%20وخريطه%20هيكل%20المشروع/03_Interface_Specifications.docx)

[مسارات الاتصال](API-Endpoints.md) · [رموز الاستجابة والأخطاء](Error-Codes.md) · [تسلسل رسائل الحجز والمراجعة](../05-uml/Sequence.md) · [فهرس الوثائق](../README.md)

## Revision History

9 ديسمبر 2026 · تعبئة المسودة من المراجع المبينة أعلاه.
