<?php

namespace App\Modules\MasterData\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CentralDataStore
{
    private const TABLES = ['methods' => 'payment_methods', 'accounts' => 'collection_accounts', 'references' => 'reference_values'];

    public function listing(string $section): array
    {
        $fields = match ($section) {
            'methods' => ['id', 'name', 'method_type', 'provider_code', 'is_active'],
            'accounts' => ['id', 'account_name', 'payment_method_id', 'is_active'],
            'references' => ['id', 'category', 'code', 'label', 'is_active'],
        };

        return [
            'records' => DB::table(self::TABLES[$section])->orderBy('id')->paginate(25, $fields),
            'methods' => $section === 'accounts'
                ? DB::table('payment_methods')->get(['id', 'name', 'is_active'])->keyBy('id') : collect(),
        ];
    }

    public function save(string $section, string $id, array $values, bool $create): bool
    {
        $query = DB::table(self::TABLES[$section])->where('id', $id);
        if (! $create) {
            $current = $query->lockForUpdate()->first(['id', ...array_keys($values)]);
            abort_unless($current, 404);
            if ($section === 'accounts' && $values['is_active']) {
                $values['payment_method_id'] = (clone $query)->value('payment_method_id');
            }
        }
        if ($section === 'accounts' && isset($values['payment_method_id'])) {
            $method = DB::table('payment_methods')->where('id', $values['payment_method_id'])
                ->where('is_active', true)->lockForUpdate()->first(['id']);
            if (! $method) {
                throw ValidationException::withMessages(['payment_method_id' => 'اختر وسيلة دفع نشطة.']);
            }
            if (! $create) {
                unset($values['payment_method_id']);
            }
        }
        if ($create) {
            return $query->insert(['id' => $id, ...$values]);
        }
        foreach ($values as $key => $value) {
            if ((string) $current->$key !== (string) $value) {
                return $query->update($values) > 0;
            }
        }

        return false;
    }
}
