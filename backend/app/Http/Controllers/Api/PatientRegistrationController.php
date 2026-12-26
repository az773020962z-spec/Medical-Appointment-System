<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Authentication\Application\PatientRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

final class PatientRegistrationController extends Controller
{
    public const PHONE = '/^\+9677[0-9]{8}$/D';

    public function __invoke(Request $request, PatientRegistrationService $registration): JsonResponse
    {
        // Read only the original JSON. TrimStrings must not silently accept a phone alias.
        $data = $request->isJson() ? json_decode($request->getContent(), true) : null;
        if (! is_array($data) || array_diff(array_keys($data), ['full_name', 'phone', 'password', 'password_confirmation'])) {
            return $this->failure('راجع حقول التسجيل.', 'VALIDATION_FAILED', 422);
        }
        if (is_string($data['full_name'] ?? null)) {
            $data['full_name'] = Str::trim($data['full_name']);
        }

        $validator = Validator::make($data, [
            'full_name' => ['bail', 'required', 'string', 'max:150'],
            'phone' => ['bail', 'required', 'string', 'regex:'.self::PHONE],
            'password' => ['bail', 'required', 'string', 'min:15', function ($attribute, $value, $fail) {
                // نرفض الفراغات وحدها دون تغيير كلمة المرور التي ستُجزأ.
                if (! preg_match('/\S/u', $value) || strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('كلمة المرور غير صالحة أو تتجاوز 72 بايت.');
                }
            }, 'confirmed'],
            'password_confirmation' => ['bail', 'required', 'string'],
        ], [
            'full_name.*' => 'أدخل اسمًا من 1 إلى 150 محرفًا.',
            'phone.*' => 'أدخل رقم هاتف يمني بالصيغة الدولية.',
            'password.required' => 'أدخل كلمة المرور.',
            'password.string' => 'أدخل كلمة مرور نصية.',
            'password.min' => 'استخدم 15 محرفًا على الأقل.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'password_confirmation.*' => 'أعد إدخال كلمة المرور.',
        ]);
        if ($validator->fails()) {
            return $this->failure('راجع بيانات التسجيل.', 'VALIDATION_FAILED', 422, $validator->errors()->toArray());
        }

        try {
            $id = $registration->register($data['full_name'], $data['phone'], $data['password']);
        } catch (Throwable $error) {
            // SQL exceptions can contain bindings. Never log the message or the request body.
            Log::error('Patient registration failed', ['exception_type' => $error::class]);

            return $this->failure('تعذّر إتمام التسجيل.', 'SERVER_ERROR', 500);
        }

        if ($id === null) {
            return $this->failure('رقم الهاتف مسجل مسبقًا.', 'PHONE_ALREADY_REGISTERED', 409);
        }

        return response()->json([
            'success' => true, 'message' => 'تم إنشاء الحساب.',
            'data' => ['user' => ['id' => $id, 'full_name' => $data['full_name']]],
        ], 201)->header('Cache-Control', 'no-store');
    }

    private function failure(string $message, string $code, int $status, array $errors = []): JsonResponse
    {
        return response()->json([
            'success' => false, 'message' => $message, 'error_code' => $code, 'errors' => (object) $errors,
        ], $status)->header('Cache-Control', 'no-store');
    }
}
