<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>تسجيل الدخول - El Manassa</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            const savedTheme = localStorage.getItem('el_manassa_theme');
            const savedLang = localStorage.getItem('el_manassa_lang');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark-mode', 'dark');
                document.documentElement.setAttribute('data-theme', 'dark');
            }
            if (savedLang === 'en') {
                document.documentElement.lang = 'en';
                document.documentElement.dir = 'ltr';
            }
        })();
    </script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Cairo', sans-serif;
        }
        body {
            min-height: 100vh;
            display: flex;
            background-color: #ffffff;
            color: #1e293b;
        }
        .split-container {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }
        .form-side {
            flex: 1;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 24px;
        }
        .form-box {
            width: 100%;
            max-width: 440px;
        }
        .brand-header {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            margin-bottom: 32px;
            direction: ltr;
        }
        .brand-logo {
            background: #174986;
            color: #fff;
            width: 34px;
            height: 44px;
            border-radius: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 18px;
        }
        .brand-name {
            color: #174986;
            font-size: 22px;
            font-weight: 800;
        }
        .welcome-sub {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 4px;
        }
        .login-title {
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .login-desc {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 24px;
        }
        .role-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 22px;
        }
        .role-card {
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #fff;
            user-select: none;
        }
        .role-card:hover {
            border-color: #93c5fd;
        }
        .role-card.active {
            border-color: #1d4ed8;
            background-color: #eff6ff;
            box-shadow: 0 2px 8px rgba(29, 78, 216, 0.12);
        }
        .role-icon {
            font-size: 24px;
            display: block;
            margin-bottom: 6px;
        }
        .role-label {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
        }
        .role-card.active .role-label {
            color: #1d4ed8;
        }
        .input-group {
            margin-bottom: 18px;
        }
        .input-group label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
        }
        .input-group input,
        .input-group select {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
            background: #fff;
            color: #1e293b;
        }
        .input-group input:focus,
        .input-group select:focus {
            border-color: #1d4ed8;
        }
        .submit-btn {
            width: 100%;
            padding: 13px;
            background: #174986;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 6px;
        }
        .submit-btn:hover {
            background: #12396a;
        }
        .register-row {
            text-align: center;
            margin-top: 14px;
            font-size: 14px;
            color: #475569;
        }
        .register-row a {
            color: #174986;
            font-weight: 700;
            text-decoration: none;
        }
        .register-row a:hover {
            text-decoration: underline;
        }
        .role-notice {
            margin-top: 16px;
            background: #fef9c3;
            border: 1px solid #fde047;
            color: #854d0e;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            text-align: center;
            font-weight: 600;
        }
        .error-alert {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
            font-weight: 600;
        }
        .copyright {
            margin-top: 24px;
            text-align: center;
            color: #94a3b8;
            font-size: 13px;
            direction: ltr;
        }
        .banner-side {
            flex: 1.05;
            background: linear-gradient(145deg, #10325c 0%, #194d8c 100%);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
        }
        .banner-content {
            max-width: 480px;
            margin: 0 auto;
            text-align: start;
        }
        .banner-tag {
            font-size: 13px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #cbd5e1;
            margin-bottom: 18px;
            font-weight: 700;
            direction: ltr;
            text-align: left;
        }
        .banner-heading {
            font-size: 42px;
            font-weight: 800;
            line-height: 1.35;
            margin-bottom: 20px;
            text-align: start;
        }
        .banner-sub {
            font-size: 16px;
            line-height: 1.8;
            color: #e2e8f0;
            margin-bottom: 40px;
            text-align: start;
        }
        .banner-visual {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 14px;
        }
        .icons-row {
            display: flex;
            align-items: center;
            gap: 18px;
            font-size: 54px;
        }
        .slogan {
            font-size: 15px;
            color: #cbd5e1;
            font-weight: 600;
            direction: ltr;
        }

        html.dark-mode,
        html.dark-mode body,
        html.dark-mode .form-side,
        html.dark,
        html.dark body,
        html.dark .form-side {
            background-color: #0b1120 !important;
            color: #e2e8f0 !important;
        }
        html.dark-mode .brand-name,
        html.dark .brand-name {
            color: #60a5fa;
        }
        html.dark-mode .login-title,
        html.dark-mode .input-group label,
        html.dark-mode .role-label,
        html.dark .login-title,
        html.dark .input-group label,
        html.dark .role-label {
            color: #f8fafc !important;
        }
        html.dark-mode .welcome-sub,
        html.dark-mode .login-desc,
        html.dark-mode .register-row,
        html.dark .welcome-sub,
        html.dark .login-desc,
        html.dark .register-row {
            color: #94a3b8 !important;
        }
        html.dark-mode .register-row a,
        html.dark .register-row a {
            color: #60a5fa !important;
        }
        html.dark-mode .role-card,
        html.dark .role-card {
            background-color: #111827 !important;
            border-color: #334155 !important;
        }
        html.dark-mode .role-card.active,
        html.dark .role-card.active {
            background-color: #1e293b !important;
            border-color: #3b82f6 !important;
        }
        html.dark-mode .role-card.active .role-label,
        html.dark .role-card.active .role-label {
            color: #93c5fd !important;
        }
        html.dark-mode .input-group input,
        html.dark-mode .input-group select,
        html.dark .input-group input,
        html.dark .input-group select {
            background-color: #0f172a !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }
        html.dark-mode .role-notice,
        html.dark .role-notice {
            background-color: #1e293b;
            border-color: #334155;
            color: #fde047;
        }

        @media (max-width: 900px) {
            .banner-side { display: none; }
        }
    </style>
</head>
<body>

@php
    $initialRole = old('role', request('role', 'student'));
    if (!in_array($initialRole, ['student', 'teacher', 'parent'], true)) {
        $initialRole = 'student';
    }
    $isInitialParent = $initialRole === 'parent';
    $selectedStage = old('educational_stage', 'sec_1');
    $notices = [
        'student' => [
            'ar' => 'اختر الصف الدراسي للطالب وسجّل الدخول لمتابعة الدروس والواجبات والدرجات.',
            'en' => 'Select the student grade and sign in to track lessons, assignments, and grades.',
        ],
        'teacher' => [
            'ar' => 'اختر الصف الدراسي وسجّل الدخول لإدارة الدروس، تصحيح الشيتات، ومتابعة الحضور.',
            'en' => 'Select the grade and sign in to manage lessons, grade submissions, and track attendance.',
        ],
        'parent'  => [
            'ar' => 'أدخل الرقم القومي للطالب لمتابعة سجل الحضور والغياب والدرجات ومنحنى المستوى.',
            'en' => 'Enter the student national ID to track attendance, grades, and progress chart.',
        ],
    ];
@endphp

<div class="split-container">
    <div class="form-side">
        <div class="form-box">
            <div class="brand-header">
                <span class="brand-name">El Manassa</span>
                <div class="brand-logo">م</div>
            </div>

            <p class="welcome-sub" data-i18n="welcome_sub">مرحباً بعودتك 👋</p>
            <h1 class="login-title" data-i18n="login_title">تسجيل الدخول</h1>
            <p class="login-desc" data-i18n="login_desc">اختار نوع حسابك وسجّل دخولك للمنصة.</p>

            @if ($errors->any())
                <div class="error-alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" id="loginForm">
                @csrf
                <input type="hidden" name="role" id="selected_role" value="{{ $initialRole }}">

                <div class="role-selector">
                    <div class="role-card {{ $initialRole === 'student' ? 'active' : '' }}" data-role="student" data-notice-ar="{{ $notices['student']['ar'] }}" data-notice-en="{{ $notices['student']['en'] }}">
                        <span class="role-icon">🎓</span>
                        <span class="role-label" data-i18n="role_student">طالب</span>
                    </div>
                    <div class="role-card {{ $initialRole === 'teacher' ? 'active' : '' }}" data-role="teacher" data-notice-ar="{{ $notices['teacher']['ar'] }}" data-notice-en="{{ $notices['teacher']['en'] }}">
                        <span class="role-icon">👨‍🏫</span>
                        <span class="role-label" data-i18n="role_teacher">مدرس</span>
                    </div>
                    <div class="role-card {{ $initialRole === 'parent' ? 'active' : '' }}" data-role="parent" data-notice-ar="{{ $notices['parent']['ar'] }}" data-notice-en="{{ $notices['parent']['en'] }}">
                        <span class="role-icon">👨‍👩‍👦</span>
                        <span class="role-label" data-i18n="role_parent">ولي أمر</span>
                    </div>
                </div>

                {{-- دخول ولي الأمر بالرقم القومي للطالب --}}
                <div id="parent_quick_group" style="{{ $isInitialParent ? '' : 'display:none;' }}">
                    <div class="input-group">
                        <label for="child_national_id" data-i18n="child_nid_label">الرقم القومي للطالب</label>
                        <input type="text"
                               id="child_national_id"
                               name="child_national_id"
                               value="{{ old('child_national_id') }}"
                               data-i18n-placeholder="child_nid_ph"
                               placeholder="أدخل الرقم القومي للطالب (14 رقم)"
                               {{ $isInitialParent ? 'required autofocus' : 'disabled' }}>
                    </div>
                </div>

                {{-- دخول الطالب والمدرس مع اختيار الصف الدراسي --}}
                <div id="standard_credentials_group" style="{{ $isInitialParent ? 'display:none;' : '' }}">
                    <div class="input-group">
                        <label for="login_educational_stage" data-i18n="stage_label">الصف / الفرقة الدراسية</label>
                        <select id="login_educational_stage"
                                name="educational_stage"
                                {{ !$isInitialParent ? 'required' : 'disabled' }}>
                            <optgroup label="المرحلة الإعدادية">
                                <option value="prep_1" {{ $selectedStage === 'prep_1' ? 'selected' : '' }}>الأول الإعدادي</option>
                                <option value="prep_2" {{ $selectedStage === 'prep_2' ? 'selected' : '' }}>الثاني الإعدادي</option>
                                <option value="prep_3" {{ $selectedStage === 'prep_3' ? 'selected' : '' }}>الثالث الإعدادي</option>
                            </optgroup>
                            <optgroup label="المرحلة الثانوية">
                                <option value="sec_1" {{ $selectedStage === 'sec_1' ? 'selected' : '' }}>الأول الثانوي</option>
                                <option value="sec_2" {{ $selectedStage === 'sec_2' ? 'selected' : '' }}>الثاني الثانوي</option>
                                <option value="sec_3" {{ $selectedStage === 'sec_3' ? 'selected' : '' }}>الثالث الثانوي</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="email" data-i18n="email_label">اسم المستخدم أو البريد الإلكتروني</label>
                        <input type="text"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               data-i18n-placeholder="email_ph"
                               placeholder="أدخل اسم المستخدم أو البريد"
                               {{ !$isInitialParent ? 'required autofocus' : 'disabled' }}>
                    </div>

                    <div class="input-group">
                        <label for="password" data-i18n="password_label">كلمة المرور</label>
                        <input type="password"
                               id="password"
                               name="password"
                               data-i18n-placeholder="password_ph"
                               placeholder="أدخل كلمة المرور"
                               {{ !$isInitialParent ? 'required' : 'disabled' }}>
                    </div>
                </div>

                <button type="submit" class="submit-btn" data-i18n="submit_btn">تسجيل الدخول ←</button>
            </form>

            <div class="register-row">
                <span data-i18n="no_account">ليس لديك حساب؟</span>
                <a id="register_link" href="{{ route('register', ['role' => $initialRole]) }}" data-i18n="create_account">إنشاء حساب جديد</a>
            </div>

            <div class="role-notice" id="role_notice">
                {{ $notices[$initialRole]['ar'] ?? $notices['student']['ar'] }}
            </div>

            <div class="copyright">El Manassa © 2026</div>
        </div>
    </div>

    <div class="banner-side">
        <div class="banner-content">
            <div class="banner-tag">WELCOME TO EL MANASSA</div>
            <h2 class="banner-heading" data-i18n-html="banner_heading">تعليم أفضل،<br>مستقبل أقوى.</h2>
            <p class="banner-sub" data-i18n="banner_sub">
                كل دروسك وواجباتك ونتائجك في منصة واحدة. تجربة تعليمية أسهل لكل أفراد المنظومة.
            </p>
            <div class="banner-visual">
                <div class="icons-row">
                    <span>🎓</span>
                    <span>📚</span>
                </div>
                <div class="slogan">.Learn. Practice. Achieve</div>
            </div>
        </div>
    </div>
</div>

@include('partials.preferences-widget')

<script>
    const LANG_KEY = 'el_manassa_lang';
    const cards = document.querySelectorAll('.role-card');
    const roleInput = document.getElementById('selected_role');
    const noticeBox = document.getElementById('role_notice');
    const registerLink = document.getElementById('register_link');
    const loginForm = document.getElementById('loginForm');
    const baseRegisterUrl = "{{ route('register') }}";

    const parentQuickGroup = document.getElementById('parent_quick_group');
    const standardCredsGroup = document.getElementById('standard_credentials_group');
    const childNationalIdInput = document.getElementById('child_national_id');
    const loginStageSelect = document.getElementById('login_educational_stage');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');

    const loginDict = {
        ar: {
            welcome_sub: 'مرحباً بعودتك 👋',
            login_title: 'تسجيل الدخول',
            login_desc: 'اختار نوع حسابك وسجّل دخولك للمنصة.',
            role_student: 'طالب',
            role_teacher: 'مدرس',
            role_parent: 'ولي أمر',
            child_nid_label: 'الرقم القومي للطالب',
            child_nid_ph: 'أدخل الرقم القومي للطالب (14 رقم)',
            stage_label: 'الصف / الفرقة الدراسية',
            email_label: 'اسم المستخدم أو البريد الإلكتروني',
            email_ph: 'أدخل اسم المستخدم أو البريد',
            password_label: 'كلمة المرور',
            password_ph: 'أدخل كلمة المرور',
            submit_btn: 'تسجيل الدخول ←',
            no_account: 'ليس لديك حساب؟',
            create_account: 'إنشاء حساب جديد',
            banner_heading: 'تعليم أفضل،<br>مستقبل أقوى.',
            banner_sub: 'كل دروسك وواجباتك ونتائجك في منصة واحدة. تجربة تعليمية أسهل لكل أفراد المنظومة.'
        },
        en: {
            welcome_sub: 'Welcome Back 👋',
            login_title: 'Sign In',
            login_desc: 'Choose your account role and sign in to the platform.',
            role_student: 'Student',
            role_teacher: 'Teacher',
            role_parent: 'Parent',
            child_nid_label: 'Student National ID',
            child_nid_ph: 'Enter student national ID (14 digits)',
            stage_label: 'Grade / Academic Stage',
            email_label: 'Username or Email',
            email_ph: 'Enter username or email',
            password_label: 'Password',
            password_ph: 'Enter your password',
            submit_btn: 'Sign In →',
            no_account: "Don't have an account?",
            create_account: 'Create New Account',
            banner_heading: 'Better Education,<br>Stronger Future.',
            banner_sub: 'All your lessons, assignments, and grades in one platform. An easier learning experience for everyone.'
        }
    };

    function syncRoleInputs(role, shouldFocus = false) {
        const isParent = role === 'parent';
        if (parentQuickGroup) parentQuickGroup.style.display = isParent ? 'block' : 'none';
        if (standardCredsGroup) standardCredsGroup.style.display = isParent ? 'none' : 'block';

        if (childNationalIdInput) {
            childNationalIdInput.disabled = !isParent;
            childNationalIdInput.required = isParent;
            if (isParent && shouldFocus) childNationalIdInput.focus();
        }
        if (loginStageSelect) {
            loginStageSelect.disabled = isParent;
            loginStageSelect.required = !isParent;
        }
        if (emailInput) {
            emailInput.disabled = isParent;
            emailInput.required = !isParent;
            if (!isParent && shouldFocus) emailInput.focus();
        }
        if (passwordInput) {
            passwordInput.disabled = isParent;
            passwordInput.required = !isParent;
        }
    }

    function syncRoleNotice() {
        const activeCard = document.querySelector('.role-card.active');
        if (!activeCard || !noticeBox) return;
        const lang = localStorage.getItem(LANG_KEY) || 'ar';
        noticeBox.textContent = lang === 'en' ? activeCard.dataset.noticeEn : activeCard.dataset.noticeAr;
    }

    function applyLoginTranslations() {
        const lang = localStorage.getItem(LANG_KEY) || 'ar';
        const pack = loginDict[lang] || loginDict.ar;

        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.dataset.i18n;
            if (pack[key]) el.textContent = pack[key];
        });
        document.querySelectorAll('[data-i18n-html]').forEach(el => {
            const key = el.dataset.i18nHtml;
            if (pack[key]) el.innerHTML = pack[key];
        });
        document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
            const key = el.dataset.i18nPlaceholder;
            if (pack[key]) el.setAttribute('placeholder', pack[key]);
        });
        syncRoleNotice();
    }

    cards.forEach(card => {
        card.addEventListener('click', () => {
            cards.forEach(c => c.classList.remove('active'));
            card.classList.add('active');
            const selectedRole = card.dataset.role;
            roleInput.value = selectedRole;
            if (registerLink) {
                registerLink.href = `${baseRegisterUrl}?role=${selectedRole}`;
            }
            syncRoleInputs(selectedRole, true);
            syncRoleNotice();
        });
    });

    loginForm?.addEventListener('submit', () => {
        syncRoleInputs(roleInput.value || 'student', false);
    });

    syncRoleInputs(roleInput.value || 'student', false);
    applyLoginTranslations();
    window.addEventListener('el:prefs-changed', applyLoginTranslations);
    window.addEventListener('pageshow', applyLoginTranslations);
</script>

</body>
</html>