<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>المرضى</title>
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
    <link rel="stylesheet" href="{{ asset('css/staff-records.css') }}">
</head>
<body class="records-shell">
<aside class="records-sidebar"><strong>مواعيدي</strong><nav aria-label="الاستقبال">
    <a href="{{ route('staff.home') }}">لوحة الموظفين</a>
    <a href="{{ route('staff.patients') }}" aria-current="page">المرضى</a>
</nav></aside>
<div class="records-content">
    <header class="records-topbar">الاستقبال</header>
    <main>
        <p class="records-path">العمليات / المرضى</p>
        <div class="records-heading"><h1>المرضى</h1><a class="records-action" href="#new-patient">إضافة مريض</a></div>
        @if($errors->any() && old('_method'))<p class="records-error" role="alert">{{ $errors->first() }}</p>@endif
        @if(session('status'))<p class="records-feedback" role="status">{{ session('status') }}</p>@endif
        <section class="records-card">
            <form class="records-search" method="get" action="{{ route('staff.patients') }}">
                <label>البحث بالاسم أو الهاتف أو رقم الملف
                    <input type="search" name="search" value="{{ $search }}" maxlength="150">
                </label>
                <button>بحث</button>
            </form>
            <div class="records-table">
                <table>
                    <thead><tr><th scope="col">المريض</th><th scope="col">رقم الملف</th><th scope="col">الهاتف</th><th>الإجراء</th></tr></thead>
                    <tbody>
                    @forelse($patients as $patient)
                        <tr><td>{{ $patient->full_name }}</td><td><bdi>{{ $patient->patient_number }}</bdi></td><td><bdi>{{ $patient->phone ?? '—' }}</bdi></td>
<td>@if($patient->owner_role==='LOCAL')
<details><summary>تعديل</summary>
<form method="post" action="{{ route('staff.patients.update',$patient->id) }}">
@csrf @method('PATCH')
<label>الاسم الكامل<input name="full_name" value="{{ $patient->full_name }}" maxlength="150" required></label>
<label>الهاتف<input name="phone" dir="ltr" value="{{ $patient->phone }}"></label>
<label>تاريخ الميلاد<input type="date" name="birth_date" value="{{ $patient->birth_date }}"></label>
<button>حفظ التعديل</button>
</form></details>
@else للقراءة فقط @endif</td></tr>
                    @empty
                        <tr><td colspan="4">لا توجد ملفات مطابقة.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $patients->links() }}
        </section>
        <section class="records-modal" id="new-patient" aria-labelledby="patient-title">
            <div class="records-card">
                <div class="records-heading"><h2 id="patient-title">إضافة مريض جديد</h2><a href="{{ route('staff.patients') }}">إغلاق</a></div>
                @if($errors->any() && !old('_method'))
                    <ul class="records-feedback records-error" role="alert">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                @endif
                <form method="post" action="{{ route('staff.patients.store') }}">
                    @csrf
                    <label>الاسم الكامل<input name="full_name" value="{{ old('full_name') }}" maxlength="150" required></label>
                    <label>رقم الهاتف<input type="tel" name="phone" dir="ltr" value="{{ old('phone') }}" placeholder="+967…" autocomplete="off"></label>
                    <label>تاريخ الميلاد<input type="date" name="birth_date" value="{{ old('birth_date') }}"></label>
                    <button>حفظ المريض</button>
                </form>
            </div>
        </section>
    </main>
</div>
</body>
</html>
