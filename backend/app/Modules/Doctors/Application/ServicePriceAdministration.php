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
        return ['prices' => $this->prices->forCenter($center = $this->center($actor)), 'services' => $this->prices->choices($center)];
    }

    /** يقفل ارتباط الطبيب بالخدمة قبل فحص التداخل ويبقي الإصدارات السابقة. */
    public function create(MedicalAccount $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            $center = $this->center($actor);
            $service = $data['doctor_service_id'];
            abort_unless($this->prices->lockActiveService($center, $service), 404);
            if ($this->prices->overlaps($service, $data['effective_from'], $data['effective_to'] ?? null)) {
                throw ValidationException::withMessages(['effective_from' => 'تتداخل الفترة مع إصدار سعر سابق.']);
            }
            $id = $this->prices->add($service, $data);
            $this->audit->record('master.created', 'service_price', $id,
                ['fields' => ['doctor_service_id', 'price', 'effective_from', 'effective_to']], $actor->id);
        }, 3);
    }
}
