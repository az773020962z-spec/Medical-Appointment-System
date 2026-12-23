<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>أمان حساب الموظف</title><link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
<link rel="stylesheet" href="{{ asset('css/staff-security.css') }}"></head>
<body><main>
@if(!empty($restricted))
<h1>جلسة موظف مقيدة</h1>
<p>الإدارة والتحصيل وتغيير الصلاحيات تتطلب اتصالاً وتحققًا كاملاً. لا تمتد الثقة عند فتح هذه الجلسة.</p>
<form method="post" action="{{ route('staff.logout') }}">@csrf<button>خروج</button></form>
@else
<a href="{{ route('staff.home') }}">لوحة الموظفين</a>
<h1>أمان الحساب والأجهزة</h1>
@if(session('status')) <p role="status">{{ session('status') }}</p> @endif
@if($errors->any()) <p role="alert">راجع بيانات التحقق وأعد المحاولة.</p> @endif
@if(isset($invitation))
<p>سلّم هذه الدعوة للمستفيد عبر قناة خاصة. تنتهي خلال عشر دقائق.</p><code dir="ltr">{{ $invitation }}</code>
@elseif(isset($secret))
<p>أدخل مفتاح الإعداد في تطبيق المصادقة، ثم اكتب الرمز خلال خمس دقائق. لا تشارك المفتاح.</p>
<code dir="ltr">{{ $secret }}</code>
<form method="post" action="{{ route('staff.security.confirm') }}">@csrf
<label>الرمز <input name="otp" autocomplete="one-time-code" pattern="[0-9]{6}" required></label><button>تأكيد</button></form>
@else
<form method="post" action="{{ route('staff.security.begin') }}">@csrf
<fieldset><legend>تسجيل العامل أو استبداله</legend>
<label>كلمة المرور <input type="password" name="current_password" autocomplete="current-password" required></label>
<label>دعوة التهيئة لأول تسجيل أو استرداد <input type="password" name="invitation" autocomplete="off"></label>
<label>رمز العامل الحالي للاستبدال <input name="otp" autocomplete="one-time-code" pattern="[0-9]{6}"></label>
<button>متابعة</button></fieldset></form>
<form method="post" action="{{ route('staff.security.trust') }}">@csrf
<fieldset><legend>توثيق هذا الجهاز لمدة 24 ساعة</legend>
<label>كلمة المرور <input type="password" name="current_password" autocomplete="current-password" required></label>
<label>رمز تطبيق المصادقة <input name="otp" autocomplete="one-time-code" pattern="[0-9]{6}" required></label>
<label>رمز الجهاز من ستة أرقام <input type="password" name="pin" autocomplete="off" pattern="[0-9]{6}" required></label>
<button>توثيق الجهاز</button></fieldset></form>
@if(request()->user('staff')->hasPermission('staff.factors.invite'))
<form method="post" action="{{ route('staff.security.invite') }}">@csrf
<fieldset><legend>دعوة موظف آخر بعد التحقق من هويته</legend>
<p>تُلغي الدعوة العامل السابق وثقة أجهزته فورًا.</p>
<label>معرّف الحساب <input name="target" required></label>
<label>رمز تطبيق المصادقة <input name="otp" autocomplete="one-time-code" pattern="[0-9]{6}" required></label>
<button>إبطال الثقة وإصدار دعوة</button></fieldset></form>
@endif
@endif
@endif
</main></body></html>
