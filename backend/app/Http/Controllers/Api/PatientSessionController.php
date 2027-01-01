<?php

namespace App\Http\Controllers\Api;

use App\Application\ChangePatientPassword;
use App\Application\UpdatePatientProfile;
use App\Http\Controllers\Controller;
use App\Models\MedicalAccount;
use App\Modules\Authentication\Application\PatientLoginService;
use App\Modules\Patients\Application\Beneficiaries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PatientSessionController extends Controller
{
    public function login(Request $request, PatientLoginService $login): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'regex:/^\+[1-9][0-9]{1,14}$/D'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'phone.required' => 'أدخل رقم الهاتف.',
            'phone.regex' => 'أدخل رقم الهاتف بالصيغة الدولية.',
            'password.required' => 'أدخل كلمة المرور.',
        ]);
        if ($validator->fails()) {
            return $this->failure('راجع بيانات الدخول.', 'VALIDATION_FAILED', 422, $validator->errors()->toArray());
        }
        $data = $validator->validated();
        $session = $login->authenticate($data['phone'], $data['password']);
        if (! $session) {
            return $this->failure('تعذّر تسجيل الدخول بهذه البيانات.', 'INVALID_CREDENTIALS', 401);
        }

        return $this->success('تم تسجيل الدخول.', [
            'token_type' => 'Bearer',
            'access_token' => $session['token'],
            'user' => $session['user'],
        ]);
    }

    /** تفويض المستفيد لا يغير عقد الجلسة أو يكشف الملف قبل الاعتماد. */
    public function beneficiaries(Request $request, Beneficiaries $service, ?string $id = null): JsonResponse
    {
        $actor = $this->patient($request);
        if (! $actor) {
            return $this->unauthenticated();
        }
        try {
            if (in_array($request->method(), ['GET', 'HEAD'], true)) {
                return $this->success('المستفيدون', ['items' => $service->active($actor->id)]);
            }
            if ($request->isMethod('DELETE')) {
                $service->revoke($actor->id, $id);

                return $this->success('أُلغي الارتباط.', []);
            }
            if ($request->routeIs('beneficiaries.self') || $request->isMethod('PATCH')) {
                $rules = ['birth_date' => 'sometimes|required|date_format:Y-m-d|before_or_equal:today'];
                if ($id !== null) {
                    $rules['full_name'] = 'sometimes|required|string|max:150';
                }
                $check = Validator::make($request->all(), $rules);
                if (($id !== null && ! $request->all()) || $check->fails() || array_diff(array_keys($request->all()), array_keys($rules))) {
                    return $this->failure('راجع بيانات الملف.', 'VALIDATION_FAILED', 422, $check->errors()->toArray());
                }
                $profile = $service->saveSelf($actor, $id, $check->validated());

                return $this->success('حُفظ الملف.', ['beneficiary' => $profile])->setStatusCode($id ? 200 : 201);
            }
            $validator = Validator::make($request->all(), ['relationship' => 'required|string|max:30']);
            if ($validator->fails() || array_diff(array_keys($request->all()), ['relationship'])) {
                return $this->failure('راجع طلب التفويض.', 'VALIDATION_FAILED', 422, $validator->errors()->toArray());
            }
            $key = $service->submit($actor->id, $validator->validated()['relationship']);

            return $this->success('بانتظار مراجعة التفويض.', ['request_id' => $key, 'status' => 'PENDING'])->setStatusCode(202);
        } catch (HttpExceptionInterface $e) {
            $status = $e->getStatusCode();

            return $this->failure('تعذّر تنفيذ الطلب.', match ($status) {
                403 => 'FORBIDDEN',404 => 'NOT_FOUND',409 => 'REVIEW_REQUIRED',default => 'SERVICE_UNAVAILABLE'
            }, $status);
        } catch (Throwable) {
            return $this->failure('تعذّر تنفيذ الطلب.', 'SERVER_ERROR', 500);
        }
    }

    private function patient(Request $request): ?MedicalAccount
    {
        if (! $request->bearerToken()) {
            return null;
        }
        $account = $request->user('sanctum');
        if ($account instanceof MedicalAccount && $account->is_active && $account->account_type === 'PATIENT'
            && $account->currentAccessToken() instanceof PersonalAccessToken && $account->tokenCan('patient')) {
            return $account;
        }

        return null;
    }

    public function me(Request $request): JsonResponse
    {
        $account = $this->patient($request);
        if (! $account) {
            return $this->unauthenticated();
        }

        $fields = ['id', 'full_name'];
        if ($request->query->has('include')) {
            if ($request->query('include') !== 'phone') {
                return $this->failure('راجع خيارات القراءة.', 'VALIDATION_FAILED', 422, [
                    'include' => ['خيار العرض غير صالح.'],
                ]);
            }
            $fields[] = 'phone';
        }

        return $this->success('بيانات الحساب.', ['user' => $account->only($fields)]);
    }

    public function updateProfile(Request $request, UpdatePatientProfile $update): JsonResponse
    {
        $account = $this->patient($request);
        if (! $account) {
            return $this->unauthenticated();
        }

        $data = $request->isJson() ? $request->json()->all() : [];
        $name = is_string($data['full_name'] ?? null) ? Str::trim($data['full_name']) : '';
        $errors = [];
        if ($name === '' || mb_strlen($name, 'UTF-8') > 150) {
            $errors['full_name'] = ['أدخل اسمًا من 1 إلى 150 محرفًا.'];
        }
        if (array_key_exists('phone', $data)) {
            $errors['phone'] = ['لا يمكن تعديل رقم الهاتف هنا.'];
        }
        if ($request->query->count() || array_diff(array_keys($data), ['full_name', 'phone'])) {
            $errors['fields'] = ['يسمح بتعديل الاسم فقط.'];
        }
        if ($errors) {
            return $this->failure('راجع بيانات الحساب.', 'VALIDATION_FAILED', 422, $errors);
        }

        $id = (string) $account->getKey();
        try {
            if (! $update->execute($id, $name)) {
                return $this->unauthenticated();
            }
        } catch (Throwable $error) {
            Log::error('Patient profile update failed', ['exception_type' => $error::class]);

            return $this->failure('تعذّر إتمام الطلب.', 'SERVER_ERROR', 500);
        }

        return $this->success('تم حفظ بيانات الحساب.', ['user' => ['id' => $id, 'full_name' => $name]]);
    }

    public function changePassword(Request $request, ChangePatientPassword $change): JsonResponse
    {
        $account = $this->patient($request);
        if (! $account) {
            return $this->unauthenticated();
        }

        $id = (string) $account->getKey();
        foreach ([['password-ip:'.$request->ip(), 10, 60], ['password-user:'.$id, 5, 900]] as [$key, $max, $seconds]) {
            if (RateLimiter::hit($key, $seconds) > $max) {
                return $this->failure('محاولات كثيرة. حاول لاحقًا.', 'TOO_MANY_ATTEMPTS', 429)
                    ->header('Retry-After', max(1, RateLimiter::availableIn($key)));
            }
        }

        $data = $request->isJson() ? json_decode($request->getContent(), true) : null;
        $fields = ['current_password', 'password', 'password_confirmation'];
        if (! is_array($data) || $request->query->count() || array_diff(array_keys($data), $fields)) {
            return $this->failure('راجع بيانات كلمة المرور.', 'VALIDATION_FAILED', 422);
        }
        $errors = [];
        foreach ($fields as $field) {
            $value = $data[$field] ?? null;
            if (! is_string($value) || $value === '' || str_contains($value, "\0")) {
                $errors[$field] = ['أدخل قيمة نصية صالحة.'];
            }
        }
        if (! isset($errors['current_password']) && mb_strlen($data['current_password']) > 255) {
            $errors['current_password'] = ['كلمة المرور الحالية غير صالحة.'];
        }
        if (! isset($errors['password']) && (! preg_match('/\S/u', $data['password'])
            || mb_strlen($data['password'], 'UTF-8') < 15 || strlen($data['password']) > 72)) {
            $errors['password'] = ['استخدم 15 محرفًا على الأقل و72 بايتًا على الأكثر.'];
        }
        if (($data['password'] ?? null) !== ($data['password_confirmation'] ?? null)) {
            $errors['password_confirmation'] = ['تأكيد كلمة المرور غير مطابق.'];
        }
        if ($errors) {
            return $this->failure('راجع بيانات كلمة المرور.', 'VALIDATION_FAILED', 422, $errors);
        }

        try {
            $field = $change->execute($id, $account->currentAccessToken()->getKey(),
                $data['current_password'], $data['password']);
        } catch (Throwable $error) {
            Log::error('Password change failed', ['exception_type' => $error::class]);

            return $this->failure('تعذّر إتمام الطلب.', 'SERVER_ERROR', 500);
        }
        if ($field === 'session') {
            return $this->unauthenticated();
        }
        if ($field !== null) {
            return $this->failure('راجع بيانات كلمة المرور.', 'VALIDATION_FAILED', 422, [
                $field => [$field === 'current_password' ? 'كلمة المرور الحالية غير صحيحة.' : 'اختر كلمة مرور مختلفة.'],
            ]);
        }

        return $this->success('تم تغيير كلمة المرور. سجّل الدخول مجددًا.', ['reauthentication_required' => true]);
    }

    public function logout(Request $request): JsonResponse
    {
        $account = $this->patient($request);
        if (! $account) {
            return $this->unauthenticated();
        }
        $account->currentAccessToken()->delete();

        return $this->success('تم تسجيل الخروج.', []);
    }

    private function unauthenticated(): JsonResponse
    {
        return $this->failure('سجّل الدخول للمتابعة.', 'UNAUTHENTICATED', 401);
    }

    private function failure(string $message, string $code, int $status, array $errors = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message,
            'error_code' => $code, 'errors' => (object) $errors], $status)->header('Cache-Control', 'no-store');
    }

    private function success(string $message, array $data): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => (object) $data])
            ->header('Cache-Control', 'no-store');
    }
}
