<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use SplFileObject;
use Throwable;

class TechnicalDiagnosticsController extends Controller
{
    public static function capture(Throwable $error): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        $request = request();
        $frames = [$error->getFile() => $error->getLine()];
        foreach ($error->getTrace() as $frame) {
            if (isset($frame['file'], $frame['line'])) {
                $frames[$frame['file']] ??= $frame['line'];
            }
        }

        $location = null;
        $root = Str::finish(str_replace('\\', '/', base_path()), '/');
        foreach ($frames as $file => $line) {
            $relative = Str::after(str_replace('\\', '/', $file), $root);
            if (Str::startsWith($relative, ['app/', 'routes/', 'bootstrap/'])) {
                $location = $relative.':'.$line;
                break;
            }
        }

        try {
            $path = storage_path('logs/technical-errors-'.now()->format('Y-m-d').'.jsonl');
            File::ensureDirectoryExists(dirname($path));
            File::append($path, json_encode([
                'time' => now()->toIso8601String(),
                'request_id' => $request->attributes->get('request_id'),
                'route' => $request->route()?->uri(),
                'error' => class_basename($error),
                'location' => $location,
            ], JSON_THROW_ON_ERROR).PHP_EOL, true);
        } catch (Throwable) {
            // Laravel still reports the original exception through its usual logger.
        }
    }

    public function index(Request $request)
    {
        abort_unless($request->user('staff')?->hasPermission('technical.errors.view'), 403);
        $errors = [];
        for ($day = 0; $day < 7 && count($errors) < 50; $day++) {
            $path = storage_path('logs/technical-errors-'.now()->subDays($day)->format('Y-m-d').'.jsonl');
            if (! is_readable($path)) {
                continue;
            }
            $file = new SplFileObject($path);
            $file->fseek(max(0, $file->getSize() - 65536));
            $batch = [];
            while (! $file->eof()) {
                $entry = json_decode($file->fgets(), true);
                if (is_array($entry) && isset($entry['time'], $entry['error'])) {
                    $batch[] = $entry;
                }
            }
            $errors = array_merge($errors, array_reverse($batch));
        }

        return response()->view('technical.technical-errors', ['errors' => array_slice($errors, 0, 50)])
            ->header('Cache-Control', 'no-store');
    }
}