@extends('layouts.app')

@section('title', 'Parent Dashboard - EL MANASSA')

@section('content')
@php
    $childrenList = collect($children ?? []);
    $selectedChild = $selectedChild ?? $childrenList->first();
    $submissionsList = collect($submissions ?? []);
    $evaluationsList = collect($evaluations ?? []);
    $upcomingList = collect($upcomingAssignments ?? []);
    $attendanceList = collect($attendanceRecords ?? []);
    $tuitionList = collect($monthlyTuition ?? []);
    $messagesList = collect($parentMessages ?? []);

    $activeSection = request('section', 'all');
    $showAll = !in_array($activeSection, ['grades', 'attendance', 'tuition', 'messages'], true);

    $parentUser = auth()->user();
    $parentContactDisplay = data_get($parentUser, 'phone')
        ?? data_get($parentUser, 'email')
        ?? '-';

    $unpaidMonths = $tuitionList->filter(fn ($m) => data_get($m, 'status', 'unpaid') !== 'paid');
    $absentCount = $absentCount ?? $attendanceList->filter(function ($r) {
        $st = strtolower(trim((string) data_get($r, 'status', '')));
        return data_get($r, 'status', '') === 'غائب' || $st === 'absent';
    })->count();
    $presentCount = $presentCount ?? $attendanceList->filter(function ($r) {
        $st = strtolower(trim((string) data_get($r, 'status', '')));
        return data_get($r, 'status', '') === 'حاضر' || $st === 'present';
    })->count();

    $gradedSubmissions = $submissionsList->filter(function ($sub) {
        $val = data_get($sub, 'grade') ?? data_get($sub, 'score');
        return $val !== null && $val !== '';
    })->values();

    $parentChartLabels = $gradedSubmissions->map(function ($sub, $i) {
        return data_get($sub, 'assignment.title')
            ?: (data_get($sub, 'title') ?: ('تقييم ' . ($i + 1)));
    })->values();

    $parentChartScores = $gradedSubmissions->map(function ($sub) {
        $val = (float) (data_get($sub, 'grade') ?? data_get($sub, 'score') ?? 0);
        $max = (float) (data_get($sub, 'max_score') ?? 100);
        if ($max > 0 && $max !== 100.0) {
            return round(($val / $max) * 100, 1);
        }
        return round($val, 1);
    })->values();
@endphp

<div class="page-header">
    <div style="min-width:0;flex:1;">
        <h1 class="page-heading" data-i18n="parent_child_progress">متابعة تقدم الابن</h1>
        <p class="page-sub" style="word-break:break-word;">
            <span data-i18n="parent_account_label">حساب ولي الأمر:</span> <strong>{{ $parentContactDisplay }}</strong>
            @if ($selectedChild)
                — <span data-i18n="selected_child_label">الطالب:</span> <strong>{{ data_get($selectedChild, 'name', '-') }}</strong>
            @endif
        </p>
    </div>

    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;max-width:100%;">
        <span class="badge badge-blue" data-i18n="parent_role_badge">صلاحية: ولي أمر (متابعة فقط)</span>

        @if ($selectedChild)
            <span class="badge badge-green">
                <span data-i18n="tracked_child_label">الابن المتابع:</span>
                <strong>{{ data_get($selectedChild, 'name', '-') }}</strong>
            </span>
        @endif

        @if (!$showAll)
            <a href="{{ route('parent.dashboard') }}" class="btn-outline" data-i18n="back_to_overview_btn">العودة إلى الرئيسية</a>
        @endif
    </div>
</div>

{{-- إشعار فوري إذا كان هناك شهر لم يُدفع بعد --}}
@if ($unpaidMonths->isNotEmpty())
    <div class="alert-error" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div>
            <strong data-i18n="unpaid_month_alert">⚠️ إشعار: يوجد شهر لم يتم دفع مصاريفه بعد:</strong>
            <span>{{ $unpaidMonths->map(fn ($m) => data_get($m, 'month_label', ''))->filter()->implode('، ') }}</span>
        </div>
        <span class="badge badge-red">{{ $unpaidMonths->count() }} <span data-i18n="unpaid_months_word">شهر غير مدفوع</span></span>
    </div>
@endif

