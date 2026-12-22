<?php

namespace App\Modules\Settings\Infrastructure;

use Illuminate\Support\Facades\DB;

final class PolicyStore
{
    public function centerSchedule(string $center, string $policy, string $from, ?string $to)
    {
        return DB::table('policy_versions')->where('policy_id', $policy)
            ->where(function ($scope) use ($center) {
                $scope->where('scope_type', 'SYSTEM')
                    ->orWhere(fn ($q) => $q->where('scope_type', 'CENTER')->where('scope_id', $center));
            })
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>', $from))
            ->when($to !== null, fn ($q) => $q->where('effective_from', '<', $to))
            ->orderBy('effective_from')->get(['scope_type', 'version_number', 'is_locked']);
    }

    public function availablePolicies(string $center)
    {
        return DB::table('policies as p')->join('policy_versions as v', 'p.id', '=', 'v.policy_id')
            ->where(fn ($q) => $q->where('v.scope_type', 'SYSTEM')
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
}
