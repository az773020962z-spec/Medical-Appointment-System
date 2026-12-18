# خادم Laravel لنظام حجز المواعيد الطبية

التنظيم الحالي في [تقرير المعمارية](../docs/09-development-guide/Architecture-Review.md). المتحكمات تستدعي Application؛ الكتابة في Infrastructure داخل الوحدة المالكة. فصلت إدارة الحساب والموظف والتدقيق مع الحفاظ على المعاملة. MedicalAccount باقٍ في مساره لتوافق رموز Sanctum.

للتحقق من backend شغّل `php artisan test --no-ansi`، ومن جذر المستودع `python deployment/scripts/check_architecture.py`. TestCase يرفض أي قاعدة غير SQLite :memory: قبل fixtures. لا تستخدم DatabaseSeeder الافتراضي أو migrate:fresh على medical_local/medical_cloud.

هذا هو جذر الخادم داخل المستودع. إصدار Laravel الحالي المثبت هو `12.77.0`. يخدم التصميم تطبيق المرضى ومنصة الموظفين وشاشة الانتظار من مشروع واحد يُنشر محليًا وسحابيًا.

### تشغيل نسخة التطوير المجهزة

1. افتح PowerShell في جذر المستودع. تأكد من وجود `backend/artisan` وتبعيات المشروع في `backend/vendor`.
2. شغّل الخادم من النافذة الأولى بالأوامر التالية.

```powershell
Set-Location -LiteralPath '.\backend'
php artisan --version
php artisan route:list
php artisan serve --host=127.0.0.1 --port=8000
```

3. اترك الخادم يعمل. من نافذة PowerShell ثانية افحص استجابة التطبيق.

```powershell
(Invoke-WebRequest -Uri 'http://127.0.0.1:8000/up' -UseBasicParsing).StatusCode
```

النتيجة المتوقعة `200`. إذا استخدم الخادم منفذًا مختلفًا فاستعمل العنوان المعروض في نافذته. يتحقق هذا الطلب من استجابة Laravel على جهاز التطوير. يحتاج اتصال تطبيق المريض إلى تجربة مستقلة من الجهاز.

### كيف تقرأ المشروع؟

| المسار | ما يخصه |
| --- | --- |
| bootstrap/app.php وroutes/web.php | /up للصحة و/health للتشخيص المحلي. الدخول /staff/login مستقل عن /preview/staff-login. |
| routes/api.php وroutes/internal.php | [جلسة المريض السحابية](../docs/06-api/Patient-Login.md) مسجّلة. ملف internal غير مسجّل. راجع [المسارات](../docs/09-development-guide/maps/api-map.md). |
| app/Models/ | يبقى MedicalAccount.php لتوافق Sanctum. الوحدة تملك كتابة بياناتها. راجع [الملكية](../docs/03-architecture/Data-Ownership.md). |
| database/migrations/ | الترحيلات المشتركة بعد V1 للمهام وترقيم الموظف والترقيم العام وSanctum. استخدم [دليل التأسيس](../docs/09-development-guide/Fresh-Clone.md). |
| `config/database.php` | تعريفات اتصالات Laravel. استخدم دليل المرحلة لاختبار اتصال MySQL مؤقت ومحدد. |

### مسار الحجز المخطط

تنسق المواعيد `MOD-06` طلب الحجز. تتحقق المالية `MOD-07` من الدفع وتثبّت السعة `MOD-05` التخصيص عند المالك الحالي. في `FLOW-X04` قد تكون الدفعة معتمدة ويبقى تأكيد الموعد معلقًا. تعرض الواجهة النتيجتين كما وردتا من الخادم.

[دليل التنفيذ خطوة بخطوة](../docs/09-development-guide/PHASE-00-Step-by-Step.md) · [الوحدات](../docs/02-system-analysis/Modules-Guide.md) · [المسارات التصميمية](../docs/06-api/API-Endpoints.md) · [مراجع البيانات](../database/README.md) · [تطبيق المريض](../mobile/README.md)

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
