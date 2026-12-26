@extends('layouts.app')

@section('title', 'لوحة الطالب - El Manassa')

@section('content')
@php
    $lessonsList = collect($lessons ?? []);
    $videosList = collect($videos ?? []);
    $assignmentsList = collect($assignments ?? []);
    $submissionsList = collect($submissions ?? []);
    $evaluationsList = collect($evaluations ?? []);
    $attendanceList = collect($attendanceRecords ?? []);
    $paymentProofsList = collect($studentPaymentProofs ?? []);
    $improvementTasksList = collect($improvementTasks ?? []);
    $improvementSubmissionsMap = $improvementSubmissions ?? [];
    $watchedCount = $watchedLessonsCount ?? ($watchedVideosCount ?? 0);
    $completedTasksCount = $completedSubmissionsCount ?? $submissionsList->count();
@endphp

<style>
    .el-pref-dock,
    .el-prefs-widget,
    .preferences-widget,
    .prefs-floating {
        left: 18px !important;
        right: auto !important;
        inset-inline-start: 18px !important;
        inset-inline-end: auto !important;
        bottom: 18px !important;
        z-index: 99999 !important;
    }

    html[data-theme="dark"],
    html.dark-mode,
    html.dark {
        --bg-page: #0b1220;
        --bg-card: #111c33;
        --bg-soft: #16233d;
        --ink-main: #f1f5f9;
        --ink-body: #cbd5e1;
        --ink-muted: #94a3b8;
        --border: #1e293b;
    }

    html[data-theme="dark"] .panel,
    html[data-theme="dark"] .stat-card,
    html[data-theme="dark"] .item-card,
    html.dark-mode .panel,
    html.dark-mode .stat-card,
    html.dark-mode .item-card,
    html.dark .panel,
    html.dark .stat-card,
    html.dark .item-card {
        background-color: #111c33 !important;
        color: #f1f5f9 !important;
        border-color: #1e293b !important;
    }

    html[data-theme="dark"] .data-table th,
    html.dark-mode .data-table th,
    html.dark .data-table th {
        background-color: #16233d !important;
        color: #f8fafc !important;
        border-color: #1e293b !important;
    }

    html[data-theme="dark"] .data-table td,
    html.dark-mode .data-table td,
    html.dark .data-table td {
        color: #e2e8f0 !important;
        border-color: #1e293b !important;
    }
</style>

<div class="page-header">
    <div>
        <h1 class="page-heading" data-i18n="student_dashboard_heading">لوحة الطالب</h1>
        <p class="page-sub">
            <span data-i18n="student_dashboard_sub">متابعة الدروس، الفيديوهات، التقييمات منذ بداية الدراسة، الحضور والغياب، وتسليم التاسكات بصيغة PDF.</span>
            @if (!empty($studentStageLabel) && $studentStageLabel !== 'غير محدد')
                — <strong><span data-i18n="stage_prefix">المرحلة:</span> {{ $studentStageLabel }}</strong>
            @endif
        </p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('student.lessons') }}" class="btn-outline" data-i18n="videos_and_lessons">الفيديوهات والدروس</a>
        <a href="{{ route('student.assignments') }}" class="btn-primary" data-i18n="submit_tasks_pdf">تسليم التاسكات (PDF)</a>
    </div>
</div>

