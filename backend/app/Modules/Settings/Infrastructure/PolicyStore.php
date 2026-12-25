<?php

namespace App\Modules\Settings\Infrastructure;

use Illuminate\Support\Facades\DB;

final class PolicyStore
{
    public function centerVersions(string $center)
    {
        return DB::table('policy_versions as v')->join('policies as p', 'p.id', '=', 'v.policy_id')
            ->where('v.scope_type', 'CENTER')->where('v.scope_id', $center)
            ->orderBy('p.name')->orderByDesc('v.version_number')->orderBy('v.id')
            ->paginate(25, ['p.name', 'v.version_number', 'v.effective_from', 'v.effective_to']);
    }
}
