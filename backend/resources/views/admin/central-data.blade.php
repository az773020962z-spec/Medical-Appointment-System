<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<link rel="stylesheet" href="{{ asset('css/central-data.css') }}">
</head>
<body>
<aside><strong>الإدارة المركزية</strong>
<a href="{{ route('staff.home') }}">لوحة الموظفين</a>
@foreach($sections as $key => $label)
<a href="{{ route('central.index', $key) }}" @if($key === $section) aria-current="page" @endif>{{ $label[1] }}</a>
@endforeach
</aside><main>
<nav><a href="{{ route('staff.home') }}">لوحة الموظفين</a> / إدارة مركزية</nav>
<h1>{{ $title }}</h1>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@php($field = ['methods'=>'name', 'accounts'=>'account_name', 'references'=>'label'][$section])
<div class="workspace">
<form class="create" method="post" action="{{ route('central.store', $section) }}">
@csrf
<h2>إضافة سجل</h2>
<label>الاسم<input name="{{ $field }}" maxlength="{{ $section === 'methods' ? 100 : 150 }}" required></label>
@if($section === 'methods')
<label>النوع<select name="method_type"><option value="CASH">نقد</option><option value="WALLET">محفظة</option></select></label>
<label>رمز المزوّد للمحفظة فقط<input name="provider_code" maxlength="30"></label>
@elseif($section === 'accounts')
<label>وسيلة الدفع<select required name="payment_method_id"><option value="">اختر وسيلة نشطة</option>
@foreach($methods as $method) @if($method->is_active)<option value="{{ $method->id }}">{{ $method->name }}</option>@endif @endforeach
</select></label>
<label>رقم الحساب من المزوّد<input dir="ltr" name="account_number" autocomplete="off" maxlength="100" required></label>
@else
<label>الفئة<input name="category" maxlength="50" required></label>
<label>الرمز<input name="code" maxlength="50" required></label>
@endif
<label>رمز تطبيق المصادقة<input name="otp" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" required></label>
<button>إضافة</button>
</form>
<section><h2>السجلات</h2>
@forelse($records as $row)
<form method="post" action="{{ route('central.update', [$section, $row->id]) }}">
@csrf @method('PATCH')
<strong>
@if($section === 'methods'){{ $row->method_type === 'CASH' ? 'نقد' : 'محفظة' }} {{ $row->provider_code }}
@elseif($section === 'accounts'){{ $methods->get($row->payment_method_id)?->name }}
@else{{ $row->category }} / {{ $row->code }}@endif
</strong>
<label>الاسم<input name="{{ $field }}" value="{{ $row->$field }}" required></label>
<label>الحالة<select name="is_active"><option value="1" @selected($row->is_active)>نشط</option><option value="0" @selected(!$row->is_active)>معطّل</option></select></label>
<label>رمز تطبيق المصادقة<input name="otp" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" required></label>
<button>حفظ</button>
</form>
@empty<p>لا توجد سجلات.</p>@endforelse
@if($records->previousPageUrl())<a href="{{ $records->previousPageUrl() }}">السابق</a>@endif
@if($records->nextPageUrl())<a href="{{ $records->nextPageUrl() }}">التالي</a>@endif
</section></div></main></body></html>
