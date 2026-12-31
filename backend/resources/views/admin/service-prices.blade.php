<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>الأطباء والخدمات · إصدارات الأسعار</title>
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
    <link rel="stylesheet" href="{{ asset('css/staff-records.css') }}">
</head>
<body class="records-shell">
    <aside class="records-sidebar">
        <strong>{{ config('app.name') }}</strong>
        <nav aria-label="الإدارة">
            <a href="{{ route('staff.home') }}">لوحة الموظفين</a>
            <a href="{{ route('staff.service-prices') }}" aria-current="page">الأطباء والخدمات</a>
        </nav>
    </aside>
    <div class="records-content">
        <header class="records-topbar">إدارة المركز</header>
        <main>
            <p class="records-path">الإدارة / الأطباء والخدمات</p>
            <h1>الأطباء والخدمات</h1>
            @if(session('status')) <p class="records-feedback" role="status">{{ session('status') }}</p> @endif
            <div class="records-workspace">
                <section class="records-card" aria-labelledby="price-history">
                    <h2 id="price-history">الخدمات وإصدارات الأسعار</h2>
                    <div class="records-table" tabindex="0" role="region" aria-labelledby="price-history">
                        <table>
                            <thead><tr><th scope="col">الخدمة</th><th scope="col">الطبيب</th><th scope="col">السعر</th><th scope="col">ساري من</th><th scope="col">إلى</th></tr></thead>
                            <tbody>
                            @forelse($prices as $row)
                                <tr>
                                    <td>{{ $row->name }}</td><td>{{ $row->full_name }}</td>
                                    <td><bdi>{{ $row->price ?? '—' }}</bdi></td>
                                    <td><bdi>{{ $row->effective_from ?? '—' }}</bdi></td>
                                    <td><bdi>{{ $row->effective_to ?? '—' }}</bdi></td>
                                </tr>
                            @empty
                                <tr><td colspan="5">لا توجد خدمات مرتبطة بأطباء في نطاقك.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $prices->links() }}
                </section>
                <section class="records-card" aria-labelledby="publish-price">
                    <h2 id="publish-price">إصدار سعر جديد</h2>
                    @if($errors->any())
                        <ul class="records-feedback records-error" role="alert">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    @endif
                    <form method="post" action="{{ route('staff.service-prices.store') }}">
                        @csrf
                        <label>خدمة الطبيب
                            <select name="doctor_service_id" required>
                                <option value="">اختر الخدمة</option>
                                @foreach($services as $service)
                                    <option value="{{ $service->id }}" @selected(old('doctor_service_id') === $service->id)>{{ $service->name }} · {{ $service->full_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>السعر الجديد <input type="number" min="0" step="0.01" name="price" required value="{{ old('price') }}"></label>
                        <label>النفاذ بتوقيت الخادم <input type="datetime-local" name="effective_from" required value="{{ old('effective_from') }}"></label>
                        <label>نهاية النفاذ <input type="datetime-local" name="effective_to" value="{{ old('effective_to') }}"></label>
                        <label>كلمة المرور الحالية <input type="password" name="current_password" autocomplete="current-password" required></label>
                        <p class="records-note">يبقى تاريخ الأسعار محفوظًا عند نشر إصدار جديد.</p>
                        <button @disabled($services->isEmpty())>حفظ إصدار السعر</button>
                    </form>
                </section>
            </div>
        </main>
    </div>
</body>
</html>