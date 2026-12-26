<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicalAccount;
use App\Modules\Authentication\Application\PatientLoginService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\PersonalAccessToken;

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
        $account = $login->authenticate($data['phone'], $data['password']);
        if (! $account) {
            return $this->failure('تعذّر تسجيل الدخول بهذه البيانات.', 'INVALID_CREDENTIALS', 401);
        }

        $development = app()->environment('cloud') && config('auth.patient_development') === true;
        $expiresAt = app()->environment('testing') || $development
            ? now()->addSeconds(86400)
            : null;

        return $this->success('تم تسجيل الدخول.', [
            'token_type' => 'Bearer',
            'access_token' => $account->createToken('patient-mobile', ['patient'], $expiresAt)->plainTextToken,
            'user' => $account->only(['id', 'full_name']),
        ]);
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

        return $this->success('بيانات الحساب.', ['user' => $account->only(['id', 'full_name'])]);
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
            'error_code' => $code, 'errors' => (object) $errors], $status);
    }

    private function success(string $message, array $data): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => (object) $data])
            ->header('Cache-Control', 'no-store');
    }
}
