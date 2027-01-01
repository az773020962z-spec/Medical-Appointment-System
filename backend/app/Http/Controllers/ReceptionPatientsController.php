<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceptionPatientRequest;
use App\Modules\Patients\Application\ReceptionPatients;
use Illuminate\Http\Request;

final class ReceptionPatientsController extends Controller
{
    public function __construct(private ReceptionPatients $patients) {}

    public function index(Request $request)
    {
        $this->patients->center($request->user('staff'));
        $search = $request->validate(['search' => ['nullable', 'string', 'max:150']])['search'] ?? null;

        return response()->view('reception.patients', [
            'patients' => $this->patients->search($request->user('staff'), $search), 'search' => $search,
        ])->header('Cache-Control', 'no-store');
    }

    public function update(ReceptionPatientRequest $request, string $id)
    {
        $this->patients->update($request->user('staff') ?? abort(403), $id, $request->validated());

        return to_route('staff.patients')->with('status', 'حُدّث ملف المريض.');
    }

    public function store(ReceptionPatientRequest $request)
    {
        $this->patients->center($request->user('staff'));
        $this->patients->create($request->user('staff'), $request->validated());

        return to_route('staff.patients')->with('status', 'حُفظ ملف المريض.');
    }
}
