<?php

namespace App\Modules\Patients\Infrastructure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
            ->paginate(25, ['id', 'patient_number', 'full_name', 'phone'])->withQueryString();
    }

    public function hasSimilarNameOrPhone(array $data): bool
    {
        return DB::table('patients')->where('full_name', $data['full_name'])
            ->when(isset($data['phone']), fn ($query) => $query->orWhere('phone', $data['phone']))->exists();
    }

    /** يولد مشغل MariaDB رقم الملف داخل قاعدة LOCAL. */
    public function create(array $data): string
    {
        $id = (string) Str::uuid();
        DB::table('patients')->insert(['id' => $id, 'owner_role' => 'LOCAL', ...$data]);

        return $id;
    }
}
