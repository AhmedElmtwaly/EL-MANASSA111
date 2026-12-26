<style>
    .el-pref-dock {
        position: fixed;
        bottom: 18px;
        left: 18px;
        right: auto;
        z-index: 99999;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(8px);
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
        font-family: 'Cairo', Tahoma, Arial, sans-serif;
        font-size: 12px;
        font-weight: 800;
        padding: 5px 10px;
        border-radius: 999px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: background 0.18s ease, color 0.18s ease, transform 0.12s ease;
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
    html.dark-mode .form-side,
    html.dark,
    html.dark body,
    html.dark .form-side {
        background-color: #0b1120 !important;
        color: #e2e8f0 !important;
    }

    html.dark-mode .el-pref-dock,
    html.dark .el-pref-dock {
        background: rgba(15, 23, 42, 0.96);
        border-color: #334155;
    }

    html.dark-mode .el-pref-btn,
    html.dark .el-pref-btn {
        color: #f1f5f9;
    }

    html.dark-mode .card,
    html.dark-mode .stat-card,
    html.dark-mode .tools-sidebar,
    html.dark-mode .panel,
    html.dark-mode .role-card,
    html.dark-mode .notif-panel,
    html.dark-mode .notif-row.read,
    html.dark .card,
    html.dark .stat-card,
    html.dark .tools-sidebar,
    html.dark .panel,
    html.dark .role-card,
    html.dark .notif-panel,
    html.dark .notif-row.read {
        background-color: #111827 !important;
        color: #e2e8f0 !important;
        border-color: #1f2937 !important;
    }

    html.dark-mode input,
    html.dark-mode select,
    html.dark-mode textarea,
    html.dark input,
    html.dark select,
    html.dark textarea {
        background-color: #0f172a !important;
        color: #f8fafc !important;
        border-color: #334155 !important;
    }
</style>

<div class="el-pref-dock" role="region" aria-label="إعدادات اللغة والمظهر">
    <button type="button" class="el-pref-btn" id="elLangToggleBtn" title="تبديل اللغة (عربي / English)">
        <span>🌐</span>
        <span id="elLangLabel">EN</span>
    </button>
    <span class="el-pref-sep"></span>
    <button type="button" class="el-pref-btn" id="elThemeToggleBtn" title="تبديل الوضع الليلي والنهاري">
        <span id="elThemeIcon">🌙</span>
        <span id="elThemeLabel">داكن</span>
    </button>
</div>

<script>
(function () {
    const THEME_KEY = 'el_manassa_theme';
    const LANG_KEY = 'el_manassa_lang';

    const dict = {
        'تسجيل الدخول': 'Sign In',
        'مرحباً بعودتك 👋': 'Welcome Back 👋',
        'اختار نوع حسابك وسجّل دخولك للمنصة.': 'Choose your account role and sign in.',
        'طالب': 'Student',
        'مدرس': 'Teacher',
        'ولي أمر': 'Parent',
        'الصف / الفرقة الدراسية': 'Grade / Academic Stage',
        'الأول الثانوي': 'First Secondary',
        'الثاني الثانوي': 'Second Secondary',
        'الثالث الثانوي': 'Third Secondary',
        'اسم المستخدم أو البريد الإلكتروني': 'Username or Email',
        'كلمة المرور': 'Password',
        'تسجيل الدخول ←': 'Sign In →',
        'ليس لديك حساب؟': "Don't have an account?",
        'إنشاء حساب جديد': 'Create Account',
        'اختار الصف الدراسي للطالب وسجّل الدخول لمتابعة الدروس والواجبات والدرجات.': 'Select the student grade and sign in to track lessons, assignments, and grades.',
        'تعليم أفضل،': 'Better Education,',
        'مستقبل أقوى.': 'Stronger Future.',
        'كل دروسك وواجباتك ونتائجك في منصة واحدة. تجربة تعليمية أسهل لكل أفراد المنظومة.': 'All your lessons, assignments, and grades in one platform.'
    };

    const reverseDict = Object.fromEntries(Object.entries(dict).map(([k, v]) => [v, k]));

    function getLang() {
        return localStorage.getItem(LANG_KEY) || 'ar';
    }

    function getTheme() {
        return localStorage.getItem(THEME_KEY) || 'light';
    }

    function updateButtons() {
        const lang = getLang();
        const isDark = getTheme() === 'dark';
        const langLabel = document.getElementById('elLangLabel');
        const themeIcon = document.getElementById('elThemeIcon');
        const themeLabel = document.getElementById('elThemeLabel');

        if (langLabel) langLabel.textContent = lang === 'en' ? 'عربي' : 'EN';
        if (themeIcon) themeIcon.textContent = isDark ? '☀️' : '🌙';
        if (themeLabel) {
            themeLabel.textContent = lang === 'en'
                ? (isDark ? 'Light' : 'Dark')
                : (isDark ? 'فاتح' : 'داكن');
        }
    }

    function applyTheme(theme) {
        const isDark = theme === 'dark';
        document.documentElement.classList.toggle('dark-mode', isDark);
        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
        updateButtons();
    }

    function applyLang(lang) {
        const isEn = lang === 'en';
        document.documentElement.lang = isEn ? 'en' : 'ar';
        document.documentElement.dir = isEn ? 'ltr' : 'rtl';

        const map = isEn ? dict : reverseDict;
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        let node;
        while ((node = walker.nextNode())) {
            if (!node.parentElement) continue;
            if (['SCRIPT', 'STYLE'].includes(node.parentElement.tagName)) continue;
            if (node.parentElement.closest('.el-pref-dock')) continue;
            const raw = node.nodeValue;
            const trimmed = raw.trim();
            if (trimmed && map[trimmed]) {
                node.nodeValue = raw.replace(trimmed, map[trimmed]);
            }
        }

        document.querySelectorAll('input[placeholder], textarea[placeholder]').forEach((el) => {
            const ph = el.getAttribute('placeholder')?.trim();
            if (ph && map[ph]) el.setAttribute('placeholder', map[ph]);
        });

        updateButtons();
        window.dispatchEvent(new CustomEvent('el:prefs-changed', { detail: { lang, theme: getTheme() } }));
    }

    document.getElementById('elThemeToggleBtn')?.addEventListener('click', function () {
        const next = getTheme() === 'dark' ? 'light' : 'dark';
        localStorage.setItem(THEME_KEY, next);
        applyTheme(next);
    });

    document.getElementById('elLangToggleBtn')?.addEventListener('click', function () {
        const next = getLang() === 'ar' ? 'en' : 'ar';
        localStorage.setItem(LANG_KEY, next);
        applyLang(next);

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        fetch(`/locale/${next}`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            keepalive: true,
        }).catch(() => {});
    });

    applyTheme(getTheme());
    if (getLang() === 'en') {
        document.addEventListener('DOMContentLoaded', () => applyLang('en'));
        if (document.readyState !== 'loading') applyLang('en');
    } else {
        updateButtons();
    }
})();
</script>