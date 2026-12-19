<?php

namespace App\Modules\Authentication\Presentation;

/** Input shape shared by the console and web; each entry point keeps its uniqueness policy. */
class StaffAccountRules
{
    public static function creation(string $nameField = 'full_name', bool $checkUnique = false): array
    {
        return [
            $nameField => 'required|string|max:150',
            'username' => 'required|alpha_dash:ascii|max:50'.($checkUnique ? '|unique:users,username' : ''),
            'phone' => array_merge(['required', 'regex:/^\+[1-9][0-9]{7,14}$/D'], $checkUnique ? ['unique:users,phone'] : []),
            'password' => 'required|string|min:12|max:72|confirmed',
        ];
    }
}
