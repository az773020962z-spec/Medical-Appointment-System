<?php

namespace App\Modules\MasterData\Infrastructure;

use App\Models\MedicalAccount;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

class EmployeeDirectory
{
    /** Login keeps its existing rule: an employee record, regardless of employment/center state. */
    public function constrainStaffLogin(Builder $query): void
    {
        $query->whereExists(fn ($employee) => $employee
            ->selectRaw('1')->from('employees')->whereColumn('employees.user_id', 'users.id'));
    }

    public function hasEmployee(MedicalAccount $account): bool
    {
        return $account->getConnection()->table('employees')->where('user_id', $account->getKey())->exists();
    }

    public function activeCenter(string $user): ?string
    {
        return DB::table('employees as e')->join('medical_centers as c', 'c.id', '=', 'e.center_id')
            ->where('e.user_id', $user)->where('e.employment_status', 'ACTIVE')
            ->where('c.is_active', true)->value('c.id');
    }

    public function singleCenterId(): ?string
    {
        $center = DB::table('medical_centers')->where('is_active', true)->value('id');

        return $center && $this->soleActiveCenter($center) ? $center : null;
    }

    public function soleActiveCenter(string $center): bool
    {
        return DB::table('medical_centers')->pluck('id')->all() === [$center];
    }

    public function page(string $center): LengthAwarePaginator
    {
        return DB::table('employees as e')->join('users as u', 'u.id', '=', 'e.user_id')
            ->where('e.center_id', $center)->orderBy('u.full_name')->orderBy('e.id')
            ->paginate(25, ['e.id', 'e.user_id', 'e.employee_number', 'u.full_name', 'u.username']);
    }

    public function lockEmployee(string $center, string $employee): ?stdClass
    {
        return DB::table('employees')->where('center_id', $center)->where('id', $employee)->lockForUpdate()->first();
    }

    public function lockActiveCenter(string $center): ?stdClass
    {
        return DB::table('medical_centers')->where('id', $center)
            ->where('is_active', true)->lockForUpdate()->first();
    }

    public function hasAdministrator(string $center): bool
    {
        return DB::table('employees')->join('user_roles', 'user_roles.user_id', '=', 'employees.user_id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('employees.center_id', $center)->where('roles.name', 'center_admin')->exists();
    }

    public function create(string $user, string $center, string $jobTitle): string
    {
        $id = (string) Str::uuid();
        DB::table('employees')->insert([
            'id' => $id, 'user_id' => $user, 'center_id' => $center,
            'job_title' => $jobTitle, 'employment_status' => 'ACTIVE',
        ]);

        return $id;
    }
}
