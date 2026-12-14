<!doctype html>
<html lang="ar" dir="rtl">
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>دخول الموظفين</title>
<main>
<h1>دخول الموظفين</h1>
<form method="post" action="{{ route('staff.authenticate') }}">
    @csrf
    <p><label>اسم المستخدم <input name="username" value="{{ old('username') }}" autocomplete="username" required></label></p>
    <p><label>كلمة المرور <input type="password" name="password" autocomplete="current-password" required></label></p>
    @foreach($errors->all() as $message)<p role="alert">{{ $message }}</p>@endforeach
    <button type="submit">دخول</button>
</form>
</main>
</html>