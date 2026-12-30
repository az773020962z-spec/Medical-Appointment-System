<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إصدارات سياسات المركز</title>
</head>
<body>
<main>
    <a href="{{ route('staff.home') }}">لوحة الموظفين</a>
    <h1>إصدارات سياسات المركز</h1>
    <p>يعرض السجل الإصدارات الخاصة بهذا المركز فقط، بما فيها المنتهية والمستقبلية.</p>
    @if($choices->isNotEmpty())
        <form method="get" action="{{ route('staff.policies') }}">
            <fieldset>
                <legend>فحص فترة إصدار للمركز دون نشر</legend>
                <label>السياسة <select name="policy" required>
                    @foreach($choices as $key => $name)
                        <option value="{{ $key }}" @selected(request('policy') === $key)>{{ $name }}</option>
                    @endforeach
                </select></label>
                <label>من بداية يوم <input type="date" name="from" required value="{{ request('from') }}"></label>
                <label>حتى بداية يوم (اختياري) <input type="date" name="to" value="{{ request('to') }}"></label>
                <button>فحص الفترة</button>
            </fieldset>
        </form>
        @if($errors->any())<p role="alert">راجع الفترة وتأكد أن النهاية بعد البداية.</p>@endif
        @if($schedule !== null)
            @if($schedule->contains('scope_type', 'CENTER'))
                <p role="alert">تتداخل الفترة مع إصدار للمركز.</p>
            @elseif($schedule->contains('is_locked', true))
                <p role="alert">سياسة النظام مقفلة في هذه الفترة.</p>
            @else
                <p>لم يظهر تداخل للمركز أو قفل للنظام. يتطلب التجاوز اعتمادًا منفصلًا.</p>
            @endif
        @endif
    @endif
    @forelse($versions as $version)
        <article>
            <h2>{{ $version->name }} · الإصدار {{ $version->version_number }}</h2>
            @if($version->is_locked)<p>إصدار مقفل</p>@endif
            <p>بداية السريان <bdi>{{ $version->effective_from }}</bdi></p>
            <p>نهاية السريان <bdi>{{ $version->effective_to ?? 'غير محددة' }}</bdi></p>
        </article>
    @empty
        <p>لا توجد إصدارات مسجلة لهذا المركز.</p>
    @endforelse
    @if($versions->previousPageUrl()) <a href="{{ $versions->previousPageUrl() }}">السابق</a> @endif
    @if($versions->nextPageUrl()) <a href="{{ $versions->nextPageUrl() }}">التالي</a> @endif
</main>
</body>
</html>
