<?php

namespace App\Modules\Settings\Infrastructure;

use Illuminate\Support\Facades\DB;

final class PolicyStore
{
    public function centerSchedule(string $center, string $policy, string $from, ?string $to)
    {
        return DB::table('policy_versions')->where('policy_id', $policy)
            ->where(function ($scope) use ($center) {
                $scope->where('scope_type', 'SYSTEM')->whereNull('scope_id')
                    ->orWhere(fn ($q) => $q->where('scope_type', 'CENTER')->where('scope_id', $center));
            })
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>', $from))
            ->when($to !== null, fn ($q) => $q->where('effective_from', '<', $to))
            ->orderBy('effective_from')->get(['scope_type', 'version_number', 'is_locked']);
    }

    public function availablePolicies(string $center)
    {
        return DB::table('policies as p')->join('policy_versions as v', 'p.id', '=', 'v.policy_id')
            ->where(fn ($q) => $q->where('v.scope_type', 'SYSTEM')->whereNull('v.scope_id')
                ->orWhere(fn ($q) => $q->where('v.scope_type', 'CENTER')->where('v.scope_id', $center)))
            ->distinct()->orderBy('p.name')->pluck('p.name', 'p.id');
    }

    public function centerVersions(string $center)
    {
        return DB::table('policy_versions as v')->join('policies as p', 'p.id', '=', 'v.policy_id')
            ->where('v.scope_type', 'CENTER')->where('v.scope_id', $center)
            ->orderBy('p.name')->orderByDesc('v.version_number')->orderBy('v.id')
            ->paginate(25, ['p.name', 'v.version_number', 'v.effective_from', 'v.effective_to', 'v.is_locked']);
    }

    /** Resolve for a new decision only. Existing commitments keep their stored version. */
    public function effective(string $key, array $path, string $at): ?object
    {
        $rows = DB::table('policy_versions as v')->join('policies as p', 'p.id', '=', 'v.policy_id')
            ->where('p.policy_key', $key)->where('v.effective_from', '<=', $at)
            ->where(fn ($q) => $q->whereNull('v.effective_to')->orWhere('v.effective_to', '>', $at))
            ->get(['v.*']);
        $selected = null;
        foreach (['SYSTEM', 'CENTER', 'DEPARTMENT', 'DOCTOR', 'SHIFT'] as $type) {
            $matches = $rows->where('scope_type', $type)->whereInStrict('scope_id', $path[$type] ?? []);
            // An ambiguous department context must be resolved by the caller, never by row order.
            abort_if($matches->count() > 1, 409);
            $selected = $matches->first() ?? $selected;
            if ($selected?->is_locked) {
                break;
            }
        }

        return $selected;
    }

    public function publishedVersion(string $id): ?object
    {
        return DB::table('policy_versions as v')->join('policies as p', 'p.id', '=', 'v.policy_id')
            ->where('v.id', $id)->first(['v.*', 'p.policy_key']);
    }

    public function reviews()
    {
        return DB::table('policy_reviews as r')->join('policies as p', 'r.policy_id', '=', 'p.id')
            ->leftJoin('policy_versions as v', 'r.published_version_id', '=', 'v.id')
            ->select(['r.*', 'p.name', 'p.policy_key', 'v.version_number'])
            ->selectSub(DB::table('appointments as a')
                ->join('policy_versions as prior', 'a.policy_version_id', '=', 'prior.id')
                ->whereColumn('prior.policy_id', 'r.policy_id')
                ->whereColumn('prior.scope_type', 'r.scope_type')
                ->where(fn ($scope) => $scope->whereColumn('prior.scope_id', 'r.scope_id')
                    ->orWhere(fn ($system) => $system->whereNull('prior.scope_id')->whereNull('r.scope_id')))
                ->selectRaw('COUNT(*)'), 'retained_commitments')
            ->orderByDesc('r.submitted_at')->orderBy('r.id')
            ->paginate(20);
    }

    public function submit(array $row, string $key, string $name): string
    {
        DB::table('policies')->upsert(['id' => (string) \Illuminate\Support\Str::uuid(), 'policy_key' => $key, 'name' => $name],
            ['policy_key'], ['policy_key']);
        $id = (string) \Illuminate\Support\Str::uuid();
        DB::table('policy_reviews')->insert($row + ['id' => $id, 'submitted_at' => now(),
            'policy_id' => DB::table('policies')->where('policy_key', $key)->value('id')]);

        return $id;
    }

    public function pending(string $id): object
    {
        $review = DB::table('policy_reviews')->where('id', $id)->lockForUpdate()->first();
        abort_unless($review, 404);
        abort_if($review->published_version_id !== null, 409);
        $review->key = DB::table('policies')->where('id', $review->policy_id)->lockForUpdate()->value('policy_key');

        return $review;
    }

    public function overlapping(object $review)
    {
        return DB::table('policy_versions')->where('policy_id', $review->policy_id)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>', $review->effective_from))
            ->when($review->effective_to, fn ($q, $to) => $q->where('effective_from', '<', $to))
            ->lockForUpdate()->get();
    }

    public function publish(object $review, string $reviewer): string
    {
        $id = (string) \Illuminate\Support\Str::uuid();
        $scope = ['policy_id' => $review->policy_id, 'scope_type' => $review->scope_type, 'scope_id' => $review->scope_id];
        $last = DB::table('policy_versions')->where($scope)->orderByDesc('version_number')
            ->lockForUpdate()->value('version_number');
        DB::table('policy_versions')->insert($scope + [
            'id' => $id, 'version_number' => $last + 1, 'approved_by' => $reviewer,
            'configuration' => json_encode([$review->key => (int) $review->amount], JSON_THROW_ON_ERROR),
            'is_locked' => $review->is_locked, 'effective_from' => $review->effective_from, 'effective_to' => $review->effective_to,
        ]);
        DB::table('policy_reviews')->where('id', $review->id)->update(['published_version_id' => $id]);

        return $id;
    }
}
