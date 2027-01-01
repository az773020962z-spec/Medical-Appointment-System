<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>الأطباء والخدمات</title>
<link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
<link rel="stylesheet" href="{{ asset('css/staff-records.css') }}">
</head>
<body class="records-shell">
<aside class="records-sidebar">
    <strong>{{ config('app.name') }}</strong>
    <nav aria-label="الإدارة">
        <a href="{{ route('staff.home') }}">لوحة الموظفين</a>
        <a aria-current="page" href="{{ route('staff.doctor-catalog','doctors') }}">الأطباء والخدمات</a>
        @if(auth('staff')->user()->hasPermission('service_prices.manage'))
            <a href="{{ route('staff.service-prices') }}">إصدارات الأسعار</a>
        @endif
    </nav>
</aside>
<div class="records-content">
<header class="records-topbar">إدارة المركز</header>
<main>
<p class="records-path">الإدارة / الأطباء والخدمات</p>
<h1>الأطباء والخدمات</h1>
@if(session('status'))<p role="status" class="records-feedback">{{ session('status') }}</p>@endif
<div class="records-workspace">
<section class="records-card">
    <nav class="catalog-tabs" aria-label="تبويبات الدليل">
        @foreach(['doctors'=>'الأطباء','specialties'=>'التخصصات','services'=>'الخدمات'] as $key=>$label)
            <a href="{{ route('staff.doctor-catalog',$key) }}" @if($tab===$key) aria-current="page" @endif>{{ $label }} @if($tab===$key) ({{ $rows->total() }}) @endif</a>
        @endforeach
    </nav>
    <form class="catalog-search" method="get">
        <input name="q" placeholder="بحث بالاسم" aria-label="بحث بالاسم" value="{{ request('q') }}">
        @if($tab!=='specialties')
            <select name="department" aria-label="القسم">
                <option value="">كل الأقسام</option>
                @foreach($choices['department_id'] as $id=>$name)<option value="{{ $id }}" @selected(request('department')===$id)>{{ $name }}</option>@endforeach
            </select>
        @endif
        <button>بحث</button>
    </form>
    <div class="records-table"><table>
        <thead><tr><th>الاسم</th>@if($tab==='services')<th>المدة</th>@elseif($tab==='doctors')<th>الغرفة</th>@endif<th>الحالة</th><th>الإجراء</th></tr></thead>
        <tbody>
        @forelse($rows as $item)
            <tr><td>{{ $item->name }}</td>
            @if($tab==='services')<td>{{ $item->default_duration }} د</td>@elseif($tab==='doctors')<td>{{ $choices['room_id'][$item->room_id] ?? '—' }}</td>@endif
            <td>{{ $item->is_active?'نشط':'معطل' }}</td>
            <td><a href="{{ request()->fullUrlWithQuery(['edit'=>$item->id]) }}#editor">تعديل</a></td></tr>
        @empty
            <tr><td colspan="4">لا توجد نتائج مطابقة.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $rows->links() }}
</section>
<section class="records-card" id="editor">
    <h2>{{ $edit ? 'تعديل '.$edit->name : ['doctors'=>'إضافة طبيب','services'=>'إضافة خدمة','specialties'=>'إضافة تخصص'][$tab] }}</h2>
    @if($errors->any())<ul role="alert" class="records-feedback records-error">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="post" action="{{ route('staff.doctor-catalog.save',$tab) }}">
        @csrf
        @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
        @if($tab==='doctors')
            <label>اللقب<input name="title" value="{{ old('title',$edit?->title) }}"></label>
            @foreach(['employee_id'=>'الموظف','room_id'=>'الغرفة','specialty_id'=>'إضافة تخصص','department_id'=>'إضافة قسم','service_id'=>'ربط خدمة'] as $key=>$label)
                @continue($edit && $key==='employee_id')
                <label>{{ $label }}<select name="{{ $key }}" @required($key==='employee_id')>
                    <option value="">—</option>
                    @foreach($choices[$key] as $id=>$name)<option value="{{ $id }}" @selected(old($key,$key==='room_id'?$edit?->room_id:null)===$id)>{{ $name }}</option>@endforeach
                </select></label>
            @endforeach
            <label>مدة الخدمة الجديدة بالدقائق<input name="duration_minutes" type="number" min="1" value="{{ old('duration_minutes') }}"></label>
        @else
            <label>الاسم<input name="name" required value="{{ old('name',$edit?->name) }}"></label>
            @if($tab==='services')<label>المدة بالدقائق<input name="default_duration" type="number" min="1" required value="{{ old('default_duration',$edit?->default_duration) }}"></label>@endif
        @endif
        <label>الحالة<select name="is_active"><option value="1">نشط</option><option value="0" @selected(!old('is_active',$edit?->is_active??1))>معطل</option></select></label>
        <label>كلمة المرور الحالية<input name="current_password" autocomplete="current-password" type="password" required></label>
        <button>حفظ</button>
        @if($edit)<a href="{{ route('staff.doctor-catalog',$tab) }}">إلغاء التعديل</a>@endif
    </form>
</section>
</div>
</main>
</div>
</body>
</html>
