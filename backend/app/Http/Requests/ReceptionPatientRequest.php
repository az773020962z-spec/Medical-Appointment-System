<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReceptionPatientRequest extends FormRequest
{
    public function messages(): array
    {
        return [
            'phone.regex' => 'أدخل رقم الهاتف بالصيغة الدولية، مثل ‎+967700000099‎.',
            'phone.string' => 'أدخل رقم هاتف صالحًا.',
            'full_name.required' => 'أدخل الاسم الكامل.',
            'full_name.string' => 'أدخل الاسم نصًا.',
            'full_name.max' => 'يجب ألا يتجاوز الاسم 150 محرفًا.',
            'birth_date.date_format' => 'أدخل تاريخ ميلاد صالحًا.',
            'birth_date.before_or_equal' => 'لا يمكن أن يكون تاريخ الميلاد في المستقبل.',
        ];
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^\+[1-9][0-9]{1,14}$/D'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }
}
