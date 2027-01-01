<?php

namespace App\Http\Controllers;

use App\Modules\Patients\Application\Beneficiaries;
use Illuminate\Http\Request;

final class BeneficiaryReviewController extends Controller
{
    public function index(Request $request, Beneficiaries $service)
    {
        return response()->view('reception.beneficiary-reviews', ['requests' => $service->queue($request->user('staff'))])->header('Cache-Control', 'no-store');
    }

    public function decide(Request $request, string $id, Beneficiaries $service)
    {
        $actor = $request->user('staff');
        $service->reviewer($actor);
        $data = $request->validate(['decision' => 'required|in:ACTIVE,REJECTED', 'patient_number' => 'required_if:decision,ACTIVE|nullable|string|max:30', 'review_reference' => 'required|string|max:100', 'current_password' => 'required|string|current_password:staff']);
        unset($data['current_password']);
        $service->decide($actor, $id, $data);

        return to_route('staff.beneficiaries')->with('status', 'سُجّل قرار التفويض.');
    }
}
