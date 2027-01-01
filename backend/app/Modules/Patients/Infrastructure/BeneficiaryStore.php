<?php

namespace App\Modules\Patients\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** سجل الطلب مستقل عن الرابط، وقراءة الملف تشترط رابطًا ساريًا. */
final class BeneficiaryStore
{
    public function active(string $user)
    {
        return DB::table('patient_accounts as a')->join('patients as p', 'p.id', '=', 'a.patient_id')->where('a.user_id', $user)->where('a.authorization_status', 'ACTIVE')->where('p.is_active', true)->whereIn('p.owner_role', ['LOCAL', 'CLOUD'])->orderByDesc('a.is_primary')->orderBy('a.id')->get(['a.id', 'p.full_name', 'a.relationship', 'a.authorization_status', 'a.is_primary'])->map(function ($row) {
            $row->is_primary = (bool) $row->is_primary;

            return $row;
        });
    }

    /** يمنع التعديل عبر رابط ثانوي حتى لو كان ساريًا. */
    public function saveSelf(string $user, ?string $id, array $data): string
    {
        if ($id === null) {
            abort_if(DB::table('patient_accounts')->where('user_id', $user)->where('is_primary', 1)->exists(), 409);
            $patient = (string) Str::uuid();
            DB::table('patients')->insert(['id' => $patient, 'owner_role' => 'CLOUD', 'is_active' => true] + $data);

            return $this->activate($user, $patient, 'SELF', true);
        }
        $link = DB::table('patient_accounts')->where('user_id', $user)->where('id', $id)->where('authorization_status', 'ACTIVE')->lockForUpdate()->first() ?? abort(404);
        abort_unless($link->is_primary, 403);
        $row = DB::table('patients')->where('id', $link->patient_id)->lockForUpdate()->first();
        abort_unless($row && $row->is_active && $row->owner_role === 'CLOUD', 403);
        if (isset($data['full_name'])) {
            abort_if(DB::table('patients')->where('id', '<>', $row->id)->where('full_name', $data['full_name'])->exists(), 409);
        }
        DB::table('patients')->where('id', $row->id)->update($data);

        return $id;
    }

    public function submit(string $user, string $center, string $relation): string
    {
        $id = (string) Str::uuid();
        DB::table('beneficiary_link_requests')->insert(['id' => $id, 'user_id' => $user, 'center_id' => $center, 'relationship' => $relation, 'status' => 'PENDING']);

        return $id;
    }

    public function queue(string $center)
    {
        return DB::table('beneficiary_link_requests')->where('center_id', $center)->where('status', 'PENDING')->orderBy('created_at')->orderBy('id')->paginate(20, ['id', 'relationship', 'created_at']);
    }

    public function decide(string $center, string $reviewer, string $id, array $data): void
    {
        $request = DB::table('beneficiary_link_requests')->where('center_id', $center)->where('id', $id)->lockForUpdate()->first() ?? abort(404);
        abort_unless($request->status === 'PENDING', 409);
        abort_if($request->user_id === $reviewer, 403);
        $patient = null;
        if ($data['decision'] === 'ACTIVE') {
            $patient = DB::table('patients')->where('patient_number', $data['patient_number'])->where('is_active', 1)->whereIn('owner_role', ['CLOUD', 'LOCAL'])->lockForUpdate()->value('id') ?? abort(422);
            $this->activate($request->user_id, $patient, $request->relationship, false);
        }
        DB::table('beneficiary_link_requests')->where('id', $id)->update(['patient_id' => $patient, 'status' => $data['decision'], 'reviewed_by' => $reviewer, 'reviewed_at' => now(), 'review_reference' => $data['review_reference']]);
    }

    /** تعاد الاستفادة من الرابط الملغى دون تغيير هوية الرابط أو حذف التاريخ. */
    public function activate(string $user, string $patient, string $relation, bool $primary): string
    {
        $pair = ['user_id' => $user, 'patient_id' => $patient];
        $link = DB::table('patient_accounts')->where($pair)->lockForUpdate()->first();
        $id = $link?->id ?? (string) Str::uuid();
        $values = ['relationship' => $relation, 'authorization_status' => 'ACTIVE'];
        if ($link) {
            abort_unless($link->authorization_status === 'REVOKED' && ! $link->is_primary && ! $primary, 409);
            DB::table('patient_accounts')->where('id', $id)->update($values);
        } else {
            DB::table('patient_accounts')->insert($pair + $values + ['id' => $id, 'is_primary' => $primary]);
        }

        return $id;
    }

    public function revoke(string $user, string $id): void
    {
        $link = DB::table('patient_accounts')->where('id', $id)->where('user_id', $user)->where('authorization_status', 'ACTIVE')->lockForUpdate()->first() ?? abort(404);
        abort_if($link->is_primary, 403);
        DB::table('patient_accounts')->where('id', $id)->update(['authorization_status' => 'REVOKED']);
    }
}
