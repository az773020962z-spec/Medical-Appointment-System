<?php

namespace App\Modules\Doctors\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\Doctors\Infrastructure\ServicePriceStore;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ServicePriceAdministration
{
    public function __construct(private ServicePriceStore $prices, private EmployeeDirectory $employees, private AuditLogWriter $audit) {}

    public function center(?MedicalAccount $actor): string
    {
        abort_unless(config('server.role') === 'CLOUD' && $actor?->is_active
            && $actor->account_type === 'STAFF' && $actor->hasPermission('service_prices.manage'), 403);

        return $this->employees->activeCenter($actor->id) ?? abort(403);
    }

    public function listing(MedicalAccount $actor)
    {
        $center = $this->center($actor);
        $enabled = $this->prices->defaultsEnabled() && $this->employees->soleActiveCenter($center);

        return ['singleCenter'=>$this->employees->soleActiveCenter($center),'defaults' => $enabled ? $this->prices->defaults() : collect(), 'history' => $enabled ? $this->prices->history() : null, 'prices' => $this->prices->forCenter($center), 'services' => $this->prices->choices($center)];
    }

    /** يقفل ارتباط الطبيب بالخدمة قبل فحص التداخل ويبقي الإصدارات السابقة. */
    public function create(MedicalAccount $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            $center = $this->center($actor);
            $general = isset($data['service_id']);
            $service = $data['service_id'] ?? $data['doctor_service_id'];
            if ($general) {
                abort_unless($this->prices->defaultsEnabled(), 503);
                abort_unless($this->employees->soleActiveCenter($center), 403);
                abort_unless($this->prices->lockService($service), 404);
            } else {
                abort_unless($this->prices->lockActiveService($center, $service), 404);
            }
            if (isset($data['replace_open']) && ! $this->prices->closeOpen($service, $general, $data['effective_from'])) {
                throw ValidationException::withMessages(['effective_from' => 'لا يوجد إصدار مفتوح سابق لهذا التاريخ.']);
            }
            if ($this->prices->overlaps($service, $data['effective_from'], $data['effective_to'] ?? null, $general)) {
                throw ValidationException::withMessages(['effective_from' => 'تتداخل الفترة مع إصدار سعر سابق.']);
            }
            $id = $this->prices->add($service, $data);
            $this->audit->record('master.created', $general ? 'service_default_price' : 'service_price', $id,
                ['fields' => array_keys($data)], $actor->id);
        }, 3);
    }
}
