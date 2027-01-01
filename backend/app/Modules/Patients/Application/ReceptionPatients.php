<?php

namespace App\Modules\Patients\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use App\Modules\Patients\Infrastructure\ReceptionPatientStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class ReceptionPatients
{
    public function __construct(
        private ReceptionPatientStore $records,
        private EmployeeDirectory $employees,
        private AuditLogWriter $audit,
    ) {}

    public function center(?MedicalAccount $actor): string
    {
        abort_unless(config('server.role') === 'LOCAL' && $actor?->account_type === 'STAFF'
            && $actor->is_active && $actor->hasPermission('patients.reception.manage'), 403);
        $center = $this->employees->activeCenter($actor->id);
        abort_unless($center !== null, 403);

        // V1 لا يحمل center_id للمريض. لا يُفتح السجل على قاعدة متعددة المراكز.
        abort_unless($this->employees->soleActiveCenter($center), 403);

        return $center;
    }

    public function search(MedicalAccount $actor, ?string $search)
    {
        $this->center($actor);

        return $this->records->search($search);
    }

    /** الكتابة للاستقبال فقط، ولا تُستنتج ملكية سجل قديم من موقعه. */
    public function update(MedicalAccount $actor, string $id, array $data): void
    {
        $center = $this->center($actor);
        abort_unless(Schema::hasColumn('patients', 'owner_role'), 503);
        DB::transaction(function () use ($actor, $id, $center, $data) {
            abort_unless($this->employees->lockActiveCenter($center), 403);
            $this->records->updateLocal($id, $data);
            $this->audit->record('master.updated', 'patient', $id, ['fields' => array_keys($data)], $actor->id);
        }, 3);
    }

    public function create(MedicalAccount $actor, array $data): void
    {
        $center = $this->center($actor);
        abort_unless(Schema::hasColumn('patients', 'owner_role'), 503, 'تحتاج كتابة ملفات المرضى إلى ترحيل الملكية.');
        DB::transaction(function () use ($actor, $center, $data) {
            // يسلسل التسجيل من الاستقبال كي لا يُنشأ ملفان متشابهان في اللحظة نفسها.
            abort_unless($this->employees->lockActiveCenter($center), 403);
            if ($this->records->hasSimilarNameOrPhone($data)) {
                throw ValidationException::withMessages(['full_name' => 'ظهر ملف محتمل. راجع نتائج البحث قبل التسجيل.']);
            }
            $id = $this->records->create($data);
            $this->audit->record('master.created', 'patient', $id, ['fields' => array_keys($data)], $actor->id);
        }, 3);
    }
}