{{-- إحصائيات سريعة --}}
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label" data-i18n="lessons_videos_count">عدد الدروس والفيديوهات</div>
        <div class="stat-value">{{ max($lessonsList->count(), $videosList->count()) }}</div>
        <div class="stat-note">
            <span data-i18n="watched_prefix">تمت مشاهدة</span> {{ $watchedCount }} <span data-i18n="of_word">من</span> {{ $videosList->count() }}
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label" data-i18n="assignments_and_tasks">التاسكات والواجبات</div>
        <div class="stat-value">{{ $assignmentsList->count() }}</div>
        <div class="stat-note">
            <span data-i18n="completed_submissions">تسليماتك المكتملة:</span> {{ $completedTasksCount }}
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label" data-i18n="avg_score_rating">متوسط الدرجات والتقدير</div>
        <div class="stat-value">{{ $avgPercent ?? 0 }}%</div>
        <div class="stat-note">
            <span data-i18n="overall_rating">التقدير العام:</span> <strong>{{ $overallRating ?? 'لا يوجد تقييم بعد' }}</strong>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label" data-i18n="attendance_and_absence">الحضور والغياب</div>
        <div class="stat-value">
            {{ $presentCount ?? 0 }} <span data-i18n="present_word">حضور</span> / {{ $absentCount ?? 0 }} <span data-i18n="absent_word">غياب</span>
        </div>
        <div class="stat-note">
            <span data-i18n="out_of_total">من إجمالي</span> {{ $attendanceList->count() }} <span data-i18n="lectures_word">محاضرات</span>
        </div>
    </div>
</div>

{{-- التقييمات منذ بداية الدراسة + سجل الحضور والغياب --}}
<div class="two-col">
    <div class="panel">
        <div class="panel-title" data-i18n="evaluations_since_start">تقييماتك منذ بداية الدراسة</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th data-i18n="eval_or_task">التقييم / المهمة</th>
                    <th data-i18n="related_to_col">تبع إيه</th>
                    <th data-i18n="score_col">جاب كام</th>
                    <th data-i18n="rating_col">التقدير</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($evaluationsList as $ev)
                    @php
                        $feedback = data_get($ev, 'feedback');
                        $isGraded = data_get($ev, 'is_graded');
                        $scoreVal = data_get($ev, 'score', '—');
                        $maxScoreVal = data_get($ev, 'max_score', 20);
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ data_get($ev, 'title', '-') }}</strong>
                            <div class="item-meta">{{ data_get($ev, 'date', '') }}</div>
                            @if (!empty($feedback) && $feedback !== '-')
                                <div class="item-meta" style="color:#133E71;margin-top:4px;">
                                    <span data-i18n="teacher_note_prefix">ملاحظة المعلم:</span> {{ $feedback }}
                                </div>
                            @endif
                        </td>
                        <td><span class="badge badge-blue">{{ data_get($ev, 'related_to', 'الدورة التعليمية الرئيسية') }}</span></td>
                        <td><strong>{{ $scoreVal }} / {{ $maxScoreVal }}</strong></td>
                        <td>
                            @if (empty($isGraded))
                                <span class="badge badge-amber">{{ data_get($ev, 'rating', 'قيد التقييم') }}</span>
                            @else
                                <span class="badge badge-green">{{ data_get($ev, 'rating', '-') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;color:#64748b;padding:18px;" data-i18n="no_evaluations_yet">
                            لا توجد تقييمات مسجلة لك بعد (0).
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel">
        <div class="panel-title" data-i18n="attendance_log_title">سجل الحضور والغياب</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th data-i18n="session_or_day">المحاضرة / اليوم</th>
                    <th data-i18n="date_col">التاريخ</th>
                    <th data-i18n="status_col">الحالة</th>
                    <th data-i18n="note_col">ملاحظة</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($attendanceList as $rec)
                    @php
                        $recStatus = (string) data_get($rec, 'status', '-');
                        $recStatusLower = strtolower(trim($recStatus));
                    @endphp
                    <tr>
                        <td><strong>{{ data_get($rec, 'session', data_get($rec, 'session_name', '-')) }}</strong></td>
                        <td>{{ data_get($rec, 'date', data_get($rec, 'attendance_date', '-')) }}</td>
                        <td>
                            @if ($recStatus === 'حاضر' || $recStatusLower === 'present')
                                <span class="badge badge-green" data-i18n="status_present">حاضر</span>
                            @elseif ($recStatus === 'غائب' || $recStatusLower === 'absent')
                                <span class="badge badge-red" data-i18n="status_absent">غائب</span>
                            @else
                                <span class="badge badge-amber">{{ $recStatus }}</span>
                            @endif
                        </td>
                        <td class="item-meta">{{ data_get($rec, 'note', '-') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;color:#64748b;padding:18px;" data-i18n="no_attendance_yet">
                            لا توجد سجلات حضور أو غياب مسجلة لك حتى الآن (0 حضور / 0 غياب).
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- مكان عرض التاسكات وتسليمها كملف PDF --}}
<div class="panel">
    <div class="panel-title" data-i18n="tasks_pdf_section_title">التاسكات والواجبات — تسليم ملف PDF</div>

    @if ($assignmentsList->isEmpty())
        <div class="item-card">
            <div class="item-title" data-i18n="general_course_task">تاسك تطبيقي عام على الدورة (ملف PDF)</div>
            <p class="item-desc" data-i18n-html="upload_pdf_only_desc">ارفع حل التاسك المطلوب بصيغة <strong>PDF فقط</strong> ليتم تسجيله وتقييمه.</p>
            <form method="POST" action="{{ route('student.assignments.submitPdf', ['assignment' => 1]) }}" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                @csrf
                <input type="file" name="pdf_file" accept=".pdf,application/pdf" class="form-control" style="max-width:320px;" required>
                <input type="text" name="notes" data-i18n-placeholder="student_note_optional" placeholder="ملاحظة للطالب (اختياري)" class="form-control" style="max-width:260px;">
                <button type="submit" class="btn-primary" data-i18n="submit_pdf_btn">تسليم ملف PDF</button>
            </form>
        </div>
    @else
        <div class="cards-grid">
            @foreach ($assignmentsList as $assignment)
                @php
                    $assignmentId = data_get($assignment, 'id', 1);
                    $assignmentTitle = data_get($assignment, 'title', 'تاسك #' . $assignmentId);
                    $assignmentDesc = data_get($assignment, 'description', 'قم بإعداد الحل في ملف PDF ثم ارفعه هنا.');
                @endphp
                <div class="item-card">
                    <div>
                        <div class="item-title">{{ $assignmentTitle }}</div>
                        <p class="item-desc" style="margin-top:6px;">{{ $assignmentDesc }}</p>
                    </div>
                    <form method="POST" action="{{ route('student.assignments.submitPdf', ['assignment' => $assignmentId]) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:8px;">
                        @csrf
                        <input type="file" name="pdf_file" accept=".pdf,application/pdf" class="form-control" required>
                        <button type="submit" class="btn-primary" data-i18n="submit_task_pdf_btn">تسليم التاسك (PDF)</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- إثبات الدفع (InstaPay / Vodafone Cash) --}}
