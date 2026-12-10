# README · مفاتيح الربط ومسار المراجعة

Status: Draft

## Purpose

تتبع العلاقات التالية مسار الحجز الإلكتروني `FLOW-M05` ثم انتقال المريض إلى الحضور والزيارة. حالة القيد في هذه الصفحة مستمدة من التصميم.

## Content

| الحقل المرجعي | الوجهة | المعنى عند فحص البيانات |
| --- | --- | --- |
| `patient_accounts.user_id` و`patient_id` | `users` و`patients` | الزوج يربط حسابًا بملف مستفيد مع حالة تفويض. |
| `appointments.booked_by` و`patient_id` | `users` و`patients` | يمكن لصاحب الحساب الحجز لمستفيد آخر مخوّل. |
| `appointments.doctor_service_id` و`shift_id` | `doctor_services` و`shifts` | يُفحص توافق الطبيب والخدمة والوردية. |
| `capacity_allocations.pool_id` و`appointment_id` | `capacity_pools` و`appointments` | للموعد تاريخ تخصيصات وتخصيص فعّال واحد على الأكثر. |
| `financial_obligations.appointment_id` | `appointments` | يتبع الالتزام حجزًا بعينه. |
| `payments.obligation_id` | `financial_obligations` | الارتباط اختياري في التصميم. تُراجع الدفعة المستقلة عند التسوية. |
| `attendance_records.appointment_id` | `appointments` | مرجع فريد في التصميم يمنع تكرار سجل الحضور. |
| `queue_entries.attendance_id` | `attendance_records` | إدراج في الطابور بعد تقييم الجاهزية. |
| `visits.appointment_id` و`parent_visit_id` | `appointments` و`visits` | مرجع الحجز فريد والمتابعة ترتبط بزيارة سابقة عند الحاجة. |

يحتاج قيد الحضور في `FLOW-M07` إلى مطابقة في مخطط أعمال فعلي. يحفظ سجل المراجعة الإحالة إلى `MOD-08` و`UGR-014`.

## References

[حقول الجداول](../../docs/04-database/Data-Dictionary.md) · [مسارات العمل](../../docs/02-system-analysis/Workflows.md) · [قيود السلامة](../constraints/README.md) · [فهرس البيانات](../README.md)

## Revision History

10 ديسمبر 2026 · تعبئة الدليل وفق مراجع المشروع وحالة التأسيس.
