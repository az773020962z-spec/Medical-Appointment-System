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

    @if(config('server.role') === 'CLOUD')
    <script src="{{ asset('js/staff-login.js') }}"
            defer></script>
    @endif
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
                    الدخول بحساب الموظف
                </li>

                <li>
                    <span>✓</span>
                    لوحة رئيسية للموظفين
                </li>

                <li>
                    <span>✓</span>
                    عرض المهام حسب الصلاحيات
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


            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    @foreach ($errors->all() as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            @if(config('server.role') === 'CLOUD')
            <form id="loginForm"
                action="{{ route('staff.authenticate') }}"
                method="POST">
                @csrf
                <!-- اسم المستخدم -->

                <div class="form-group">

                    <label for="username">
                        اسم المستخدم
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
                            name="username"
                            value="{{ old('username') }}"
                            maxlength="50"
                            @error('username') aria-invalid="true" @enderror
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
                            name="password"
                            maxlength="255"
                            @error('password') aria-invalid="true" @enderror
                            class="password-input"
                            dir="ltr"
                            autocomplete="current-password"
                            placeholder="••••••••"
                            required>

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            hidden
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


                <!-- زر الدخول -->

                <button type="submit"
                        class="login-button"
                        id="loginButton">

                    <span>دخول</span>

                    <span aria-hidden="true">←</span>

                </button>

            </form>
            @else
            <p role="status">يتطلب الدخول الكامل اتصالًا بالخادم المركزي. أثناء الانقطاع يلزم جهاز موثوق واعتماد مركزي ساري.</p>
            @endif
            @if(request()->cookie('staff_device'))
            <form method="post" action="{{ route('staff.pin') }}">
                @csrf
                <label>رمز الجهاز الموثوق <input type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" autocomplete="off" required></label>
                <button type="submit">فتح جلسة مقيدة</button>
            </form>
            @endif


            <div class="system-notice">

                <span class="notice-icon">ⓘ</span>

                <p>
                    لا يوجد اختيار للدور هنا.
                    بعد الدخول تعرض لك الصفحة الرئيسية
                    وصلاحياتك حسب الأدوار المسندة إليك.
                </p>

            </div>


        </div>

    </section>

</main>

</body>
</html>