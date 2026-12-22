<?php

namespace App\Application;

use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\Authentication\Infrastructure\AccountStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class ChangePatientPassword
{
    public function __construct(
        private readonly AccountStore $accounts,
        private readonly AuditLogWriter $audit,
    ) {}

    /** Returns the invalid field, 'session' for revoked access, or null on success. */
    public function execute(string $id, int $tokenId, string $current, string $next): ?string
    {
        return DB::transaction(function () use ($id, $tokenId, $current, $next) {
            $patient = $this->accounts->lockActivePatient($id);
            if (! $patient || ! $this->accounts->lockPatientToken($patient, $tokenId)) {
                return 'session';
            }
            if (! Hash::check($current, $patient->password)) {
                return 'current_password';
            }
            if (Hash::check($next, $patient->password)) {
                return 'password';
            }

            $this->accounts->replacePasswordAndRevokeTokens($patient, Hash::make($next));
            $this->audit->record('patient.password.changed', 'user', $id, ['sessions_revoked' => true], $id);

            return null;
        });
    }
}
