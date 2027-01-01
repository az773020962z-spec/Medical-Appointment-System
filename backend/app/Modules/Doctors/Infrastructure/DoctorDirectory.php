<?php

namespace App\Modules\Doctors\Infrastructure;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** دليل منشور للقراءة. حقول الموظف الداخلية تبقى خارج الاستجابة. */
final class DoctorDirectory
{
    public function departments(): Collection
    {
        return DB::table('departments as d')->join('medical_centers as c', 'c.id', '=', 'd.center_id')
            ->where('d.is_active', true)->where('c.is_active', true)
            ->orderBy('d.name')->orderBy('d.id')->get(['d.id', 'd.name']);
    }

    public function specialties(): Collection
    {
        return DB::table('specialties')->where('is_active', true)->orderBy('name')->orderBy('id')->get(['id', 'name']);
    }

    public function page(array $filters): array
    {
        $query = $this->published();
        if (isset($filters['search'])) {
            // تعامل مع محارف LIKE كجزء حرفي من الاسم.
            $term = strtr($filters['search'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("u.full_name LIKE ? ESCAPE '!'", ['%'.$term.'%']);
        }
        foreach (['department_id', 'specialty_id'] as $filter) {
            if (isset($filters[$filter])) {
                $relation = $filter === 'department_id' ? $this->departmentLinks() : $this->specialtyLinks();
                $query->whereExists($relation->selectRaw('1')->whereColumn('link.doctor_id', 'd.id')
                    ->where('lookup.id', $filters[$filter]));
            }
        }
        $page = $query->orderBy('u.full_name')->orderBy('d.id')->paginate(
            (int) ($filters['per_page'] ?? 20), ['d.id', 'u.full_name', 'd.title', 'd.image_path'], 'page', (int) ($filters['page'] ?? 1),
        );

        return [
            'items' => $this->attachLookups(collect($page->items())),
            'pagination' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(),
                'total' => $page->total(), 'last_page' => $page->lastPage()],
        ];
    }

    public function detail(string $id): ?object
    {
        $doctor = $this->published()->where('d.id', $id)
            ->first(['d.id', 'u.full_name', 'd.title', 'd.image_path', 'd.biography']);

        return $doctor ? $this->attachLookups(collect([$doctor]))->first() : null;
    }

    public function services(string $id): ?Collection
    {
        if (! $this->published()->where('d.id', $id)->exists()) {
            return null;
        }
        $now = now()->toDateTimeString();

        // تُختار القيمة وتاريخ نفاذها من المستوى نفسه، حتى عندما يكون السعر صفرًا.
        $query = DB::table('doctor_services as ds')->join('services as s', 's.id', '=', 'ds.service_id')
            ->leftJoin('service_prices as p', fn ($join) => $join->on('p.doctor_service_id', '=', 'ds.id')->where('p.effective_from', '<=', $now)->where(fn ($q) => $q->whereNull('p.effective_to')->orWhere('p.effective_to', '>', $now)))
            ->join('doctors as d', 'd.id', '=', 'ds.doctor_id')
            ->join('employees as e', 'e.id', '=', 'd.employee_id')
            ->join('medical_centers as c', 'c.id', '=', 'e.center_id')
            ->where('ds.doctor_id', $id)->where('ds.is_active', true)->where('s.is_active', true)
            ->orderBy('s.name')->orderBy('ds.id')
            ->select(['ds.id', 'ds.service_id', 's.name', 'ds.duration_minutes', 'c.currency']);
        if (! Schema::hasTable('service_default_prices')) {
            return $query->whereNotNull('p.price')->addSelect(['p.price', 'p.effective_from'])->get();
        }

        return $query->leftJoin('service_default_prices as base', fn ($join) => $join->on('base.service_id', '=', 's.id')->where('base.effective_from', '<=', $now)->where(fn ($q) => $q->whereNull('base.effective_to')->orWhere('base.effective_to', '>', $now)))
            ->where(fn ($q) => $q->whereNotNull('p.price')->orWhereNotNull('base.price'))
            ->selectRaw('COALESCE(p.price,base.price) as price, COALESCE(p.effective_from,base.effective_from) as effective_from')->get();
    }

    private function published(): Builder
    {
        return DB::table('doctors as d')->join('employees as e', 'e.id', '=', 'd.employee_id')
            ->join('users as u', 'u.id', '=', 'e.user_id')->join('medical_centers as c', 'c.id', '=', 'e.center_id')
            ->where('d.is_active', true)->where('u.is_active', true)->where('u.account_type', 'STAFF')
            ->where('e.employment_status', 'ACTIVE')->where('c.is_active', true);
    }

    private function departmentLinks(): Builder
    {
        return DB::table('doctor_departments as link')->join('departments as lookup', 'lookup.id', '=', 'link.department_id')
            ->join('doctors as linked_doctor', 'linked_doctor.id', '=', 'link.doctor_id')
            ->join('employees as linked_employee', 'linked_employee.id', '=', 'linked_doctor.employee_id')
            ->whereColumn('lookup.center_id', 'linked_employee.center_id')->where('lookup.is_active', true);
    }

    private function specialtyLinks(): Builder
    {
        return DB::table('doctor_specialties as link')->join('specialties as lookup', 'lookup.id', '=', 'link.specialty_id')
            ->where('lookup.is_active', true);
    }

    private function attachLookups(Collection $doctors): Collection
    {
        if ($doctors->isEmpty()) {
            return $doctors;
        }
        $ids = $doctors->pluck('id');
        $departments = $this->departmentLinks()->whereIn('link.doctor_id', $ids)
            ->orderBy('lookup.name')->orderBy('lookup.id')->get(['link.doctor_id', 'lookup.id', 'lookup.name'])->groupBy('doctor_id');
        $specialties = $this->specialtyLinks()->whereIn('link.doctor_id', $ids)
            ->orderBy('lookup.name')->orderBy('lookup.id')->get(['link.doctor_id', 'lookup.id', 'lookup.name'])->groupBy('doctor_id');

        return $doctors->map(function (object $doctor) use ($departments, $specialties) {
            $doctor->departments = $departments->get($doctor->id, collect());
            $doctor->specialties = $specialties->get($doctor->id, collect());

            return $doctor;
        });
    }
}
