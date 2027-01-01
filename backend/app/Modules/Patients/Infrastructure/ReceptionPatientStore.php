<?php

namespace App\Modules\Patients\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ReceptionPatientStore
{
    public function search(?string $search)
    {
        return DB::table('patients')
            ->when($search !== null, function ($query) use ($search) {
                $term = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->where(fn ($match) => $match->whereRaw("full_name LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("phone LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("patient_number LIKE ? ESCAPE '!'", [$term]));
            })
            ->orderBy('full_name')->orderBy('id')
            ->paginate(25, ['id', 'patient_number', 'full_name', 'phone', 'birth_date', Schema::hasColumn('patients', 'owner_role') ? 'owner_role' : DB::raw('NULL AS owner_role')])->withQueryString();
    }

    public function hasSimilarNameOrPhone(array $data, ?string $except = null): bool
    {
        return DB::table('patients')->when($except, fn ($q) => $q->where('id', '<>', $except))->where(fn ($q) => $q->where('full_name', $data['full_name'])
            ->when(isset($data['phone']), fn ($query) => $query->orWhere('phone', $data['phone'])))->exists();
    }

    public function updateLocal(string $id, array $data): void
    {
        $row = DB::table('patients')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
        abort_unless($row->owner_role === 'LOCAL', 403);
        if ($this->hasSimilarNameOrPhone($data, $id)) {
            throw ValidationException::withMessages(['full_name' => 'راجع الملف المشابه قبل التعديل.']);
        }
        DB::table('patients')->where('id', $id)->where('owner_role', 'LOCAL')->update($data);
    }

    /** تولّد القيمة الافتراضية في MariaDB رقم الملف داخل قاعدة LOCAL. */
    public function create(array $data): string
    {
        $id = (string) Str::uuid();
        DB::table('patients')->insert(['id' => $id, 'owner_role' => 'LOCAL', ...$data]);

        return $id;
    }
}
