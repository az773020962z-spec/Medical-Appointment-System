<?php

namespace App\Modules\Doctors\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** أسماء الجداول محصورة في تبويبات ثابتة ولا تُؤخذ من حقول النموذج. */
final class CatalogStore
{
    private function base(string $center, string $tab)
    {
        abort_unless(in_array($tab, ['doctors', 'specialties', 'services'], true), 404);
        $q = (match ($tab) {
            'doctors' => DB::table('doctors as t'),'services' => DB::table('services as t'),'specialties' => DB::table('specialties as t')
        })->select('t.*');
        if ($tab === 'doctors') {
            $q->join('employees as e', 't.employee_id', '=', 'e.id')->join('users as u', 'e.user_id', '=', 'u.id')->where('e.center_id', $center)->addSelect('u.full_name as name');
        }

        return $q;
    }

    public function listing(string $center, string $tab, array $filters): array
    {
        $q = $this->base($center, $tab);
        $edit = isset($filters['edit']) ? ((clone $q)->where('t.id', $filters['edit'])->first() ?? abort(404)) : null;
        if (isset($filters['q'])) {
            $q->where($tab === 'doctors' ? 'u.full_name' : 't.name', 'like', '%'.$filters['q'].'%');
        }
        if (isset($filters['department']) && $tab !== 'specialties') {
            $q->whereExists(function ($sub) use ($tab, $center, $filters) {
                $sub->from('doctor_departments as dd')->join('departments as dp', 'dp.id', '=', 'dd.department_id')->where('dp.center_id', $center)->where('dp.id', $filters['department']);
                if ($tab === 'services') {
                    $sub->join('doctor_services as ds', 'ds.doctor_id', '=', 'dd.doctor_id')->whereColumn('ds.service_id', 't.id')->where('ds.is_active', true);
                } else {
                    $sub->whereColumn('dd.doctor_id', 't.id');
                }
            });
        }
        $rows = $q->orderBy('name')->orderBy('t.id')->paginate(20)->withQueryString();
        $choices = ['department_id' => DB::table('departments')->where('center_id', $center)->where('is_active', 1)->pluck('name', 'id')];
        if ($tab === 'doctors') {
            $choices += ['employee_id' => DB::table('employees as e')->join('users as u', 'e.user_id', '=', 'u.id')->where('e.center_id', $center)->where('e.employment_status', 'ACTIVE')->where('u.is_active', 1)->where('u.account_type', 'STAFF')->pluck('u.full_name', 'e.id'),
                'room_id' => DB::table('rooms')->where('center_id', $center)->where('is_active', 1)->pluck('room_number', 'id'),
                'specialty_id' => DB::table('specialties')->where('is_active', 1)->pluck('name', 'id'),
                'service_id' => DB::table('services')->where('is_active', 1)->pluck('name', 'id')];
        }

        return compact('tab', 'rows', 'edit', 'choices');
    }

    private function check(bool $ok, string $field): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$field => 'القيمة مكررة أو غير متاحة ضمن المركز.']);
        }
    }

    public function save(string $center, string $tab, array $data): string
    {
        $q = $this->base($center, $tab);
        $records = match ($tab) {
            'doctors' => DB::table('doctors'),
            'services' => DB::table('services'),
            'specialties' => DB::table('specialties'),
        };
        $id = $data['id'] ?? (string) Str::uuid();
        $old = isset($data['id']) ? ($q->where('t.id', $id)->lockForUpdate()->first() ?? abort(404)) : null;
        $values = ['is_active' => (int) $data['is_active']];
        if ($tab === 'doctors') {
            $employee = $old?->employee_id ?? $data['employee_id'];
            $this->check(DB::table('employees as e')->join('users as u', 'e.user_id', '=', 'u.id')->where('e.center_id', $center)->where('e.id', $employee)->where('e.employment_status', 'ACTIVE')->where('u.is_active', 1)->where('u.account_type', 'STAFF')->lockForUpdate()->exists(), 'employee_id');
            $values += ['employee_id' => $employee, 'title' => $data['title'] ?? null, 'room_id' => $data['room_id'] ?? $old?->room_id];
            $this->check(! DB::table('doctors')->where('employee_id', $employee)->where('id', '<>', $id)->exists(), 'employee_id');
            foreach (['room_id' => 'rooms', 'department_id' => 'departments', 'service_id' => 'services', 'specialty_id' => 'specialties'] as $field => $table) {
                if (! isset($data[$field])) {
                    continue;
                }
                $target = (match ($table) {
                    'rooms' => DB::table('rooms'),'departments' => DB::table('departments'),'services' => DB::table('services'),'specialties' => DB::table('specialties')
                })->where('id', $data[$field])->where('is_active', 1);
                if (in_array($table, ['rooms', 'departments'])) {
                    $target->where('center_id', $center);
                }
                $this->check($target->lockForUpdate()->exists(), $field);
            }
            if ($values['room_id']) {
                $this->check(! DB::table('doctors')->where('room_id', $values['room_id'])->where('id', '<>', $id)->exists(), 'room_id');
            }
        } else {
            $values['name'] = $data['name'];
            $this->check(! (clone $records)->where('name', $values['name'])->where('id', '<>', $id)->exists(), 'name');
            if ($tab === 'services') {
                $values['default_duration'] = $data['default_duration'];
            }
        }
        if ($old) {
            (clone $records)->where('id', $id)->update($values);
        } else {
            (clone $records)->insert(['id' => $id] + $values);
        }
        // إضافة الربط لا تستبدل علاقات الطبيب السابقة أو هوية الخدمة المرتبطة بالأسعار.
        if ($tab === 'doctors') {
            foreach (['department_id' => 'doctor_departments', 'specialty_id' => 'doctor_specialties'] as $key => $table) {
                if (isset($data[$key])) {
                    $pair = ['doctor_id' => $id, $key => $data[$key]];
                    $link = $table === 'doctor_departments' ? DB::table('doctor_departments') : DB::table('doctor_specialties');
                    if (! (clone $link)->where($pair)->exists()) {
                        $link->insert($pair);
                    }
                }
            }
            if (isset($data['service_id'])) {
                $pair = ['doctor_id' => $id, 'service_id' => $data['service_id']];
                $this->check(! DB::table('doctor_services')->where($pair)->exists(), 'service_id');
                DB::table('doctor_services')->insert($pair + ['id' => (string) Str::uuid(), 'duration_minutes' => $data['duration_minutes']]);
            }
        }

        return $id;
    }
}
