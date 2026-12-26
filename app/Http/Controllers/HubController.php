<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Submission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HubController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();

        if (($user->role ?? null) === 'teacher') {
            return view('hub.teacher-dashboard', $this->buildTeacherPortalData($user->id));
        }

        if (($user->role ?? null) === 'parent') {
            $data = $this->buildStudentPortalData($user->id);
            return view('hub.parent-dashboard', $data);
        }

        $this->ensureStudent();

        if ($redirect = $this->ensureStudentMatchesSelectedStage($user)) {
            return $redirect;
        }

        $data = $this->buildStudentPortalData($user->id);

        return view('hub.student-dashboard', $data);
    }

    public function studentLessons()
    {
        $this->ensureStudent();

        $user = auth()->user();

        if ($redirect = $this->ensureStudentMatchesSelectedStage($user)) {
            return $redirect;
        }

        $data = $this->buildStudentPortalData($user->id);

        return view('hub.student-lessons', $data);
    }

    public function studentAssignments()
    {
        $this->ensureStudent();

        $user = auth()->user();

        if ($redirect = $this->ensureStudentMatchesSelectedStage($user)) {
            return $redirect;
        }

        $data = $this->buildStudentPortalData($user->id);

        return view('hub.student-assignments', $data);
    }

    public function studentGrades()
    {
        $this->ensureStudent();

        $user = auth()->user();

        if ($redirect = $this->ensureStudentMatchesSelectedStage($user)) {
            return $redirect;
        }

        $data = $this->buildStudentPortalData($user->id);

        return view('hub.student-grades', $data);
    }

    public function submitAssignmentPdf(Request $request, $assignment)
    {
        $this->ensureStudent();

        $request->validate([
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'pdf_file.required' => 'يرجى اختيار ملف PDF قبل التسليم.',
            'pdf_file.mimes' => 'يُسمح برفع ملفات بصيغة PDF فقط.',
            'pdf_file.max' => 'الحد الأقصى لحجم ملف الـ PDF هو 10 ميجابايت.',
        ]);

        $assignmentObj = (is_numeric($assignment) && Schema::hasTable('assignments'))
            ? Assignment::find((int) $assignment)
            : null;

        abort_unless($assignmentObj, 404, 'التاسك غير موجود.');

        $student = auth()->user();

        $studentStage = $this->normalizeStage($student->educational_stage ?? '');
        $assignmentStage = $this->normalizeStage($assignmentObj->educational_stage ?? '');

        abort_unless(
            $assignmentStage === '' || $studentStage === $assignmentStage,
            403,
            'هذا التاسك غير مخصص لمرحلتك التعليمية.'
        );

        $sessionTitle = $assignmentObj->title;
        $maxScore = (float) ($assignmentObj->max_score ?? 20);

        if ($maxScore <= 0) {
            $maxScore = 20;
        }

        $path = null;

        try {
            DB::transaction(function () use (
                $request,
                $student,
                $assignmentObj,
                $sessionTitle,
                $maxScore,
                &$path
            ) {
                $path = $request->file('pdf_file')->store('submissions/pdfs', 'public');

                if (!$path) {
                    throw new \RuntimeException('Unable to store submission PDF.');
                }

                $payload = [
                    'student_id' => $student->id,
                    'assignment_id' => $assignmentObj->id,
                    'file_path' => $path,
                    'submitted_at' => now(),
                    'title' => $sessionTitle,
                    'max_score' => $maxScore,
                    'notes' => $request->input('notes'),
                    'status' => $this->resolveSafeSubmissionStatus(),
                ];

                Submission::create($payload);
            });
        } catch (\Throwable $e) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'pdf_file' => 'فشل حفظ ملف التسليم. حاول مرة أخرى.',
                ]);
        }

        $userId = (int) $student->id;

        if (Schema::hasTable('attendances')) {
            $today = now()->toDateString();

            $match = [
                'student_id' => $userId,
                'session_name' => $sessionTitle,
                'attendance_date' => $today,
            ];

            DB::table('attendances')->updateOrInsert(
                $match,
                [
                    'status' => 'حاضر',
                    'note' => 'تم تسجيل الحضور تلقائياً عند تسليم التاسك',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $studentName = $student->name ?? 'طالب';

        $this->notifyTeachers(
            'تسليم تاسك جديد (PDF)',
            'قام الطالب ' . $studentName . ' بتسليم ملف PDF لتاسك (' . $sessionTitle . ') وتم تسجيل حضوره.',
            'submission',
            route('dashboard')
        );

        foreach ($this->resolveLinkedParentIds($userId) as $parentId) {
            $this->pushNotification(
                $parentId,
                'تسليم تاسك وتسجيل حضور',
                'قام الطالب ' . $studentName . ' بتسليم تاسك (' . $sessionTitle . ') وتم تسجيل حضوره تلقائياً.',
                'attendance',
                route('dashboard')
            );
        }

        return back()->with(
            'success',
            'تم تسليم التاسك كملف PDF بنجاح وتم تسجيل حضورك تلقائياً.'
        );
    }

    public function submitImprovementTaskPdf(Request $request, $taskId)
    {
        $this->ensureStudent();

        $request->validate([
            'improvement_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'reflection' => ['nullable', 'string', 'max:1000'],
        ], [
            'improvement_pdf.required' => 'يرجى إرفاق ملف PDF الخاص بتاسك التحسين.',
            'improvement_pdf.mimes' => 'يجب أن يكون ملف التحسين بصيغة PDF فقط.',
            'improvement_pdf.max' => 'الحد الأقصى لحجم الملف 10 ميجابايت.',
        ]);

        $path = $request->file('improvement_pdf')->store('submissions/improvement-pdfs', 'public');

        $userId = (int) auth()->id();

        $stored = session()->get("improvement_submissions_{$userId}", []);

        $stored[$taskId] = [
            'file_path' => $path,
            'file_name' => $request->file('improvement_pdf')->getClientOriginalName(),
            'reflection' => $request->input('reflection'),
            'submitted_at' => now()->format('Y-m-d H:i'),
        ];

        session()->put("improvement_submissions_{$userId}", $stored);

        $studentName = auth()->user()->name ?? 'طالب';

        $this->notifyTeachers(
            'تسليم تاسك تحسين مستوى (PDF)',
            'قام الطالب ' . $studentName . ' بتسليم تاسك التحسين (' . $taskId . ') بصيغة PDF.',
            'improvement',
            route('dashboard')
        );

        return back()->with(
            'success',
            'تم تسليم تاسك التحسين بنجاح.'
        );
    }

    public function viewSubmissionPdf($submissionId)
    {
        abort_unless(Schema::hasTable('submissions'), 404);

        $submission = Submission::findOrFail($submissionId);
        $user = auth()->user();

        $isOwner = (($user->role ?? null) === 'student')
            && ((int) $submission->student_id === (int) $user->id);

        $isStaff = in_array($user->role ?? null, ['teacher', 'admin'], true);

        abort_unless($isOwner || $isStaff, 403, 'غير مسموح لك بعرض هذا الملف.');

        $relativePath = ltrim((string) ($submission->file_path ?? ''), '/');

        if (str_starts_with($relativePath, 'public/')) {
            $relativePath = substr($relativePath, 7);
        }

        $fullPath = storage_path('app/public/' . $relativePath);

        abort_unless(
            $relativePath !== '' && file_exists($fullPath),
            404,
            'ملف الـ PDF غير موجود على السيرفر.'
        );

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="submission-' . $submission->id . '.pdf"',
        ]);
    }

    public function storeTeacherLesson(Request $request)
    {
        $this->ensureTeacher();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'educational_stage' => ['required', 'string', 'max:50'],
            'video_file' => [
                'required',
                'file',
                'mimetypes:video/mp4,video/webm,video/quicktime,video/x-msvideo,video/x-matroska',
                'max:204800',
            ],
            'duration' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'عنوان الفيديو مطلوب.',
            'educational_stage.required' => 'يرجى تحديد المرحلة التعليمية.',
            'video_file.required' => 'يرجى اختيار ملف الفيديو.',
            'video_file.mimetypes' => 'صيغة الفيديو غير مدعومة.',
            'video_file.max' => 'الحد الأقصى لحجم الفيديو 200 ميجابايت.',
        ]);

        $teacherId = (int) auth()->id();
        $stage = $this->normalizeStage($validated['educational_stage']);

        $courseName = trim($validated['course_name'] ?? '');

        if ($courseName === '') {
            $courseName = 'الدورة التعليمية الرئيسية';
        }

        $durationValue = trim((string) ($validated['duration'] ?? ''));
        $duration = 0;

        if ($durationValue !== '' && preg_match('/\d+/', $durationValue, $matches)) {
            $duration = (int) $matches[0];
        }

        $storedPath = null;

        try {
            $lesson = DB::transaction(function () use (
                $validated,
                $teacherId,
                $stage,
                $courseName,
                $duration,
                $request,
                &$storedPath
            ) {
                $course = Course::where('teacher_id', $teacherId)
                    ->where('title', $courseName)
                    ->where('level', $stage)
                    ->first();

                if (!$course) {
                    $course = Course::create([
                        'teacher_id' => $teacherId,
                        'title' => $courseName,
                        'slug' => Str::slug($courseName) . '-' . $teacherId . '-' . Str::random(8),
                        'description' => 'دورة تعليمية للمرحلة ' . $stage,
                        'price' => 0,
                        'level' => $stage,
                        'status' => 'published',
                    ]);
                }

                $storedPath = $request->file('video_file')
                    ->store('lessons/videos', 'public');

                if (!$storedPath) {
                    throw new \RuntimeException('Video file could not be stored.');
                }

                $lesson = new Lesson();

                $lesson->course_id = $course->id;
                $lesson->title = $validated['title'];
                $lesson->educational_stage = $stage;
                $lesson->file_path = $storedPath;
                $lesson->duration = $duration;
                $lesson->description = $validated['description'] ?? '';
                $lesson->is_free = true;
                $lesson->is_published = true;

                $lesson->sort_order = ((int) Lesson::where(
                    'course_id',
                    $course->id
                )->max('sort_order')) + 1;

                $lesson->save();

                return $lesson;
            });

            $uploadedMap = session()->get('uploaded_lesson_videos', []);

            $uploadedMap[(string) $lesson->id] = $storedPath;

            session()->put('uploaded_lesson_videos', $uploadedMap);
        } catch (\Throwable $e) {
            if ($storedPath && Storage::disk('public')->exists($storedPath)) {
                Storage::disk('public')->delete($storedPath);
            }

            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'video_file' => 'فشل حفظ الفيديو في قاعدة البيانات. راجع سجل الأخطاء لمعرفة السبب.',
                ]);
        }

        $this->notifyApprovedStudents(
            'فيديو شرح جديد متاح الآن',
            'أضاف المعلم درساً جديداً بعنوان: ' . $validated['title'] . '.',
            'lesson',
            route('student.lessons'),
            $stage
        );

        return back()->with(
            'success',
            'تم رفع الفيديو وحفظ الدرس وربطه بالدورة والمرحلة التعليمية بنجاح.'
        );
    }

    public function updateTeacherLesson(Request $request, $lessonId)
    {
        $this->ensureTeacher();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'educational_stage' => ['nullable', 'string', 'max:50'],
            'duration' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'video_file' => [
                'nullable',
                'file',
                'mimetypes:video/mp4,video/webm,video/quicktime,video/x-msvideo,video/x-matroska',
                'max:204800',
            ],
        ], [
            'title.required' => 'عنوان الفيديو مطلوب.',
            'video_file.mimetypes' => 'صيغة الفيديو غير مدعومة.',
            'video_file.max' => 'الحد الأقصى لحجم الفيديو 200 ميجابايت.',
        ]);

        if (Schema::hasTable('lessons')) {
            $lesson = Lesson::findOrFail($lessonId);

            $lesson->title = $validated['title'];

            if (Schema::hasColumn('lessons', 'educational_stage')) {
                $stageVal = trim((string) ($validated['educational_stage'] ?? ''));

                if ($stageVal !== '') {
                    $lesson->educational_stage = $this->normalizeStage($stageVal);
                }
            }

            if (Schema::hasColumn('lessons', 'duration')) {
                $durationValue = trim((string) ($validated['duration'] ?? ''));

                if ($durationValue !== '' && preg_match('/\d+/', $durationValue, $matches)) {
                    $lesson->duration = (int) $matches[0];
                }
            }

            if (Schema::hasColumn('lessons', 'description')) {
                $lesson->description = $validated['description'] ?? '';
            }

            if ($request->hasFile('video_file')) {
                $uploadedMap = session()->get('uploaded_lesson_videos', []);

                $oldPath = data_get($lesson, 'video_path')
                    ?: data_get($lesson, 'file_path')
                    ?: ($uploadedMap[(string) $lesson->id] ?? null);

                $newPath = $request->file('video_file')
                    ->store('lessons/videos', 'public');

                if (!$newPath) {
                    throw new \RuntimeException('Video file could not be stored.');
                }

                if (Schema::hasColumn('lessons', 'video_path')) {
                    $lesson->video_path = $newPath;
                } elseif (Schema::hasColumn('lessons', 'file_path')) {
                    $lesson->file_path = $newPath;
                } elseif (Schema::hasColumn('lessons', 'video_url')) {
                    $lesson->video_url = '/storage/' . $newPath;
                }

                $lesson->save();

                if (!empty($oldPath)) {
                    $oldClean = ltrim(
                        str_replace(['public/', 'storage/'], '', (string) $oldPath),
                        '/'
                    );

                    if (
                        $oldClean !== ''
                        && $oldClean !== $newPath
                        && Storage::disk('public')->exists($oldClean)
                    ) {
                        Storage::disk('public')->delete($oldClean);
                    }
                }

                $uploadedMap[(string) $lesson->id] = $newPath;

                session()->put('uploaded_lesson_videos', $uploadedMap);
            } else {
                $lesson->save();
            }
        }

        return back()->with('success', 'تم تحديث بيانات الفيديو بنجاح.');
    }

    public function deleteTeacherLesson($lessonId)
    {
        $this->ensureTeacher();

        if (Schema::hasTable('lessons')) {
            $lesson = Lesson::findOrFail($lessonId);

            $uploadedMap = session()->get('uploaded_lesson_videos', []);
            $key = (string) $lesson->id;

            $oldPath = data_get($lesson, 'video_path')
                ?: data_get($lesson, 'file_path')
                ?: ($uploadedMap[$key] ?? null);

            if (!empty($oldPath)) {
                $clean = ltrim(
                    str_replace(['public/', 'storage/'], '', (string) $oldPath),
                    '/'
                );

                if ($clean !== '' && Storage::disk('public')->exists($clean)) {
                    Storage::disk('public')->delete($clean);
                }
            }

            unset($uploadedMap[$key]);

            session()->put('uploaded_lesson_videos', $uploadedMap);

            $lesson->delete();
        }

        return back()->with('success', 'تم حذف الفيديو والدرس بنجاح.');
    }

    public function markLessonWatched(Request $request, $lessonId)
    {
        $this->ensureStudent();

        $studentId = (int) auth()->id();
        $key = (string) $lessonId;
        $nowStr = now()->format('Y-m-d H:i');

        if (Schema::hasTable('lesson_views')) {
            DB::table('lesson_views')->updateOrInsert(
                [
                    'student_id' => $studentId,
                    'lesson_id' => $key,
                ],
                [
                    'watched_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $sessionViews = session()->get("watched_lessons_{$studentId}", []);

        $sessionViews[$key] = $nowStr;

        session()->put("watched_lessons_{$studentId}", $sessionViews);

        if ($request->expectsJson()) {
            return response()->json([
                'watched' => true,
                'watched_at' => $nowStr,
            ]);
        }

        return back()->with('success', 'تم تسجيل أنك شاهدت الفيديو بنجاح.');
    }

    public function storeTeacherAssignment(Request $request)
    {
        $this->ensureTeacher();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'educational_stage' => ['nullable', 'string', 'max:50'],
            'due_date' => ['nullable', 'date'],
            'max_score' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'description' => ['nullable', 'string', 'max:1500'],
        ], [
            'title.required' => 'عنوان التاسك مطلوب.',
        ]);

        $stageValue = trim((string) ($validated['educational_stage'] ?? ''));

        if ($stageValue === '') {
            $stageValue = trim(
                (string) (
                    session('teacher_active_stage')
                    ?: (auth()->user()->educational_stage ?? '')
                )
            );
        }

        $normalizedStage = $stageValue !== ''
            ? $this->normalizeStage($stageValue)
            : '';

        if (Schema::hasTable('assignments')) {
            $payload = [];

            if (Schema::hasColumn('assignments', 'teacher_id')) {
                $payload['teacher_id'] = auth()->id();
            }

            if (Schema::hasColumn('assignments', 'title')) {
                $payload['title'] = $validated['title'];
            }

            if (Schema::hasColumn('assignments', 'course_name')) {
                $payload['course_name'] = $validated['course_name']
                    ?: 'الدورة التعليمية الرئيسية';
            }

            if (Schema::hasColumn('assignments', 'educational_stage')) {
                $payload['educational_stage'] = $normalizedStage !== ''
                    ? $normalizedStage
                    : null;
            }

            if (Schema::hasColumn('assignments', 'description')) {
                $payload['description'] = $validated['description'] ?? null;
            }

            if (Schema::hasColumn('assignments', 'due_date')) {
                $payload['due_date'] = $validated['due_date'] ?? null;
            }

            if (Schema::hasColumn('assignments', 'max_score')) {
                $payload['max_score'] = $validated['max_score'] ?? 20;
            }

            $assignment = new Assignment();

            foreach ($payload as $column => $value) {
                $assignment->setAttribute($column, $value);
            }

            $assignment->save();
        }

        $this->notifyApprovedStudents(
            'تاسك جديد مطلوب تسليمه (PDF)',
            'تم إضافة تاسك جديد بعنوان: ' . $validated['title'] . '.',
            'assignment',
            route('student.assignments'),
            $normalizedStage !== '' ? $normalizedStage : null
        );

        return back()->with(
            'success',
            'تم إضافة التاسك للطلاب بنجاح وأصبح متاحاً للتسليم في لوحة الطالب.'
        );
    }

    public function syncAttendanceFromTask($assignmentId)
    {
        $this->ensureTeacher();

        $assignment = Schema::hasTable('assignments')
            ? Assignment::find($assignmentId)
            : null;

        abort_unless($assignment, 404, 'التاسك غير موجود.');

        $sessionName = $assignment->title;
        $today = now()->toDateString();

        $studentsQuery = User::where('role', 'student');

        $assignmentStage = $this->normalizeStage($assignment->educational_stage ?? '');

        if ($assignmentStage !== '' && Schema::hasColumn('users', 'educational_stage')) {
            $students = $studentsQuery->get()->filter(function ($student) use ($assignmentStage) {
                return $this->normalizeStage($student->educational_stage ?? '') === $assignmentStage;
            });
        } else {
            $students = $studentsQuery->get();
        }

        $submittedIds = Schema::hasTable('submissions')
            ? DB::table('submissions')
                ->where('assignment_id', $assignmentId)
                ->pluck('student_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        foreach ($students as $student) {
            $isPresent = in_array((int) $student->id, $submittedIds, true);

            $status = $isPresent ? 'حاضر' : 'غائب';

            $match = [
                'student_id' => $student->id,
                'session_name' => $sessionName,
                'attendance_date' => $today,
            ];

            $values = [
                'status' => $status,
                'note' => $isPresent
                    ? 'تم التسجيل تلقائياً لتسليم التاسك'
                    : 'لم يتم تسليم التاسك',
                'teacher_id' => auth()->id(),
                'updated_at' => now(),
            ];

            DB::table('attendances')->updateOrInsert(
                $match,
                array_filter($values, function ($value, $key) {
                    return Schema::hasColumn('attendances', $key);
                }, ARRAY_FILTER_USE_BOTH) + [
                    'created_at' => now(),
                ]
            );
        }

        return back()->with(
            'success',
            'تمت مزامنة الحضور والغياب لتاسك (' . $sessionName . ') بناءً على التسليم.'
        );
    }

    public function storeTeacherAttendance(Request $request)
    {
        $this->ensureTeacher();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'session_name' => ['required', 'string', 'max:255'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', 'in:حاضر,متأخر,غائب'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'student_id.required' => 'يرجى اختيار الطالب.',
            'session_name.required' => 'اسم المحاضرة أو الحصة مطلوب.',
            'attendance_date.required' => 'تاريخ الحضور مطلوب.',
            'status.required' => 'يرجى تحديد حالة الحضور أو الغياب.',
        ]);

        $student = User::where('role', 'student')
            ->findOrFail($validated['student_id']);
}

    public function markAllHubNotificationsRead(Request $request)
    {
        if (!Schema::hasTable('platform_notifications')) {
            return $request->expectsJson()
                ? response()->json(['ok' => false], 404)
                : back();
        }

        $query = DB::table('platform_notifications');

        if (Schema::hasColumn('platform_notifications', 'read_at')) {
            $query->whereNull('read_at');
        }

        if (Schema::hasColumn('platform_notifications', 'user_id') && auth()->check()) {
            $userId = (int) auth()->id();
            $query->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhereNull('user_id');
            });
        }

        $update = [];

        if (Schema::hasColumn('platform_notifications', 'read_at')) {
            $update['read_at'] = now();
        }

        if (Schema::hasColumn('platform_notifications', 'updated_at')) {
            $update['updated_at'] = now();
        }

        $affected = !empty($update) ? $query->update($update) : 0;

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'updated' => $affected]);
        }

        return back()->with('success', 'تم تحديد جميع الإشعارات كمقروءة.');
    }

    protected function buildTeacherPortalData(int $teacherId): array
    {
        $activeStageRaw = trim((string) (
            request()->query('stage', request()->query('educational_stage', session('teacher_active_stage', '')))
        ));
        if ($activeStageRaw !== '' && strtolower($activeStageRaw) !== 'all') {
            session(['teacher_active_stage' => $this->normalizeStage($activeStageRaw)]);
        } elseif (strtolower($activeStageRaw) === 'all') {
            session()->forget('teacher_active_stage');
            $activeStageRaw = '';
        }
        $activeStage = $activeStageRaw !== '' ? $this->normalizeStage($activeStageRaw) : '';

        $students = Schema::hasTable('users')
            ? User::where('role', 'student')->orderByDesc('id')->get()
            : collect();

        if ($activeStage !== '' && Schema::hasColumn('users', 'educational_stage')) {
            $students = $students->filter(function ($s) use ($activeStage) {
                return $this->normalizeStage((string) ($s->educational_stage ?? '')) === $activeStage;
            })->values();
        }

        $lessons = Schema::hasTable('lessons')
            ? Lesson::orderByDesc('id')->get()
            : collect();

        $assignments = Schema::hasTable('assignments')
            ? Assignment::orderByDesc('id')->get()
            : collect();

        $submissions = Schema::hasTable('submissions')
            ? Submission::with(['student', 'assignment'])->orderByDesc('id')->get()
            : collect();

        $attendances = Schema::hasTable('attendances')
            ? DB::table('attendances')->orderByDesc('id')->limit(50)->get()
            : collect();

        $paymentProofs = Schema::hasTable('payment_proofs')
            ? DB::table('payment_proofs')->orderByDesc('id')->get()
            : collect();

        $topbarNotifications = Schema::hasTable('platform_notifications')
            ? DB::table('platform_notifications')
                ->where('user_id', $teacherId)
                ->orderByDesc('id')
                ->limit(20)
                ->get()
            : collect(session()->get("hub_notifications_{$teacherId}", []));

        $unreadNotificationsCount = $topbarNotifications
            ->filter(fn ($n) => empty(data_get($n, 'read_at')))
            ->count();

        $isPendingStudent = static function ($s): bool {
            $status = strtolower(trim((string) ($s->approval_status ?? '')));
            if ($status !== '') {
                return in_array($status, ['pending', 'waiting', 'unapproved'], true);
            }
            if (isset($s->is_approved)) {
                return !(bool) $s->is_approved;
            }
            return false;
        };

        $pendingStudents = $students->filter($isPendingStudent)->values();
        $pendingStudentsCount = $pendingStudents->count();
        $approvedStudentsCount = $students->count() - $pendingStudentsCount;

        return [
            'students' => $students,
            'pendingStudents' => $pendingStudents,
            'approvedStudentsCount' => $approvedStudentsCount,
            'pendingStudentsCount' => $pendingStudentsCount,
            'lessons' => $lessons,
            'assignments' => $assignments,
            'submissions' => $submissions,
            'attendances' => $attendances,
            'paymentProofs' => $paymentProofs,
            'topbarNotifications' => $topbarNotifications,
            'unreadNotificationsCount' => $unreadNotificationsCount,
        ];
    }

    protected function ensureStudent(): void
    {
        abort_unless((auth()->user()->role ?? null) === 'student', 403);
    }
    protected function ensureTeacher(): void
    {
        abort_unless(
            in_array(auth()->user()->role ?? null, ['teacher', 'admin'], true),
            403
        );
    }
    protected function ensureStudentMatchesSelectedStage($user)
    {
        return null;
    }

    protected function buildStudentPortalData(int $studentId): array
    {
        $student = User::find($studentId);
        $stage = trim((string) ($student->educational_stage ?? ''));

        $lessons = Schema::hasTable('lessons')
            ? Lesson::orderByDesc('id')->get()
            : collect();

        if ($stage !== '' && Schema::hasColumn('lessons', 'educational_stage')) {
            $lessons = $lessons->filter(function ($lesson) use ($stage) {
                $lessonStage = trim((string) ($lesson->educational_stage ?? ''));
                return $lessonStage === '' || $lessonStage === $stage;
            })->values();
        }

        $assignments = Schema::hasTable('assignments')
            ? Assignment::orderByDesc('id')->get()
            : collect();

        if ($stage !== '' && Schema::hasColumn('assignments', 'educational_stage')) {
            $assignments = $assignments->filter(function ($assignment) use ($stage) {
                $assignmentStage = trim((string) ($assignment->educational_stage ?? ''));
                return $assignmentStage === '' || $assignmentStage === $stage;
            })->values();
        }

        $submissions = Schema::hasTable('submissions')
            ? Submission::where('student_id', $studentId)->orderByDesc('id')->get()
            : collect();

        $attendanceRecords = Schema::hasTable('attendances')
            ? DB::table('attendances')->where('student_id', $studentId)->orderByDesc('id')->get()
            : collect();

        $paymentProofs = Schema::hasTable('payment_proofs')
            ? DB::table('payment_proofs')->where('student_id', $studentId)->orderByDesc('id')->get()
            : collect();

        $watchedMap = session()->get("watched_lessons_{$studentId}", []);

        if (Schema::hasTable('lesson_views')) {
            foreach (DB::table('lesson_views')->where('student_id', $studentId)->get() as $row) {
                $watchedMap[(string) $row->lesson_id] = (string) $row->watched_at;
            }
        }

        $videos = $lessons->map(function ($lesson) use ($watchedMap) {
            $id = (string) $lesson->id;
            $rawPath = data_get($lesson, 'video_path')
                ?: data_get($lesson, 'file_path')
                ?: data_get($lesson, 'video_url');

            $videoUrl = null;
            if (!empty($rawPath)) {
                $clean = ltrim(str_replace(['public/', 'storage/'], '', (string) $rawPath), '/');
                $videoUrl = str_starts_with((string) $rawPath, 'http')
                    ? $rawPath
                    : Storage::url($clean);
            }

            $watchedAt = $watchedMap[$id] ?? null;

            return [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'course_name' => $lesson->course_name ?? 'الدورة التعليمية الرئيسية',
                'duration' => $lesson->duration ?? '',
                'description' => $lesson->description ?? '',
                'video_url' => $videoUrl,
                'is_watched' => !empty($watchedAt),
                'watched_at' => $watchedAt,
            ];
        });

        $evaluations = $submissions->map(function ($sub) {
            $score = $sub->score ?? $sub->grade ?? null;
            $maxScore = (float) ($sub->max_score ?? 20);
            $isGraded = $score !== null && $score !== '';
            $pct = ($isGraded && $maxScore > 0) ? (((float) $score / $maxScore) * 100) : null;

            $rating = 'قيد التقييم';
            if ($pct !== null) {
                $rating = match (true) {
                    $pct >= 90 => 'ممتاز',
                    $pct >= 80 => 'جيد جداً',
                    $pct >= 65 => 'جيد',
                    $pct >= 50 => 'مقبول',
                    default => 'ضعيف',
                };
            }

            return [
                'title' => $sub->title ?? ('تاسك #' . ($sub->assignment_id ?? $sub->id)),
                'date' => $sub->submitted_at ? Carbon::parse($sub->submitted_at)->format('Y-m-d') : '',
                'feedback' => $sub->feedback ?? $sub->notes ?? '-',
                'related_to' => 'الدورة التعليمية الرئيسية',
                'score' => $isGraded ? $score : '—',
                'max_score' => $maxScore,
                'rating' => $rating,
                'is_graded' => $isGraded,
                'percent' => $pct,
            ];
        });

        $gradedItems = $evaluations->filter(fn ($e) => $e['is_graded'] && $e['percent'] !== null);
        $avgPercent = $gradedItems->isNotEmpty() ? round($gradedItems->avg('percent'), 1) : 0;

        $overallRating = $gradedItems->isEmpty()
            ? 'لا يوجد تقييم بعد'
            : match (true) {
                $avgPercent >= 90 => 'ممتاز',
                $avgPercent >= 80 => 'جيد جداً',
                $avgPercent >= 65 => 'جيد',
                $avgPercent >= 50 => 'مقبول',
                default => 'ضعيف',
            };

        $presentCount = $attendanceRecords->filter(
            fn ($r) => in_array(strtolower(trim((string) ($r->status ?? ''))), ['حاضر', 'present'], true)
        )->count();

        $absentCount = $attendanceRecords->filter(
            fn ($r) => in_array(strtolower(trim((string) ($r->status ?? ''))), ['غائب', 'absent'], true)
        )->count();

        return [
            'lessons' => $lessons,
            'videos' => $videos,
            'assignments' => $assignments,
            'submissions' => $submissions,
            'evaluations' => $evaluations,
            'attendanceRecords' => $attendanceRecords,
            'studentPaymentProofs' => $paymentProofs,
            'improvementTasks' => [],
            'improvementSubmissions' => session()->get("improvement_submissions_{$studentId}", []),
            'watchedLessonsCount' => $videos->where('is_watched', true)->count(),
            'completedSubmissionsCount' => $submissions->count(),
            'avgPercent' => $avgPercent,
            'overallRating' => $overallRating,
            'presentCount' => $presentCount,
            'absentCount' => $absentCount,
            'studentStageLabel' => $stage !== '' ? $stage : 'غير محدد',
        ];
    }

    protected function normalizeStage(?string $stage): string
    {
        $value = strtolower(trim((string) $stage));

        if ($value === '') {
            return '';
        }

        return match ($value) {
            'sec_1', 'sec1', '1sec', '1_sec', 'first_secondary', 'secondary_1', 'الصف الأول الثانوي' => 'sec_1',
            'sec_2', 'sec2', '2sec', '2_sec', 'second_secondary', 'secondary_2', 'الصف الثاني الثانوي' => 'sec_2',
            'sec_3', 'sec3', '3sec', '3_sec', 'third_secondary', 'secondary_3', 'الصف الثالث الثانوي' => 'sec_3',
            default => trim((string) $stage),
        };
    }

    protected function notifyApprovedStudents(
        string $title,
        string $message,
        string $type = 'general',
        ?string $url = null,
        ?string $stage = null
    ): void {
        if (!Schema::hasTable('platform_notifications') || !Schema::hasTable('users')) {
            return;
        }

        $query = User::query()->where('role', 'student');

        if (Schema::hasColumn('users', 'is_approved')) {
            $query->where('is_approved', true);
        }

        $normalizedStage = $stage ? $this->normalizeStage($stage) : '';
        if ($normalizedStage !== '' && Schema::hasColumn('users', 'educational_stage')) {
            $query->where('educational_stage', $normalizedStage);
        }

        $studentIds = $query->pluck('id');
        if ($studentIds->isEmpty()) {
            return;
        }

        $now = now();
        $hasType = Schema::hasColumn('platform_notifications', 'type');
        $hasUrl = Schema::hasColumn('platform_notifications', 'url');
        $hasCreatedAt = Schema::hasColumn('platform_notifications', 'created_at');
        $hasUpdatedAt = Schema::hasColumn('platform_notifications', 'updated_at');

        $rows = [];
        foreach ($studentIds as $studentId) {
            $row = [
                'user_id' => (int) $studentId,
                'title' => $title,
                'message' => $message,
            ];

            if ($hasType) {
                $row['type'] = $type;
            }
            if ($hasUrl) {
                $row['url'] = $url;
            }
            if ($hasCreatedAt) {
                $row['created_at'] = $now;
            }
            if ($hasUpdatedAt) {
                $row['updated_at'] = $now;
            }

            $rows[] = $row;
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('platform_notifications')->insert($chunk);
        }
    }

    protected function resolveSafeSubmissionStatus(): string
    {
        if (!Schema::hasTable('submissions') || !Schema::hasColumn('submissions', 'status')) {
            return 'submitted';
        }

        try {
            $col = DB::selectOne("SHOW COLUMNS FROM `submissions` LIKE 'status'");
            $type = strtolower((string) ($col->Type ?? ''));

            if (str_starts_with($type, 'enum(')) {
                preg_match_all("/'([^']+)'/", $type, $matches);
                $allowed = $matches[1] ?? [];

                foreach (['submitted', 'pending', 'delivered', 'uploaded', 'new'] as $candidate) {
                    if (in_array($candidate, $allowed, true)) {
                        return $candidate;
                    }
                }

                if (!empty($allowed)) {
                    return $allowed[0];
                }
            }
        } catch (\Throwable $e) {
            // fallback below
        }

        return 'submitted';
    }

    protected function notifyTeachers(
        string $title,
        string $message,
        string $type = 'general',
        ?string $url = null
    ): void {
        if (!Schema::hasTable('platform_notifications') || !Schema::hasTable('users')) {
            return;
        }

        $query = User::query()->where('role', 'teacher');

        if (Schema::hasColumn('users', 'is_active')) {
            $query->where('is_active', true);
        }

        $teacherIds = $query->pluck('id');
        if ($teacherIds->isEmpty()) {
            return;
        }

        $now = now();
        $hasType = Schema::hasColumn('platform_notifications', 'type');
        $hasUrl = Schema::hasColumn('platform_notifications', 'url');
        $hasCreatedAt = Schema::hasColumn('platform_notifications', 'created_at');
        $hasUpdatedAt = Schema::hasColumn('platform_notifications', 'updated_at');

        $rows = [];
        foreach ($teacherIds as $teacherId) {
            $row = [
                'user_id' => (int) $teacherId,
                'title' => $title,
                'message' => $message,
            ];

            if ($hasType) {
                $row['type'] = $type;
            }
            if ($hasUrl) {
                $row['url'] = $url;
            }
            if ($hasCreatedAt) {
                $row['created_at'] = $now;
            }
            if ($hasUpdatedAt) {
                $row['updated_at'] = $now;
            }

            $rows[] = $row;
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('platform_notifications')->insert($chunk);
        }
    }

    protected function resolveLinkedParentIds(int $studentId): array
    {
        if (!Schema::hasTable('users')) {
            return [];
        }

        $ids = [];
        $student = User::query()->find($studentId);

        if ($student && !empty($student->parent_id)) {
            $ids[] = (int) $student->parent_id;
        }

        if (Schema::hasColumn('users', 'parent_id')) {
            $directParents = User::query()
                ->where('role', 'parent')
                ->where('parent_id', $studentId)
                ->pluck('id')
                ->all();

            foreach ($directParents as $pid) {
                $ids[] = (int) $pid;
            }
        }

        if ($student && Schema::hasColumn('users', 'student_national_id')) {
            $nid = $student->national_id ?? null;
            if (!empty($nid)) {
                $nidParents = User::query()
                    ->where('role', 'parent')
                    ->where('student_national_id', $nid)
                    ->pluck('id')
                    ->all();

                foreach ($nidParents as $pid) {
                    $ids[] = (int) $pid;
                }
            }
        }

        $ids = array_values(array_unique(array_filter($ids, fn ($id) => $id > 0 && $id !== $studentId)));

        if (empty($ids)) {
            return [];
        }

        return User::query()
            ->where('role', 'parent')
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
    protected function pushNotification(
        int $userId,
        string $title,
        string $message,
        string $type = 'general',
        ?string $url = null
    ): void {
        if ($userId <= 0 || !Schema::hasTable('platform_notifications')) {
            return;
        }

        $now = now();
        $row = [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
        ];

        if (Schema::hasColumn('platform_notifications', 'type')) {
            $row['type'] = $type;
        }
        if (Schema::hasColumn('platform_notifications', 'url')) {
            $row['url'] = $url;
        }
        if (Schema::hasColumn('platform_notifications', 'created_at')) {
            $row['created_at'] = $now;
        }
        if (Schema::hasColumn('platform_notifications', 'updated_at')) {
            $row['updated_at'] = $now;
        }

        DB::table('platform_notifications')->insert($row);
    }

    public function gradeSubmission(Request $request, $submission)
    {
        $this->ensureTeacher();

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0'],
            'max_score' => ['nullable', 'numeric', 'min:1'],
            'evaluation_title' => ['nullable', 'string', 'max:255'],
            'teacher_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_unless(is_numeric($submission) && Schema::hasTable('submissions'), 404, 'التسليم غير موجود.');

        $subObj = Submission::find((int) $submission);
        abort_unless($subObj, 404, 'التسليم غير موجود.');

        $maxScore = isset($validated['max_score']) && (float) $validated['max_score'] > 0
            ? (float) $validated['max_score']
            : (float) ($subObj->max_score ?? 20);

        $score = (float) $validated['score'];
        if ($score > $maxScore) {
            return back()
                ->withInput()
                ->withErrors(['score' => 'الدرجة لا يمكن أن تتجاوز الدرجة النهائية (' . $maxScore . ').']);
        }

        $updates = [];

        if (Schema::hasColumn('submissions', 'score')) {
            $updates['score'] = $score;
        }
        if (Schema::hasColumn('submissions', 'max_score')) {
            $updates['max_score'] = $maxScore;
        }
        if (Schema::hasColumn('submissions', 'title') && !empty($validated['evaluation_title'])) {
            $updates['title'] = $validated['evaluation_title'];
        }
        if (Schema::hasColumn('submissions', 'feedback')) {
            $updates['feedback'] = $validated['teacher_feedback'] ?? null;
        }
        if (Schema::hasColumn('submissions', 'status')) {
            $status = 'graded';
            try {
                $col = DB::selectOne("SHOW COLUMNS FROM `submissions` LIKE 'status'");
                $type = strtolower((string) ($col->Type ?? ''));
                if (str_starts_with($type, 'enum(')) {
                    preg_match_all("/'([^']+)'/", $type, $matches);
                    $allowed = $matches[1] ?? [];
                    foreach (['graded', 'reviewed', 'evaluated', 'completed', 'approved'] as $candidate) {
                        if (in_array($candidate, $allowed, true)) {
                            $status = $candidate;
                            break;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // fallback to 'graded'
            }
            $updates['status'] = $status;
        }
        if (Schema::hasColumn('submissions', 'graded_at')) {
            $updates['graded_at'] = now();
        }
        if (Schema::hasColumn('submissions', 'updated_at')) {
            $updates['updated_at'] = now();
        }

        DB::transaction(function () use ($subObj, $updates) {
            if (!empty($updates)) {
                DB::table('submissions')
                    ->where('id', $subObj->id)
                    ->update($updates);
            }
        });

        $studentId = (int) ($subObj->student_id ?? 0);
        $titleText = (string) ($updates['title'] ?? $subObj->title ?? 'تاسك');
        $msg = "تم تقييم تسليم ({$titleText}) بدرجة {$score} من {$maxScore}.";

        if ($studentId > 0 && method_exists($this, 'pushNotification')) {
            $this->pushNotification(
                $studentId,
                'تم رصد درجة التسليم',
                $msg,
                'grade',
                route('dashboard')
            );

            if (method_exists($this, 'resolveLinkedParentIds')) {
                foreach ($this->resolveLinkedParentIds($studentId) as $parentId) {
                    $this->pushNotification(
                        $parentId,
                        'تحديث درجة الطالب',
                        $msg,
                        'grade',
                        route('dashboard')
                    );
                }
            }
        }

        return back()->with('status', 'تم حفظ التقييم والدرجة بنجاح.');
    }

    public function approveStudentAccount(Request $request, $student)
    {
        $this->ensureTeacher();

        abort_unless(is_numeric($student) && Schema::hasTable('users'), 404, 'الطالب غير موجود.');

        $studentObj = User::find((int) $student);
        abort_unless($studentObj, 404, 'الطالب غير موجود.');

        $updates = [];
        if (Schema::hasColumn('users', 'approval_status')) {
            $updates['approval_status'] = 'approved';
        }
        if (Schema::hasColumn('users', 'is_approved')) {
            $updates['is_approved'] = 1;
        }
        if (Schema::hasColumn('users', 'is_active')) {
            $updates['is_active'] = 1;
        }
        if (Schema::hasColumn('users', 'approved_at')) {
            $updates['approved_at'] = now();
        }
        if (Schema::hasColumn('users', 'updated_at')) {
            $updates['updated_at'] = now();
        }

        if (!empty($updates)) {
            DB::table('users')
                ->where('id', $studentObj->id)
                ->update($updates);
        }

        if (method_exists($this, 'pushNotification')) {
            $this->pushNotification(
                (int) $studentObj->id,
                'تم قبول حسابك',
                'تمت الموافقة على حسابك في المنصة ويمكنك الآن تسجيل الدخول.',
                'account_approved',
                route('dashboard')
            );
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => 'approved']);
        }

        return back()->with('status', 'تم قبول حساب الطالب بنجاح.');
    }
    public function rejectStudentAccount(Request $request, $student)
    {
        $this->ensureTeacher();

        abort_unless(is_numeric($student) && Schema::hasTable('users'), 404, 'الطالب غير موجود.');

        $studentObj = User::find((int) $student);
        abort_unless($studentObj, 404, 'الطالب غير موجود.');

        $updates = [];
        if (Schema::hasColumn('users', 'approval_status')) {
            $updates['approval_status'] = 'rejected';
        }
        if (Schema::hasColumn('users', 'is_approved')) {
            $updates['is_approved'] = 0;
        }
        if (Schema::hasColumn('users', 'updated_at')) {
            $updates['updated_at'] = now();
        }

        if (!empty($updates)) {
            DB::table('users')
                ->where('id', $studentObj->id)
                ->update($updates);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => 'rejected']);
        }

        return back()->with('status', 'تم رفض طلب حساب الطالب.');
    }
}
