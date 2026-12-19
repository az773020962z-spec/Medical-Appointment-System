<?php

namespace App\Http\Controllers;

use App\Shared\Infrastructure\TechnicalErrorLog;
use Illuminate\Http\Request;

class TechnicalDiagnosticsController extends Controller
{
    public function index(Request $request, TechnicalErrorLog $log)
    {
        abort_unless($request->user('staff')?->hasPermission('technical.errors.view'), 403);

        return response()->view('technical.technical-errors', ['errors' => $log->recent()])
            ->header('Cache-Control', 'no-store');
    }
}
