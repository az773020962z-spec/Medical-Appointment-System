const form = document.getElementById('loginForm');

const usernameInput = document.getElementById('username');
const passwordInput = document.getElementById('password');

const togglePassword = document.getElementById('togglePassword');
const loginButton = document.getElementById('loginButton');

const errorMessage = document.getElementById('errorMessage');
const feedbackMessage = document.getElementById('feedbackMessage');

const forgotPassword = document.getElementById('forgotPassword');


// 1. تفعيل زر الدخول بعد تحميل JavaScript

loginButton.disabled = false;


// 2. إظهار وإخفاء كلمة المرور

togglePassword.addEventListener('click', function () {

    const isHidden = passwordInput.type === 'password';

    passwordInput.type = isHidden ? 'text' : 'password';

    togglePassword.setAttribute(
        'aria-pressed',
        String(isHidden)
    );

    togglePassword.setAttribute(
        'aria-label',
        isHidden ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'
    );

});


// 3. دالة عرض رسالة الخطأ

function showError(message) {

    errorMessage.textContent = message;
    errorMessage.hidden = false;

}


// 4. دالة عرض رسالة معلومات

function showFeedback(message) {

    feedbackMessage.textContent = message;
    feedbackMessage.hidden = false;

}


// 5. إزالة الأخطاء السابقة

function clearMessages() {

    errorMessage.hidden = true;
    feedbackMessage.hidden = true;

    usernameInput.removeAttribute('aria-invalid');
    passwordInput.removeAttribute('aria-invalid');

}


// 6. التحقق من الحقول عند الضغط على دخول

form.addEventListener('submit', async function (event) {

    // 1. منع إعادة تحميل الصفحة
    event.preventDefault();

    clearMessages();


    // 2. استخراج البيانات من الواجهة
    const username = usernameInput.value.trim();

    const password = passwordInput.value;

    const remember = document.getElementById('remember').checked;


    // 3. التحقق من البيانات
    if (username === '') {

        usernameInput.setAttribute('aria-invalid', 'true');

        showError('يرجى إدخال اسم المستخدم.');

        usernameInput.focus();

        return;
    }

    if (password === '') {

        passwordInput.setAttribute('aria-invalid', 'true');

        showError('يرجى إدخال كلمة المرور.');

        passwordInput.focus();

        return;
    }


    // 4. تجهيز البيانات
    const data = {
        username: username,
        password: password,
        remember: remember
    };


    // 5. استخراج CSRF Token
    const csrfToken = form.querySelector(
        'input[name="_token"]'
    ).value;


    // 6. تغيير حالة زر الدخول
    const originalButton = loginButton.innerHTML;

    loginButton.disabled = true;

    loginButton.textContent = 'جارٍ إرسال البيانات...';


    try {

        // 7. إرسال الطلب إلى Laravel
        const response = await fetch(form.action, {

            method: 'POST',

            credentials: 'same-origin',

            headers: {

                'Content-Type': 'application/json',

                'Accept': 'application/json',

                'X-CSRF-TOKEN': csrfToken

            },

            body: JSON.stringify(data)

        });


        // 8. معالجة حالات الاستجابة
        if (response.status === 419) {

            showError(
                'انتهت صلاحية الجلسة. أعد تحميل الصفحة.'
            );

            return;
        }

        if (response.status === 429) {

            showError(
                'طلبات كثيرة. حاول لاحقًا.'
            );

            return;
        }


        // 9. قراءة JSON Response
        const result = await response.json();


        // 10. التحقق من نجاح الطلب
        if (response.ok) {

            showFeedback(result.message);

        } else {

            showError(
                result.message || 'فشل إرسال البيانات.'
            );

        }

    } catch (error) {

        // 11. معالجة فشل الاتصال أو قراءة الاستجابة
        showError(
            'تعذر الاتصال بالخادم أو قراءة استجابته.'
        );

    } finally {

        // 12. إعادة زر الدخول إلى حالته الطبيعية
        loginButton.disabled = false;

        loginButton.innerHTML = originalButton;

    }

});


// 7. إزالة الخطأ أثناء تعديل الحقول

usernameInput.addEventListener('input', clearMessages);

passwordInput.addEventListener('input', clearMessages);


// 8. نسيت كلمة المرور

forgotPassword.addEventListener('click', function () {

    clearMessages();

    showFeedback(
        'يرجى التواصل مع مدير النظام لاستعادة حسابك الوظيفي.'
    );

});