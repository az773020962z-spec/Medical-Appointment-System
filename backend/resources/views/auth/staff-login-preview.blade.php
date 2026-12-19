<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>تسجيل الدخول | مواعيدي</title>

    <link rel="stylesheet"
          href="{{ asset('css/design-system.css') }}">

    <link rel="stylesheet"
          href="{{ asset('css/staff-login.css') }}">

    <script src="{{ asset('js/staff-login.js') }}"
            defer></script>
</head>

<body>

<main class="login-layout">

    <!-- القسم الأيمن: التعريف بالنظام -->

    <aside class="brand-panel">

        <div class="decoration circle-one"></div>
        <div class="decoration circle-two"></div>

        <div class="brand-logo">

            @if (file_exists(public_path('images/logo.png')))

                <img src="{{ asset('images/logo.png') }}"
                     alt="شعار مواعيدي">

            @else

                <span>مواعيدي</span>

            @endif

        </div>

        <div class="brand-content">

            <h1>
                نظام الموظفين
                <span>لإدارة مواعيد المركز</span>
            </h1>

            <p>
                واجهة موحدة لجميع العاملين، تظهر لك القوائم
                والإجراءات المسموحة حسب الأدوار المعتمدة لحسابك.
            </p>

            <ul class="brand-features">

                <li>
                    <span>✓</span>
                    الأدوار تمنح من مدير النظام فقط
                </li>

                <li>
                    <span>✓</span>
                    دعم الأدوار المتعددة بحساب واحد
                </li>

                <li>
                    <span>✓</span>
                    تحقق إضافي للعمليات الحساسة
                </li>

            </ul>

        </div>

        <footer class="brand-footer">
            مواعيدي — وقتك يستحق الرعاية
        </footer>

    </aside>


    <!-- القسم الأيسر: نموذج تسجيل الدخول -->

    <section class="login-panel">

        <div class="login-container">

            <header class="login-header">

                <h2>تسجيل الدخول</h2>

                <p>
                    أدخل بيانات حسابك الوظيفي للمتابعة
                </p>

            </header>


            <!-- رسالة الخطأ -->

            <div id="errorMessage"
                class="alert alert-error"
                role="alert"
                hidden>
            </div>


            <!-- نموذج تسجيل الدخول -->

            <form id="loginForm"
                action="{{ route('preview.staff.login.receive') }}"
                method="POST"
                novalidate>
  @csrf
                <!-- اسم المستخدم -->

                <div class="form-group">

                    <label for="username">
                        اسم المستخدم أو الرقم الوظيفي
                    </label>

                    <div class="input-wrapper">

                        <svg class="field-icon"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             aria-hidden="true">

                            <circle cx="12" cy="8" r="4"/>

                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                        </svg>

                        <input
                            type="text"
                            id="username"
                            dir="ltr"
                            autocomplete="username"
                            placeholder="Username"
                            required>

                    </div>

                </div>


                <!-- كلمة المرور -->

                <div class="form-group">

                    <label for="password">
                        كلمة المرور
                    </label>

                    <div class="input-wrapper">

                        <svg class="field-icon"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             aria-hidden="true">

                            <rect x="5" y="10"
                                  width="14" height="11"
                                  rx="2"/>

                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                        </svg>

                        <input
                            type="password"
                            id="password"
                            class="password-input"
                            dir="ltr"
                            autocomplete="current-password"
                            placeholder="••••••••"
                            required>

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            aria-label="إظهار كلمة المرور"
                            aria-pressed="false">

                            <svg viewBox="0 0 24 24"
                                 width="19"
                                 height="19"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 aria-hidden="true">

                                <path d="M2 12s3.5-7 10-7
                                10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>

                                <circle cx="12" cy="12" r="3"/>

                            </svg>

                        </button>

                    </div>

                </div>


                <!-- الخيارات -->

                <div class="login-options">

                    <label class="remember-option">

                        <input type="checkbox" id="remember">

                        <span>تذكر هذا الجهاز</span>

                    </label>

                    <button type="button"
                            class="text-button"
                            id="forgotPassword">

                        نسيت كلمة المرور؟

                    </button>

                </div>


                <!-- زر الدخول -->

                <button type="submit"
                        class="login-button"
                        id="loginButton"
                        disabled>

                    <span>دخول</span>

                    <span aria-hidden="true">←</span>

                </button>

            </form>


            <!-- الرسائل التوضيحية -->

            <div id="feedbackMessage"
                 class="alert alert-info"
                 role="status"
                 hidden>
            </div>

            <div class="system-notice">

                <span class="notice-icon">ⓘ</span>

                <p>
                    لا يوجد اختيار للدور هنا.
                    بعد الدخول تعرض لك الصفحة الرئيسية
                    وصلاحياتك حسب الأدوار المسندة إليك.
                </p>

            </div>


            <!-- حالة الخوادم -->

            <div class="server-status">

                <span class="status-item">

                    <span class="status-dot"></span>

                    المحلي: غير مفحوص

                </span>

                <span class="status-item">

                    <span class="status-dot"></span>

                    السحابة: غير مفحوصة

                </span>

            </div>

        </div>

    </section>

</main>

</body>
</html>