{{-- تنبيه حالة الغياب والتقييمات إذا وُجد تقصير --}}
@if ($showAll && ($absentCount >= 2 || ($averageGrade ?? 100) < 60))
    <div class="panel" style="border-inline-start:4px solid #d97706;">
        <div class="panel-title" style="color:#b45309;" data-i18n="follow_up_alert_title">تنبيه متابعة الغياب والتقييمات</div>
        <p class="item-desc" data-i18n="follow_up_alert_desc">
            يُرجى مراجعة سجل الغياب والدرجات ورسائل المعلم لمتابعة حالة الطالب وتدارك أي تقصير.
        </p>
    </div>
@endif

{{-- البطاقات الإحصائية --}}
@if ($showAll)
    <div class="stats-grid">
        <div class="stat-card" style="background-color:#eef4ff;">
            <div class="stat-label" data-i18n="avg_grade_label">متوسط الدرجات</div>
            <div class="stat-value">{{ $averageGrade ?? 0 }}%</div>
            <div class="stat-note" data-i18n="avg_grade_note">تقييمات الابن المسجلة</div>
        </div>

        <div class="stat-card" style="background-color:#ecfdf5;">
            <div class="stat-label" data-i18n="total_assignments_label">إجمالي الواجبات</div>
            <div class="stat-value" style="color:#15803d;">{{ $totalAssignments ?? 0 }}</div>
            <div class="stat-note"><span data-i18n="completed_label">المكتمل:</span> <strong>{{ $completedCount ?? 0 }}</strong></div>
        </div>

        <div class="stat-card" style="background-color:#fef2f2;">
            <div class="stat-label" data-i18n="absence_summary_label">الغياب والحضور</div>
            <div class="stat-value" style="color:#b91c1c;">{{ $absentCount }} <span style="font-size:14px;" data-i18n="absent_short">غياب</span> / {{ $presentCount }} <span style="font-size:14px;" data-i18n="present_short">حضور</span></div>
            <div class="stat-note" data-i18n="attendance_log_note">سجل انضباط الطالب</div>
        </div>

        <div class="stat-card" style="background-color:#f5f3ff;">
            <div class="stat-label" data-i18n="unpaid_months_label">الأشهر غير المدفوعة</div>
            <div class="stat-value" style="color:#7c3aed;">{{ $unpaidMonths->count() }}</div>
            <div class="stat-note"><span data-i18n="teacher_msgs_count_label">رسائل المعلم:</span> <strong>{{ $messagesList->count() }}</strong></div>
        </div>
    </div>
@endif

{{-- رسم بياني لمستوى الطالب في الطالع والنازل --}}
@if ($showAll || $activeSection === 'grades')
    <div class="panel" id="progress-chart-panel">
        <div class="panel-title">مؤشر تطور مستوى الابن (طالع / نازل)</div>
        @if ($parentChartScores->isNotEmpty())
            <div style="position:relative; height:260px; width:100%;">
                <canvas id="parentChildProgressChart"></canvas>
            </div>
        @else
            <div style="text-align:center;color:#64748b;padding:16px;">
                سيظهر الرسم البياني لمستوى الطالب فور رصد أول درجة أو تقييم.
            </div>
        @endif
    </div>
@endif

{{-- الدرجات والواجبات --}}
@if ($showAll || $activeSection === 'grades')
    <div class="two-col">
        <div class="panel" id="grades">
            <div class="panel-title" data-i18n="grades_heading">الدرجات</div>
            @forelse ($submissionsList as $submission)
                @php
                    $gradeVal = data_get($submission, 'grade');
                    $evalRow = $evaluationsList->firstWhere('id', data_get($submission, 'id'));
                    $feedbackText = data_get($submission, 'feedback_value')
                        ?? data_get($submission, 'feedback')
                        ?? data_get($evalRow, 'feedback');
                    $ratingText = data_get($evalRow, 'rating');
                @endphp
                <div style="padding:10px 0;border-bottom:1px solid #f1f5f9;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <span>{{ data_get($submission, 'assignment.title', data_get($submission, 'title', 'Assignment')) }}</span>
                        <span class="badge badge-blue">{{ $gradeVal !== null ? $gradeVal . '%' : '—' }}</span>
                    </div>
                    @if ($ratingText || $feedbackText)
                        <div class="item-meta" style="margin-top:4px;">
                            @if ($ratingText)
                                <strong>{{ $ratingText }}</strong>
                            @endif
                            @if ($feedbackText)
                                {{ $ratingText ? '—' : '' }} {{ $feedbackText }}
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <p class="item-desc" style="color:#64748b;" data-i18n="no_grades_yet">No grades recorded yet.</p>
            @endforelse
        </div>

        <div class="panel" id="assignments">
            <div class="panel-title" data-i18n="assignments_heading">الواجبات</div>
            @forelse ($upcomingList as $assignment)
                @php
                    $assignmentId = data_get($assignment, 'id');
                    $sub = $submissionsList->firstWhere('assignment_id', $assignmentId);
                    $status = strtolower((string) data_get($sub, 'status', 'pending'));
                    $dueDate = data_get($assignment, 'due_date');
                @endphp
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f1f5f9;">
                    <div>
                        <div class="item-title" style="font-size:14px;">{{ data_get($assignment, 'title', '-') }}</div>
                        @if ($dueDate)
                            <div class="item-meta">Due: {{ \Illuminate\Support\Carbon::parse($dueDate)->format('Y-m-d') }}</div>
                        @endif
                    </div>
                    <span class="badge {{ $status === 'completed' ? 'badge-green' : 'badge-amber' }}" data-i18n="{{ $status === 'completed' ? 'status_completed' : 'status_in_progress' }}">
                        {{ $status === 'completed' ? 'مكتمل' : 'قيد التنفيذ' }}
                    </span>
                </div>
            @empty
                <p class="item-desc" style="color:#64748b;" data-i18n="no_assignments_found">No assignments found.</p>
            @endforelse
        </div>
    </div>
