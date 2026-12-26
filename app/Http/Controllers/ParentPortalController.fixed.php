<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ParentPortalController extends Controller
{
    public function loginByNationalId(Request $request)
    {
        $validated = $request->validate([
            'child_national_id' => ['required', 'string', 'max:30'],
        ], [
            'child_national_id.required' => 'يرجى إدخال الرقم القومي للطالب.',
        ]);

        $nationalId = $this->normalizeNationalId($validated['child_national_id']);
        $student = $this->resolveStudentForNationalId($nationalId);

        if (!$student) {
            return back()
                ->withInput()
                ->withErrors([
                    'child_national_id' => 'لا يوجد حساب طالب مسجل في المنصة لربط المتابعة به.',
                ]);
        }

        $cleanNational = $nationalId;
        $parentEmail = "parent.s{$student->id}.{$cleanNational}@elmanassa.local";

        $parentUser = $this->findOrCreateParentUserForStudent($parentEmail, $student);
        $this->bindParentToStudent($parentUser, $student);

        Auth::login($parentUser, false);
        $request->session()->regenerate();
        $request->session()->put('parent_linked_student_id', $student->id);
        $request->session()->put('parent_contact_used', $parentEmail);
        $request->session()->put('parent_entered_national_id', $nationalId);

        return redirect()
            ->route('parent.dashboard', ['child_id' => $student->id])
            ->with('success', 'تم تسجيل دخول ولي الأمر بنجاح لمتابعة ' . ($student->name ?? 'الطالب') . '.');
    }

    public function quickLogin(Request $request)
    {
        $validated = $request->validate([
            'parent_contact' => ['required', 'string', 'max:190'],
            'student_identifier' => ['required', 'string', 'max:190'],
        ], [
            'parent_contact.required' => 'يرجى إدخال رقم هاتف ولي الأمر أو البريد الإلكتروني.',
            'student_identifier.required' => 'يرجى إدخال كود الطالب أو رقم هاتفه لربط الحساب.',
        ]);

        $contact = trim($validated['parent_contact']);
        $studentQuery = trim($validated['student_identifier']);

        $student = $this->findStudentByIdentifier($studentQuery);

        if (!$student) {
            return back()
                ->withInput()
                ->withErrors([
                    'student_identifier' => 'لم يتم العثور على طالب مطابق لكود أو رقم الهاتف المدخل.',
                ]);
        }

        $parentUser = $this->findOrCreateParentUser($contact, $student);
        $this->bindParentToStudent($parentUser, $student);

        Auth::login($parentUser, false);
        $request->session()->regenerate();
        $request->session()->put('parent_linked_student_id', $student->id);
        $request->session()->put('parent_contact_used', $contact);

        return redirect()
            ->route('parent.dashboard', ['child_id' => $student->id])
            ->with('success', 'تم تسجيل دخول ولي الأمر بنجاح لمتابعة ' . ($student->name ?? 'الطالب') . ' فقط.');
    }

    public function index(Request $request)
    {
        $parent = $request->user();

        $parentContact = (string) (
            $parent->phone
            ?? $parent->email
            ?? $request->session()->get('parent_contact_used')
            ?? ''
        );

        $student = $this->resolveBoundStudentForParent($parent, $request);

        if ($student) {
            $this->bindParentToStudent($parent, $student);
            $request->session()->put('parent_linked_student_id', $student->id);
        }

        $children = $student ? collect([$student]) : collect();

        $evaluations = collect();
        $submissions = collect();
        $avgPercent = 0;
        $completedCount = 0;

        if ($student && Schema::hasTable('submissions')) {
            $studentCol = Schema::hasColumn('submissions', 'student_id')
                ? 'student_id'
                : (Schema::hasColumn('submissions', 'user_id') ? 'user_id' : null);

            $query = DB::table('submissions');

            if ($studentCol) {
                $query->where('submissions.' . $studentCol, $student->id);
            } else {
                $query->whereRaw('1 = 0');
            }

            $scoreCol = collect(['score', 'grade', 'marks', 'mark', 'points'])
                ->first(fn ($col) => Schema::hasColumn('submissions', $col));

            $feedbackCol = collect(['feedback', 'notes', 'note', 'comment', 'remarks'])
                ->first(fn ($col) => Schema::hasColumn('submissions', $col));

            $hasAssignmentId = Schema::hasColumn('submissions', 'assignment_id');
            $hasCreatedAt = Schema::hasColumn('submissions', 'created_at');

            $selects = ['submissions.id'];

            $selects[] = $hasAssignmentId
                ? 'submissions.assignment_id'
                : DB::raw('NULL as assignment_id');

            $selects[] = $scoreCol
                ? DB::raw("submissions.`{$scoreCol}` as score_value")
                : DB::raw('NULL as score_value');

            $selects[] = $feedbackCol
                ? DB::raw("submissions.`{$feedbackCol}` as feedback_value")
                : DB::raw('NULL as feedback_value');

            $selects[] = $hasCreatedAt
                ? 'submissions.created_at'
                : DB::raw('NULL as created_at');

            $hasAssignmentsTable = $hasAssignmentId && Schema::hasTable('assignments');

            if ($hasAssignmentsTable) {
                $query->leftJoin('assignments', 'submissions.assignment_id', '=', 'assignments.id');

                $titleExpr = Schema::hasColumn('assignments', 'title')
                    ? 'COALESCE(assignments.title, "تقييم / مهمة")'
                    : (Schema::hasColumn('assignments', 'name')
                        ? 'COALESCE(assignments.name, "تقييم / مهمة")'
                        : '"تقييم / مهمة"');

                $maxScoreCol = collect(['max_score', 'total_marks', 'full_mark', 'points', 'score'])
                    ->first(fn ($col) => Schema::hasColumn('assignments', $col));

                $maxScoreExpr = $maxScoreCol
                    ? "COALESCE(assignments.`{$maxScoreCol}`, 20)"
                    : '20';

                $selects[] = DB::raw("{$titleExpr} as title");
                $selects[] = DB::raw("{$maxScoreExpr} as max_score");
            } else {
                $subTitleCol = collect(['title', 'assignment_title'])
                    ->first(fn ($col) => Schema::hasColumn('submissions', $col));

                $selects[] = $subTitleCol
                    ? DB::raw("COALESCE(submissions.`{$subTitleCol}`, \"تقييم / مهمة\") as title")
                    : DB::raw('"تقييم / مهمة" as title');

                $subMaxCol = Schema::hasColumn('submissions', 'max_score')
                    ? 'submissions.max_score'
                    : null;

                $selects[] = $subMaxCol
                    ? DB::raw("COALESCE({$subMaxCol}, 20) as max_score")
                    : DB::raw('20 as max_score');
            }

            $rows = $query->select($selects)->orderByDesc('submissions.id')->get();

            $totalRatio = 0;
            $gradedCount = 0;

            $evaluations = $rows->map(function ($row) use (&$totalRatio, &$gradedCount, &$completedCount) {
                $completedCount++;

                $rawScore = $row->score_value ?? null;
                $hasScore = $rawScore !== null && $rawScore !== '' && is_numeric($rawScore);
                $maxScore = max((float) ($row->max_score ?? 20), 1);
                $pct = $hasScore ? round(((float) $rawScore / $maxScore) * 100, 1) : 0;

                if ($hasScore) {
                    $totalRatio += ((float) $rawScore / $maxScore) * 100;
                    $gradedCount++;
                }

                $rating = !$hasScore ? 'قيد التقييم'
                    : ($pct >= 90 ? 'ممتاز'
                    : ($pct >= 80 ? 'جيد جداً'
                    : ($pct >= 65 ? 'جيد'
                    : ($pct >= 50 ? 'مقبول' : 'ضعيف'))));

                return [
                    'id' => $row->id,
                    'title' => $row->title ?? 'تقييم',
                    'score' => $hasScore ? $rawScore : '—',
                    'max_score' => $maxScore,
                    'percent' => $pct,
                    'rating' => $rating,
                    'feedback' => $row->feedback_value ?? null,
                    'date' => !empty($row->created_at)
                        ? Carbon::parse($row->created_at)->format('Y-m-d')
                        : '',
                ];
            })->values();

            $submissions = $rows->map(function ($row) {
                $rawScore = $row->score_value ?? null;
                $hasScore = $rawScore !== null && $rawScore !== '' && is_numeric($rawScore);
                $maxScore = max((float) ($row->max_score ?? 20), 1);

                $row->grade = $hasScore
                    ? round(((float) $rawScore / $maxScore) * 100, 1)
                    : null;

                $row->status = 'completed';
                $row->assignment = (object) ['title' => $row->title ?? 'Assignment'];

                return $row;
            });

            $avgPercent = $gradedCount > 0
                ? round($totalRatio / $gradedCount, 1)
                : 0;
        }

        $upcomingAssignments = Schema::hasTable('assignments')
            ? DB::table('assignments')->orderByDesc('id')->get()
            : collect();

        $totalAssignments = $upcomingAssignments->count();

        $overallRating = $avgPercent >= 90 ? 'ممتاز'
            : ($avgPercent >= 80 ? 'جيد جداً'
            : ($avgPercent >= 65 ? 'جيد'
            : ($avgPercent >= 50 ? 'مقبول' : ($evaluations->isNotEmpty() ? 'قيد التقييم' : '-'))));

        $attendanceRecords = collect();
        $presentCount = 0;
        $absentCount = 0;

        if ($student && Schema::hasTable('attendances')) {
            $attStudentCol = Schema::hasColumn('attendances', 'student_id')
                ? 'student_id'
                : (Schema::hasColumn('attendances', 'user_id') ? 'user_id' : null);

            $attQuery = DB::table('attendances');

            if ($attStudentCol) {
                $attQuery->where($attStudentCol, $student->id);
            } else {
                $attQuery->whereRaw('1 = 0');
            }

            if (Schema::hasColumn('attendances', 'attendance_date')) {
                $attQuery->orderByDesc('attendance_date');
            } elseif (Schema::hasColumn('attendances', 'attended_on')) {
                $attQuery->orderByDesc('attended_on');
            }

            $attRows = $attQuery->orderByDesc('id')->get();

            $attendanceRecords = $attRows->map(function ($rec) use (&$presentCount, &$absentCount) {
                $status = (string) ($rec->status ?? '');
                $statusLower = strtolower(trim($status));

                if ($status === 'حاضر' || $statusLower === 'present') {
                    $presentCount++;
                } elseif ($status === 'غائب' || $statusLower === 'absent') {
                    $absentCount++;
                }

                $sessionName = $rec->session_name
                    ?? $rec->session
                    ?? $rec->session_title
                    ?? 'محاضرة';

                $dateVal = $rec->attendance_date
                    ?? $rec->date
                    ?? $rec->attended_on
                    ?? (!empty($rec->created_at)
                        ? Carbon::parse($rec->created_at)->format('Y-m-d')
                        : '-');

                return [
                    'id' => $rec->id,
                    'session' => $sessionName,
                    'date' => $dateVal,
                    'status' => $status,
                    'note' => $rec->note ?? '-',
                ];
            })->values();
        }

        $monthlyTuition = collect();

        if (Schema::hasTable('monthly_tuition_records')) {
            $tuitionQuery = DB::table('monthly_tuition_records');
            $hasStudentIdCol = Schema::hasColumn('monthly_tuition_records', 'student_id');

            if ($student && $hasStudentIdCol) {
                $tuitionQuery->where('student_id', $student->id);
            } else {
                $tuitionQuery->whereRaw('1 = 0');
            }

            $orderCol = Schema::hasColumn('monthly_tuition_records', 'month_key')
                ? 'month_key'
                : 'id';

            $monthlyTuition = $tuitionQuery
                ->orderBy($orderCol)
                ->get()
                ->map(fn ($r) => (array) $r)
                ->values();
        }

        if ($monthlyTuition->isEmpty()) {
            $monthlyTuition = collect([
                [
                    'month_key' => '2026-10',
                    'month_label' => 'أكتوبر 2026',
                    'amount' => '300 ج.م',
                    'status' => 'paid',
                    'paid_at' => '2026-10-05',
                    'notes' => 'تم السداد',
                ],
                [
                    'month_key' => '2026-11',
                    'month_label' => 'نوفمبر 2026',
                    'amount' => '300 ج.م',
                    'status' => 'unpaid',
                    'paid_at' => null,
                    'notes' => 'لم يتم دفع مصاريف هذا الشهر بعد',
                ],
            ]);
        }

        $sessionPaid = $request->session()->get(
            'paid_tuition_months.' . ($student?->id ?? 'default'),
            []
        );

        if (!empty($sessionPaid)) {
            $monthlyTuition = $monthlyTuition->map(function ($m) use ($sessionPaid) {
                $key = $m['month_key'] ?? '';

                if ($key !== '' && isset($sessionPaid[$key])) {
                    return array_merge($m, $sessionPaid[$key]);
                }

                return $m;
            });
        }

        $parentMessages = collect();

        if (Schema::hasTable('parent_messages')) {
            $msgQuery = DB::table('parent_messages');
            $hasParentIdCol = Schema::hasColumn('parent_messages', 'parent_id');
            $hasStudentIdCol = Schema::hasColumn('parent_messages', 'student_id');

            $msgQuery->where(function ($q) use ($parent, $student, $hasParentIdCol, $hasStudentIdCol) {
                $applied = false;

                if ($parent && $hasParentIdCol) {
                    $q->where('parent_id', $parent->id);
                    $applied = true;
                }

                if ($student && $hasStudentIdCol) {
                    $applied
                        ? $q->orWhere('student_id', $student->id)
                        : $q->where('student_id', $student->id);

                    $applied = true;
                }

                if (!$applied) {
                    $q->whereRaw('1 = 0');
                }
            });

            $parentMessages = $msgQuery
                ->orderByDesc('id')
                ->get()
                ->map(fn ($m) => (array) $m)
                ->values();
        }

        return view('hub.parent-dashboard', [
            'children' => $children,
            'selectedChild' => $student,
            'student' => $student,
            'parentContact' => $parentContact,
            'evaluations' => $evaluations,
            'submissions' => $submissions,
            'upcomingAssignments' => $upcomingAssignments,
            'attendanceRecords' => $attendanceRecords,
            'presentCount' => $presentCount,
            'absentCount' => $absentCount,
            'avgPercent' => $avgPercent,
            'averageGrade' => $avgPercent,
            'totalAssignments' => $totalAssignments,
            'completedCount' => $completedCount,
            'overallRating' => $overallRating,
            'monthlyTuition' => $monthlyTuition,
            'parentMessages' => $parentMessages,
        ]);
    }

    public function payMonthlyTuition(Request $request)
    {
        $validated = $request->validate([
            'month_key' => ['required', 'string', 'max:100'],
            'month_label' => ['nullable', 'string', 'max:100'],
            'amount' => ['nullable', 'string', 'max:50'],
            'student_id' => ['nullable', 'integer'],
        ]);

        $parent = $request->user();
        $student = $this->resolveBoundStudentForParent($parent, $request);

        $studentId = $student?->id
            ?? (!empty($validated['student_id']) ? (int) $validated['student_id'] : null);

        $monthKey = trim($validated['month_key']);
        $monthLabel = trim((string) ($validated['month_label'] ?? '')) ?: $monthKey;

        $amount = $this->normalizeTuitionAmount($validated['amount'] ?? 300);

        if ($amount <= 0) {
            return back()->withErrors([
                'amount' => 'قيمة المصروفات غير صحيحة.',
            ]);
        }

        if (Schema::hasTable('monthly_tuition_records')) {
            $match = ['month_key' => $monthKey];

            if ($studentId && Schema::hasColumn('monthly_tuition_records', 'student_id')) {
                $match['student_id'] = $studentId;
            }

            $existing = DB::table('monthly_tuition_records')->where($match)->first();

            $values = [
                'month_label' => $existing->month_label ?? $monthLabel,
                'amount' => $existing->amount ?? $amount,
                'status' => 'paid',
                'paid_at' => now(),
                'notes' => 'تم السداد',
                'updated_at' => now(),
                'created_at' => $existing->created_at ?? now(),
            ];

            if ($studentId && Schema::hasColumn('monthly_tuition_records', 'student_id')) {
                $values['student_id'] = $studentId;
            }

            if (Schema::hasColumn('monthly_tuition_records', 'parent_national_id')) {
                $values['parent_national_id'] = $existing->parent_national_id
                    ?? ($parent->national_id
                        ?? $request->session()->get('parent_entered_national_id')
                        ?? ('sid-' . ($studentId ?? 0)));
            }

            DB::table('monthly_tuition_records')->updateOrInsert($match, $values);
        } else {
            $paidMonths = $request->session()->get('paid_tuition_months', []);

            $paidMonths[$studentId ?? 'default'][$monthKey] = [
                'month_key' => $monthKey,
                'month_label' => $monthLabel,
                'amount' => $amount,
                'status' => 'paid',
                'paid_at' => now()->format('Y-m-d'),
                'notes' => 'تم السداد',
            ];

            $request->session()->put('paid_tuition_months', $paidMonths);
        }

        $studentName = $student?->name ?? 'الطالب';

        $paymentMsgText = "تم دفع مصاريف شهر ({$monthLabel}) بقيمة ("
            . number_format($amount, 2)
            . " ج.م.) للطالب ({$studentName}).";

        if (Schema::hasTable('parent_messages')) {
            $msgPayload = [
                'subject' => 'إشعار دفع مصاريف: ' . $monthLabel,
                'body' => $paymentMsgText,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($parent && Schema::hasColumn('parent_messages', 'parent_id')) {
                $msgPayload['parent_id'] = $parent->id;
            }

            if (Schema::hasColumn('parent_messages', 'parent_national_id')) {
                $msgPayload['parent_national_id'] = $parent->national_id
                    ?? $request->session()->get('parent_entered_national_id')
                    ?? '';
            }

            if ($studentId && Schema::hasColumn('parent_messages', 'student_id')) {
                $msgPayload['student_id'] = $studentId;
            }

            if (Schema::hasColumn('parent_messages', 'sender_role')) {
                $msgPayload['sender_role'] = 'student_payment';
            }

            DB::table('parent_messages')->insert($msgPayload);
        }

        if (Schema::hasTable('platform_notifications')) {
            $teachers = User::where('role', 'teacher')->get();

            foreach ($teachers as $teacher) {
                DB::table('platform_notifications')->insert([
                    'user_id' => $teacher->id,
                    'title' => 'تم سداد مصاريف شهر ' . $monthLabel,
                    'message' => $paymentMsgText,
                    'read_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return back()->with(
            'success',
            "تم تأكيد دفع مصاريف شهر ({$monthLabel}) بنجاح وإرسال إشعار للمعلم."
        );
    }

    public function sendParentMessage(Request $request)
    {
        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:2000'],
            'student_id' => ['nullable', 'integer'],
        ], [
            'message.required' => 'يرجى كتابة نص الرسالة قبل الإرسال.',
        ]);

        $parent = $request->user();
        $student = $this->resolveBoundStudentForParent($parent, $request);
        $subject = trim((string) ($validated['subject'] ?? '')) ?: 'رسالة من ولي الأمر';

        if (Schema::hasTable('parent_messages')) {
            $payload = [
                'subject' => $subject,
                'body' => $validated['message'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('parent_messages', 'parent_id') && $parent) {
                $payload['parent_id'] = $parent->id;
            }

            if (Schema::hasColumn('parent_messages', 'parent_national_id')) {
                $payload['parent_national_id'] = $parent->national_id
                    ?? $request->session()->get('parent_entered_national_id')
                    ?? '';
            }

            if (Schema::hasColumn('parent_messages', 'student_id')) {
                $payload['student_id'] = $student?->id;
            }

            if (Schema::hasColumn('parent_messages', 'sender_role')) {
                $payload['sender_role'] = 'parent';
            }

            DB::table('parent_messages')->insert($payload);
        }

        if (Schema::hasTable('platform_notifications')) {
            $teachers = User::where('role', 'teacher')->get();

            foreach ($teachers as $teacher) {
                DB::table('platform_notifications')->insert([
                    'user_id' => $teacher->id,
                    'title' => 'رسالة من ولي الأمر: ' . $subject,
                    'message' => ($student?->name ? 'الطالب (' . $student->name . '): ' : '') . $validated['message'],
                    'read_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return back()->with('success', 'تم إرسال رسالتك إلى المعلم بنجاح.');
    }

    public function sendTeacherMessage(Request $request)
    {
        $validated = $request->validate([
            'parent_contact' => ['nullable', 'string', 'max:190'],
            'parent_national_id' => ['nullable', 'string', 'max:30'],
            'student_id' => ['nullable', 'integer'],
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $contact = trim((string) ($validated['parent_contact'] ?? $validated['parent_national_id'] ?? ''));

        $linkedStudent = !empty($validated['student_id'])
            ? User::where('role', 'student')->find((int) $validated['student_id'])
            : ($contact !== ''
                ? $this->findStudentByIdentifier($contact)
                : User::where('role', 'student')->first());

        $parentUser = $this->findParentByContact($contact);

        if ($parentUser && $linkedStudent) {
            $this->bindParentToStudent($parentUser, $linkedStudent);
        }

        if (Schema::hasTable('parent_messages')) {
            $payload = [
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('parent_messages', 'teacher_id')) {
                $payload['teacher_id'] = $request->user()?->id;
            }

            if (Schema::hasColumn('parent_messages', 'parent_id')) {
                $payload['parent_id'] = $parentUser?->id;
            }

            if (Schema::hasColumn('parent_messages', 'parent_national_id')) {
                $payload['parent_national_id'] = $contact;
            }

            if (Schema::hasColumn('parent_messages', 'student_id')) {
                $payload['student_id'] = $linkedStudent?->id;
            }

            DB::table('parent_messages')->insert($payload);
        }

        if ($parentUser && Schema::hasTable('platform_notifications')) {
            DB::table('platform_notifications')->insert([
                'user_id' => $parentUser->id,
                'title' => 'رسالة جديدة من المعلم: ' . $validated['subject'],
                'message' => $validated['body'],
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', 'تم إرسال الرسالة إلى حساب ولي الأمر بنجاح.');
    }

    public function upsertMonthlyTuition(Request $request)
    {
        $validated = $request->validate([
            'parent_contact' => ['nullable', 'string', 'max:190'],
            'parent_national_id' => ['nullable', 'string', 'max:30'],
            'student_id' => ['nullable', 'integer'],
            'month_label' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'string', 'max:40'],
            'status' => ['required', 'in:paid,unpaid,pending'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (!Schema::hasTable('monthly_tuition_records')) {
            return back()->withErrors([
                'month_label' => 'جدول تقارير المصاريف الشهرية غير موجود؛ نفّذ أمر الهجرة أولاً.',
            ]);
        }

        $amount = $this->normalizeTuitionAmount($validated['amount']);

        if ($amount <= 0) {
            return back()->withErrors([
                'amount' => 'قيمة المصروفات غير صحيحة.',
            ]);
        }

        $contact = trim((string) ($validated['parent_contact'] ?? $validated['parent_national_id'] ?? ''));

        $parentUser = $this->findParentByContact($contact);

        $student = !empty($validated['student_id'])
            ? User::where('role', 'student')->find((int) $validated['student_id'])
            : User::where('role', 'student')->first();

        $normalizedLabel = mb_strtolower(trim($validated['month_label']));
        $slug = Str::slug($validated['month_label'], '-');
        $monthKey = ($slug !== '' ? $slug . '-' : '') . substr(md5($normalizedLabel), 0, 8);

        $isPaid = $validated['status'] === 'paid';
        $notes = $validated['notes'] ?? ($isPaid ? 'تم السداد' : 'لم يتم دفع مصاريف هذا الشهر بعد');

        $match = ['month_key' => $monthKey];

        if (Schema::hasColumn('monthly_tuition_records', 'student_id') && $student) {
            $match['student_id'] = $student->id;
        }

        $existing = DB::table('monthly_tuition_records')->where($match)->first();

        $values = [
            'month_label' => $validated['month_label'],
            'amount' => $amount,
            'status' => $validated['status'],
            'paid_at' => $isPaid ? now() : null,
            'notes' => $notes,
            'updated_at' => now(),
            'created_at' => $existing->created_at ?? now(),
        ];

        if (Schema::hasColumn('monthly_tuition_records', 'student_id')) {
            $values['student_id'] = $student?->id;
        }

        if (Schema::hasColumn('monthly_tuition_records', 'parent_national_id')) {
            $values['parent_national_id'] = $existing->parent_national_id
                ?? ($contact !== '' ? $contact : ('sid-' . ($student?->id ?? 0)));
        }

        DB::table('monthly_tuition_records')->updateOrInsert($match, $values);

        if (!$isPaid && $parentUser && Schema::hasTable('platform_notifications')) {
            DB::table('platform_notifications')->insert([
                'user_id' => $parentUser->id,
                'title' => 'إشعار مصاريف شهر غير مدفوع: ' . $validated['month_label'],
                'message' => 'لم يتم تسجيل سداد مصاريف شهر ('
                    . $validated['month_label']
                    . ') بقيمة '
                    . number_format($amount, 2)
                    . ' ج.م.',
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', 'تم تحديث حالة دفع مصاريف الشهر بنجاح.');
    }

    private function normalizeTuitionAmount($amount): float
    {
        $amount = trim((string) $amount);

        $amount = strtr($amount, [
            '٠' => '0',
            '١' => '1',
            '٢' => '2',
            '٣' => '3',
            '٤' => '4',
            '٥' => '5',
            '٦' => '6',
            '٧' => '7',
            '٨' => '8',
            '٩' => '9',
            '۰' => '0',
            '۱' => '1',
            '۲' => '2',
            '۳' => '3',
            '۴' => '4',
            '۵' => '5',
            '۶' => '6',
            '۷' => '7',
            '۸' => '8',
            '۹' => '9',
        ]);

        $amount = str_replace(',', '', $amount);
        $amount = preg_replace('/[^0-9.]/', '', $amount);

        return is_numeric($amount)
            ? round((float) $amount, 2)
            : 0.0;
    }

    private function normalizeNationalId(string $nationalId): string
    {
        $nationalId = trim($nationalId);

        $nationalId = strtr($nationalId, [
            '٠' => '0',
            '١' => '1',
            '٢' => '2',
            '٣' => '3',
            '٤' => '4',
            '٥' => '5',
            '٦' => '6',
            '٧' => '7',
            '٨' => '8',
            '٩' => '9',

            '۰' => '0',
            '۱' => '1',
            '۲' => '2',
            '۳' => '3',
            '۴' => '4',
            '۵' => '5',
            '۶' => '6',
            '۷' => '7',
            '۸' => '8',
            '۹' => '9',
        ]);

        return preg_replace('/\D+/', '', $nationalId) ?? '';
    }

    private function resolveStudentForNationalId(string $nationalId): ?User
    {
        if (!Schema::hasColumn('users', 'national_id')) {
            return null;
        }

        $nationalId = $this->normalizeNationalId($nationalId);

        if (strlen($nationalId) !== 14) {
            return null;
        }

        return User::query()
            ->where('role', 'student')
            ->where('national_id', $nationalId)
            ->first();
    }

    private function rememberNationalIdStudent(string $nationalId, int $studentId): void
    {
        $map = Cache::get('parent_national_id_student_map', []);
        $map[$nationalId] = $studentId;

        Cache::forever('parent_national_id_student_map', $map);
    }

    private function findStudentByIdentifier(string $identifier): ?User
    {
        $query = User::where('role', 'student');

        if (ctype_digit($identifier)) {
            if (Schema::hasColumn('users', 'national_id')) {
                $byNationalId = (clone $query)
                    ->where('national_id', $identifier)
                    ->first();

                if ($byNationalId) {
                    return $byNationalId;
                }
            }

            $byId = (clone $query)->where('id', (int) $identifier)->first();

            if ($byId) {
                return $byId;
            }
        }

        $byEmail = (clone $query)->where('email', $identifier)->first();

        if ($byEmail) {
            return $byEmail;
        }

        if (Schema::hasColumn('users', 'phone')) {
            $byPhone = (clone $query)->where('phone', $identifier)->first();

            if ($byPhone) {
                return $byPhone;
            }
        }

        if (Schema::hasColumn('users', 'student_code')) {
            $byCode = (clone $query)->where('student_code', $identifier)->first();

            if ($byCode) {
                return $byCode;
            }
        }

        return (clone $query)
            ->where('name', 'like', '%' . $identifier . '%')
            ->first();
    }

    private function findParentByContact(string $contact): ?User
    {
        if ($contact === '') {
            return null;
        }

        $cleanPhone = preg_replace('/\D+/', '', $contact);

        $candidateEmail = filter_var($contact, FILTER_VALIDATE_EMAIL)
            ? strtolower($contact)
            : ($cleanPhone !== '' ? 'parent_' . $cleanPhone . '@elmanassa.local' : null);

        $query = User::where('role', 'parent');

        $byEmail = (clone $query)->where(function ($q) use ($contact, $candidateEmail) {
            $q->where('email', $contact)
                ->orWhere('email', strtolower($contact));

            if ($candidateEmail) {
                $q->orWhere('email', $candidateEmail);
            }
        })->first();

        if ($byEmail) {
            return $byEmail;
        }

        if (Schema::hasColumn('users', 'phone')) {
            return (clone $query)->where('phone', $contact)->first();
        }

        return null;
    }

    private function findOrCreateParentUserForStudent(string $preferredEmail, User $student): User
    {
        $existing = User::where('email', $preferredEmail)->first();

        if ($existing) {
            return $existing;
        }

        $payload = [
            'name' => 'ولي أمر ' . ($student->name ?? 'طالب'),
            'email' => $preferredEmail,
            'password' => Hash::make(Str::random(24)),
            'role' => 'parent',
        ];

        if (Schema::hasColumn('users', 'is_approved')) {
            $payload['is_approved'] = true;
        }

        return User::create($payload);
    }

    private function findOrCreateParentUser(string $contact, User $student): User
    {
        $existing = $this->findParentByContact($contact);

        if ($existing) {
            return $existing;
        }

        $clean = preg_replace('/[^A-Za-z0-9]/', '', $contact) ?: uniqid();

        $email = filter_var($contact, FILTER_VALIDATE_EMAIL)
            ? strtolower($contact)
            : "parent.{$clean}@elmanassa.local";

        return $this->findOrCreateParentUserForStudent($email, $student);
    }

    private function bindParentToStudent(User $parent, User $student): void
    {
        $dirty = false;

        if (Schema::hasColumn('users', 'student_national_id') && !empty($student->national_id)) {
            if ($parent->student_national_id !== $student->national_id) {
                $parent->student_national_id = $student->national_id;
                $dirty = true;
            }
        }

        if (Schema::hasColumn('users', 'child_id') && (int) ($parent->child_id ?? 0) !== (int) $student->id) {
            $parent->child_id = $student->id;
            $dirty = true;
        }

        if ($dirty) {
            $parent->save();
        }
    }

    private function resolveBoundStudentForParent(?User $parent, Request $request): ?User
    {
        if (!$parent) {
            return null;
        }

        if (Schema::hasColumn('users', 'child_id') && !empty($parent->child_id)) {
            $child = User::where('role', 'student')->find((int) $parent->child_id);

            if ($child) {
                return $child;
            }
        }

        if (Schema::hasColumn('users', 'student_national_id') && !empty($parent->student_national_id)) {
            $child = $this->findStudentByIdentifier((string) $parent->student_national_id);

            if ($child) {
                return $child;
            }
        }

        $sessionChildId = (int) $request->session()->get('parent_linked_student_id', 0);

        if ($sessionChildId > 0) {
            return User::where('role', 'student')->find($sessionChildId);
        }

        return null;
    }
}
