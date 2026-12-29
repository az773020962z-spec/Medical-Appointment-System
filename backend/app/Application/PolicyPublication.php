<?php

namespace App\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\Authentication\Infrastructure\AuthorizationService;
use App\Modules\MasterData\Infrastructure\CatalogStore;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use App\Modules\Settings\Infrastructure\PolicyStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PolicyPublication
{
    // Decision log 05, 06, 09, 11, 12, 14. No free-form configuration before range approval.
    public const KEYS = [
        'payment_minutes' => ['مهلة الدفع بالدقائق', 5],
        'receipt_correction_minutes' => ['تصحيح الإيصال بالدقائق', 10],
        'reschedule_hours' => ['أقل مهلة لإعادة الجدولة بالساعات', 8],
        'readiness_minutes' => ['نافذة الجاهزية الزمنية بالدقائق', 30],
        'late_minutes' => ['سماح التأخر بالدقائق', 15],
        'delay_alert_minutes' => ['تنبيه تأخر الطبيب بالدقائق', 5],
        'delay_notice_minutes' => ['إخطار المريض بالدقائق', 15],
        'delay_remedy_minutes' => ['تعويض التأخر بالدقائق', 30],
    ];

    public function __construct(private PolicyStore $store, private CatalogStore $catalog,
        private AuthorizationService $access, private EmployeeDirectory $employees, private AuditLogWriter $audit) {}

    public function allowed(?MedicalAccount $actor, string $permission): bool
    {
        return config('server.role') === 'CLOUD' && $actor?->account_type === 'STAFF' && $actor->is_active
            && $this->access->hasPermission($actor->getConnection(), $actor->id, $permission, 'central_admin')
            && $this->employees->activeCenter($actor->id) !== null;
    }

    /** تعرض السياسة المطبقة الآن بعد حل مسار الوراثة والقفل. */
    public function effective(string $key, string $scope, ?string $id): ?object
    {
        return $this->store->effective($key, $this->catalog->policyPath($scope, $id), now()->toDateTimeString());
    }

    public function submit(MedicalAccount $actor, array $input): void
    {
        DB::transaction(function () use ($actor, $input) {
            abort_unless($this->allowed($actor, 'policies.propose'), 403);
            $key = $input['policy_key'];
            [$name, $amount] = self::KEYS[$key];
            $scope = $input['scope_id'] ?? null;
            $this->catalog->policyPath($input['scope_type'], $scope);
            $locked = (bool) ($input['locked'] ?? false);
            if (isset($input['restore_version_id'])) {
                // يستعيد المقترح القيمة والقفل من إصدار معتمد لنفس السياسة والنطاق.
                $prior = $this->store->publishedVersion($input['restore_version_id']);
                $previous = $prior ? json_decode($prior->configuration, true) : [];
                if (! $prior || $prior->policy_key !== $key || $prior->scope_type !== $input['scope_type']
                    || $prior->scope_id !== $scope || ($previous[$key] ?? null) !== $amount) {
                    throw ValidationException::withMessages(['restore_version_id' => 'اختر إصدارًا معتمدًا سابقًا لنفس السياسة والنطاق وبقيمة معتمدة.']);
                }
                $locked = (bool) $prior->is_locked;
            }
            $id = $this->store->submit([
                'author_id' => $actor->id, 'scope_type' => $input['scope_type'], 'scope_id' => $scope,
                'effective_from' => $input['from'].' 00:00:00', 'effective_to' => empty($input['to']) ? null : $input['to'].' 00:00:00',
                'is_locked' => $locked, 'amount' => $amount,
            ], $key, $name);
            $this->audit->record('policy.submitted', 'policy_review', $id, [], $actor->id);
        });
    }

    public function approveAndPublish(MedicalAccount $actor, string $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            abort_unless($this->allowed($actor, 'policies.approve'), 403);
            $review = $this->store->pending($id);
            abort_if($actor->id === $review->author_id, 403);
            abort_unless(isset(self::KEYS[$review->key]) && (int) $review->amount === self::KEYS[$review->key][1], 409);
            if ($review->effective_from <= now()->toDateTimeString()) {
                throw ValidationException::withMessages(['period' => 'انقضت بداية السريان. أرسل مقترحًا مستقبليًا.']);
            }
            $path = $this->catalog->policyPath($review->scope_type, $review->scope_id);
            foreach ($this->store->overlapping($review) as $existing) {
                $ancestor = in_array($existing->scope_id, $path[$existing->scope_type] ?? [], true);
                if ($ancestor && ($existing->is_locked || $existing->scope_type === $review->scope_type)) {
                    throw ValidationException::withMessages(['period' => 'تداخل إصدار أو قفل موروث خلال الفترة.']);
                }
                if ($review->is_locked && ! $ancestor) {
                    $other = $this->catalog->policyPath($existing->scope_type, $existing->scope_id);
                    if (in_array($review->scope_id, $other[$review->scope_type] ?? [], true)) {
                        throw ValidationException::withMessages(['period' => 'يتعارض القفل مع إصدار فرعي قائم.']);
                    }
                }
            }
            $version = $this->store->publish($review, $actor->id);
            $this->audit->record('policy.published', 'policy_version', $version, [], $actor->id);
        }, 3);
    }
}
