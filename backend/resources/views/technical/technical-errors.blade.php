<!doctype html>
<html lang="ar" dir="rtl">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تشخيص أخطاء التشغيل</title>
<main>
<a href="{{ route('staff.home') }}">لوحة الموظفين</a>
<h1>أخطاء التشغيل</h1>
<p>آخر 50 خطأ متاحًا خلال الأيام السبعة الأخيرة على هذا الخادم.</p>
@if($errors === [])
    <p>لا توجد أخطاء مسجّلة خلال هذه الفترة.</p>
@else
    <div style="overflow-x: auto">
    <table>
        <thead><tr><th>الوقت</th><th>نوع الخطأ</th><th>المسار</th><th>الملف والسطر</th><th>معرّف الطلب</th></tr></thead>
        <tbody>
        @foreach($errors as $error)
            <tr>
                <td><bdi>{{ $error['time'] }}</bdi></td>
                <td><bdi>{{ $error['error'] }}</bdi></td>
                <td><bdi>{{ $error['route'] ?? 'غير متاح' }}</bdi></td>
                <td><bdi>{{ $error['location'] ?? 'غير متاح' }}</bdi></td>
                <td><bdi>{{ $error['request_id'] ?? 'غير متاح' }}</bdi></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
@endif
</main>
</html>