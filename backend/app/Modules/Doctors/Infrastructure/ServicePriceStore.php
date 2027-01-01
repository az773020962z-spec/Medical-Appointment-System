<?php

namespace App\Modules\Doctors\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class ServicePriceStore
{
    public function choices(string $center)
    {
        return DB::table('doctor_services as ds')->join('services as s', 's.id', '=', 'ds.service_id')
            ->join('doctors as d', 'd.id', '=', 'ds.doctor_id')->join('employees as e', 'e.id', '=', 'd.employee_id')
            ->join('users as u', 'u.id', '=', 'e.user_id')
            ->where('e.center_id', $center)->where('e.employment_status', 'ACTIVE')
            ->where('ds.is_active', true)->where('d.is_active', true)->where('s.is_active', true)
            ->orderBy('u.full_name')->orderBy('s.name')->orderBy('ds.id')
            ->get(['ds.id', 'u.full_name', 's.name']);
    }

    public function forCenter(string $center)
    {
        return DB::table('doctor_services as ds')->join('services as s', 's.id', '=', 'ds.service_id')
            ->join('doctors as d', 'd.id', '=', 'ds.doctor_id')->join('employees as e', 'e.id', '=', 'd.employee_id')
            ->join('users as u', 'u.id', '=', 'e.user_id')->leftJoin('service_prices as p', 'p.doctor_service_id', '=', 'ds.id')
            ->where('e.center_id', $center)->where('ds.is_active', true)->where('s.is_active', true)
            ->where('d.is_active', true)->where('e.employment_status', 'ACTIVE')
            ->orderBy('u.full_name')->orderBy('s.name')->orderBy('ds.id')->orderByDesc('p.effective_from')
            ->paginate(25, ['ds.id', 'u.full_name', 's.name', 'p.price', 'p.effective_from', 'p.effective_to']);
    }

    public function lockActiveService(string $center, string $id): bool
    {
        return DB::table('doctor_services as ds')->join('doctors as d', 'd.id', '=', 'ds.doctor_id')
            ->join('employees as e', 'e.id', '=', 'd.employee_id')->join('services as s', 's.id', '=', 'ds.service_id')
            ->where('e.center_id', $center)->where('ds.id', $id)->where('ds.is_active', true)
            ->where('d.is_active', true)->where('s.is_active', true)->where('e.employment_status', 'ACTIVE')
            ->lockForUpdate()->first(['ds.id']) !== null;
    }

    public function defaultsEnabled(): bool
    {
        return Schema::hasTable('service_default_prices');
    }

    public function defaults()
    {
        return DB::table('services')->where('is_active', true)->orderBy('name')->pluck('name', 'id');
    }

    public function history()
    {
        return DB::table('service_default_prices as p')->join('services as s', 's.id', '=', 'p.service_id')
            ->orderByDesc('p.effective_from')->orderBy('p.id')->paginate(20, ['s.name', 'p.price', 'p.effective_from', 'p.effective_to'], 'defaults');
    }

    public function lockService(string $id): bool
    {
        return DB::table('services')->where('id', $id)->where('is_active', true)->lockForUpdate()->first() !== null;
    }

    private function periods(string $id, bool $general)
    {
        return $general ? DB::table('service_default_prices')->where('service_id', $id) : DB::table('service_prices')->where('doctor_service_id', $id);
    }

    /** الإغلاق صريح ولا يعدل قيمة الإصدار أو بدايته. */
    public function closeOpen(string $id, bool $general, string $start): bool
    {
        return $this->periods($id, $general)->whereNull('effective_to')->where('effective_from', '<', $start)->update(['effective_to' => $start]) === 1;
    }

    public function overlaps(string $service, string $from, ?string $to, bool $general = false): bool
    {
        return $this->periods($service, $general)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>', $from))
            ->when($to !== null, fn ($q) => $q->where('effective_from', '<', $to))->exists();
    }

    public function add(string $service, array $data): string
    {
        $id = (string) Str::uuid();
        $general = isset($data['service_id']);
        $table = $general ? DB::table('service_default_prices') : DB::table('service_prices');
        $table->insert([
            'id' => $id, ($general ? 'service_id' : 'doctor_service_id') => $service, 'price' => $data['price'],
            'effective_from' => $data['effective_from'], 'effective_to' => $data['effective_to'] ?? null,
        ]);

        return $id;
    }
}
