<?php

namespace App\Http\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffManagementController extends Controller
{
    private const ROLES = ['staff' => 'موظف', 'technician' => 'فني'];

    private function center(Request $request): string
    {
        $actor = $request->user('staff');
        abort_unless($actor?->hasPermission('staff.manage') && $actor->hasPermission('roles.manage'), 403);
        $id = DB::table('employees as e')->join('medical_centers as c', 'c.id', '=', 'e.center_id')
            ->where('e.user_id', $actor->id)->where('e.employment_status', 'ACTIVE')
            ->where('c.is_active', true)->value('c.id');
        abort_unless($id, 403);
        return $id;
    }

    public function index(Request $request)
    {
        $center = $this->center($request);
        $employees = DB::table('employees as e')->join('users as u', 'u.id', '=', 'e.user_id')
            ->where('e.center_id', $center)->orderBy('u.full_name')->orderBy('e.id')
            ->paginate(25, ['e.id', 'e.user_id', 'e.employee_number', 'u.full_name', 'u.username']);
        $assigned = DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->whereIn('ur.user_id', $employees->pluck('user_id'))->get(['ur.user_id', 'r.name'])->groupBy('user_id');
        return view('admin.employees', ['employees' => $employees, 'assigned' => $assigned, 'roles' => self::ROLES]);
    }

    public function store(Request $request)
    {
        $center = $this->center($request);
        $data = $request->validate([
            'full_name' => 'required|string|max:150',
            'username' => 'required|alpha_dash:ascii|max:50|unique:users,username',
            'phone' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/D', 'unique:users,phone'],
            'password' => 'required|string|min:12|max:72|confirmed',
            'job_title' => 'required|string|max:100',
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
        ]);
        try {
            DB::transaction(function () use ($data, $center, $request) {
                $user = (string) Str::uuid();
                $employee = (string) Str::uuid();
                DB::table('users')->insert([
                    'id' => $user, 'username' => $data['username'], 'full_name' => $data['full_name'],
                    'phone' => $data['phone'], 'password' => Hash::make($data['password']),
                    'account_type' => 'STAFF', 'is_active' => true,
                ]);
                DB::table('employees')->insert([
                    'id' => $employee, 'user_id' => $user, 'center_id' => $center,
                    'job_title' => $data['job_title'], 'employment_status' => 'ACTIVE',
                ]);
                DB::table('user_roles')->insert(['user_id' => $user, 'role_id' => $this->roleId($data['role'])]);
                $this->audit($request, $employee, $center, 'staff.created', $data['role']);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'تعذّر إنشاء سجل فريد. تحقق من اسم المستخدم والهاتف.']);
        }
        return to_route('staff.employees')->with('status', 'تم إنشاء حساب الموظف.');
    }

    public function updateRole(Request $request, string $employee)
    {
        $center = $this->center($request);
        $role = $request->validate(['role' => ['required', Rule::in(array_keys(self::ROLES))]])['role'];
        DB::transaction(function () use ($request, $employee, $center, $role) {
            $target = DB::table('employees')->where('center_id', $center)->where('id', $employee)->lockForUpdate()->first();
            abort_unless($target, 404);
            $assigned = DB::table('user_roles as ur')->join('roles as r', 'r.id', '=', 'ur.role_id')
                ->where('ur.user_id', $target->user_id)->pluck('r.name', 'r.id');
            abort_if($assigned->diff(array_keys(self::ROLES))->isNotEmpty(), 403);
            $id = $this->roleId($role);
            if ($assigned->count() === 1 && $assigned->has($id)) {
                return;
            }
            DB::table('user_roles')->where('user_id', $target->user_id)->whereIn('role_id', $assigned->keys())->delete();
            DB::table('user_roles')->insert(['user_id' => $target->user_id, 'role_id' => $id]);
            $this->audit($request, $employee, $center, 'staff.role.updated', $role);
        }, 3);
        return to_route('staff.employees')->with('status', 'تم حفظ الدور.');
    }

    private function roleId(string $name): string
    {
        $id = DB::table('roles')->where('name', $name)->value('id');
        abort_unless($id, 503, 'أدوار الموظفين تحتاج إلى التهيئة.');
        return $id;
    }

    private function audit(Request $request, string $employee, string $center, string $action, string $role): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(), 'user_id' => $request->user('staff')->id,
            'action' => $action, 'entity_type' => 'employee', 'entity_id' => $employee,
            'source_server' => config('server.role'),
            'new_values' => json_encode(['center_id' => $center, 'role' => $role], JSON_THROW_ON_ERROR),
        ]);
    }
}
