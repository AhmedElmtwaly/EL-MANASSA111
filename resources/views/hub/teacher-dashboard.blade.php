<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة المعلم — El Manassa</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f1f5f9;
            --bg-card: #ffffff;
            --bg-soft: #f8fafc;
            --ink-main: #0f172a;
            --ink-body: #334155;
            --ink-muted: #64748b;
            --primary: #174986;
            --primary-hover: #10325c;
            --accent: #1d4ed8;
            --accent-soft: #eff6ff;
            --border: #e2e8f0;
            --success-bg: #dcfce7;
            --success-ink: #166534;
            --warn-bg: #fef3c7;
            --warn-ink: #92400e;
            --danger-bg: #fee2e2;
            --danger-ink: #991b1b;
            --radius-lg: 16px;
            --radius-md: 12px;
            --radius-sm: 8px;
            --shadow-card: 0 6px 20px rgba(15, 23, 42, 0.05);
            --shadow-pop: 0 14px 30px rgba(15, 23, 42, 0.14);
        }

        html[data-theme="dark"],
        html.dark-mode {
            --bg-page: #0b1220;
            --bg-card: #111c33;
            --bg-soft: #16233d;
            --ink-main: #f1f5f9;
            --ink-body: #cbd5e1;
            --ink-muted: #94a3b8;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --accent: #60a5fa;
            --accent-soft: #172554;
            --border: #1e293b;
            --success-bg: #052e16;
            --success-ink: #86efac;
            --warn-bg: #451a03;
            --warn-ink: #fcd34d;
            --danger-bg: #450a0a;
            --danger-ink: #fca5a5;
            --shadow-card: 0 6px 20px rgba(0, 0, 0, 0.35);
            --shadow-pop: 0 14px 30px rgba(0, 0, 0, 0.55);
        }

        * {
            box-sizing: border-box;
            font-family: 'Cairo', Tahoma, Arial, sans-serif;
        }

        body {
            background: var(--bg-page);
            margin: 0;
            padding: 24px 20px 84px;
            color: var(--ink-body);
            line-height: 1.6;
        }

        .container {
            max-width: 1360px;
            margin: 0 auto;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            background: linear-gradient(135deg, #10325c 0%, #174986 65%, #1d4ed8 100%);
            color: #ffffff;
            padding: 18px 24px;
            border-radius: var(--radius-lg);
            box-shadow: 0 10px 24px rgba(16, 50, 92, 0.18);
            margin-bottom: 22px;
        }

        .top-bar-left {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .top-teacher-title {
            font-size: 18px;
            font-weight: 800;
            color: #ffffff;
        }

        .top-bar .notif-trigger {
            background: #ffffff;
            color: #174986;
            border: 1px solid #dbeafe;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .teacher-layout {
            display: grid;
            grid-template-columns: 275px minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }

        .tools-sidebar {
            position: sticky;
            top: 20px;
            background: var(--bg-card);
            padding: 20px 18px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border);
        }

        .tools-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            padding-bottom: 12px;
            margin-bottom: 14px;
        }

        .tools-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: var(--ink-main);
        }

        .tools-badge {
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 11px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 999px;
            border: 1px solid #bfdbfe;
        }

        .tools-nav {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .tool-link {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            border-radius: 10px;
            text-decoration: none;
            color: var(--ink-body);
            font-size: 13.5px;
            font-weight: 700;
            border: 1px solid transparent;
            transition: all 0.18s ease;
        }

        .tool-link:hover,
        .tool-link.active {
            background: var(--accent-soft);
            color: var(--accent);
            border-color: #bfdbfe;
        }

        .tool-num {
            background: var(--bg-soft);
            color: var(--ink-main);
            border: 1px solid var(--border);
            font-size: 11px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 999px;
            min-width: 24px;
            text-align: center;
        }

        .tool-link.active .tool-num {
            background: var(--primary);
            color: #ffffff;
            border-color: transparent;
        }

        .tools-divider {
            height: 1px;
            background: var(--border);
            margin: 14px 0;
        }

        .tool-filter-btn {
            width: 100%;
            background: var(--bg-soft);
            color: var(--ink-main);
            border: 1px solid var(--border);
            padding: 9px 12px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .teacher-main {
            min-width: 0;
        }

        .section-block.hidden-sec {
            display: none;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }

        .stat-card {
            background: var(--bg-card);
            padding: 18px;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border);
            border-top: 4px solid var(--primary);
        }

        .stat-card > div:first-child {
            font-size: 13px;
            font-weight: 700;
            color: var(--ink-muted);
        }

        .stat-num {
            font-size: 26px;
            font-weight: 800;
            color: var(--accent);
            margin-top: 6px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 20px;
            margin-bottom: 22px;
        }

        .card {
            background: var(--bg-card);
            padding: 22px 24px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border);
            margin-bottom: 22px;
        }

        .grid-2 .card {
            margin-bottom: 0;
        }

        .card h2 {
            margin: 0 0 16px;
            font-size: 18px;
            font-weight: 800;
            color: var(--ink-main);
            border-bottom: 1px solid var(--border);
            padding-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card h2::before {
            content: "";
            width: 5px;
            height: 20px;
            border-radius: 99px;
            background: var(--accent);
            display: inline-block;
        }

        .form-group {
            margin-bottom: 14px;
        }

        label {
            display: block;
            font-size: 13px;
            margin-bottom: 6px;
            font-weight: 700;
            color: var(--ink-main);
        }

        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--ink-main);
            background: var(--bg-soft);
        }

        button {
            background: var(--primary);
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13.5px;
        }

        button:hover {
            background: var(--primary-hover);
        }

        .btn-approve { background: #15803d; padding: 7px 14px; font-size: 12.5px; border-radius: var(--radius-sm); }
        .btn-reject { background: #dc2626; padding: 7px 14px; font-size: 12.5px; border-radius: var(--radius-sm); }
        .logout-btn { background: rgba(220, 38, 38, 0.92); border: 1px solid rgba(255, 255, 255, 0.25); padding: 9px 16px; border-radius: 10px; }

        .alert-success {
            background: var(--success-bg);
            color: var(--success-ink);
            padding: 13px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 18px;
            border: 1px solid #86efac;
            font-weight: 700;
        }

        .alert-error {
            background: var(--danger-bg);
            color: var(--danger-ink);
            padding: 13px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 18px;
            border: 1px solid #fca5a5;
            font-weight: 700;
        }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 8px;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            overflow: hidden;
        }

        th, td {
            border-bottom: 1px solid var(--border);
            padding: 12px 13px;
            text-align: start;
            font-size: 13px;
            vertical-align: middle;
        }

        th {
            background: var(--bg-soft);
            color: var(--ink-main);
            font-weight: 800;
        }

        .pdf-link {
            display: inline-block;
            background: var(--accent-soft);
            color: var(--accent);
            border: 1px solid #bfdbfe;
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-weight: 700;
            font-size: 12px;
        }

        .badge-ok { background: var(--success-bg); color: var(--success-ink); padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 800; }
        .badge-wait { background: var(--warn-bg); color: var(--warn-ink); padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 800; }
        .sub-note { display: block; color: var(--ink-muted); font-size: 11.5px; margin-top: 4px; }
        .inline-form { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .inline-form input { width: auto; min-width: 78px; padding: 7px 9px; border-radius: var(--radius-sm); }
        .inline-form input.wide-input { min-width: 145px; }
        .inline-form button { padding: 7px 14px; font-size: 12.5px; border-radius: var(--radius-sm); }

        .notif-box-wrap { position: relative; display: inline-block; }
        .notif-trigger { background: var(--accent-soft); color: var(--accent); border: 1px solid #bfdbfe; padding: 8px 14px; border-radius: 10px; font-size: 13px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; }
        .notif-count { background: #dc2626; color: #ffffff; border-radius: 999px; padding: 1px 8px; font-size: 11px; font-weight: 800; }
        .notif-panel { display: none; position: absolute; inset-inline-start: 0; top: 46px; width: 360px; max-width: 92vw; max-height: 420px; overflow-y: auto; background: var(--bg-card); color: var(--ink-body); border: 1px solid var(--border); border-radius: var(--radius-md); box-shadow: var(--shadow-pop); z-index: 9999; padding: 14px; text-align: start; }
        .notif-panel.show { display: block; }
        .notif-panel-head { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); padding-bottom: 9px; margin-bottom: 10px; font-size: 13px; color: var(--ink-main); }
        .notif-link-btn { background: none; color: var(--accent); padding: 0; font-size: 12px; font-weight: 800; }
        .notif-row { padding: 10px 12px; border-radius: 10px; border: 1px solid var(--border); margin-bottom: 8px; }
        .notif-row.unread { background: var(--accent-soft); border-color: #bfdbfe; }
        .notif-row.read { background: var(--bg-soft); }
        .notif-title { font-weight: 800; font-size: 13px; color: var(--ink-main); }
        .notif-msg { font-size: 12px; color: var(--ink-body); margin-top: 4px; }
        .notif-meta { display: flex; justify-content: space-between; align-items: center; margin-top: 7px; font-size: 11px; color: var(--ink-muted); }
        .notif-small-btn { padding: 3px 9px; font-size: 11px; border-radius: 7px; }

        @media (max-width: 960px) {
            .teacher-layout { grid-template-columns: 1fr; }
            .tools-sidebar { position: static; }
        }
    </style>
</head>
<body>
@php
    $allStudents = collect($students ?? []);
    $pendingList = collect($pendingStudents ?? $allStudents->filter(fn ($s) => !((bool) data_get($s, 'is_approved', true))));
    $approvedStudents = $allStudents->filter(fn ($s) => (bool) data_get($s, 'is_approved', true));
    $proofsList = collect($paymentProofs ?? []);
    $topNotifs = collect($topbarNotifications ?? []);
    $topUnread = $unreadNotificationsCount ?? $topNotifs->filter(fn ($n) => empty(data_get($n, 'read_at')))->count();
    $parentsList = collect($parents ?? []);
    $submissionsList = collect($submissions ?? []);
    $teacherLessonsList = collect($lessons ?? []);
    $assignmentsList = collect($assignments ?? []);
    $attendancesList = collect($attendances ?? []);
    $approvedStudentsCount = $approvedStudentsCount ?? $approvedStudents->count();
    $lessonsTotal = $teacherLessonsList->count();
    $assignmentsTotal = $assignmentsList->count();
    $submissionsTotal = $submissionsList->count();
    $stageLabels = [
        'prep_1' => 'الأول الإعدادي',
        'prep_2' => 'الثاني الإعدادي',
        'prep_3' => 'الثالث الإعدادي',
        'sec_1'  => 'الأول الثانوي',
        'sec_2'  => 'الثاني الثانوي',
        'sec_3'  => 'الثالث الثانوي',
    ];
@endphp

<div class="container">
    <div class="top-bar">
        <div class="top-bar-left">
            <span class="brand-pill">El Manassa</span>
            <strong class="top-teacher-title">لوحة تحكم المعلم — {{ auth()->user()->name ?? '' }}</strong>

            <div class="notif-box-wrap">
                <button type="button" class="notif-trigger" id="teacherNotifBtn">
                    <span>🔔 الإشعارات</span>
                    @if ($topUnread > 0)
                        <span class="notif-count">{{ $topUnread }}</span>
                    @endif
                </button>

                <div id="teacherNotifPanel" class="notif-panel">
                    <div class="notif-panel-head">
                        <strong>الإشعارات ({{ $topUnread }} جديد)</strong>
                        <form method="POST" action="{{ route('hub.notifications.readAll') }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="notif-link-btn">تعليم الكل كمقروء</button>
                        </form>
                    </div>

                    @forelse ($topNotifs as $n)
                        @php
                            $notifId = data_get($n, 'id');
                            $notifReadAt = data_get($n, 'read_at');
                        @endphp
                        <div class="notif-row {{ empty($notifReadAt) ? 'unread' : 'read' }}">
                            <div class="notif-title">{{ data_get($n, 'title', '') }}</div>
                            <div class="notif-msg">{{ data_get($n, 'message', '') }}</div>
                            <div class="notif-meta">
                                <span>{{ data_get($n, 'created_at', '') }}</span>
                                @if (empty($notifReadAt) && !empty($notifId))
                                    <form method="POST" action="{{ route('hub.notifications.read', $notifId) }}" style="margin:0;">
                                        @csrf
                                        <button type="submit" class="notif-small-btn">مقروء</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="notif-msg" style="text-align:center;padding:12px;">لا توجد إشعارات حالياً.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-btn">تسجيل الخروج</button>
        </form>
    </div>

    @if (session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0; padding-inline-start:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="teacher-layout">
        <aside class="tools-sidebar">
            <div class="tools-header">
                <h3>أدوات التحكم</h3>
                <span class="tools-badge">المدرس</span>
            </div>

            <nav class="tools-nav" id="teacherToolsNav">
                <a href="#sec-stats" class="tool-link active" data-sec="all"><span>الإحصائيات والنظرة العامة</span><span class="tool-num">الكل</span></a>
                <a href="#sec-approvals" class="tool-link" data-sec="sec-approvals"><span>قبول ورفض الطلاب</span><span class="tool-num">{{ $pendingList->count() }}</span></a>
                <a href="#sec-payments" class="tool-link" data-sec="sec-payments"><span>إيصالات وسكرينات الدفع</span><span class="tool-num">{{ $proofsList->count() }}</span></a>
                <a href="#sec-parent-messages" class="tool-link" data-sec="sec-parent-messages"><span>مراسلة ولي الأمر</span><span class="tool-num">{{ $parentsList->count() }}</span></a>
                <a href="#sec-monthly-tuition" class="tool-link" data-sec="sec-monthly-tuition"><span>مصاريف الأشهر</span><span class="tool-num">{{ $allStudents->count() }}</span></a>
                <a href="#sec-lessons" class="tool-link" data-sec="sec-lessons"><span>إضافة فيديو شرح</span><span class="tool-num">{{ $lessonsTotal }}</span></a>
                <a href="#sec-manage-videos" class="tool-link" data-sec="sec-manage-videos"><span>إدارة الفيديوهات المرفوعة</span><span class="tool-num">{{ $lessonsTotal }}</span></a>
                <a href="#sec-assignments" class="tool-link" data-sec="sec-assignments"><span>إضافة تاسك جديد</span><span class="tool-num">{{ $assignmentsTotal }}</span></a>
                <a href="#sec-attendance" class="tool-link" data-sec="sec-attendance"><span>الحضور والغياب</span><span class="tool-num">{{ $attendancesList->count() }}</span></a>
                <a href="#sec-submissions" class="tool-link" data-sec="sec-submissions"><span>تسليمات ورصد الدرجات</span><span class="tool-num">{{ $submissionsTotal }}</span></a>
            </nav>

            <div class="tools-divider"></div>
            <button type="button" class="tool-filter-btn" id="btnShowAllSections">إظهار جميع الأقسام</button>
        </aside>

        <div class="teacher-main">
            <div id="sec-stats" class="stats section-block" data-section="sec-stats">
                <div class="stat-card"><div>عدد الطلاب المقبولين</div><div class="stat-num">{{ $approvedStudentsCount }}</div></div>
                <div class="stat-card"><div>طلبات حسابات منتظرة</div><div class="stat-num">{{ $pendingList->count() }}</div></div>
                <div class="stat-card"><div>فيديوهات الشرح</div><div class="stat-num">{{ $lessonsTotal }}</div></div>
                <div class="stat-card"><div>التاسكات المضافة</div><div class="stat-num">{{ $assignmentsTotal }}</div></div>
                <div class="stat-card"><div>تسليمات الطلاب</div><div class="stat-num">{{ $submissionsTotal }}</div></div>
            </div>

                            @php
                    $currentStageVal = $activeStage ?? request()->query('stage', session('teacher_active_stage', ''));
                    $stageTabs = [
                        '' => 'الكل',
                        'prep_1' => 'أولى إعدادي',
                        'prep_2' => 'تانية إعدادي',
                        'prep_3' => 'تالتة إعدادي',
                        'sec_1' => 'أولى ثانوي',
                        'sec_2' => 'تانية ثانوي',
                        'sec_3' => 'تالتة ثانوي',
                    ];
                @endphp
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
                    @foreach ($stageTabs as $stKey => $stLabel)
                        @php
                            $isActiveTab = ($currentStageVal === $stKey);
                            $tabUrl = $stKey === ''
                                ? route('teacher.dashboard', ['stage' => 'all'])
                                : route('teacher.dashboard', ['stage' => $stKey]);
                        @endphp
                        <a href="{{ $tabUrl }}" style="padding:6px 12px;border-radius:8px;text-decoration:none;font-weight:600;border:1px solid #cbd5e1;background:{{ $isActiveTab ? '#0f172a' : '#f8fafc' }};color:{{ $isActiveTab ? '#ffffff' : '#0f172a' }};">
                            {{ $stLabel }}
                        </a>
                    @endforeach
                </div>
            <div id="sec-approvals" class="card section-block" data-section="sec-approvals">
                <h2>طلبات حسابات الطلاب الجديدة (قبول أو رفض الدخول)</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>اسم الطالب</th>
                                <th>الصف الدراسي</th>
                                <th>البريد الإلكتروني</th>
                                <th>الحالة</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendingList as $pst)
                                @php
                                    $pendingId = data_get($pst, 'id');
                                    $pendingStage = $stageLabels[data_get($pst, 'educational_stage')] ?? (data_get($pst, 'educational_stage') ?: '-');
                                @endphp
                                <tr>
                                    <td><strong>{{ data_get($pst, 'name', '-') }}</strong></td>
                                    <td>{{ $pendingStage }}</td>
                                    <td>{{ data_get($pst, 'email', '-') }}</td>
                                    <td><span class="badge-wait">بانتظار موافقة المعلم</span></td>
                                    <td>
                                        <div class="inline-form">
                                            <form method="POST" action="{{ route('teacher.students.approve', $pendingId) }}">
                                                @csrf
                                                <button type="submit" class="btn-approve">قبول الحساب</button>
                                            </form>
                                            <form method="POST" action="{{ route('teacher.students.reject', $pendingId) }}">
                                                @csrf
                                                <button type="submit" class="btn-reject">رفض الحساب</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="text-align:center;color:var(--ink-muted);padding:18px;">لا توجد طلبات حسابات جديدة بانتظار القبول أو الرفض حالياً.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="sec-payments" class="card section-block" data-section="sec-payments">
                <h2>إيصالات وسكرينات الدفع (InstaPay / Vodafone Cash)</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>الطالب</th>
                                <th>وسيلة الدفع</th>
                                <th>بيانات / مرجع التحويل</th>
                                <th>سكرين التحويل</th>
                                <th>حالة الدفع</th>
                                <th>تأكيد الدفع</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($proofsList as $proofItem)
                                @php
                                    $proofId = data_get($proofItem, 'id');
                                    $proofStudent = $allStudents->firstWhere('id', data_get($proofItem, 'student_id'));
                                    $proofStatus = data_get($proofItem, 'status', 'pending');
                                @endphp
                                <tr>
                                    <td><strong>{{ data_get($proofItem, 'student_name') ?? ($proofStudent->name ?? '-') }}</strong></td>
                                    <td>{{ data_get($proofItem, 'method', '-') }}</td>
                                    <td>{{ data_get($proofItem, 'reference_note') ?: '-' }}</td>
                                    <td>
                                        @if ($proofId)
                                            <a href="{{ route('paymentProofs.view', $proofId) }}" target="_blank" class="pdf-link">عرض الإيصال</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        @if ($proofStatus === 'confirmed')
                                            <span class="badge-ok">مؤكد</span>
                                        @else
                                            <span class="badge-wait">قيد المراجعة</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($proofId && $proofStatus !== 'confirmed')
                                            <form method="POST" action="{{ route('teacher.paymentProofs.confirm', $proofId) }}">
                                                @csrf
                                                <button type="submit" class="btn-approve">تأكيد الدفع</button>
                                            </form>
                                        @else
                                            <span class="sub-note">تم التأكيد</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" style="text-align:center;color:var(--ink-muted);padding:18px;">لا توجد إيصالات دفع حالياً.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid-2">
                <div id="sec-parent-messages" class="card section-block" data-section="sec-parent-messages">
                    <h2>مراسلة ولي الأمر</h2>
                    <form method="POST" action="{{ route('teacher.parentMessages.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>اختر الطالب المرتبط بولي الأمر</label>
                            <select name="student_id">
                                @foreach ($allStudents as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }} ({{ $stageLabels[$st->educational_stage] ?? ($st->educational_stage ?? '-') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>الرقم القومي لولي الأمر أو الطالب (اختياري)</label>
                            <input type="text" name="parent_contact" placeholder="أدخل الرقم القومي (14 رقم)">
                        </div>
                        <div class="form-group">
                            <label>عنوان الرسالة</label>
                            <input type="text" name="subject" required placeholder="مثال: متابعة مستوى الطالب">
                        </div>
                        <div class="form-group">
                            <label>نص الرسالة</label>
                            <textarea name="body" rows="3" required placeholder="اكتب رسالتك لولي الأمر..."></textarea>
                        </div>
                        <button type="submit">إرسال الرسالة</button>
                    </form>
                </div>

                <div id="sec-monthly-tuition" class="card section-block" data-section="sec-monthly-tuition">
                    <h2>مصاريف الأشهر</h2>
                    <form method="POST" action="{{ route('teacher.monthlyTuition.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>الطالب</label>
                            <select name="student_id">
                                @foreach ($allStudents as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>الشهر</label>
                            <input type="text" name="month_label" required placeholder="مثال: ديسمبر 2026">
                        </div>
                        <div class="form-group">
                            <label>القيمة</label>
                            <input type="text" name="amount" required value="300 ج.م">
                        </div>
                        <div class="form-group">
                            <label>الحالة</label>
                            <select name="status">
                                <option value="paid">مدفوع</option>
                                <option value="unpaid">غير مدفوع</option>
                                <option value="pending">قيد الانتظار</option>
                            </select>
                        </div>
                        <button type="submit">حفظ حالة الشهر</button>
                    </form>
                </div>
            </div>

            <div class="grid-2">
                <div id="sec-lessons" class="card section-block" data-section="sec-lessons">
                    <h2>إضافة فيديو شرح</h2>
                    <form method="POST" action="{{ route('teacher.lessons.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label>عنوان الفيديو</label>
                            <input type="text" name="title" required placeholder="مثال: شرح الباب الأول">
                        </div>
                        <div class="form-group">
                            <label>المرحلة الدراسية المستهدفة</label>
                            <select name="educational_stage" required>
                                @foreach ($stageLabels as $stageKey => $stageLabel)
                                    <option value="{{ $stageKey }}">{{ $stageLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>اسم الدورة / المادة</label>
                            <input type="text" name="course_name" placeholder="الدورة التعليمية الرئيسية">
                        </div>
                        <div class="form-group">
                            <label>ملف الفيديو (MP4 / WebM / MOV)</label>
                            <input type="file" name="video_file" accept="video/*" required>
                        </div>
                        <div class="form-group">
                            <label>المدة (اختياري)</label>
                            <input type="text" name="duration" placeholder="مثال: 45 دقيقة">
                        </div>
                        <div class="form-group">
                            <label>الوصف</label>
                            <textarea name="description" rows="2"></textarea>
                        </div>
                        <button type="submit">رفع ونشر الفيديو</button>
                    </form>
                </div>

                <div id="sec-assignments" class="card section-block" data-section="sec-assignments">
                    <h2>إضافة تاسك جديد</h2>
                    <form method="POST" action="{{ route('teacher.assignments.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>عنوان التاسك</label>
                            <input type="text" name="title" required placeholder="مثال: واجب الدرس الأول PDF">
                        </div>
                        <div class="form-group">
                            <label>المرحلة الدراسية المستهدفة</label>
                            <select name="educational_stage" required>
                                @foreach ($stageLabels as $stageKey => $stageLabel)
                                    <option value="{{ $stageKey }}">{{ $stageLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>اسم الدورة / المادة</label>
                            <input type="text" name="course_name" placeholder="الدورة التعليمية الرئيسية">
                        </div>
                        <div class="form-group">
                            <label>آخر موعد للتسليم</label>
                            <input type="date" name="due_date">
                        </div>
                        <div class="form-group">
                            <label>الدرجة النهائية</label>
                            <input type="number" step="0.5" name="max_score" value="20">
                        </div>
                        <div class="form-group">
                            <label>التعليمات</label>
                            <textarea name="description" rows="2"></textarea>
                        </div>
                        <button type="submit">نشر التاسك للطلاب</button>
                    </form>
                </div>
            </div>

            <div id="sec-manage-videos" class="card section-block" data-section="sec-manage-videos">
                <h2>إدارة الفيديوهات المرفوعة</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>العنوان</th>
                                <th>المرحلة</th>
                                <th>تحديث البيانات</th>
                                <th>حذف</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($teacherLessonsList as $lesson)
                                <tr>
                                    <td><strong>{{ $lesson->title }}</strong></td>
                                    <td>{{ $stageLabels[$lesson->educational_stage] ?? ($lesson->educational_stage ?: 'الكل') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('teacher.lessons.update', $lesson->id) }}" enctype="multipart/form-data" class="inline-form">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="title" value="{{ $lesson->title }}" class="wide-input" required>
                                            <select name="educational_stage" style="width:auto;">
                                                @foreach ($stageLabels as $stageKey => $stageLabel)
                                                    <option value="{{ $stageKey }}" @selected($lesson->educational_stage === $stageKey)>{{ $stageLabel }}</option>
                                                @endforeach
                                            </select>
                                            <input type="file" name="video_file" accept="video/*" style="width:auto;max-width:170px;">
                                            <button type="submit">تحديث</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('teacher.lessons.destroy', $lesson->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-reject">حذف</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="text-align:center;color:var(--ink-muted);padding:18px;">لا توجد فيديوهات مرفوعة حالياً.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="sec-attendance" class="card section-block" data-section="sec-attendance">
                <h2>الحضور والغياب</h2>
                <form method="POST" action="{{ route('teacher.attendance.store') }}" class="inline-form" style="margin-bottom:14px;">
                    @csrf
                    <select name="student_id" style="width:auto;">
                        @foreach ($allStudents as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="session_name" placeholder="اسم الحصة / التاسك" required>
                    <input type="date" name="attendance_date" value="{{ date('Y-m-d') }}" required>
                    <select name="status" style="width:auto;">
                        <option value="حاضر">حاضر</option>
                        <option value="متأخر">متأخر</option>
                        <option value="غائب">غائب</option>
                    </select>
                    <input type="text" name="note" placeholder="ملاحظة">
                    <button type="submit">تسجيل</button>
                </form>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>الطالب</th>
                                <th>الحصة / التاسك</th>
                                <th>التاريخ</th>
                                <th>الحالة</th>
                                <th>ملاحظة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($attendancesList as $att)
                                @php $attStudent = $allStudents->firstWhere('id', data_get($att, 'student_id')); @endphp
                                <tr>
                                    <td>{{ $attStudent->name ?? ('طالب #' . data_get($att, 'student_id')) }}</td>
                                    <td>{{ data_get($att, 'session_name') ?? (data_get($att, 'session') ?? '-') }}</td>
                                    <td>{{ data_get($att, 'attendance_date') ?? (data_get($att, 'date') ?? '-') }}</td>
                                    <td><span class="badge-ok">{{ data_get($att, 'status', '-') }}</span></td>
                                    <td>{{ data_get($att, 'note', '-') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="text-align:center;color:var(--ink-muted);padding:18px;">لا توجد سجلات حضور بعد.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="sec-submissions" class="card section-block" data-section="sec-submissions">
                <h2>تسليمات ورصد الدرجات</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>الطالب</th>
                                <th>التاسك</th>
                                <th>ملف PDF</th>
                                <th>رصد الدرجة والتقييم</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($submissionsList as $sub)
                                @php
                                    $subStudentName = data_get($sub, 'student.name') ?? ($allStudents->firstWhere('id', $sub->student_id)->name ?? ('طالب #' . $sub->student_id));
                                    $subTaskTitle = data_get($sub, 'assignment.title') ?? ($sub->title ?? ('تاسك #' . $sub->assignment_id));
                                    $currentScore = $sub->score ?? $sub->grade ?? '';
                                    $currentMax = $sub->max_score ?? 20;
                                @endphp
                                <tr>
                                    <td><strong>{{ $subStudentName }}</strong></td>
                                    <td>{{ $subTaskTitle }}</td>
                                    <td>
                                        <a href="{{ route('submissions.pdf', $sub->id) }}" target="_blank" class="pdf-link">عرض PDF</a>
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('teacher.submissions.grade', $sub->id) }}" class="inline-form">
                                            @csrf
                                            <input type="number" step="0.5" name="score" value="{{ $currentScore }}" placeholder="الدرجة" required>
                                            <input type="number" step="0.5" name="max_score" value="{{ $currentMax }}" placeholder="النهائية" required>
                                            <input type="text" name="evaluation_title" value="{{ $subTaskTitle }}" class="wide-input" placeholder="عنوان التقييم">
                                            <input type="text" name="teacher_feedback" value="{{ $sub->feedback ?? '' }}" class="wide-input" placeholder="ملاحظة للمعلم">
                                            <button type="submit" class="btn-approve">حفظ الدرجة</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="text-align:center;color:var(--ink-muted);padding:18px;">لا توجد تسليمات من الطلاب حتى الآن.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@include('partials.preferences-widget')

<script>
    (function () {
        const notifBtn = document.getElementById('teacherNotifBtn');
        const notifPanel = document.getElementById('teacherNotifPanel');
        if (notifBtn && notifPanel) {
            notifBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                notifPanel.classList.toggle('show');
            });
            document.addEventListener('click', (e) => {
                if (!notifPanel.contains(e.target) && !notifBtn.contains(e.target)) {
                    notifPanel.classList.remove('show');
                }
            });
        }

        const links = document.querySelectorAll('#teacherToolsNav .tool-link');
        const sections = document.querySelectorAll('.section-block');
        const showAllBtn = document.getElementById('btnShowAllSections');

        function showSection(sec) {
            links.forEach((l) => l.classList.toggle('active', l.dataset.sec === sec));
            if (sec === 'all') {
                sections.forEach((s) => s.classList.remove('hidden-sec'));
                return;
            }
            sections.forEach((s) => {
                s.classList.toggle('hidden-sec', s.dataset.section !== sec && s.dataset.section !== 'sec-stats');
            });
        }

        links.forEach((link) => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const sec = link.dataset.sec || 'all';
                showSection(sec);
                const target = document.querySelector(link.getAttribute('href'));
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        if (showAllBtn) {
            showAllBtn.addEventListener('click', () => showSection('all'));
        }
    })();
</script>
</body>
</html>