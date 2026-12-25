<?php

namespace App\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\Authentication\Infrastructure\AccountStore;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Cross-module workflows. All writers share the default connection and this transaction. */
class StaffAdministration
{
    public const ROLES = ['staff' => 'موظف', 'technician' => 'فني'];

    public function __construct(
        private AccountStore $accounts,
        private EmployeeDirectory $employees,
        private AuditLogWriter $audit,
    ) {}

    public function center(?MedicalAccount $actor): string
    {
        $id = $this->managedCenter($actor);
        abort_unless($id, 403);

        return $id;
    }

    public function managedCenter(?MedicalAccount $actor): ?string
    {
        if (! $actor?->hasPermission('staff.manage') || ! $actor->hasPermission('roles.manage')) {
            return null;
        }

        return $this->employees->activeCenter($actor->id);
    }

    public function listing(string $center): array
    {
        $employees = $this->employees->page($center);

        return [
            'employees' => $employees,
            'assigned' => $this->accounts->rolesForUsers($employees->pluck('user_id')),
            'roles' => self::ROLES,
        ];
    }

    public function create(string $center, string $actor, array $data): void
    {
        try {
            DB::transaction(function () use ($data, $center, $actor) {
                $user = $this->accounts->createStaff($data['full_name'], $data['username'], $data['phone'], Hash::make($data['password']));
                $employee = $this->employees->create($user, $center, $data['job_title']);
                $roles = (array) $data['role'];
                foreach ($roles as $role) {
                    $this->accounts->assignRole($user, $this->roleId($role));
                }
                $this->audit->record('staff.created', 'employee', $employee, ['center_id' => $center, 'roles' => $roles], $actor);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'تعذّر إنشاء سجل فريد. تحقق من اسم المستخدم والهاتف.']);
        }
    }

    public function updateRole(string $center, string $actor, string $employee, string|array $role): void
    {
        DB::transaction(function () use ($actor, $employee, $center, $role) {
            $target = $this->employees->lockEmployee($center, $employee);
            abort_unless($target, 404);
            $assigned = $this->accounts->assignedRoles($target->user_id);
            abort_if($assigned->diff(array_keys(self::ROLES))->isNotEmpty(), 403);
            abort_if($target->user_id === $actor, 403);
            $roles = collect((array) $role)->unique()->sort()->values();
            abort_if($roles->isEmpty() || $roles->diff(array_keys(self::ROLES))->isNotEmpty(), 422);
            $ids = $roles->map(fn ($name) => $this->roleId($name));
            $removed = $assigned->keys()->diff($ids);
            $added = $ids->diff($assigned->keys());
            if ($removed->isEmpty() && $added->isEmpty()) {
                return;
            }
            $this->accounts->removeRoles($target->user_id, $removed);
            foreach ($added as $id) {
                $this->accounts->assignRole($target->user_id, $id);
            }
            $this->audit->record('staff.role.updated', 'employee', $employee, [
                'center_id' => $center, 'before' => $assigned->values()->all(), 'after' => $roles->all(),
            ], $actor);
        }, 3);
    }

    public function bootstrap(string $center, string $source, array $input, string $passwordHash): void
    {
        DB::transaction(function () use ($center, $source, $input, $passwordHash): void {
            if (! $this->employees->lockActiveCenter($center)) {
                throw new DomainException('The center does not exist or is inactive.');
            }
            if ($this->employees->hasAdministrator($center)) {
                throw new DomainException('This center already has an administrator.');
            }
            $role = $this->accounts->ensureAdministratorRole();
            $user = $this->accounts->createStaff($input['name'], $input['username'], $input['phone'], $passwordHash);
            $this->employees->create($user, $center, 'مدير المركز');
            $this->accounts->assignRole($user, $role);
            $this->audit->record('staff.admin.bootstrapped', 'user', $user, ['center_id' => $center, 'role' => 'center_admin'], source: $source);
        }, 3);
    }

    private function roleId(string $name): string
    {
        $id = $this->accounts->roleId($name);
        abort_unless($id, 503, 'أدوار الموظفين تحتاج إلى التهيئة.');

        return $id;
    }
}
