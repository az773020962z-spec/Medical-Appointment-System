<?php

namespace App\Application;

use App\Models\MedicalAccount;
use App\Modules\Audit\Infrastructure\AuditLogWriter;
use App\Modules\Authentication\Infrastructure\StaffSecurityStore;
use App\Modules\MasterData\Infrastructure\EmployeeDirectory;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

final class StaffSecurity
{
    public function __construct(private StaffSecurityStore $store, private EmployeeDirectory $employees,
        private AuditLogWriter $audit, private Google2FA $otp) {}

    private function active(string $id): MedicalAccount
    {
        $user = $this->store->staff($id);
        abort_unless($user && $this->employees->activeCenter($id), 403);

        return $user;
    }

    private function cloud(): void
    {
        abort_unless(config('server.role') === 'CLOUD', 403);
    }

    /** يهيئ عاملًا واحدًا لحساب مركزي مخول بعد إثبات كلمة المرور والرمز الجديد. */
    public function bootstrapFirstFactor(string $id, string $password, string $encrypted, string $code): void
    {
        $this->cloud();
        $this->throttle($id);

        DB::transaction(function () use ($id, $password, $encrypted, $code) {
            $this->checkBootstrapAccount($id, $password);
            $step = $this->step($encrypted, $code, -1);
            $this->store->createFirstFactor($id, $encrypted, $step);
            $this->audit->record('staff.factor.bootstrapped', 'user', $id, [], $id);
        }, 3);
    }

    /** يتحقق من أهلية الحساب قبل عرض مفتاح الإعداد ويعيد التحقق عند الحفظ. */
    public function prepareFirstFactor(string $id, string $password): string
    {
        $this->cloud();
        $this->throttle($id);

        return DB::transaction(function () use ($id, $password) {
            $this->checkBootstrapAccount($id, $password);

            return Crypt::encryptString($this->otp->generateSecretKey());
        }, 3);
    }

    private function checkBootstrapAccount(string $id, string $password): void
    {
        abort_unless(config('server.allow_first_staff_factor') === true, 403);
        // القفل على دور موجود يربط فحص التدقيق والكتابة حتى عندما يكون جدول العوامل فارغًا.
        $role = $this->store->lockCentralRole();
        abort_unless($role, 403);
        $user = $this->active($id);
        abort_unless($this->store->hasRole($id, $role) && $user->hasPermission('staff.factors.invite')
            && Hash::check($password, $user->password), 403);
        abort_if($this->audit->hasStaffFactorBootstrap() || $this->store->factor($id)
            || $this->store->hasEnrolledFactor(), 409);
    }

    public function invite(string $actor, string $target): string
    {
        $this->cloud();
        abort_if($actor === $target, 403);

        return DB::transaction(function () use ($actor, $target) {
            abort_unless($this->active($actor)->hasPermission('staff.factors.invite'), 403);
            $this->active($target);
            abort_unless($this->employees->activeCenter($actor) === $this->employees->activeCenter($target), 403);
            $code = Str::random(48);
            $this->store->invite($target, $actor, hash('sha256', $code));
            $this->audit->record('staff.factor.invited', 'user', $target, [], $actor);

            return $code;
        });
    }

    private function throttle(string $id): void
    {
        abort_if(RateLimiter::hit('staff-factor:'.$id, 60) > 5, 429);
    }

    public function begin(string $id, string $password, string $invitation, string $current): array
    {
        $this->cloud();

        return DB::transaction(function () use ($id, $password, $invitation, $current) {
            $this->throttle($id);
            abort_unless(Hash::check($password, $this->active($id)->password), 403);
            $factor = $this->store->factor($id);
            abort_unless($factor, 403);
            if ($factor->secret) {
                $this->consume($factor, $current);
            } else {
                abort_unless($factor->invited_by !== $id && $factor->invite_until > now()->timestamp
                    && hash_equals((string) $factor->invitation_hash, hash('sha256', $invitation)), 403);
                $this->store->consumeInvitation($id);
            }

            return ['id' => $id, 'generation' => $factor->generation,
                'secret' => Crypt::encryptString($this->otp->generateSecretKey()),
                'until' => now()->addMinutes(5)->timestamp];
        });
    }

