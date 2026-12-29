<?php

namespace App\Http\Controllers;

use App\Modules\MasterData\Application\CenterCatalog;
use App\Modules\Settings\Infrastructure\PolicyStore;
use Illuminate\Http\Request;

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

        return view('admin.center-catalog', $this->catalog->listing($center));
    }

    public function policies(Request $request, PolicyStore $policies)
    {
        $center = $this->center($request);
        $choices = $policies->availablePolicies($center);
        $versions = $policies->centerVersions($center);
        $schedule = null;
        if ($request->has('policy')) {
            $data = $request->validate([
                'policy' => ['required', 'string', 'max:36'],
                'from' => ['required', 'date_format:Y-m-d'],
                'to' => ['nullable', 'date_format:Y-m-d', 'after:from'],
            ]);
            abort_unless($choices->has($data['policy']), 404);
            $schedule = $policies->centerSchedule($center, $data['policy'], $data['from'].' 00:00:00',
                isset($data['to']) ? $data['to'].' 00:00:00' : null);
        }

        return response()->view('admin.policy-versions', compact('versions', 'choices', 'schedule'))
            ->header('Cache-Control', 'no-store');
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
