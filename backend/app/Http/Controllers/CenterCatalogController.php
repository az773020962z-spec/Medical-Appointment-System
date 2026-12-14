<?php

namespace App\Http\Controllers;

use App\Modules\MasterData\CenterCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CenterCatalogController extends Controller
{
    public function __construct(private CenterCatalog $catalog) {}

    private function center(Request $request): string
    {
        $center = $this->catalog->managedCenter($request->user('staff'));
        abort_unless($center, 403);
        return $center;
    }

    public function index(Request $request)
    {
        $center = $this->center($request);
        return view('admin.center-catalog', [
            'departments' => DB::table('departments')->where('center_id', $center)->orderBy('name')->get(['name', 'is_active']),
            'rooms' => DB::table('rooms')->where('center_id', $center)->orderBy('room_number')->get(['room_number', 'name', 'is_active']),
        ]);
    }

    public function department(Request $request)
    {
        $center = $this->center($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:100']], [
            'name.required' => 'أدخل اسم القسم.', 'name.max' => 'الحد الأقصى لاسم القسم 100 محرف.',
        ]);
        $this->catalog->addDepartment($center, $request->user('staff')->id, $data['name']);
        return to_route('staff.catalog')->with('status', 'تمت إضافة القسم.');
    }

    public function room(Request $request)
    {
        $center = $this->center($request);
        $data = $request->validate([
            'room_name' => ['nullable', 'string', 'max:100'],
        ], [
            'room_name.max' => 'الحد الأقصى لاسم الغرفة 100 محرف.',
        ]);
        $this->catalog->addRoom($center, $request->user('staff')->id, $data['room_name'] ?? null);
        return to_route('staff.catalog')->with('status', 'تمت إضافة الغرفة.');
    }
}
