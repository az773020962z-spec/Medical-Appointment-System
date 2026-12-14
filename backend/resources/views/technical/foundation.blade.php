<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>اتصال الخادم | لوحة الموظفين</title>
    <style>
        * { box-sizing: border-box }
        body { margin: 0; background: #f8fafc; color: #163332; font: 1rem/1.8 Cairo, Tahoma, sans-serif }
        header { background: #0b514c; color: white; padding: 1rem 5vw; display:flex; justify-content:space-between; gap:1rem }
        .layout { max-width: 70rem; margin: 2rem auto; padding: 0 1rem; display: grid; grid-template-columns: 12rem 1fr; gap: 2rem }
        nav a { display:block; color:#0f766e; background:#e1f2ef; padding:.6rem 1rem; border-radius:.5rem }
        article { padding: clamp(1rem,4vw,2.5rem); background:white; border:1px solid #cbdad8; border-radius:.75rem }
        h1 { margin-top:0 }
        button { background:#0f766e; color:white; border:0; border-radius:.45rem; font:inherit; cursor:pointer; padding:.5rem 1.2rem }
        [role=alert] { color:#991b1b } [role=status] { color:#176342; overflow-wrap:anywhere }
        @media(max-width:42rem){.layout{grid-template-columns:1fr;gap:1rem}}
    </style>
</head>
<body>
<header><strong>لوحة الموظفين</strong><span>{{ config('server.role') === 'CLOUD' ? 'الخادم السحابي' : 'الخادم المحلي' }}</span></header>
<div class="layout">
    <nav aria-label="التنقل"><a href="{{ route('foundation') }}" aria-current="page">اتصال الخادم</a></nav>
    <main><article><h1>اتصال قاعدة البيانات</h1>
        <p>تحقّق من اتصال هذا الخادم بقاعدته وسجّل نتيجة الفحص في سجل التدقيق.</p>
        <form method="post" action="{{ route('foundation.record') }}">@csrf
            <button type="submit">فحص الاتصال وتسجيل النتيجة</button>
        </form>
        @error('connection') <p role="alert">{{ $message }}</p> @enderror
        @if(session('checked')) <p role="status">نجح الفحص. معرّف الطلب <bdi>{{ session('checked') }}</bdi></p> @endif
    </article></main>
</div></body></html>