<div id="payment-proof" class="panel">
    <div class="panel-title" data-i18n="payment_proof_title">إثبات الدفع الإلكتروني (InstaPay / Vodafone Cash)</div>
    <p class="page-sub" style="margin-bottom:14px;" data-i18n="payment_proof_desc">اختر الشهر المدفوع وتاريخ الدفع ووسيلة التحويل وارفع سكرين التحويل لتأكيد الدفع من قِبل المعلم وإشعار ولي الأمر.</p>

    <form method="POST" action="{{ route('student.paymentProofs.store') }}" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;align-items:end;margin-bottom:16px;">
        @csrf
        <div>
            <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;" data-i18n="payment_month_label">الشهر المدفوع</label>
            <select name="month_label" class="form-control" required>
                <option value="أكتوبر 2026" data-i18n="month_oct_2026">أكتوبر 2026</option>
                <option value="نوفمبر 2026" data-i18n="month_nov_2026" selected>نوفمبر 2026</option>
                <option value="ديسمبر 2026" data-i18n="month_dec_2026">ديسمبر 2026</option>
            </select>
        </div>
        <div>
            <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;" data-i18n="payment_paid_date_label">تاريخ الدفع</label>
            <input type="date" name="paid_date" value="{{ old('paid_date', now()->format('Y-m-d')) }}" class="form-control" required>
        </div>
        <div>
            <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;" data-i18n="payment_method_label">وسيلة الدفع</label>
            <select name="payment_method" class="form-control" required>
                <option value="InstaPay">InstaPay</option>
                <option value="Vodafone Cash">Vodafone Cash</option>
            </select>
        </div>
        <div>
            <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;" data-i18n="sender_ref_label">رقم المرسل / مرجع التحويل (اختياري)</label>
            <input type="text" name="reference_note" value="{{ old('reference_note') }}" class="form-control" data-i18n-placeholder="sender_ref_placeholder" placeholder="مثال: 010xxxxxxxx أو رقم العملية">
        </div>
        <div>
            <label style="display:block;font-size:13px;font-weight:700;margin-bottom:5px;" data-i18n="payment_screenshot_label">سكرين شوت التحويل (صورة أو PDF)</label>
            <input type="file" name="payment_screenshot" accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf" class="form-control" required>
        </div>
        <div>
            <button type="submit" class="btn-primary" style="width:100%;" data-i18n="send_payment_proof_btn">إرسال سكرين الدفع</button>
        </div>
    </form>

    @if ($paymentProofsList->isNotEmpty())
        <table class="data-table">
            <thead>
                <tr>
                    <th data-i18n="payment_month_col">الشهر</th>
                    <th data-i18n="payment_paid_date_col">تاريخ الدفع</th>
                    <th data-i18n="method_col">الوسيلة</th>
                    <th data-i18n="ref_or_note_col">المرجع / الملاحظة</th>
                    <th data-i18n="sent_at_col">تاريخ الإرسال</th>
                    <th data-i18n="payment_status_col">حالة الدفع</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($paymentProofsList as $proof)
                    @php $proofStatus = data_get($proof, 'status', 'pending'); @endphp
                    <tr>
                        <td><strong>{{ data_get($proof, 'month_label', '-') }}</strong></td>
                        <td>{{ data_get($proof, 'paid_date', '-') }}</td>
                        <td><strong>{{ data_get($proof, 'method', '-') }}</strong></td>
                        <td>{{ data_get($proof, 'reference_note', '-') }}</td>
                        <td>{{ data_get($proof, 'created_at', '-') }}</td>
                        <td>
                            @if ($proofStatus === 'confirmed')
                                <span class="badge badge-green" data-i18n="payment_confirmed_badge">تم تأكيد الدفع</span>
                            @else
                                <span class="badge badge-amber" data-i18n="waiting_teacher_confirm">بانتظار تأكيد المعلم</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- خانة تحسين المستوى في الدورة التعليمية من خلال تسكات --}}
