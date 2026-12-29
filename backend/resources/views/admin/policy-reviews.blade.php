<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدارة السياسات</title>
<link rel="stylesheet" href="{{ asset('css/policy-reviews.css') }}">
</head>
<body>
<aside><strong>الإدارة المركزية</strong><a href="{{ route('staff.home') }}">لوحة الموظفين</a>
<a aria-current="page" href="{{ route('staff.reviews') }}">السياسات والإصدارات</a></aside>
<main>
<header>الإعدادات / إدارة السياسات</header>
<h1>السياسات والإصدارات</h1>
<p>كل تعديل إصدار مستقل. لا تتغير الالتزامات السابقة. يسري النطاق الأخص ما لم يقفله نطاق أعلى.</p>
@if(session('policy_status'))<p role="status">{{ session('policy_status') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first('current_password') ?: $errors->first('restore_version_id') ?: $errors->first('period') ?: 'راجع السياسة والنطاق والفترة وتأكيد الاعتماد.' }}</p>@endif
<section>
<h2>السياسة السارية الآن</h2>
<form method="get" action="{{ route('staff.reviews') }}">
    <label>السياسة<select name="policy_key" required>
        @foreach($keys as $key => $definition)
            <option value="{{ $key }}" @selected(($context['policy_key'] ?? '') === $key)>{{ $definition[0] }}</option>
        @endforeach
    </select></label>
    <label>النطاق<select name="scope_type" required>
        @foreach(['SYSTEM'=>'النظام','CENTER'=>'المركز','DEPARTMENT'=>'القسم','DOCTOR'=>'الطبيب','SHIFT'=>'استثناء الوردية'] as $scope => $title)
            <option value="{{ $scope }}" @selected(($context['scope_type'] ?? '') === $scope)>{{ $title }}</option>
        @endforeach
    </select></label>
    <label>معرّف النطاق عدا النظام<input name="scope_id" dir="ltr" value="{{ $context['scope_id'] ?? '' }}"></label>
    <button>عرض السياسة السارية</button>
</form>
@if($effective)
    <p>القيمة {{ json_decode($effective->configuration, true)[$context['policy_key']] ?? 'غير متاحة' }}
        · الإصدار {{ $effective->version_number }} · النطاق {{ $effective->scope_type }}
        <bdi>{{ $effective->scope_id }}</bdi> · النفاذ <bdi>{{ $effective->effective_from }}</bdi>
        · {{ $effective->is_locked ? 'مقفل' : 'غير مقفل' }}</p>
@elseif(isset($context['policy_key']))
    <p role="status">لا يوجد إصدار سارٍ لهذا السياق.</p>
@endif
</section>
<div class="workspace">
<section>
<h2>المراجعة وسجل النشر</h2>
<p>كل تعديل للسياسة عملية إدارية حساسة تتطلب مراجعة مستقلة وتأكيد الأثر وكلمة المرور الحالية قبل النشر.</p>
@forelse($reviews as $item)
<article>
    <strong>{{ $item->name }} · {{ $item->amount }}</strong>
    <span>{{ $item->is_locked ? 'مقفل' : 'قابل للتجاوز المقيد' }}</span>
    <p>{{ $item->scope_type }} <bdi>{{ $item->scope_id }}</bdi></p>
    <p><bdi>{{ $item->effective_from }}</bdi> ← <bdi>{{ $item->effective_to ?? 'مفتوح' }}</bdi></p>
    <p>الحجوزات المرتبطة بإصدارات هذه السياسة في النطاق نفسه: {{ $item->retained_commitments }}.
        تبقى مرتبطة بإصداراتها. يطبّق الإصدار الجديد عند حسم السياسة للالتزامات الجديدة بعد النفاذ.</p>
    @if($item->version_number)
        إصدار {{ $item->version_number }} · <bdi>{{ $item->published_version_id }}</bdi> · {{ $item->effective_from > now()->toDateTimeString() ? 'مجدول' : ($item->effective_to && $item->effective_to <= now()->toDateTimeString() ? 'منتهي' : 'سارٍ') }}
    @elseif($item->author_id === $user || ! $approve)
        بانتظار مراجع مستقل
    @else
        <details><summary>مراجعة واعتماد النشر</summary>
        <form method="post" action="{{ route('staff.reviews.publish', $item->id) }}">
            @csrf
            <label><input type="checkbox" name="confirm" required> راجعت القيمة والنطاق وفترة السريان وأثر القفل والالتزامات قبل النشر.</label>
            <label>كلمة المرور الحالية<input type="password" name="current_password" autocomplete="current-password" required></label>
            <button>اعتماد ونشر الإصدار</button>
        </form></details>
    @endif
</article>
@empty<p>لا توجد طلبات مراجعة بعد.</p>@endforelse
@if($reviews->previousPageUrl())<a href="{{ $reviews->previousPageUrl() }}">السابق</a>@endif
@if($reviews->nextPageUrl())<a href="{{ $reviews->nextPageUrl() }}">التالي</a>@endif
</section>
@if($propose)
<form class="proposal" method="post" action="{{ route('staff.reviews.submit') }}">
    @csrf
    <h2>اقتراح إصدار</h2>
    <label>السياسة والقيمة المعتمدة<select name="policy_key" required>
        @foreach($keys as $key => $definition)<option value="{{ $key }}" @selected(old('policy_key') === $key)>{{ $definition[0] }} · {{ $definition[1] }}</option>@endforeach
    </select></label>
    <label>النطاق<select name="scope_type" required>
        @foreach(['SYSTEM'=>'النظام','CENTER'=>'المركز','DEPARTMENT'=>'القسم','DOCTOR'=>'الطبيب','SHIFT'=>'استثناء الوردية'] as $scope => $title)
            <option value="{{ $scope }}" @selected(old('scope_type') === $scope)>{{ $title }}</option>
        @endforeach
    </select></label>
    <label>معرّف النطاق عدا النظام<input name="scope_id" dir="ltr" value="{{ old('scope_id') }}" placeholder="UUID"></label>
    <label>الرجوع إلى إصدار معتمد سابقًا (اختياري)
        <input name="restore_version_id" dir="ltr" value="{{ old('restore_version_id') }}" placeholder="UUID">
    </label>
    <p>الرجوع يمر بالمراجعة والنشر كإصدار جديد. تبقى الالتزامات السابقة على إصداراتها.</p>
    <label>من بداية يوم مستقبلي<input type="date" name="from" required value="{{ old('from') }}"></label>
    <label>حتى بداية يوم<input type="date" name="to" required value="{{ old('to') }}"></label>
    <label><input type="checkbox" name="locked" value="1" @checked(old('locked'))> قفل التجاوز في النطاقات الأدنى</label>
    <label>كلمة المرور الحالية<input type="password" name="current_password" autocomplete="current-password" required></label>
    <button>إرسال للمراجعة</button>
</form>
@endif
</div></main></body></html>