@endif

{{-- سجل الغياب والحضور + تقرير دفع مصاريف الأشهر --}}
@if ($showAll || in_array($activeSection, ['attendance', 'tuition'], true))
    <div class="{{ $showAll ? 'two-col' : '' }}">
        @if ($showAll || $activeSection === 'attendance')
            <div class="panel" id="attendance">
                <div class="panel-title" data-i18n="attendance_heading">سجل غياب وحضور الطالب</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-i18n="session_col">المحاضرة</th>
                            <th data-i18n="date_col">التاريخ</th>
                            <th data-i18n="status_col">الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attendanceList as $rec)
                            @php
                                $recStatus = (string) data_get($rec, 'status', '-');
                                $recStatusLower = strtolower(trim($recStatus));
                            @endphp
                            <tr>
                                <td><strong>{{ data_get($rec, 'session', data_get($rec, 'session_title', '-')) }}</strong></td>
                                <td>{{ data_get($rec, 'date', data_get($rec, 'attended_on', '-')) }}</td>
                                <td>
                                    @if ($recStatus === 'حاضر' || $recStatusLower === 'present')
                                        <span class="badge badge-green" data-i18n="present_word">حاضر</span>
                                    @elseif ($recStatus === 'غائب' || $recStatusLower === 'absent')
                                        <span class="badge badge-red" data-i18n="absent_word">غائب</span>
                                    @else
                                        <span class="badge badge-amber">{{ $recStatus }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;color:#64748b;padding:14px;" data-i18n="no_attendance_records">لا توجد سجلات غياب أو حضور حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($showAll || $activeSection === 'tuition')
            <div class="panel" id="tuition">
                <div class="panel-title" data-i18n="tuition_report_heading">تقرير دفع مصاريف الأشهر</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-i18n="month_col">الشهر</th>
                            <th data-i18n="amount_col">المبلغ</th>
                            <th data-i18n="payment_status_col">الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tuitionList as $month)
                            @php $mStatus = data_get($month, 'status', 'unpaid'); @endphp
                            <tr>
                                <td><strong>{{ data_get($month, 'month_label', '-') }}</strong></td>
                                <td>{{ data_get($month, 'amount', '-') }}</td>
                                <td>
                                    @if ($mStatus === 'paid')
                                        <span class="badge badge-green" data-i18n="paid_word">مدفوع</span>
                                    @elseif ($mStatus === 'pending')
                                        <span class="badge badge-amber" data-i18n="pending_word">بانتظار التأكيد</span>
                                    @else
                                        <span class="badge badge-red" data-i18n="unpaid_word">غير مدفوع</span>
                                        @if (\Illuminate\Support\Facades\Route::has('parent.tuition.pay'))
                                            <form method="POST" action="{{ route('parent.tuition.pay') }}" style="display:inline-block;margin-inline-start:6px;">
                                                @csrf
                                                <input type="hidden" name="month_key" value="{{ data_get($month, 'month_key', '2026-11') }}">
                                                <input type="hidden" name="month_label" value="{{ data_get($month, 'month_label', 'نوفمبر 2026') }}">
                                                <input type="hidden" name="amount" value="{{ data_get($month, 'amount', '300 ج.م') }}">
                                                <input type="hidden" name="student_id" value="{{ data_get($selectedChild, 'id') }}">
                                                <button type="submit" class="btn-primary" style="padding:4px 10px;font-size:12px;">دفع وإشعار المعلم</button>
                                            </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;color:#64748b;padding:14px;" data-i18n="no_tuition_report">لا توجد تقارير شهرية مسجلة حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif

