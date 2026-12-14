<?php
namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffSessionController extends Controller
{
    public function login(Request $request)
    {
        $input = $request->validate(['username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255']]);

        $guard = Auth::guard('staff');
        if (! $guard->attempt([
            ...$input,
            'is_active' => true,
            fn (Builder $query) => $query->whereExists(fn ($employee) => $employee
                ->selectRaw('1')->from('employees')->whereColumn('employees.user_id', 'users.id')),
        ])) {
            return back()->withErrors(['username' => 'تعذّر تسجيل الدخول بهذه البيانات.'])
                ->withInput($request->only('username'));
        }

        $request->session()->regenerate();

        return redirect()->route('staff.home');
    }

    public function home(Request $request, \App\Modules\MasterData\CenterCatalog $catalog)
    {
        $user = $request->user('staff');
        if (! $user || ! $user->is_active
            || ! $user->getConnection()->table('employees')->where('user_id', $user->getKey())->exists()) {
            return $this->logout($request);
        }

        return view('dashboard.home', ['staff' => $user, 'canManageCatalog' => $catalog->managedCenter($user) !== null]);
    }

    public function logout(Request $request)
    {
        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login');
    }
}