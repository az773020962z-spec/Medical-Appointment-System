<!doctype html>
<html lang="ar" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>طلبات تفويض المستفيدين</title>
<link rel="stylesheet" href="{{ asset('css/design-system.css') }}"><link rel="stylesheet" href="{{ asset('css/staff-records.css') }}"></head>
<body class="records-shell">
<aside class="records-sidebar"><strong>{{ config('app.name') }}</strong><nav>
<a href="{{ route('staff.home') }}">لوحة الموظفين</a>
<a aria-current="page" href="{{ route('staff.beneficiaries') }}">طلبات التفويض</a></nav></aside>
<div class="records-content"><header class="records-topbar">إدارة المركز</header><main>
<p class="records-path">المرضى / المراجعة</p><h1>طلبات تفويض المستفيدين</h1>
@if(session('status'))<p role="status" class="records-feedback">{{ session('status') }}</p>@endif
@if($errors->any())<p role="alert" class="records-error">{{ $errors->first() }}</p>@endif
<section class="records-card">
<p class="records-note">طابق رقم الطلب وهوية مقدّمه والمستفيد مع دليل التفويض خارج النظام. لا تُدخل صورة الوثيقة أو بياناتها.</p>
@forelse($requests as $item)
<details><summary><bdi>{{ $item->id }}</bdi> · {{ $item->relationship }} · {{ $item->created_at }}</summary>
<form action="{{ route('staff.beneficiaries.decide',$item->id) }}" method="post">@csrf
<label>رقم ملف المريض عند الاعتماد<input name="patient_number" maxlength="30" autocomplete="off"></label>
<label>مرجع التحقق فقط<input required name="review_reference" maxlength="100" autocomplete="off"></label>
<label>كلمة المرور الحالية<input required type="password" name="current_password" autocomplete="current-password"></label>
<button name="decision" value="ACTIVE">اعتماد الربط بعد التحقق</button>
<button name="decision" value="REJECTED">رفض الطلب</button>
</form></details>
@empty<p>لا توجد طلبات معلقة.</p>@endforelse
{{ $requests->links() }}</section></main></div></body></html>