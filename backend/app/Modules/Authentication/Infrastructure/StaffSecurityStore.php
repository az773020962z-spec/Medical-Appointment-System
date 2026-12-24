<?php

namespace App\Modules\Authentication\Infrastructure;

use App\Models\MedicalAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class StaffSecurityStore
{
    /** يقفل الدور المركزي لتسلسل محاولات تأسيس العامل الأول. */
    public function lockCentralRole(): ?string
    {
        return DB::table('roles')->where('name', 'central_admin')->lockForUpdate()->value('id');
    }

    public function hasRole(string $user, string $role): bool
    {
        return DB::table('user_roles')->where(['user_id' => $user, 'role_id' => $role])->exists();
    }

    public function hasEnrolledFactor(): bool
    {
        return DB::table('staff_factors')->whereNotNull('secret')->lockForUpdate()->first(['user_id']) !== null;
    }

    public function createFirstFactor(string $user, string $encrypted, int $step): void
    {
        DB::table('staff_factors')->insert([
            'user_id' => $user, 'secret' => $encrypted, 'last_step' => $step, 'generation' => 1,
        ]);
    }

    public function staff(string $id): ?MedicalAccount
    {
        return MedicalAccount::query()->whereKey($id)->where('account_type', 'STAFF')
            ->where('is_active', true)->lockForUpdate()->first();
    }

    public function factor(string $id): ?object
    {
        return DB::table('staff_factors')->where('user_id', $id)->lockForUpdate()->first();
    }

    public function invite(string $id, string $actor, string $digest): void
    {
        $previous = $this->factor($id);
        DB::table('staff_factors')->updateOrInsert(['user_id' => $id], [
            'generation' => ($previous->generation ?? 0) + 1, 'secret' => null, 'last_step' => -1,
            'invited_by' => $actor, 'invitation_hash' => $digest, 'invite_until' => now()->addMinutes(10)->timestamp,
        ]);
        $this->revokeAll($id);
    }

    public function consumeInvitation(string $id): void
    {
        DB::table('staff_factors')->where('user_id', $id)->update(['invitation_hash' => null]);
    }

    public function enroll(string $id, string $encrypted, int $step): void
    {
        DB::table('staff_factors')->where('user_id', $id)->update([
            'secret' => $encrypted, 'last_step' => $step, 'invitation_hash' => null, 'invite_until' => null,
            'generation' => DB::raw('generation + 1'),
        ]);
        $this->revokeAll($id);
    }

    public function consume(string $id, int $step): bool
    {
        return DB::table('staff_factors')->where('user_id', $id)->where('last_step', '<', $step)
            ->update(['last_step' => $step]) === 1;
    }

    public function trust(string $id, int $generation, string $pinHash): string
    {
        $key = Str::random(64);
        DB::table('staff_device_trust')->insert([
            'device_hash' => hash('sha256', $key), 'user_id' => $id, 'generation' => $generation,
            'pin_hash' => $pinHash, 'verified_at' => now()->timestamp,
        ]);

        return $key;
    }

    public function deviceOwner(string $key): ?string
    {
        return DB::table('staff_device_trust')->where('device_hash', hash('sha256', $key))
            ->whereNull('revoked_at')->value('user_id');
    }

    public function device(string $key, string $owner): ?object
    {
        return DB::table('staff_device_trust')->where('device_hash', hash('sha256', $key))
            ->where('user_id', $owner)->whereNull('revoked_at')->lockForUpdate()->first();
    }

    public function attempts(string $digest, int $count): void
    {
        DB::table('staff_device_trust')->where('device_hash', $digest)->update([
            'failures' => $count, 'revoked_at' => $count >= 5 ? now()->timestamp : null,
        ]);
    }

    private function revokeAll(string $id): void
    {
        DB::table('staff_device_trust')->where('user_id', $id)->whereNull('revoked_at')
            ->update(['revoked_at' => now()->timestamp]);
    }
}
