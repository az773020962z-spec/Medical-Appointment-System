<!doctype html>
<html lang="ar" dir="rtl">
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>لوحة الموظفين</title>
<main>
<h1>لوحة الموظفين</h1>
<p>{{ $staff->full_name }}</p>
@if($staff->hasPermission('technical.errors.view'))
    <p><a href="{{ route('staff.technical.errors') }}">أخطاء التشغيل</a></p>
@endif
@if(app(\App\Application\PolicyPublication::class)->allowed($staff, 'policies.propose') || app(\App\Application\PolicyPublication::class)->allowed($staff, 'policies.approve'))
    <p><a href="{{ route('staff.reviews') }}">السياسات المركزية والاعتماد</a></p>
@endif
@if($canManageEmployees)
    <p><a href="{{ route('staff.employees') }}">إدارة الموظفين</a></p>
@endif
@foreach($centralSections as $section => $info)
    <p><a href="{{ route('central.index', $section) }}">{{ $info[1] }}</a></p>
@endforeach
@if(config('server.role') === 'CLOUD')
    @if($reviewsReady && $staff->hasPermission('patients.beneficiaries.review'))
        <p><a href="{{ route('staff.beneficiaries') }}">مراجعة تفويض المستفيدين</a></p>
    @endif
    @if($singleRecordCenter && $staff->hasPermission('doctors.manage'))
        <p><a href="{{ route('staff.doctor-catalog','doctors') }}">الأطباء والتخصصات والخدمات</a></p>
    @endif
    @if($recordCenter && $staff->hasPermission('service_prices.manage'))
        <p><a href="{{ route('staff.service-prices') }}">إصدارات الأسعار</a></p>
    @endif
@elseif(config('server.role') === 'LOCAL' && $singleRecordCenter && $staff->hasPermission('patients.reception.manage'))
    <p><a href="{{ route('staff.patients') }}">ملفات المرضى</a></p>
@endif
@if($canManageCatalog)
    <p><a href="{{ route('staff.policies') }}">إصدارات سياسات المركز</a></p>
    <p><a href="{{ route('staff.catalog') }}">الأقسام والغرف</a></p>
@endif
<form method="post" action="{{ route('staff.logout') }}">@csrf<button type="submit">تسجيل الخروج</button></form>
</main>
</html>