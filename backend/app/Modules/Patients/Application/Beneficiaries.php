<?php

namespace App\Modules\Patients\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use App\Modules\Patients\Infrastructure\BeneficiaryStore;
use App\Modules\Patients\Infrastructure\ReceptionPatientStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class Beneficiaries
{
    public function __construct(private BeneficiaryStore $links, private EmployeeDirectory $employees, private AuditLogWriter $audit) {}

    private function center(): string
    {
        abort_unless(config('server.role') === 'CLOUD', 403);
        abort_unless(Schema::hasColumn('patients', 'owner_role') && Schema::hasTable('beneficiary_link_requests'), 503);

        return $this->employees->singleCenterId() ?? abort(503);
    }

    public function reviewer(?MedicalAccount $staff): string
    {
        abort_unless($staff?->account_type === 'STAFF' && $staff->hasPermission('patients.beneficiaries.review'), 403);
        $center = $this->center();
        abort_unless($this->employees->activeCenter($staff->id) === $center, 403);

        return $center;
    }

    public function queue(?MedicalAccount $staff)
    {
        return $this->links->queue($this->reviewer($staff));
    }

    public function active(string $user)
    {
        $this->center();

        return $this->links->active($user);
    }

    /** هوية الملف الذاتي من الحساب، ولا يُستعمل التشابه لإثبات الارتباط. */
    public function saveSelf(MedicalAccount $actor, ?string $id, array $data)
    {
        $center = $this->center();

        return DB::transaction(function () use ($actor, $center, $id, $data) {
            abort_unless($this->employees->lockActiveCenter($center), 403);
            if ($id === null) {
                $data += ['full_name' => $actor->full_name, 'phone' => $actor->phone];
                abort_if(app(ReceptionPatientStore::class)->hasSimilarNameOrPhone($data), 409);
            }
            $key = $this->links->saveSelf($actor->id, $id, $data);
            $this->audit->record($id ? 'master.updated' : 'master.created', 'patient_account', $key, ['fields' => array_keys($data)], $actor->id);

            return $this->links->active($actor->id)->firstWhere('id', $key) ?? abort(409);
        }, 3);
    }

    public function submit(string $user, string $relationship): string
    {
        return DB::transaction(function () use ($user, $relationship) {
            $id = $this->links->submit($user, $this->center(), $relationship);
            $this->audit->record('master.created', 'beneficiary_link_request', $id, ['fields' => ['status']], $user);

            return $id;
        });
    }

    /** تُراجع الحجة خارج التطبيق ويُحفظ مرجعها فقط، ولا يُنشأ وصول من بيانات العميل. */
    public function decide(MedicalAccount $staff, string $id, array $data): void
    {
        DB::transaction(function () use ($staff, $id, $data) {
            $center = $this->reviewer($staff);
            abort_unless($this->employees->lockActiveCenter($center), 403);
            $this->links->decide($center, $staff->id, $id, $data);
            $this->audit->record('master.updated', 'beneficiary_link_request', $id, ['fields' => ['status', 'reviewed_at', 'reviewed_by']], $staff->id);
        }, 3);
    }

    public function revoke(string $user, string $id): void
    {
        $this->center();
        DB::transaction(function () use ($user, $id) {
            $this->links->revoke($user, $id);
            $this->audit->record('master.updated', 'patient_account', $id, ['fields' => ['authorization_status']], $user);
        });
    }
}
