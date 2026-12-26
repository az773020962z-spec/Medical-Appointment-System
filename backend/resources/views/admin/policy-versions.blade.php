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
    @forelse($versions as $version)
        <article>
            <h2>{{ $version->name }} · الإصدار {{ $version->version_number }}</h2>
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
