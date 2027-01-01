<?php

namespace App\Modules\Doctors\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\Doctors\Infrastructure\CatalogStore;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use Illuminate\Support\Facades\DB;

/** إدارة الدليل المركزي ضمن نطاق الموظف، دون تعديل بيانات الموظف أو الغرفة. */
final class DoctorCatalog
{
    public function __construct(private EmployeeDirectory $employees, private CatalogStore $store, private AuditLogWriter $audit) {}

    public function center(?MedicalAccount $actor): string
    {
        abort_unless(config('server.role') === 'CLOUD' && $actor?->account_type === 'STAFF' && $actor->hasPermission('doctors.manage'), 403);
        $center = $this->employees->activeCenter($actor->id);
        abort_unless($center && $this->employees->soleActiveCenter($center), 403);

        return $center;
    }

    public function listing(?MedicalAccount $actor, string $tab, array $filters): array
    {
        return $this->store->listing($this->center($actor), $tab, $filters);
    }

    /** قفل المركز ينسّق تعديلات الدليل الواحد، وتُحفظ الروابط والتدقيق معًا. */
    public function save(MedicalAccount $actor, string $tab, array $data): void
    {
        DB::transaction(function () use ($actor, $tab, $data) {
            $center = $this->center($actor);
            abort_unless($this->employees->lockActiveCenter($center), 403);
            $id = $this->store->save($center, $tab, $data);
            $this->audit->record(isset($data['id']) ? 'master.updated' : 'master.created', $tab, $id, ['fields' => array_keys($data)], $actor->id);
        }, 3);
    }
}
