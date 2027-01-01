<?php

namespace App\Http\Controllers;

use App\Modules\Doctors\Application\ServicePriceAdministration;
use Illuminate\Http\Request;

final class ServicePriceController extends Controller
{
    public function __construct(private ServicePriceAdministration $prices) {}

    public function index(Request $request)
    {
        $actor = $request->user('staff');
        $this->prices->center($actor);

        return response()->view('admin.service-prices', $this->prices->listing($actor))
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        $actor = $request->user('staff');
        $this->prices->center($actor);
        $data = $request->validate([
            'doctor_service_id' => ['nullable', 'required_without:service_id', 'prohibits:service_id', 'uuid'],
            'service_id' => ['nullable', 'required_without:doctor_service_id', 'uuid'],
            'replace_open' => ['sometimes', 'accepted'],
            'price' => ['required', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'],
            'effective_from' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:now'],
            'effective_to' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:effective_from'],
            'current_password' => ['required', 'string', 'max:255', 'current_password:staff'],
        ]);
        unset($data['current_password']);
        foreach (['effective_from', 'effective_to'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = str_replace('T', ' ', $data[$field]).':00';
            }
        }
        $this->prices->create($actor, $data);

        return to_route('staff.service-prices')->with('status', 'تم إنشاء إصدار السعر.');
    }
}
