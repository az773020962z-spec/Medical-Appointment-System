<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StaffLoginPreviewController extends Controller
{
    public function login(Request $request)
    {
        // 1. السماح بالتجربة محلياً فقط
        abort_unless(app()->environment('local'), 404);


        // 2. استقبال البيانات والتحقق منها
        $validated = $request->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:255',
            'remember' => 'sometimes|boolean',
        ]);


        // 3. استخراج البيانات
        $username = $validated['username'];

        $password = $validated['password'];

        $remember = $validated['remember'] ?? false;


        // 4. تجهيز الاستجابة
        $result = [
            'success' => true,

            'message' => 'تم استقبال البيانات داخل Controller بنجاح',

            'data' => [
                'username' => $username,
                'password_received' => true,
                'remember' => $remember,
            ],
        ];


        // 5. إرسال الاستجابة
        return response()->json($result, 200);
    }
}