<div class="panel">
    <div class="panel-title" data-i18n="improvement_section_title">تحسين مستواك في الدورة التعليمية عبر تسكات إضافية</div>
    <p class="page-sub" style="margin-bottom:14px;" data-i18n-html="improvement_section_desc">اختر تاسك تحسين لرفع مستواك وتقديرك في الدورة التعليمية وسلّمه بصيغة <strong>PDF</strong>.</p>

    <div class="two-col">
        @foreach ($improvementTasksList as $task)
            @php
                $taskId = data_get($task, 'id');
                $doneTask = $taskId !== null ? ($improvementSubmissionsMap[$taskId] ?? null) : null;
            @endphp
            <div class="item-card">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <span class="item-title">{{ data_get($task, 'title', '-') }}</span>
                        @if ($doneTask)
                            <span class="badge badge-green" data-i18n="submitted_badge">تم التسليم</span>
                        @else
                            <span class="badge badge-amber" data-i18n="available_for_improvement">متاح للتحسين</span>
                        @endif
                    </div>
                    <p class="item-desc" style="margin-top:6px;">
                        <strong data-i18n="goal_prefix">الهدف:</strong> {{ data_get($task, 'target_area', '') }}
                    </p>
                    <div class="item-meta" style="margin-top:4px;color:#133E71;">{{ data_get($task, 'benefit', '') }}</div>
                </div>

                @if ($doneTask)
                    <div class="item-meta" style="background:#f0fdf4;padding:10px;border-radius:8px;color:#166534;">
                        <span data-i18n="uploaded_file_prefix">تم رفع الملف:</span> <strong>{{ data_get($doneTask, 'file_name', '') }}</strong> ({{ data_get($doneTask, 'submitted_at', '') }})
                    </div>
                @endif

                <form method="POST" action="{{ route('student.improvement.submitPdf', ['taskId' => $taskId]) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:8px;">
                    @csrf
                    <input type="file" name="improvement_pdf" accept=".pdf,application/pdf" class="form-control" required>
                    <button type="submit" class="btn-outline" data-i18n="submit_improvement_pdf">تسليم تاسك التحسين (PDF)</button>
                </form>
            </div>
        @endforeach
    </div>
