<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReceptionPatientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^\+[1-9][0-9]{1,14}$/D'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }
}
