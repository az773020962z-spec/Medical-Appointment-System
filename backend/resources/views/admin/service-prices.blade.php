<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إصدارات أسعار الخدمات</title>
    <link rel="stylesheet" href="{{ asset('css/central-data.css') }}">
</head>
<body>
<main>
    <a href="{{ route('staff.home') }}">لوحة الموظفين</a>
    <h1>إصدارات أسعار الخدمات</h1>
    @if(session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
    <form method="post" action="{{ route('staff.service-prices.store') }}">
        @csrf
        <label>معرّف ارتباط الطبيب بالخدمة <input name="doctor_service_id" required dir="ltr" value="{{ old('doctor_service_id') }}"></label>
        <label>السعر <input type="number" min="0" step="0.01" name="price" required value="{{ old('price') }}"></label>
        <label>النفاذ بتوقيت الخادم <input type="datetime-local" name="effective_from" required value="{{ old('effective_from') }}"></label>
        <label>نهاية النفاذ <input type="datetime-local" name="effective_to" value="{{ old('effective_to') }}"></label>
        <label>كلمة المرور الحالية <input type="password" name="current_password" autocomplete="current-password" required></label>
        <button>إنشاء إصدار</button>
    </form>
    <table>
        <thead><tr><th>الطبيب</th><th>الخدمة</th><th>معرّف الارتباط</th><th>السعر</th><th>من</th><th>إلى</th></tr></thead>
        <tbody>
        @forelse($prices as $row)
            <tr><td>{{ $row->full_name }}</td><td>{{ $row->name }}</td><td><bdi>{{ $row->id }}</bdi></td><td>{{ $row->price ?? '—' }}</td><td>{{ $row->effective_from }}</td><td>{{ $row->effective_to }}</td></tr>
        @empty
            <tr><td colspan="6">لا توجد خدمات مرتبطة بأطباء في نطاقك.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $prices->links() }}
</main>
</body>
</html>