</div>

{{-- قسم الفيديوهات التعليمية وحالة المشاهدة --}}
<div class="panel">
    <div class="panel-title" data-i18n="course_videos_title">فيديوهات الدورة التعليمية</div>
    <div class="cards-grid">
        @foreach ($videosList as $vid)
            @php
                $vidId = data_get($vid, 'id');
                $videoUrl = data_get($vid, 'video_url');
                $isWatched = data_get($vid, 'is_watched');
                $watchedAt = data_get($vid, 'watched_at');
            @endphp
            <div class="item-card">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
                        <span class="badge badge-blue">{{ data_get($vid, 'course_name', '') }}</span>
                        @if (!empty($isWatched))
                            <span class="badge badge-green" data-i18n="watched_badge">تمت المشاهدة</span>
                        @else
                            <span class="badge badge-amber" data-i18n="not_watched_badge">لم يُشاهد بعد</span>
                        @endif
                        <span class="item-meta">{{ data_get($vid, 'duration', '') }}</span>
                    </div>
                    <div class="item-title">{{ data_get($vid, 'title', '-') }}</div>
                    <p class="item-desc" style="margin-top:6px;">{{ data_get($vid, 'description', '') }}</p>
                    @if (!empty($watchedAt))
                        <div class="item-meta" style="color:#166534;margin-bottom:8px;">
                            <span data-i18n="watched_at_prefix">تاريخ المشاهدة:</span> {{ $watchedAt }}
                        </div>
                    @endif
                </div>

                @if (!empty($videoUrl))
                    <video controls preload="metadata" style="width:100%;max-height:240px;border-radius:10px;background:#000;margin-bottom:8px;"
                           onplay="markStudentVideoWatched('{{ $vidId }}')">
                        <source src="{{ $videoUrl }}">
                        <span data-i18n="browser_no_video">متصفحك لا يدعم تشغيل الفيديو المباشر.</span>
                    </video>
                @else
                    <div style="background:#eff6ff;color:#133E71;padding:10px 12px;border-radius:10px;font-size:13px;font-weight:700;text-align:center;" data-i18n="no_video_uploaded">
                        لم يتم رفع ملف فيديو لهذا الدرس بعد
                    </div>
                @endif

                @if (empty($isWatched) && $vidId !== null)
                    <form method="POST" action="{{ route('student.lessons.watched', ['lesson' => $vidId]) }}">
                        @csrf
                        <button type="submit" class="btn-outline" style="width:100%;" data-i18n="confirm_watched_btn">تأكيد أنني شاهدت الفيديو</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</div>

<script>
function markStudentVideoWatched(lessonId) {
    fetch("{{ url('/student/lessons') }}/" + encodeURIComponent(lessonId) + "/watched", {
        method: "POST",
        headers: {
            "X-CSRF-TOKEN": "{{ csrf_token() }}",
            "Accept": "application/json"
        }
    }).catch(() => {});
}