    public function confirm(string $id, array $pending, string $code): void
    {
        $this->cloud();
        $this->throttle($id);
        DB::transaction(function () use ($id, $pending, $code) {
            $this->active($id);
            $factor = $this->store->factor($id);
            abort_unless($factor && ($pending['id'] ?? null) === $id && $pending['generation'] === $factor->generation
                && $pending['until'] > now()->timestamp && ($factor->secret || $factor->invite_until > now()->timestamp), 403);
            $step = $this->step($pending['secret'], $code, -1);
            $this->store->enroll($id, $pending['secret'], $step);
            $this->audit->record('staff.factor.enrolled', 'user', $id, [], $id);
        });
    }

    private function step(string $encrypted, string $code, int $previous): int
    {
        abort_unless(preg_match('/^[0-9]{6}$/D', $code), 403);
        $step = $this->otp->verifyKeyNewer(Crypt::decryptString($encrypted), $code, $previous, 0,
            intdiv(now()->timestamp, 30));
        abort_unless(is_int($step) && $step > $previous, 403);

        return $step;
    }

    private function consume(object $factor, string $code): void
    {
        $step = $this->step($factor->secret, $code, $factor->last_step);
        abort_unless($this->store->consume($factor->user_id, $step), 403);
        $this->audit->record('staff.factor.verified', 'user', $factor->user_id, [], $factor->user_id);
    }

    public function verify(string $id, string $code, ?string $pin = null, ?string $password = null): ?string
    {
        $this->cloud();
        $this->throttle($id);

        return DB::transaction(function () use ($id, $code, $pin, $password) {
            $user = $this->active($id);
            $factor = $this->store->factor($id);
            abort_unless($factor?->secret, 403);
            if ($pin !== null) {
                abort_unless(preg_match('/^[0-9]{6}$/D', $pin) && Hash::check((string) $password, $user->password), 403);
            }
            $this->consume($factor, $code);
            if ($pin === null) {
                return null;
            }
            $this->audit->record('staff.device.trusted', 'user', $id, [], $id);

            return $this->store->trust($id, $factor->generation, Hash::make($pin));
        });
    }

    public function unlock(string $key, string $pin): ?MedicalAccount
    {
        if (! preg_match('/^[a-zA-Z0-9]{64}$/D', $key)) {
            return null;
        }

        $id = $this->store->deviceOwner($key);
        if ($id === null) {
            return null;
        }

        return DB::transaction(function () use ($key, $pin, $id) {
            // نقفل الحساب ثم العامل ثم الجهاز بالترتيب نفسه المتبع عند إبطال الثقة.
            $user = $this->store->staff($id);
            if (! $user || ! $this->employees->activeCenter($id)) {
                return null;
            }
            $factor = $this->store->factor($id);
            $device = $this->store->device($key, $id);
            if (! $device || ! $this->fresh($device) || $factor?->generation !== $device->generation) {
                return null;
            }
            if (! preg_match('/^[0-9]{6}$/D', $pin) || ! Hash::check($pin, $device->pin_hash)) {
                $this->store->attempts($device->device_hash, $device->failures + 1);
                if ($device->failures >= 4) {
                    $this->audit->record('staff.device.revoked', 'user', $id, [], $id);
                }

                return null;
            }
            $this->store->attempts($device->device_hash, 0);

            return $user;
        }, 3);
    }

    private function fresh(object $device): bool
    {
        $age = now()->timestamp - $device->verified_at;

        return $age >= 0 && $age < 86400 && $device->failures < 5;
    }

    public function valid(string $key, string $id): bool
    {
        if (! preg_match('/^[a-zA-Z0-9]{64}$/D', $key)) {
            return false;
        }

        return DB::transaction(function () use ($key, $id): bool {
            // نعيد التحقق داخل معاملة حتى لا تُقبل نسخة سبقت إبطال العامل أو الجهاز.
            if (! $this->store->staff($id) || ! $this->employees->activeCenter($id)) {
                return false;
            }
            $factor = $this->store->factor($id);
            $device = $this->store->device($key, $id);

            return $device && $this->fresh($device) && $factor?->generation === $device->generation;
        }, 3);
    }
}