{{-- إرسال رسالة للمعلم + رسائل المعلم لولي الأمر --}}
@if ($showAll || $activeSection === 'messages')
    <div class="two-col">
        <div class="panel" id="send-teacher-message">
            <div class="panel-title" data-i18n="send_msg_to_teacher_heading">إرسال رسالة للمعلم</div>
            <form method="POST" action="{{ route('parent.messages.store') }}" style="display:flex;flex-direction:column;gap:10px;">
                @csrf
                @if ($selectedChild)
                    <input type="hidden" name="student_id" value="{{ data_get($selectedChild, 'id') }}">
                @endif
                <input type="text" name="subject" class="form-control" data-i18n-placeholder="msg_subject_placeholder" placeholder="عنوان الرسالة (اختياري)">
                <textarea name="message" rows="3" class="form-control" data-i18n-placeholder="msg_body_placeholder" placeholder="اكتب رسالتك للمعلم بخصوص متابعة الطالب..." required></textarea>
                <div>
                    <button type="submit" class="btn-primary" data-i18n="send_msg_btn">إرسال الرسالة</button>
                </div>
            </form>
        </div>

        <div class="panel" id="teacher-messages">
            <div class="panel-title" data-i18n="teacher_messages_heading">رسائل المعلم لولي الأمر</div>
            @forelse ($messagesList as $msg)
                <div class="item-card" style="margin-bottom:10px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="item-title">{{ data_get($msg, 'subject', 'رسالة من المعلم') }}</span>
                        <span class="item-meta">{{ data_get($msg, 'created_at', '') }}</span>
                    </div>
                    <p class="item-desc">{{ data_get($msg, 'body', '') }}</p>
                </div>
            @empty
                <p class="item-desc" style="color:#64748b;" data-i18n="no_parent_messages">لا توجد رسائل من المعلم حتى الآن.</p>
            @endforelse
        </div>
    </div>
@endif

@if (($showAll || $activeSection === 'grades') && $parentChartScores->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    const ctx = document.getElementById('parentChildProgressChart');
    if (!ctx || typeof Chart === 'undefined') return;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($parentChartLabels),
            datasets: [{
                label: 'نسبة المستوى (%)',
                data: @json($parentChartScores),
                borderColor: '#1d4ed8',
                backgroundColor: 'rgba(29, 78, 216, 0.14)',
                borderWidth: 3,
                pointRadius: 5,
                pointBackgroundColor: '#174986',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    min: 0,
                    max: 100,
                    ticks: {
                        callback: function (value) { return value + '%'; }
                    }
                }
            }
        }
    });
})();
</script>
@endif

