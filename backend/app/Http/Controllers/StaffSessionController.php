<?php

namespace App\Http\Controllers;

use App\Application\StaffAdministration;
use App\Modules\MasterData\Application\CenterCatalog;
use App\Modules\MasterData\Application\CentralData;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class StaffSessionController extends Controller
{
    public function login(Request $request, EmployeeDirectory $employees)
    {
        $input = $request->validate(['username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255']]);

        $guard = Auth::guard('staff');
        if (! $guard->attempt([
            ...$input,
            'is_active' => true,
            $employees->constrainStaffLogin(...),
        ])) {
            return back()->withErrors(['username' => 'تعذّر تسجيل الدخول بهذه البيانات.'])
                ->withInput($request->only('username'));
        }

        $request->session()->regenerate();

        return redirect()->route('staff.home');
    }

    public function home(Request $request, CenterCatalog $catalog, EmployeeDirectory $employees, StaffAdministration $staff, CentralData $central)
    {
        $user = $request->user('staff');
        if (! $user || ! $user->is_active
            || ! $employees->hasEmployee($user)) {
            return $this->logout($request);
        }

        $center = $user->account_type === 'STAFF' ? $employees->activeCenter($user->id) : null;
        $sole = $center && $employees->soleActiveCenter($center);

        return view('dashboard.home', [
            'recordCenter' => $center,
            'singleRecordCenter' => $sole,
            'reviewsReady' => $sole && config('server.role') === 'CLOUD' && Schema::hasColumn('patients', 'owner_role') && Schema::hasTable('beneficiary_link_requests'),
            'staff' => $user,
            'centralSections' => array_filter(CentralData::SECTIONS, fn ($key) => $central->allowed($user, $key), ARRAY_FILTER_USE_KEY),
            'canManageEmployees' => $staff->managedCenter($user) !== null,
            'canManageCatalog' => $catalog->managedCenter($user) !== null,
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login');
    }
}
