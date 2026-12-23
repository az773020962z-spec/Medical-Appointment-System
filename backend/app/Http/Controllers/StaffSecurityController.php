<?php

namespace App\Http\Controllers;

use App\Application\StaffSecurity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

final class StaffSecurityController extends Controller
{
    public function __construct(private StaffSecurity $security) {}

    private function page(array $data = [])
    {
        return response()->view('auth.staff-security', $data)->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function id(Request $request): string
    {
        $actor = $request->user('staff');
        abort_unless(config('server.role') === 'CLOUD' && $actor?->is_active && $actor->account_type === 'STAFF', 403);

        return $actor->id;
    }

    public function index(Request $request)
    {
        $this->id($request);

        return $this->page();
    }

    public function invite(Request $request)
    {
        $id = $this->id($request);
        $target = $request->validate(['target' => 'required|uuid'])['target'];

        return $this->page(['invitation' => $this->security->invite($id, $target)]);
    }

    public function begin(Request $request)
    {
        $id = $this->id($request);
        $data = $request->validate(['current_password' => 'required|string|max:255',
            'invitation' => 'nullable|string|max:64', 'otp' => 'nullable|string|max:6']);
        $pending = $this->security->begin($id, $data['current_password'], $data['invitation'] ?? '', $data['otp'] ?? '');
        $request->session()->put('staff.pending', $pending);

        return $this->page(['secret' => Crypt::decryptString($pending['secret'])]);
    }

    public function confirm(Request $request)
    {
        $id = $this->id($request);
        $this->security->confirm($id, $request->session()->pull('staff.pending', []),
            $request->validate(['otp' => 'required|string|size:6'])['otp']);
        $request->session()->regenerate();

        return to_route('staff.security')->with('status', 'تم تفعيل العامل وإلغاء الثقة السابقة.');
    }

    public function trust(Request $request)
    {
        $id = $this->id($request);
        $data = $request->validate(['current_password' => 'required|string|max:255',
            'otp' => 'required|string|size:6', 'pin' => ['required', 'string', 'regex:/^[0-9]{6}$/D']]);
        $key = $this->security->verify($id, $data['otp'], $data['pin'], $data['current_password']);
        $request->session()->regenerate();

        return to_route('staff.security')->with('status', 'تم توثيق الجهاز لمدة 24 ساعة.')
            ->cookie('staff_device', $key, 1440, '/staff', null, true, true, false, 'strict');
    }

    public function unlock(Request $request)
    {
        abort_unless(in_array(config('server.role'), ['LOCAL', 'CLOUD'], true), 403);
        $pin = $request->input('pin');
        $user = $this->security->unlock((string) $request->cookie('staff_device'), is_string($pin) ? $pin : '');
        if (! $user) {
            return to_route('staff.login')->withErrors(['username' => 'تعذر فتح الجلسة. تحقق من الرمز أو أعد المصادقة الكاملة.']);
        }
        $request->session()->invalidate();
        Auth::guard('staff')->login($user);
        $request->session()->put('staff.pin_user', $user->id);

        return to_route('staff.home');
    }
}
