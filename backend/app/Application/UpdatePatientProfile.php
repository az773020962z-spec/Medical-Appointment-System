<?php

namespace App\Application;

use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\Authentication\Infrastructure\AccountStore;
use Illuminate\Support\Facades\DB;

final class UpdatePatientProfile
{
    public function __construct(
        private readonly AccountStore $accounts,
        private readonly AuditLogWriter $audit,
    ) {}

    public function execute(string $id, string $name): bool
    {
        return DB::transaction(function () use ($id, $name) {
            $patient = $this->accounts->lockActivePatient($id);
            if (! $patient) {
                return false;
            }
            if ($patient->full_name !== $name) {
                $this->accounts->renamePatient($patient, $name);
                $this->audit->record('patient.profile.updated', 'user', $id, ['fields' => ['full_name']], $id);
            }

            return true;
        });
    }
}
