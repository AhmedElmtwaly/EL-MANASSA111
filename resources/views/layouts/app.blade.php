<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'El Manassa')</title>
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
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Cairo', sans-serif; }
        body { background: #f4f7fb; color: #0f172a; min-height: 100vh; display: flex; }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #133E71 0%, #0d2b4f 100%);
            color: #ffffff;
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 8px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.14);
        }
        .brand-left { display: flex; align-items: center; gap: 10px; }
        .brand-title { font-size: 20px; font-weight: 800; letter-spacing: 0.3px; }
        .brand-badge {
            width: 34px; height: 42px; border-radius: 17px;
            background: #ffffff; color: #133E71;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 18px;
        }
        .role-pill {
            margin: 14px 8px;
            padding: 8px 12px;
            border-radius: 10px;
            background: rgba(255,255,255,0.14);
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        }
        .nav-list { list-style: none; margin-top: 8px; display: flex; flex-direction: column; gap: 6px; }
        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 14px;
            border-radius: 10px;
            color: #e2e8f0;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: all 0.2s ease;
        }
        .nav-link:hover, .nav-link.active {
            background: #ffffff;
            color: #133E71;
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        .logout-btn {
            width: 100%;
            padding: 11px;
            border: 1px solid rgba(254,202,202,0.35);
            border-radius: 10px;
            background: rgba(239, 68, 68, 0.22);
            color: #fee2e2;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
        }
        .logout-btn:hover { background: rgba(239, 68, 68, 0.35); }

        /* Main Area */
        .main-content { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .topbar-user { font-size: 15px; font-weight: 800; color: #133E71; }
        .topbar-brand { font-size: 14px; font-weight: 700; color: #64748b; }
        .page-container { padding: 28px; max-width: 1280px; width: 100%; margin: 0 auto; }

        /* Topbar Notifications */
        .notif-wrapper { position: relative; display: inline-block; }
        .notif-btn {
            background: #eff6ff;
            color: #133E71;
            border: 1.5px solid #bfdbfe;
            border-radius: 10px;
            padding: 7px 13px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .notif-btn:hover { background: #dbeafe; }
        .notif-badge {
            background: #dc2626;
            color: #ffffff;
            border-radius: 999px;
            padding: 1px 7px;
            font-size: 11px;
            font-weight: 800;
        }
        .notif-dropdown {
            display: none;
            position: absolute;
            inset-inline-start: 0;
            top: 44px;
            width: 350px;
            max-width: 90vw;
            max-height: 410px;
            overflow-y: auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.15);
            z-index: 9999;
            padding: 14px;
            text-align: start;
        }
        .notif-dropdown.open { display: block; }
        .notif-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 8px;
            margin-bottom: 10px;
            font-size: 13px;
        }
        .notif-mark-all {
            background: none;
            border: none;
            color: #133E71;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .notif-item {
            padding: 10px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            margin-bottom: 8px;
        }
        .notif-item.unread { background: #eff6ff; border-color: #bfdbfe; }
        .notif-item.read { background: #f8fafc; }
        .notif-item-title { font-size: 13px; font-weight: 800; color: #0f172a; }
        .notif-item-msg { font-size: 12px; color: #334155; margin-top: 4px; line-height: 1.5; }
        .notif-item-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 7px;
            font-size: 11px;
            color: #64748b;
        }
        .notif-read-btn {
            background: #133E71;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 2px 9px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }

        /* Reusable Cards & Grids */
        .page-header { margin-bottom: 22px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
        .page-heading { font-size: 24px; font-weight: 800; color: #0f172a; }
        .page-sub { font-size: 14px; color: #64748b; margin-top: 2px; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 2px 8px rgba(19, 62, 113, 0.04);
        }
        .stat-label { font-size: 13px; font-weight: 700; color: #64748b; margin-bottom: 6px; }
        .stat-value { font-size: 26px; font-weight: 800; color: #133E71; }
        .stat-note { font-size: 12px; color: #475569; margin-top: 4px; }

        .panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 22px;
            box-shadow: 0 2px 8px rgba(19, 62, 113, 0.04);
        }
        .panel-title {
            font-size: 17px;
            font-weight: 800;
            color: #133E71;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }

        .two-col { display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 20px; }
        .cards-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }

        .item-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            background: #fafcff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
        }
        .item-title { font-size: 16px; font-weight: 800; color: #0f172a; }
        .item-meta { font-size: 12px; color: #64748b; font-weight: 600; }
        .item-desc { font-size: 13px; color: #334155; line-height: 1.65; }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .badge-green { background: #dcfce7; color: #166534; }
        .badge-red { background: #fee2e2; color: #991b1b; }
        .badge-amber { background: #fef3c7; color: #92400e; }

        /* Table */
        .data-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .data-table th {
            background: #f1f5f9;
            color: #133E71;
            font-weight: 800;
            text-align: start;
            padding: 12px 14px;
            border-bottom: 2px solid #e2e8f0;
        }
        .data-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
        }

        /* Forms & Buttons */
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            background: #fff;
        }
        .form-control:focus { outline: none; border-color: #133E71; }
        .btn-primary {
            background: #133E71;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary:hover { background: #0d2b4f; }
        .btn-outline {
            background: #ffffff;
            color: #133E71;
            border: 1.5px solid #133E71;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .alert-success {
            background: #dcfce7; border: 1px solid #86efac; color: #166534;
            padding: 12px 16px; border-radius: 10px; margin-bottom: 18px; font-weight: 700;
        }
        .alert-error {
            background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b;
            padding: 12px 16px; border-radius: 10px; margin-bottom: 18px; font-weight: 700;
        }

        /* Dark Mode Layout Overrides */
        html.dark-mode .topbar,
        html.dark-mode .notif-dropdown,
        html.dark .topbar,
        html.dark .notif-dropdown {
            background: #111827 !important;
            border-color: #1f2937 !important;
            color: #e2e8f0 !important;
        }
        html.dark-mode .topbar-user,
        html.dark .topbar-user {
            color: #93c5fd !important;
        }
        html.dark-mode .topbar-brand,
        html.dark-mode .page-sub,
        html.dark-mode .stat-label,
        html.dark-mode .stat-note,
        html.dark-mode .item-meta,
        html.dark .topbar-brand,
        html.dark .page-sub,
        html.dark .stat-label,
        html.dark .stat-note,
        html.dark .item-meta {
            color: #94a3b8 !important;
        }
        html.dark-mode .page-heading,
        html.dark-mode .item-title,
        html.dark-mode .notif-item-title,
        html.dark-mode .notif-head,
        html.dark .page-heading,
        html.dark .item-title,
        html.dark .notif-item-title,
        html.dark .notif-head {
            color: #f8fafc !important;
        }
        html.dark-mode .panel-title,
        html.dark-mode .stat-value,
        html.dark .panel-title,
        html.dark .stat-value {
            color: #60a5fa !important;
        }
        html.dark-mode .item-card,
        html.dark-mode .notif-item.read,
        html.dark .item-card,
        html.dark .notif-item.read {
            background: #0f172a !important;
            border-color: #1f2937 !important;
        }
        html.dark-mode .notif-item.unread,
        html.dark .notif-item.unread {
            background: #1e293b !important;
            border-color: #3b82f6 !important;
        }
        html.dark-mode .notif-btn,
        html.dark .notif-btn {
            background: #1e293b !important;
            color: #93c5fd !important;
            border-color: #334155 !important;
        }
        html.dark-mode .btn-outline,
        html.dark .btn-outline {
            background: #111827 !important;
            color: #93c5fd !important;
            border-color: #3b82f6 !important;
        }
    </style>
</head>
<body>
    @php
        $currentUser = auth()->user();
        $role = $currentUser->role ?? 'student';
        $currentUserId = (int) ($currentUser->id ?? 0);

        if (isset($topbarNotifications)) {
            $resolvedNotifs = collect($topbarNotifications);
        } elseif ($currentUserId > 0 && \Illuminate\Support\Facades\Schema::hasTable('platform_notifications')) {
            $resolvedNotifs = \Illuminate\Support\Facades\DB::table('platform_notifications')
                ->where('user_id', $currentUserId)
                ->orderByDesc('id')
                ->limit(25)
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'message' => $r->message,
                    'read_at' => $r->read_at,
                    'created_at' => $r->created_at ? \Carbon\Carbon::parse($r->created_at)->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                ])
                ->values();
        } else {
            $resolvedNotifs = collect(session()->get("hub_notifications_{$currentUserId}", []))->values();
        }

        $resolvedUnreadCount = $unreadNotificationsCount ?? $resolvedNotifs->filter(fn ($n) => empty($n['read_at']))->count();
        $parentHomeUrl = \Illuminate\Support\Facades\Route::has('parent.dashboard') ? route('parent.dashboard') : route('dashboard');
    @endphp

    <aside class="sidebar">
        <div>
            <div class="brand">
                <div class="brand-left">
                    <span class="brand-title">El Manassa</span>
                </div>
                <div class="brand-badge">م</div>
            </div>

            <div class="role-pill">
                @if ($role === 'teacher')
                    <span data-i18n="role_pill_teacher">صلاحية: مدرس</span>
                @elseif ($role === 'parent')
                    <span data-i18n="role_pill_parent">صلاحية: ولي أمر</span>
                @else
                    <span data-i18n="role_pill_student">صلاحية: طالب</span>
                @endif
            </div>

            <ul class="nav-list">
                <li>
                    <a href="{{ $role === 'parent' ? $parentHomeUrl : route('dashboard') }}" class="nav-link {{ ($role === 'parent' ? (request()->routeIs('parent.dashboard') && !request('section')) : request()->routeIs('dashboard', 'student.dashboard', 'teacher.dashboard')) ? 'active' : '' }}">
                        <span data-i18n="nav_home">الرئيسية</span>
                    </a>
                </li>

                @if ($role === 'teacher')
                    <li>
                        <a href="{{ route('lessons.create') }}" class="nav-link {{ request()->routeIs('lessons.*') ? 'active' : '' }}">
                            <span data-i18n="nav_teacher_lessons">إضافة الدروس والفيديوهات</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('assignments.create') }}" class="nav-link {{ request()->routeIs('assignments.*') ? 'active' : '' }}">
                            <span data-i18n="nav_teacher_assignments">إضافة الواجبات والتاسكات</span>
                        </a>
                    </li>
                @elseif ($role === 'parent')
                    <li>
                        <a href="{{ $parentHomeUrl }}?section=grades" class="nav-link {{ request()->routeIs('parent.dashboard') && request('section') === 'grades' ? 'active' : '' }}">
                            <span data-i18n="nav_parent_grades">الدرجات والواجبات</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ $parentHomeUrl }}?section=attendance" class="nav-link {{ request()->routeIs('parent.dashboard') && request('section') === 'attendance' ? 'active' : '' }}">
                            <span data-i18n="nav_parent_attendance">سجل غياب وحضور الابن</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ $parentHomeUrl }}?section=tuition" class="nav-link {{ request()->routeIs('parent.dashboard') && request('section') === 'tuition' ? 'active' : '' }}">
                            <span data-i18n="nav_parent_tuition">تقرير مصاريف الأشهر</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ $parentHomeUrl }}?section=messages" class="nav-link {{ request()->routeIs('parent.dashboard') && request('section') === 'messages' ? 'active' : '' }}">
                            <span data-i18n="nav_parent_messages">إرسال ورسائل المعلم</span>
                        </a>
                    </li>
                @else
                    <li>
                        <a href="{{ route('student.lessons') }}" class="nav-link {{ request()->routeIs('student.lessons') ? 'active' : '' }}">
                            <span data-i18n="nav_student_lessons">دروسي وفيديوهاتي</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('student.assignments') }}" class="nav-link {{ request()->routeIs('student.assignments') ? 'active' : '' }}">
                            <span data-i18n="nav_student_assignments">واجباتي وتسليماتي (PDF)</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('student.grades') }}" class="nav-link {{ request()->routeIs('student.grades') ? 'active' : '' }}">
                            <span data-i18n="nav_student_grades">سجلي الأكاديمي والحضور</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('dashboard') }}#payment-proof" class="nav-link">
                            <span data-i18n="nav_student_payment">إثبات الدفع والمصاريف</span>
                        </a>
                    </li>
                @endif
            </ul>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-btn" data-i18n="layout_logout">تسجيل الخروج</button>
        </form>
    </aside>

    <div class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <div class="topbar-user"
                     data-i18n="topbar_user_name"
                     data-name-ar="{{ $currentUser->name ?? 'مستخدم المنصة' }}"
                     data-name-en="{{ ($currentUser->name ?? '') === 'احمد المتولي احمد' ? 'Ahmed Elmtwaly Ahmed' : ($currentUser->name ?? 'Platform User') }}">
                    {{ $currentUser->name ?? 'مستخدم المنصة' }}
                </div>

                <div class="notif-wrapper">
                    <button type="button" class="notif-btn" onclick="toggleLayoutNotifications(event)">
                        <span>🔔 <span data-i18n="layout_notifications">الإشعارات</span></span>
                        @if ($resolvedUnreadCount > 0)
                            <span class="notif-badge">{{ $resolvedUnreadCount }}</span>
                        @endif
                    </button>

                    <div id="layoutNotifDropdown" class="notif-dropdown" onclick="event.stopPropagation()">
                        <div class="notif-head">
                            <strong><span data-i18n="layout_notifications">الإشعارات</span> ({{ $resolvedUnreadCount }} <span data-i18n="layout_new">جديد</span>)</strong>
                            <form method="POST" action="{{ route('hub.notifications.readAll') }}">
                                @csrf
                                <button type="submit" class="notif-mark-all" data-i18n="layout_mark_all_read">تعليم الكل كمقروء</button>
                            </form>
                        </div>

                        @forelse ($resolvedNotifs as $notif)
                            <div class="notif-item {{ empty($notif['read_at']) ? 'unread' : 'read' }}">
                                <div class="notif-item-title">{{ $notif['title'] }}</div>
                                <div class="notif-item-msg">{{ $notif['message'] }}</div>
                                <div class="notif-item-foot">
                                    <span>{{ $notif['created_at'] ?? '' }}</span>
                                    @if (empty($notif['read_at']))
                                        <form method="POST" action="{{ route('hub.notifications.read', $notif['id']) }}">
                                            @csrf
                                            <button type="submit" class="notif-read-btn" data-i18n="layout_read_btn">مقروء</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="notif-item-msg" style="text-align:center;padding:12px;" data-i18n="layout_no_notifications">لا توجد إشعارات جديدة حالياً.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="topbar-brand" data-i18n="layout_platform_brand">El Manassa — المنصة التعليمية</div>
        </header>

        <main class="page-container">
            @if (session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert-error">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    @include('partials.preferences-widget')

    <script>
        function toggleLayoutNotifications(e) {
            e.stopPropagation();
            const menu = document.getElementById('layoutNotifDropdown');
            if (menu) {
                menu.classList.toggle('open');
            }
        }
        document.addEventListener('click', function () {
            const menu = document.getElementById('layoutNotifDropdown');
            if (menu) {
                menu.classList.remove('open');
            }
        });

        (function () {
            const LANG_KEY = 'el_manassa_lang';
            const layoutDict = {
                ar: {
                    role_pill_teacher: 'صلاحية: مدرس',
                    role_pill_parent: 'صلاحية: ولي أمر',
                    role_pill_student: 'صلاحية: طالب',
                    nav_home: 'الرئيسية',
                    nav_teacher_lessons: 'إضافة الدروس والفيديوهات',
                    nav_teacher_assignments: 'إضافة الواجبات والتاسكات',
                    nav_parent_grades: 'الدرجات والواجبات',
                    nav_parent_attendance: 'سجل غياب وحضور الابن',
                    nav_parent_tuition: 'تقرير مصاريف الأشهر',
                    nav_parent_messages: 'إرسال ورسائل المعلم',
                    nav_student_lessons: 'دروسي وفيديوهاتي',
                    nav_student_assignments: 'واجباتي وتسليماتي (PDF)',
                    nav_student_grades: 'سجلي الأكاديمي والحضور',
                    nav_student_payment: 'إثبات الدفع والمصاريف',
                    layout_logout: 'تسجيل الخروج',
                    layout_notifications: 'الإشعارات',
                    layout_new: 'جديد',
                    layout_mark_all_read: 'تعليم الكل كمقروء',
                    layout_read_btn: 'مقروء',
                    layout_no_notifications: 'لا توجد إشعارات جديدة حالياً.',
                    layout_platform_brand: 'El Manassa — المنصة التعليمية'
                },
                en: {
                    role_pill_teacher: 'Role: Teacher',
                    role_pill_parent: 'Role: Parent',
                    role_pill_student: 'Role: Student',
                    nav_home: 'Overview',
                    nav_teacher_lessons: 'Add Lessons & Videos',
                    nav_teacher_assignments: 'Add Assignments & Tasks',
                    nav_parent_grades: 'Grades & Assignments',
                    nav_parent_attendance: 'Child Attendance Log',
                    nav_parent_tuition: 'Monthly Tuition Report',
                    nav_parent_messages: 'Teacher Messages',
                    nav_student_lessons: 'My Lessons & Videos',
                    nav_student_assignments: 'Assignments & Submissions (PDF)',
                    nav_student_grades: 'Academic Record & Attendance',
                    nav_student_payment: 'Payment Proof & Tuition',
                    layout_logout: 'Logout',
                    layout_notifications: 'Notifications',
                    layout_new: 'New',
                    layout_mark_all_read: 'Mark All as Read',
                    layout_read_btn: 'Read',
                    layout_no_notifications: 'No new notifications right now.',
                    layout_platform_brand: 'El Manassa — Educational Platform'
                }
            };

            function applyLayoutTranslations() {
                const lang = localStorage.getItem(LANG_KEY) || 'ar';
                const pack = layoutDict[lang] || layoutDict.ar;

                document.querySelectorAll('[data-i18n]').forEach(el => {
                    const key = el.dataset.i18n;
                    if (key === 'topbar_user_name') {
                        el.textContent = lang === 'en'
                            ? (el.dataset.nameEn || el.textContent)
                            : (el.dataset.nameAr || el.textContent);
                        return;
                    }
                    if (pack[key]) el.textContent = pack[key];
                });
            }

            applyLayoutTranslations();
            document.getElementById('elLangToggleBtn')?.addEventListener('click', () => {
                setTimeout(applyLayoutTranslations, 0);
            });
            window.addEventListener('el:prefs-changed', applyLayoutTranslations);
            window.addEventListener('storage', (e) => {
                if (e.key === LANG_KEY || e.key === null) applyLayoutTranslations();
            });
            window.addEventListener('pageshow', applyLayoutTranslations);
        })();
    </script>
</body>
</html>