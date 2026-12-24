<!doctype html>
<html lang="ar" dir="rtl">
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>لوحة الموظفين</title>
<main>
<h1>لوحة الموظفين</h1>
@if(config('server.role') === 'CLOUD')
    <a href="{{ route('staff.security') }}">أمان الحساب والأجهزة</a>
@endif
<p>{{ $staff->full_name }}</p>
@if($staff->hasPermission('technical.errors.view'))
    <p><a href="{{ route('staff.technical.errors') }}">أخطاء التشغيل</a></p>
@endif
@if($canManageEmployees)
    <p><a href="{{ route('staff.employees') }}">إدارة الموظفين</a></p>
@endif
@if($canManageCatalog)
    <p><a href="{{ route('staff.policies') }}">إصدارات سياسات المركز</a></p>
    <p><a href="{{ route('staff.catalog') }}">الأقسام والغرف</a></p>
@endif
<form method="post" action="{{ route('staff.logout') }}">@csrf<button type="submit">تسجيل الخروج</button></form>
</main>
</html>