<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>الأقسام والغرف</title>
</head>
<body>
<main>
    <a href="{{ route('staff.home') }}">لوحة الموظفين</a>
    <h1>الأقسام والغرف</h1>
    @if(session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if($errors->any())
        <ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    <section>
        <h2>أقسام المركز</h2>
        <form method="post" action="{{ route('staff.catalog.department') }}">
            @csrf
            <label>اسم القسم <input name="name" value="{{ old('name') }}" required maxlength="100"></label>
            <button>إضافة قسم</button>
        </form>
        <ul>
            @forelse($departments as $department)
                <li>{{ $department->name }} @unless($department->is_active)(غير فعّال)@endunless</li>
            @empty
                <li>لا توجد أقسام مسجلة.</li>
            @endforelse
        </ul>
    </section>
    <section>
        <h2>غرف المركز</h2>
        <form method="post" action="{{ route('staff.catalog.room') }}">
            @csrf
            <p>يُخصّص رقم الغرفة تلقائيًا عند الحفظ.</p>
            <label>اسم الغرفة (اختياري) <input name="room_name" value="{{ old('room_name') }}" maxlength="100"></label>
            <button>إضافة غرفة</button>
        </form>
        <ul>
            @forelse($rooms as $room)
                <li>{{ $room->room_number }} @if($room->name) — {{ $room->name }} @endif @unless($room->is_active)(غير فعّالة)@endunless</li>
            @empty
                <li>لا توجد غرف مسجلة.</li>
            @endforelse
        </ul>
    </section>
</main>
</body>
</html>
