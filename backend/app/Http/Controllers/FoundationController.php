<?php

namespace App\Http\Controllers;

use App\Application\RecordConnectionCheck;
use App\Foundation\ServerHealth;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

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

    public function record(Request $request, ServerHealth $health, RecordConnectionCheck $check)
    {
        $this->requireDevelopment($request);
        $requestId = $request->attributes->get('request_id');
        try {
            $state = $health->inspect();
            if ($state['status'] !== 'ok') {
                return back()->withErrors(['connection' => 'تحقق من قاعدة البيانات ودور الخادم ثم أعد المحاولة.']);
            }

            $check->record($state['server']['role'], $requestId);
        } catch (QueryException $exception) {
            return redirect()->route('foundation')->withErrors(['connection' => 'تعذّر تسجيل الفحص. راجع اتصال قاعدة البيانات وصلاحيات الكتابة.']);
        }

        return redirect()->route('foundation')->with('checked', $requestId);
    }
}
