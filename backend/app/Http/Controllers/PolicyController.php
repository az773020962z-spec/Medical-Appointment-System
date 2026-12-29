<?php

namespace App\Http\Controllers;

use App\Application\PolicyPublication;
use App\Modules\Settings\Infrastructure\PolicyStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class PolicyController extends Controller
{
    public function __construct(private PolicyPublication $workflow) {}

    public function index(Request $request, PolicyStore $store)
    {
        $user = $request->user('staff');
        $propose = $this->workflow->allowed($user, 'policies.propose');
        $approve = $this->workflow->allowed($user, 'policies.approve');
        abort_unless($propose || $approve, 403);

        $context = Validator::make($request->query(), [
            'policy_key' => ['sometimes', 'required', Rule::in(array_keys(PolicyPublication::KEYS))],
            'scope_type' => 'required_with:policy_key|in:SYSTEM,CENTER,DEPARTMENT,DOCTOR,SHIFT',
            'scope_id' => 'nullable|uuid',
        ])->validate();
        $effective = isset($context['policy_key'])
            ? $this->workflow->effective($context['policy_key'], $context['scope_type'], $context['scope_id'] ?? null)
            : null;

        return response()->view('admin.policy-reviews', [
            'effective' => $effective, 'context' => $context,
            'reviews' => $store->reviews(), 'keys' => PolicyPublication::KEYS, 'user' => $user->id,
            'propose' => $propose, 'approve' => $approve,
        ])->header('Cache-Control', 'no-store');
    }

    public function submit(Request $request)
    {
        $user = $request->user('staff');
        abort_unless($this->workflow->allowed($user, 'policies.propose'), 403);
        // نعيد إثبات هوية الموظف لهذه الكتابة دون منح صلاحية جديدة.
        Validator::make(['current_password' => $request->request->all()['current_password'] ?? null],
            ['current_password' => 'required|string|max:255|current_password:staff'], [
                'current_password.*' => 'تحقق من كلمة المرور الحالية.',
            ])->validate();
        $data = $request->validate([
            'policy_key' => ['required', 'string', Rule::in(array_keys(PolicyPublication::KEYS))],
            'scope_type' => 'required|in:SYSTEM,CENTER,DEPARTMENT,DOCTOR,SHIFT',
            'scope_id' => 'required_unless:scope_type,SYSTEM|prohibited_if:scope_type,SYSTEM|nullable|uuid',
            'from' => 'required|date_format:Y-m-d|after:today',
            'to' => 'required|date_format:Y-m-d|after:from',
            'locked' => 'sometimes|boolean',
            'restore_version_id' => 'nullable|uuid',
        ]);
        $this->workflow->submit($user, $data);

        return to_route('staff.reviews')->with('policy_status', 'أُرسل للمراجعة المستقلة. لم يُنشر بعد.');
    }

    public function publish(Request $request, string $id)
    {
        $user = $request->user('staff');
        abort_unless($this->workflow->allowed($user, 'policies.approve'), 403);
        // نعيد إثبات هوية الموظف لهذه الكتابة دون منح صلاحية جديدة.
        Validator::make(['current_password' => $request->request->all()['current_password'] ?? null],
            ['current_password' => 'required|string|max:255|current_password:staff'], [
                'current_password.*' => 'تحقق من كلمة المرور الحالية.',
            ])->validate();
        $request->validate(['confirm' => 'accepted']);
        $this->workflow->approveAndPublish($user, $id);

        return to_route('staff.reviews')->with('policy_status', 'اعتُمد الإصدار ونُشر للسريان في موعده.');
    }
}
