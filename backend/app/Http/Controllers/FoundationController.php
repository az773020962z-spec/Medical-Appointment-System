<?php

namespace App\Http\Controllers;

use App\Foundation\ServerHealth;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FoundationController extends Controller
{
    private function requireLoopback(Request $request): void
    {
        abort_unless(in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true), 403);
    }

    public function health(Request $request, ServerHealth $health)
    {
        $this->requireLoopback($request);
        $state = $health->inspect();

        return response()->json($state, $state['status'] === 'ok' ? 200 : 503);
    }

    private function requireDevelopment(Request $request): void
    {
        $this->requireLoopback($request);
        abort_unless(config('app.debug') && app()->environment('local', 'cloud'), 404);
    }

    public function index(Request $request)
    {
        $this->requireDevelopment($request);

        return view('technical.foundation');
    }

    public function record(Request $request, ServerHealth $health)
    {
        $this->requireDevelopment($request);
        $requestId = $request->attributes->get('request_id');
        try {
            $state = $health->inspect();
            if ($state['status'] !== 'ok') {
                return back()->withErrors(['connection' => 'تحقق من قاعدة البيانات ودور الخادم ثم أعد المحاولة.']);
            }

            $role = $state['server']['role'];
            $payload = json_encode(['request_id' => $requestId, 'status' => 'ok'], JSON_THROW_ON_ERROR);
            DB::transaction(function () use ($role, $requestId, $payload) {
                DB::table('audit_logs')->insert([
                    'id' => (string) Str::uuid(), 'action' => 'foundation.connection.checked',
                    'entity_type' => 'foundation_check', 'entity_id' => $requestId,
                    'source_server' => $role, 'new_values' => $payload,
                ]);
                DB::table('sync_events')->insert([
                    'id' => (string) Str::uuid(), 'source_server' => $role,
                    'entity_type' => 'foundation_check', 'entity_id' => $requestId,
                    'entity_version' => 1, 'event_type' => 'foundation.connection.checked',
                    'payload' => $payload, 'sync_status' => 'PENDING',
                ]);
            });
        } catch (QueryException $exception) {
            return redirect()->route('foundation')->withErrors(['connection' => 'تعذّر تسجيل الفحص. راجع اتصال قاعدة البيانات وصلاحيات الكتابة.']);
        }

        return redirect()->route('foundation')->with('checked', $requestId);
    }
}