(function () {
    const LANG_KEY = 'el_manassa_lang';

    const studentDict = {
        ar: {
            student_dashboard_heading: 'لوحة الطالب',
            student_dashboard_sub: 'متابعة الدروس، الفيديوهات، التقييمات منذ بداية الدراسة، الحضور والغياب، وتسليم التاسكات بصيغة PDF.',
            stage_prefix: 'المرحلة:',
            videos_and_lessons: 'الفيديوهات والدروس',
            submit_tasks_pdf: 'تسليم التاسكات (PDF)',
            lessons_videos_count: 'عدد الدروس والفيديوهات',
            watched_prefix: 'تمت مشاهدة',
            of_word: 'من',
            assignments_and_tasks: 'التاسكات والواجبات',
            completed_submissions: 'تسليماتك المكتملة:',
            avg_score_rating: 'متوسط الدرجات والتقدير',
            overall_rating: 'التقدير العام:',
            attendance_and_absence: 'الحضور والغياب',
            present_word: 'حضور',
            absent_word: 'غياب',
            out_of_total: 'من إجمالي',
            lectures_word: 'محاضرات',
            evaluations_since_start: 'تقييماتك منذ بداية الدراسة',
            eval_or_task: 'التقييم / المهمة',
            related_to_col: 'تبع إيه',
            score_col: 'جاب كام',
            rating_col: 'التقدير',
            teacher_note_prefix: 'ملاحظة المعلم:',
            no_evaluations_yet: 'لا توجد تقييمات مسجلة لك بعد (0).',
            attendance_log_title: 'سجل الحضور والغياب',
            session_or_day: 'المحاضرة / اليوم',
            date_col: 'التاريخ',
            status_col: 'الحالة',
            note_col: 'ملاحظة',
            status_present: 'حاضر',
            status_absent: 'غائب',
            no_attendance_yet: 'لا توجد سجلات حضور أو غياب مسجلة لك حتى الآن (0 حضور / 0 غياب).',
            tasks_pdf_section_title: 'التاسكات والواجبات — تسليم ملف PDF',
            general_course_task: 'تاسك تطبيقي عام على الدورة (ملف PDF)',
            upload_pdf_only_desc: 'ارفع حل التاسك المطلوب بصيغة <strong>PDF فقط</strong> ليتم تسجيله وتقييمه.',
            student_note_optional: 'ملاحظة للطالب (اختياري)',
            submit_pdf_btn: 'تسليم ملف PDF',
            submit_task_pdf_btn: 'تسليم التاسك (PDF)',
            payment_proof_title: 'إثبات الدفع الإلكتروني (InstaPay / Vodafone Cash)',
            payment_proof_desc: 'اختر الشهر المدفوع وتاريخ الدفع ووسيلة التحويل وارفع سكرين التحويل لتأكيد الدفع من قِبل المعلم وإشعار ولي الأمر.',
            payment_month_label: 'الشهر المدفوع',
            month_oct_2026: 'أكتوبر 2026',
            month_nov_2026: 'نوفمبر 2026',
            month_dec_2026: 'ديسمبر 2026',
            payment_paid_date_label: 'تاريخ الدفع',
            payment_month_col: 'الشهر',
            payment_paid_date_col: 'تاريخ الدفع',
            payment_method_label: 'وسيلة الدفع',
            sender_ref_label: 'رقم المرسل / مرجع التحويل (اختياري)',
            sender_ref_placeholder: 'مثال: 010xxxxxxxx أو رقم العملية',
            payment_screenshot_label: 'سكرين شوت التحويل (صورة أو PDF)',
            send_payment_proof_btn: 'إرسال سكرين الدفع',
            method_col: 'الوسيلة',
            ref_or_note_col: 'المرجع / الملاحظة',
            sent_at_col: 'تاريخ الإرسال',
            payment_status_col: 'حالة الدفع',
            payment_confirmed_badge: 'تم تأكيد الدفع',
            waiting_teacher_confirm: 'بانتظار تأكيد المعلم',
            improvement_section_title: 'تحسين مستواك في الدورة التعليمية عبر تسكات إضافية',
            improvement_section_desc: 'اختر تاسك تحسين لرفع مستواك وتقديرك في الدورة التعليمية وسلّمه بصيغة <strong>PDF</strong>.',
            submitted_badge: 'تم التسليم',
            available_for_improvement: 'متاح للتحسين',
            goal_prefix: 'الهدف:',
            uploaded_file_prefix: 'تم رفع الملف:',
            submit_improvement_pdf: 'تسليم تاسك التحسين (PDF)',
            course_videos_title: 'فيديوهات الدورة التعليمية',
            watched_badge: 'تمت المشاهدة',
            not_watched_badge: 'لم يُشاهد بعد',
            watched_at_prefix: 'تاريخ المشاهدة:',
            browser_no_video: 'متصفحك لا يدعم تشغيل الفيديو المباشر.',
            no_video_uploaded: 'لم يتم رفع ملف فيديو لهذا الدرس بعد',
            confirm_watched_btn: 'تأكيد أنني شاهدت الفيديو'
        },
        en: {
            student_dashboard_heading: 'Student Dashboard',
            student_dashboard_sub: 'Track lessons, videos, evaluations since the start of study, attendance, and submit PDF tasks.',
            stage_prefix: 'Stage:',
            videos_and_lessons: 'Videos & Lessons',
            submit_tasks_pdf: 'Submit Tasks (PDF)',
            lessons_videos_count: 'Lessons & Videos Count',
            watched_prefix: 'Watched',
            of_word: 'of',
            assignments_and_tasks: 'Assignments & Tasks',
            completed_submissions: 'Completed submissions:',
            avg_score_rating: 'Average Score & Grade',
            overall_rating: 'Overall Grade:',
            attendance_and_absence: 'Attendance & Absence',
            present_word: 'Present',
            absent_word: 'Absent',
            out_of_total: 'Out of',
            lectures_word: 'lectures',
            evaluations_since_start: 'Your Evaluations Since Start of Study',
            eval_or_task: 'Evaluation / Task',
            related_to_col: 'Category',
            score_col: 'Score',
            rating_col: 'Grade',
            teacher_note_prefix: 'Teacher note:',
            no_evaluations_yet: 'No evaluations recorded for you yet (0).',
            attendance_log_title: 'Attendance Log',
            session_or_day: 'Lecture / Day',
            date_col: 'Date',
            status_col: 'Status',
            note_col: 'Note',
            status_present: 'Present',
            status_absent: 'Absent',
            no_attendance_yet: 'No attendance or absence records for you yet (0 Present / 0 Absent).',
            tasks_pdf_section_title: 'Assignments & Tasks — Submit PDF File',
            general_course_task: 'General Practical Course Task (PDF File)',
            upload_pdf_only_desc: 'Upload your task solution as <strong>PDF only</strong> to be recorded and graded.',
            student_note_optional: 'Note for student (optional)',
            submit_pdf_btn: 'Submit PDF File',
            submit_task_pdf_btn: 'Submit Task (PDF)',
            payment_proof_title: 'Electronic Payment Proof (InstaPay / Vodafone Cash)',
            payment_proof_desc: 'Select the paid month, payment date, and method, then upload the transfer screenshot for teacher confirmation and parent notification.',
            payment_month_label: 'Paid Month',
            month_oct_2026: 'October 2026',
            month_nov_2026: 'November 2026',
            month_dec_2026: 'December 2026',
            payment_paid_date_label: 'Payment Date',
            payment_month_col: 'Month',
            payment_paid_date_col: 'Payment Date',
            payment_method_label: 'Payment Method',
            sender_ref_label: 'Sender Number / Transfer Reference (Optional)',
            sender_ref_placeholder: 'Example: 010xxxxxxxx or transaction ID',
            payment_screenshot_label: 'Transfer Screenshot (Image or PDF)',
            send_payment_proof_btn: 'Send Payment Proof',
            method_col: 'Method',
            ref_or_note_col: 'Reference / Note',
            sent_at_col: 'Sent At',
            payment_status_col: 'Payment Status',
            payment_confirmed_badge: 'Payment Confirmed',
            waiting_teacher_confirm: 'Awaiting Teacher Confirmation',
            improvement_section_title: 'Improve Your Course Level via Extra Tasks',
            improvement_section_desc: 'Pick an improvement task to boost your course level and grade, then submit it as <strong>PDF</strong>.',
            submitted_badge: 'Submitted',
            available_for_improvement: 'Available for Improvement',
            goal_prefix: 'Goal:',
            uploaded_file_prefix: 'Uploaded file:',
            submit_improvement_pdf: 'Submit Improvement Task (PDF)',
            course_videos_title: 'Course Videos',
            watched_badge: 'Watched',
            not_watched_badge: 'Not Watched Yet',
            watched_at_prefix: 'Watched at:',
            browser_no_video: 'Your browser does not support direct video playback.',
            no_video_uploaded: 'No video file uploaded for this lesson yet',
            confirm_watched_btn: 'Confirm I Watched the Video'
        }
    };

    const phrasePairs = [
        ['صلاحية: طالب', 'Role: Student'],
        ['صلاحية: مدرس', 'Role: Teacher'],
        ['صلاحية: ولي أمر', 'Role: Parent'],
        ['الرئيسية', 'Overview'],
        ['دروسي وفيديوهاتي', 'My Lessons & Videos'],
        ['واجباتي وتسليماتي (PDF)', 'Assignments & Submissions (PDF)'],
        ['واجباتي وتسليماتي', 'Assignments & Submissions'],
        ['سجلي الأكاديمي والحضور', 'Academic Record & Attendance'],
        ['الإشعارات', 'Notifications'],
        ['El Manassa — المنصة التعليمية', 'El Manassa — Educational Platform'],
        ['جيد جداً', 'Very Good'],
        ['جيد جدا', 'Very Good'],
        ['ممتاز', 'Excellent'],
        ['جيد', 'Good'],
        ['مقبول', 'Pass'],
        ['ضعيف', 'Weak'],
        ['مهمة دراسية / درس', 'Course Task / Lesson'],
        ['مهمة دراسية', 'Course Task'],
        ['مسجل بواسطة المعلم', 'Recorded by teacher'],
        ['متأخر', 'Late'],
        ['حاضر', 'Present'],
        ['غائب', 'Absent'],
        ['تاسك الوحدة الأولى — تطبيق عملي', 'Unit 1 Task — Practical Application'],
        ['لا يوجد تقييم بعد', 'No evaluations yet'],
        ['قيد التقييم', 'Pending evaluation'],
        ['الدورة التعليمية الرئيسية', 'Main Educational Course']
    ];

    function normalizeSpaces(str) {
        return str.replace(/\s+/g, ' ').trim();
    }

    function applyStudentTranslations() {
        const lang = localStorage.getItem(LANG_KEY) || 'ar';
        const pack = studentDict[lang] || studentDict.ar;

        document.querySelectorAll('[data-i18n]').forEach((el) => {
            const key = el.dataset.i18n;
            if (pack[key]) el.textContent = pack[key];
        });

        document.querySelectorAll('[data-i18n-html]').forEach((el) => {
            const key = el.dataset.i18nHtml;
            if (pack[key]) el.innerHTML = pack[key];
        });

        document.querySelectorAll('[data-i18n-placeholder]').forEach((el) => {
            const key = el.dataset.i18nPlaceholder;
            if (pack[key]) el.setAttribute('placeholder', pack[key]);
        });

        if (!document.body) return;
        const map = new Map(lang === 'en' ? phrasePairs : phrasePairs.map(([ar, en]) => [en, ar]));
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null);
        let node;
        while ((node = walker.nextNode())) {
            const parent = node.parentElement;
            if (!parent || ['SCRIPT', 'STYLE', 'TEXTAREA', 'INPUT'].includes(parent.tagName)) continue;
            if (parent.closest('.el-pref-dock')) continue;
            const clean = normalizeSpaces(node.nodeValue);
            if (clean && map.has(clean)) {
                node.nodeValue = node.nodeValue.replace(clean, map.get(clean));
            }
        }
    }

    applyStudentTranslations();
    window.addEventListener('el:prefs-changed', applyStudentTranslations);
    window.addEventListener('pageshow', applyStudentTranslations);
    window.addEventListener('storage', (e) => {
        if (e.key === LANG_KEY || e.key === null) applyStudentTranslations();
    });

    const observer = new MutationObserver(() => {
        if ((localStorage.getItem(LANG_KEY) || 'ar') === 'en') {
            observer.disconnect();
            applyStudentTranslations();
            observer.observe(document.body, { childList: true, subtree: true });
        }
    });
    if (document.body) {
        observer.observe(document.body, { childList: true, subtree: true });
    }
})();
</script>
@endsection