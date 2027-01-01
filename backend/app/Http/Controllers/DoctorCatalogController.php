<?php

namespace App\Http\Controllers;

use App\Modules\Doctors\Application\DoctorCatalog;
use Illuminate\Http\Request;

final class DoctorCatalogController extends Controller
{
    public function __construct(private DoctorCatalog $catalog) {}

    public function index(Request $request, string $tab)
    {
        $actor = $request->user('staff');
        $this->catalog->center($actor);
        $filters = $request->validate(['edit' => 'nullable|uuid', 'q' => 'nullable|string|max:150', 'department' => 'nullable|uuid']);

        return response()->view('admin.doctor-catalog', $this->catalog->listing($actor, $tab, $filters))->header('Cache-Control', 'no-store');
    }

    /** لا تمرر كلمة المرور إلى الكتابة أو التدقيق. */
    public function save(Request $request, string $tab)
    {
        $actor = $request->user('staff');
        $this->catalog->center($actor);
        $rules = ['id' => 'nullable|uuid', 'current_password' => 'required|string|current_password:staff', 'is_active' => 'required|boolean'];
        if ($tab === 'doctors') {
            $rules += ['title' => 'nullable|string|max:100', 'employee_id' => 'required_without:id|nullable|uuid', 'room_id' => 'nullable|uuid', 'department_id' => 'nullable|uuid', 'specialty_id' => 'nullable|uuid', 'service_id' => 'nullable|uuid', 'duration_minutes' => 'nullable|required_with:service_id|integer|min:1|max:65535'];
        } else {
            $rules['name'] = $tab === 'services' ? 'required|string|max:150' : 'required|string|max:100';
            if ($tab === 'services') {
                $rules['default_duration'] = 'required|integer|min:1|max:65535';
            }
        }
        $data = $request->validate($rules);
        unset($data['current_password']);
        $this->catalog->save($actor, $tab, $data);

        return to_route('staff.doctor-catalog', $tab)->with('status', 'حُفظت البيانات.');
    }
}