<script>
(function () {
    const LANG_KEY = 'el_manassa_lang';
    const dict = {
        ar: {
            parent_child_progress: 'متابعة تقدم الابن',
            parent_account_label: 'حساب ولي الأمر:',
            selected_child_label: 'الطالب:',
            tracked_child_label: 'الابن المتابع:',
            parent_role_badge: 'صلاحية: ولي أمر (متابعة فقط)',
            back_to_overview_btn: 'العودة إلى الرئيسية',
            unpaid_month_alert: '⚠️ إشعار: يوجد شهر لم يتم دفع مصاريفه بعد:',
            unpaid_months_word: 'شهر غير مدفوع',
            follow_up_alert_title: 'تنبيه متابعة الغياب والتقييمات',
            follow_up_alert_desc: 'يُرجى مراجعة سجل الغياب والدرجات ورسائل المعلم لمتابعة حالة الطالب وتدارك أي تقصير.',
            avg_grade_label: 'متوسط الدرجات',
            avg_grade_note: 'تقييمات الابن المسجلة',
            total_assignments_label: 'إجمالي الواجبات',
            completed_label: 'المكتمل:',
            absence_summary_label: 'الغياب والحضور',
            absent_short: 'غياب',
            present_short: 'حضور',
            attendance_log_note: 'سجل انضباط الطالب',
            unpaid_months_label: 'الأشهر غير المدفوعة',
            teacher_msgs_count_label: 'رسائل المعلم:',
            grades_heading: 'الدرجات',
            no_grades_yet: 'No grades recorded yet.',
            assignments_heading: 'الواجبات',
            no_assignments_found: 'No assignments found.',
            status_completed: 'مكتمل',
            status_in_progress: 'قيد التنفيذ',
            attendance_heading: 'سجل غياب وحضور الطالب',
            session_col: 'المحاضرة',
            date_col: 'التاريخ',
            status_col: 'الحالة',
            present_word: 'حاضر',
            absent_word: 'غائب',
            no_attendance_records: 'لا توجد سجلات غياب أو حضور حالياً.',
            tuition_report_heading: 'تقرير دفع مصاريف الأشهر',
            month_col: 'الشهر',
            amount_col: 'المبلغ',
            payment_status_col: 'الحالة',
            paid_word: 'مدفوع',
            pending_word: 'بانتظار التأكيد',
            unpaid_word: 'غير مدفوع',
            no_tuition_report: 'لا توجد تقارير شهرية مسجلة حالياً.',
            send_msg_to_teacher_heading: 'إرسال رسالة للمعلم',
            msg_subject_placeholder: 'عنوان الرسالة (اختياري)',
            msg_body_placeholder: 'اكتب رسالتك للمعلم بخصوص متابعة الطالب...',
            send_msg_btn: 'إرسال الرسالة',
            teacher_messages_heading: 'رسائل المعلم لولي الأمر',
            no_parent_messages: 'لا توجد رسائل من المعلم حتى الآن.'
        },
        en: {
            parent_child_progress: 'Child Progress',
            parent_account_label: 'Parent Account:',
            selected_child_label: 'Student:',
            tracked_child_label: 'Tracked Child:',
            parent_role_badge: 'Role: Parent (View Only)',
            back_to_overview_btn: 'Back to Overview',
            unpaid_month_alert: '⚠️ Alert: There is an unpaid monthly fee:',
            unpaid_months_word: 'unpaid month(s)',
            follow_up_alert_title: 'Absence & Performance Follow-Up Alert',
            follow_up_alert_desc: 'Please review attendance, grades, and teacher messages to follow up on the student.',
            avg_grade_label: 'Average Grade',
            avg_grade_note: 'Recorded student evaluations',
            total_assignments_label: 'Total Assignments',
            completed_label: 'Completed:',
            absence_summary_label: 'Absence & Attendance',
            absent_short: 'Absent',
            present_short: 'Present',
            attendance_log_note: 'Student attendance record',
            unpaid_months_label: 'Unpaid Months',
            teacher_msgs_count_label: 'Teacher Messages:',
            grades_heading: 'Grades',
            no_grades_yet: 'No grades recorded yet.',
            assignments_heading: 'Assignments',
            no_assignments_found: 'No assignments found.',
            status_completed: 'Completed',
            status_in_progress: 'In Progress',
            attendance_heading: 'Student Attendance & Absence Log',
            session_col: 'Session',
            date_col: 'Date',
            status_col: 'Status',
            present_word: 'Present',
            absent_word: 'Absent',
            no_attendance_records: 'No attendance or absence records yet.',
            tuition_report_heading: 'Monthly Tuition Payment Report',
            month_col: 'Month',
            amount_col: 'Amount',
            payment_status_col: 'Status',
            paid_word: 'Paid',
            pending_word: 'Pending Confirmation',
            unpaid_word: 'Unpaid',
            no_tuition_report: 'No monthly tuition reports recorded yet.',
            send_msg_to_teacher_heading: 'Send Message to Teacher',
            msg_subject_placeholder: 'Message subject (optional)',
            msg_body_placeholder: 'Write your message to the teacher regarding the student...',
            send_msg_btn: 'Send Message',
            teacher_messages_heading: 'Messages From Teacher to Parent',
            no_parent_messages: 'No messages from the teacher yet.'
        }
    };

    function applyParentViewLang() {
        const lang = localStorage.getItem(LANG_KEY) || 'ar';
        const pack = dict[lang] || dict.ar;
        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.dataset.i18n;
            if (pack[key]) el.textContent = pack[key];
        });
        document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
            const key = el.dataset.i18nPlaceholder;
            if (pack[key]) el.setAttribute('placeholder', pack[key]);
        });
    }

    applyParentViewLang();
    document.getElementById('elLangToggleBtn')?.addEventListener('click', () => setTimeout(applyParentViewLang, 0));
    window.addEventListener('el:prefs-changed', applyParentViewLang);
    window.addEventListener('storage', (e) => {
        if (e.key === LANG_KEY || e.key === null) applyParentViewLang();
    });
    window.addEventListener('pageshow', applyParentViewLang);
})();
</script>
@endsection