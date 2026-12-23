<?php

namespace App\Http\Middleware;

use App\Application\StaffSecurity;
use Closure;
use Illuminate\Http\Request;

final class StaffSecurityGate
{
    public function handle(Request $request, Closure $next)
    {
        $route = $request->route()?->getName();
        if (! str_starts_with($request->route()->uri(), 'staff/') || in_array($route, ['staff.login', 'staff.logout', 'staff.pin', 'foundation.record'], true)) {
            return $next($request);
        }

        abort_unless(in_array(config('server.role'), ['LOCAL', 'CLOUD'], true), 403);
        $local = config('server.role') === 'LOCAL';
        $restricted = $request->session()->has('staff.pin_user');
        if ($local || $restricted) {
            $user = $request->user('staff');
            if ($route === 'staff.authenticate' && ! $local) {
                return $next($request);
            }
            abort_unless($route === 'staff.home' && $user?->is_active && $user->account_type === 'STAFF'
                && $user->id === $request->session()->get('staff.pin_user')
                && app(StaffSecurity::class)->valid((string) $request->cookie('staff_device'), $user->id), 403);

            return response()->view('auth.staff-security', ['restricted' => true])->header('Cache-Control', 'no-store');
        }

        if (! $request->isMethodSafe() && (in_array($route, ['staff.employees.store', 'staff.employees.role',
            'staff.security.invite', 'central.store', 'central.update'], true) || str_starts_with($request->route()->uri(), 'staff/policies'))) {
            $actor = $request->user('staff');
            abort_unless(config('server.role') === 'CLOUD' && $actor?->is_active && $actor->account_type === 'STAFF', 403);
            $code = $request->request->all()['otp'] ?? null;
            abort_unless(is_string($code) && preg_match('/^[0-9]{6}$/D', $code), 403);
            app(StaffSecurity::class)->verify($actor->id, $code);
            $request->attributes->set('staff_totp_actor', $actor->id);
            $request->request->remove('otp');
            $request->query->remove('otp');
        }

        return $next($request);
    }
}
