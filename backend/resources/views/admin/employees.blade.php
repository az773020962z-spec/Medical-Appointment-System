<!doctype html>
<html lang="ar" dir="rtl">
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدارة الموظفين</title>
<main>
<a href="{{ route('staff.home') }}">لوحة الموظفين</a>
<h1>إدارة الموظفين</h1>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@foreach($errors->all() as $message)<p role="alert">{{ $message }}</p>@endforeach
<h2>إضافة موظف</h2>
<form method="post" action="{{ route('staff.employees.store') }}">
@csrf
<p><label>الاسم الكامل <input name="full_name" value="{{ old('full_name') }}" maxlength="150" required></label></p>
<p><label>اسم المستخدم <input name="username" value="{{ old('username') }}" dir="ltr" maxlength="50" required></label></p>
<p><label>الهاتف بالصيغة الدولية <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+967…" dir="ltr" required></label></p>
<p><label>المسمى الوظيفي <input name="job_title" value="{{ old('job_title') }}" maxlength="100" required></label></p>
<fieldset><legend>الأدوار</legend>
@foreach($roles as $key => $label)
<label><input type="checkbox" name="role[]" value="{{ $key }}" @checked(in_array($key, (array) old('role', ['staff']), true))> {{ $label }}</label>
@endforeach
</fieldset>
<p><label>كلمة المرور (12 محرفًا على الأقل) <input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label></p>
<p><label>تأكيد كلمة المرور <input name="password_confirmation" type="password" autocomplete="new-password" required></label></p>
<label>رمز تطبيق المصادقة <input name="otp" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" required></label>
<button>إنشاء حساب الموظف</button>
</form>
<h2>موظفو المركز</h2>
<table><thead><tr><th>الاسم</th><th>اسم المستخدم</th><th>الرقم الوظيفي</th><th>الدور</th></tr></thead><tbody>
@foreach($employees as $employee)
@php($current = $assigned->get($employee->user_id, collect())->pluck('name'))
<tr><td>{{ $employee->full_name }}</td><td>{{ $employee->username }}</td><td>{{ $employee->employee_number }}</td><td>
@if($employee->user_id !== auth('staff')->id() && $current->diff(array_keys($roles))->isEmpty())
<form method="post" action="{{ route('staff.employees.role', $employee->id) }}">
@csrf @method('PATCH')
<fieldset><legend>الأدوار</legend>
@foreach($roles as $key => $label)
<label><input type="checkbox" name="role[]" value="{{ $key }}" @checked($current->contains($key))> {{ $label }}</label>
@endforeach
</fieldset>
<label>رمز تطبيق المصادقة <input name="otp" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" required></label>
<button>حفظ الأدوار</button></form>
@else
{{ $current->map(fn($name) => $name === 'center_admin' ? 'مدير المركز' : ($roles[$name] ?? $name))->join('، ') }}
@endif
</td></tr>
@endforeach
</tbody></table>
{{ $employees->links() }}
</main></html>
