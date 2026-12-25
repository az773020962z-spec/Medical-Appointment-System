<?php

namespace App\Http\Controllers;

use App\Application\StaffAdministration;
use App\Modules\Authentication\Presentation\StaffAccountRules;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffManagementController extends Controller
{
    public function __construct(private StaffAdministration $staff) {}

    public function index(Request $request)
    {
        $center = $this->staff->center($request->user('staff'));

        return view('admin.employees', $this->staff->listing($center));
    }

    public function store(Request $request)
    {
        $center = $this->staff->center($request->user('staff'));
        $data = $request->validate([
            ...StaffAccountRules::creation(checkUnique: true),
            'job_title' => 'required|string|max:100',
            ...$this->roleRules($request),
        ]);
        $this->staff->create($center, $request->user('staff')->id, $data);

        return to_route('staff.employees')->with('status', 'تم إنشاء حساب الموظف.');
    }

    private function roleRules(Request $request): array
    {
        $allowed = Rule::in(array_keys(StaffAdministration::ROLES));

        return is_array($request->input('role'))
            ? ['role' => ['required', 'array', 'list', 'min:1', 'max:'.count(StaffAdministration::ROLES)],
                'role.*' => ['required', 'string', 'distinct', $allowed]]
            : ['role' => ['required', 'string', $allowed]];
    }

    public function updateRole(Request $request, string $employee)
    {
        $center = $this->staff->center($request->user('staff'));
        $role = $request->validate($this->roleRules($request))['role'];
        $this->staff->updateRole($center, $request->user('staff')->id, $employee, $role);

        return to_route('staff.employees')->with('status', 'تم حفظ الأدوار.');
    }
}
