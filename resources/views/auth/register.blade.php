<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب جديد - El Manassa</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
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
            padding: 36px 24px;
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
            margin-bottom: 24px;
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
        .page-title {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .page-desc {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 18px;
        }
        .role-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }
        .role-card {
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 10px 6px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #fff;
            user-select: none;
        }
        .role-card.active {
            border-color: #1d4ed8;
            background-color: #eff6ff;
        }
        .role-icon {
            font-size: 20px;
            display: block;
            margin-bottom: 4px;
        }
        .role-label {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
        }
        .role-card.active .role-label {
            color: #1d4ed8;
        }
        .approval-note {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 16px;
        }
        .input-group {
            margin-bottom: 14px;
        }
        .input-group label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .input-group input,
        .input-group select {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            background: #fff;
            color: #1e293b;
        }
        .input-group input:focus,
        .input-group select:focus {
            border-color: #1d4ed8;
        }
        .password-hint {
            margin-top: 6px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #fef9c3;
            border: 1px solid #fde047;
            color: #854d0e;
            font-size: 12px;
            line-height: 1.5;
        }
        .password-hint.valid {
            background: #dcfce7;
            border-color: #86efac;
            color: #166534;
        }
        .submit-btn {
            width: 100%;
            padding: 12px;
            background: #174986;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 6px;
        }
        .submit-btn:hover {
            background: #12396a;
        }
        .login-row {
            text-align: center;
            margin-top: 14px;
            font-size: 14px;
            color: #475569;
        }
        .login-row a {
            color: #174986;
            font-weight: 700;
            text-decoration: none;
        }
        .success-alert {
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .success-alert a {
            color: #14532d;
            text-decoration: underline;
            white-space: nowrap;
        }
        .error-alert {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 14px;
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
            text-align: start;
        }

        .el-pref-dock {
            position: fixed;
            bottom: 18px;
            right: 18px;
            z-index: 99999;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            padding: 6px 10px;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.16);
            direction: ltr;
        }
        .el-pref-btn {
            border: none;
            background: transparent;
            color: #1e293b;
            font-size: 12px;
            font-weight: 800;
            padding: 5px 10px;
            border-radius: 999px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .el-pref-btn:hover {
            background: #e2e8f0;
            color: #174986;
        }
        .el-pref-sep {
            width: 1px;
            height: 16px;
            background: #cbd5e1;
        }

        html.dark-mode,
        html.dark-mode body,
        html.dark-mode .form-side {
            background-color: #0b1120 !important;
            color: #e2e8f0 !important;
        }
        html.dark-mode .brand-name {
            color: #60a5fa;
        }
        html.dark-mode .page-title,
        html.dark-mode .input-group label,
        html.dark-mode .role-label {
            color: #f8fafc !important;
        }
        html.dark-mode .page-desc,
        html.dark-mode .login-row {
            color: #94a3b8 !important;
        }
        html.dark-mode .login-row a {
            color: #60a5fa !important;
        }
        html.dark-mode .role-card {
            background-color: #111827 !important;
            border-color: #334155 !important;
        }
        html.dark-mode .role-card.active {
            background-color: #1e293b !important;
            border-color: #3b82f6 !important;
        }
        html.dark-mode .role-card.active .role-label {
            color: #93c5fd !important;
        }
        html.dark-mode .approval-note {
            background-color: #1e293b;
            border-color: #334155;
            color: #93c5fd;
        }
        html.dark-mode .input-group input,
        html.dark-mode .input-group select {
            background-color: #0f172a !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }
        html.dark-mode .password-hint {
            background-color: #1e293b;
            border-color: #475569;
            color: #fde047;
        }
        html.dark-mode .password-hint.valid {
            background-color: #14532d;
            border-color: #22c55e;
            color: #bbf7d0;
        }
        html.dark-mode .el-pref-dock {
            background: rgba(15, 23, 42, 0.96);
            border-color: #334155;
        }
        html.dark-mode .el-pref-btn {
            color: #f1f5f9;
        }
        html.dark-mode .el-pref-btn:hover {
            background: #1e293b;
            color: #93c5fd;
        }
        html.dark-mode .el-pref-sep {
            background: #334155;
        }

        @media (max-width: 900px) {
            .banner-side { display: none; }
        }
    </style>
</head>
<body>

@php
    $selectedRole = old('role', request('role', 'student'));
    $isParentReg = $selectedRole === 'parent';
    $selectedStage = old('educational_stage', 'sec_1');
@endphp

<div class="split-container">
    <div class="form-side">
        <div class="form-box">
            <div class="brand-header">
                <span class="brand-name">El Manassa</span>
                <div class="brand-logo">م</div>
            </div>

            <h1 class="page-title" data-i18n="page_title">إنشاء حساب جديد</h1>
            <p class="page-desc" data-i18n="page_desc">اختر نوع الحساب وأدخل بياناتك للانضمام للمنصة.</p>

            @if (session('account_created'))
                <div class="success-alert">
                    <span>{{ session('account_created') }}</span>
                    <a href="{{ route('login', ['role' => $selectedRole]) }}" data-i18n="go_login">تسجيل الدخول ←</a>
                </div>
            @endif

            @if ($errors->any())
                <div class="error-alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <input type="hidden" name="role" id="reg_role" value="{{ $selectedRole }}">

                <div class="role-selector">
                    <div class="role-card {{ $selectedRole === 'student' ? 'active' : '' }}" data-role="student">
                        <span class="role-icon">🎓</span>
                        <span class="role-label" data-i18n="role_student">طالب</span>
                    </div>
                    <div class="role-card {{ $selectedRole === 'teacher' ? 'active' : '' }}" data-role="teacher">
                        <span class="role-icon">👨‍🏫</span>
                        <span class="role-label" data-i18n="role_teacher">مدرس</span>
                    </div>
                    <div class="role-card {{ $selectedRole === 'parent' ? 'active' : '' }}" data-role="parent">
                        <span class="role-icon">👨‍👩‍👦</span>
                        <span class="role-label" data-i18n="role_parent">ولي أمر</span>
                    </div>
                </div>

                <div class="approval-note" id="studentApprovalNote" style="{{ $selectedRole === 'student' ? '' : 'display:none;' }}">
                    حساب الطالب الجديد يُرسل للمعلم لمراجعة الطلب واختيار <strong>قبول الحساب</strong> أو <strong>رفضه</strong> قبل السماح بالدخول إلى لوحة الطالب.
                </div>

                <div class="approval-note" id="parentRegisterNote" style="{{ $isParentReg ? '' : 'display:none;' }}">
                    يمكن لولي الأمر تسجيل الدخول مباشرة بالرقم القومي للطالب أو إنشاء حساب لمتابعة درجات وغياب ومستوى الطالب.
                </div>

                {{-- حقول إنشاء حساب ولي الأمر --}}
                <div id="parent_fields_group" style="{{ $isParentReg ? '' : 'display:none;' }}">
                    <div class="input-group">
                        <label for="parent_name">اسم ولي الأمر</label>
                        <input type="text"
                               id="parent_name"
                               name="name"
                               value="{{ session('account_created') ? '' : old('name') }}"
                               placeholder="أدخل اسم ولي الأمر"
                               {{ $isParentReg ? 'required' : 'disabled' }}>
                    </div>

                    <div class="input-group">
                        <label for="parent_contact_reg">رقم الهاتف أو البريد الإلكتروني</label>
                        <input type="text"
                               id="parent_contact_reg"
                               name="parent_contact"
                               value="{{ session('account_created') ? '' : old('parent_contact') }}"
                               placeholder="مثال: 010xxxxxxxx أو parent@example.com"
                               {{ $isParentReg ? 'required' : 'disabled' }}>
                    </div>

                    <div class="input-group">
                        <label for="parent_child_national_id">الرقم القومي للطالب (اختياري للربط)</label>
                        <input type="text"
                               id="parent_child_national_id"
                               name="child_national_id"
                               value="{{ session('account_created') ? '' : old('child_national_id') }}"
                               placeholder="أدخل الرقم القومي للطالب (14 رقم)"
                               {{ $isParentReg ? '' : 'disabled' }}>
                    </div>
                </div>

                {{-- حقول إنشاء الحساب للطالب / المدرس --}}
                <div id="standard_fields_group" style="{{ $isParentReg ? 'display:none;' : '' }}">
                    <div class="input-group">
                        <label for="name">الاسم الكامل</label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ session('account_created') ? '' : old('name') }}"
                               placeholder="أدخل الاسم الكامل"
                               {{ !$isParentReg ? 'required' : 'disabled' }}>
                    </div>

                    <div class="input-group" id="educational_stage_group" style="{{ $selectedRole === 'student' ? '' : 'display:none;' }}">
                        <label for="educational_stage">الصف / الفرقة الدراسية</label>
                        <select id="educational_stage"
                                name="educational_stage"
                                {{ $selectedRole === 'student' ? 'required' : 'disabled' }}>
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

                    <div class="input-group" id="student_national_id_group" style="{{ $selectedRole === 'student' ? '' : 'display:none;' }}">
                        <label for="national_id">الرقم القومي للطالب</label>
                        <input type="text"
                               id="national_id"
                               name="national_id"
                               value="{{ session('account_created') ? '' : old('national_id') }}"
                               placeholder="أدخل الرقم القومي للطالب (14 رقم)"
                               {{ $selectedRole === 'student' ? 'required' : 'disabled' }}>
                    </div>

                    <div class="input-group">
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ session('account_created') ? '' : old('email') }}"
                               placeholder="example@domain.com"
                               {{ !$isParentReg ? 'required' : 'disabled' }}>
                    </div>

                    <div class="input-group">
                        <label for="password">كلمة المرور</label>
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="أدخل كلمة المرور"
                               {{ !$isParentReg ? 'required' : 'disabled' }}>
                        <div class="password-hint" id="passwordHint">
                            تنبيه: يجب أن تحتوي كلمة المرور على <strong>حروف</strong> و<strong>أرقام</strong> و<strong>رموز</strong> (مثل: <code>@ # $ ! % * ? &</code>).
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="password_confirmation">تأكيد كلمة المرور</label>
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               placeholder="أعد إدخال كلمة المرور"
                               {{ !$isParentReg ? 'required' : 'disabled' }}>
                    </div>
                </div>

                <button type="submit" class="submit-btn">إنشاء الحساب ←</button>
            </form>

            <div class="login-row">
                <span>لديك حساب بالفعل؟</span>
                <a id="login_link" href="{{ route('login', ['role' => $selectedRole]) }}">تسجيل الدخول</a>
            </div>
        </div>
    </div>

    <div class="banner-side">
        <div class="banner-content">
            <div class="banner-tag">WELCOME TO EL MANASSA</div>
            <h2 class="banner-heading">تعليم أفضل،<br>مستقبل أقوى.</h2>
            <p class="banner-sub">
                كل دروسك وواجباتك ونتائجك في منصة واحدة. تجربة تعليمية أسهل لكل أفراد المنظومة.
            </p>
        </div>
    </div>
</div>

<div class="el-pref-dock">
    <button type="button" class="el-pref-btn" id="elLangToggleBtn">
        <span>🌐</span>
        <span id="elLangLabel">EN</span>
    </button>
    <span class="el-pref-sep"></span>
    <button type="button" class="el-pref-btn" id="elThemeToggleBtn">
        <span id="elThemeIcon">🌙</span>
        <span id="elThemeLabel">داكن</span>
    </button>
</div>

<script>
    const THEME_KEY = 'el_manassa_theme';
    const LANG_KEY = 'el_manassa_lang';

    const regCards = document.querySelectorAll('.role-card');
    const regRoleInput = document.getElementById('reg_role');
    const studentApprovalNote = document.getElementById('studentApprovalNote');
    const parentRegisterNote = document.getElementById('parentRegisterNote');
    const parentFieldsGroup = document.getElementById('parent_fields_group');
    const standardFieldsGroup = document.getElementById('standard_fields_group');
    const educationalStageGroup = document.getElementById('educational_stage_group');
    const studentNationalIdGroup = document.getElementById('student_national_id_group');
    const loginLink = document.getElementById('login_link');
    const baseLoginUrl = "{{ route('login') }}";

    const parentNameInput = document.getElementById('parent_name');
    const parentContactRegInput = document.getElementById('parent_contact_reg');
    const parentChildNationalIdInput = document.getElementById('parent_child_national_id');
    const nameInput = document.getElementById('name');
    const stageSelect = document.getElementById('educational_stage');
    const nationalIdInput = document.getElementById('national_id');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const passwordConfirmInput = document.getElementById('password_confirmation');
    const passwordHint = document.getElementById('passwordHint');

    function syncRoleFields(role) {
        const isParent = role === 'parent';
        const isStudent = role === 'student';

        if (studentApprovalNote) {
            studentApprovalNote.style.display = isStudent ? 'block' : 'none';
        }
        if (parentRegisterNote) {
            parentRegisterNote.style.display = isParent ? 'block' : 'none';
        }
        if (parentFieldsGroup) {
            parentFieldsGroup.style.display = isParent ? 'block' : 'none';
        }
        if (standardFieldsGroup) {
            standardFieldsGroup.style.display = isParent ? 'none' : 'block';
        }
        if (educationalStageGroup) {
            educationalStageGroup.style.display = isStudent ? 'block' : 'none';
        }
        if (studentNationalIdGroup) {
            studentNationalIdGroup.style.display = isStudent ? 'block' : 'none';
        }
        if (loginLink) {
            loginLink.href = `${baseLoginUrl}?role=${role}`;
        }

        [parentNameInput, parentContactRegInput].forEach(input => {
            if (!input) return;
            input.disabled = !isParent;
            input.required = isParent;
        });

        if (parentChildNationalIdInput) {
            parentChildNationalIdInput.disabled = !isParent;
        }

        [nameInput, emailInput, passwordInput, passwordConfirmInput].forEach(input => {
            if (!input) return;
            input.disabled = isParent;
            input.required = !isParent;
        });

        if (stageSelect) {
            stageSelect.disabled = !isStudent;
            stageSelect.required = isStudent;
        }

        if (nationalIdInput) {
            nationalIdInput.disabled = !isStudent;
            nationalIdInput.required = isStudent;
        }
    }

    function updatePasswordHint() {
        if (!passwordInput || !passwordHint) return;
        const val = passwordInput.value || '';
        const hasLetter = /[A-Za-z\u0600-\u06FF]/.test(val);
        const hasNumber = /\d/.test(val);
        const hasSymbol = /[^A-Za-z0-9\u0600-\u06FF]/.test(val);

        if (val.length === 0) {
            passwordHint.classList.remove('valid');
            passwordHint.innerHTML = 'تنبيه: يجب أن تحتوي كلمة المرور على <strong>حروف</strong> و<strong>أرقام</strong> و<strong>رموز</strong> (مثل: <code>@ # $ ! % * ? &</code>).';
            return;
        }

        const missing = [];
        if (!hasLetter) missing.push('حروف');
        if (!hasNumber) missing.push('أرقام');
        if (!hasSymbol) missing.push('رموز');

        if (missing.length === 0) {
            passwordHint.classList.add('valid');
            passwordHint.innerHTML = 'ممتاز: كلمة المرور تحتوي على حروف وأرقام ورموز.';
        } else {
            passwordHint.classList.remove('valid');
            passwordHint.innerHTML = 'تنبيه: كلمة المرور ناقصها: <strong>' + missing.join(' و ') + '</strong>.';
        }
    }

    passwordInput?.addEventListener('input', updatePasswordHint);

    regCards.forEach(card => {
        card.addEventListener('click', () => {
            regCards.forEach(c => c.classList.remove('active'));
            card.classList.add('active');
            const selectedRole = card.dataset.role;
            regRoleInput.value = selectedRole;
            syncRoleFields(selectedRole);
        });
    });

    function setTheme(mode) {
        const dark = mode === 'dark';
        document.documentElement.classList.toggle('dark-mode', dark);
        localStorage.setItem(THEME_KEY, mode);
        const icon = document.getElementById('elThemeIcon');
        const label = document.getElementById('elThemeLabel');
        if (icon) icon.textContent = dark ? '☀️' : '🌙';
        if (label) label.textContent = dark ? 'فاتح' : 'داكن';
    }

    syncRoleFields(regRoleInput.value);
    updatePasswordHint();
    setTheme(localStorage.getItem(THEME_KEY) || 'light');

    document.getElementById('elThemeToggleBtn')?.addEventListener('click', function () {
        setTheme(document.documentElement.classList.contains('dark-mode') ? 'light' : 'dark');
    });

    document.getElementById('elLangToggleBtn')?.addEventListener('click', function () {
        const nextLang = (localStorage.getItem(LANG_KEY) || 'ar') === 'ar' ? 'en' : 'ar';
        localStorage.setItem(LANG_KEY, nextLang);
        document.getElementById('elLangLabel').textContent = nextLang === 'en' ? 'عربي' : 'EN';
    });
</script>

</body>
</html>