<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\ParentPortalController;

// Home -> redirect directly to dashboard if logged in, otherwise to login page
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// Language switcher (AR / EN)
Route::post('/locale/{locale}', function (string $locale) {
    if (!in_array($locale, ['ar', 'en'], true)) {
        abort(400);
    }

    session(['locale' => $locale]);
    app()->setLocale($locale);

    return back();
})->name('locale.switch');

// Register (supports stage/grade selection + password strength rules)
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

// Login (supports stage/grade selection & student/teacher/parent auth)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

// Parent Login by Child National ID
Route::post('/parent/login/national-id', [ParentPortalController::class, 'loginByNationalId'])
    ->name('parent.login.nationalId');

// Keep quick parent login route if needed
Route::post('/parent/login', [ParentPortalController::class, 'quickLogin'])
    ->name('parent.login.submit');

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [HubController::class, 'dashboard'])->name('dashboard');

    // Student routes (isolated by role:student)
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [HubController::class, 'dashboard'])->name('dashboard');
        Route::get('/lessons', [HubController::class, 'studentLessons'])->name('lessons');
        Route::post('/lessons/{lesson}/watched', [HubController::class, 'markLessonWatched'])->name('lessons.watched');
        Route::get('/assignments', [HubController::class, 'studentAssignments'])->name('assignments');

        // Task submission -> marks present automatically + links to grading
        Route::post('/assignments/{assignment}/submit-pdf', [HubController::class, 'submitAssignmentPdf'])
            ->name('assignments.submitPdf');

        Route::post('/improvement-tasks/{taskId}/submit-pdf', [HubController::class, 'submitImprovementTaskPdf'])
            ->name('improvement.submitPdf');

        Route::get('/grades', [HubController::class, 'studentGrades'])->name('grades');

        Route::get('/payment-proof', [HubController::class, 'studentPaymentProof'])->name('paymentProof.create');
        Route::post('/payment-proofs', [HubController::class, 'submitPaymentProof'])->name('paymentProofs.store');
        Route::post('/payment-proof', [HubController::class, 'submitPaymentProof'])->name('paymentProof.store');
    });

    // Teacher routes (isolated by role:teacher)
    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [HubController::class, 'dashboard'])->name('dashboard');

        // Lessons filtered/assigned by stage & grade (Prep 1-3 / Sec 1-3)
        Route::get('/lessons/create', [HubController::class, 'createLesson'])->name('lessons.create');
        Route::post('/lessons', [HubController::class, 'storeTeacherLesson'])->name('lessons.store');
        Route::match(['put', 'patch'], '/lessons/{lesson}', [HubController::class, 'updateTeacherLesson'])->name('lessons.update');
        Route::delete('/lessons/{lesson}', [HubController::class, 'deleteTeacherLesson'])->name('lessons.destroy');

        // Assignments & task-based attendance sync (submitted => present, not submitted => absent)
        Route::get('/assignments/create', [HubController::class, 'createAssignment'])->name('assignments.create');
        Route::post('/assignments', [HubController::class, 'storeTeacherAssignment'])->name('assignments.store');
        Route::post('/assignments/{assignment}/sync-attendance', [HubController::class, 'syncAttendanceFromTask'])
            ->name('assignments.syncAttendance');

        Route::post('/attendance', [HubController::class, 'storeTeacherAttendance'])->name('attendance.store');

        // Grading sheet & showing student's stage/grade to teacher
        Route::post('/submissions/{submission}/grade', [HubController::class, 'gradeSubmission'])->name('submissions.grade');

        Route::post('/students/{student}/approve', [HubController::class, 'approveStudentAccount'])->name('students.approve');
        Route::post('/students/{student}/reject', [HubController::class, 'rejectStudentAccount'])->name('students.reject');

        Route::post('/payment-proofs/{proof}/confirm', [HubController::class, 'confirmPaymentProof'])->name('paymentProofs.confirm');

        Route::post('/monthly-tuition', [ParentPortalController::class, 'upsertMonthlyTuition'])->name('monthlyTuition.store');
        Route::post('/parent-messages', [ParentPortalController::class, 'sendTeacherMessage'])->name('parentMessages.store');
    });

    // Parent routes (isolated by role:parent)
    Route::middleware('role:parent')->prefix('parent')->name('parent.')->group(function () {
        Route::get('/dashboard', [ParentPortalController::class, 'index'])->name('dashboard');
        Route::get('/progress-chart', [ParentPortalController::class, 'studentProgressChart'])->name('progressChart');
        Route::post('/tuition/pay', [ParentPortalController::class, 'payMonthlyTuition'])->name('tuition.pay');
        Route::post('/messages', [ParentPortalController::class, 'sendParentMessage'])->name('messages.store');
    });

    // Authorized file previews
    Route::get('/payment-proofs/{proof}/image', [HubController::class, 'viewPaymentProof'])->name('paymentProofs.view');
    Route::get('/submissions/{submission}/pdf', [HubController::class, 'viewSubmissionPdf'])->name('submissions.pdf');

    // Top-bar hub notifications
    Route::post('/hub-notifications/{id}/read', [HubController::class, 'markHubNotificationRead'])->name('hub.notifications.read');
    Route::post('/hub-notifications/read-all', [HubController::class, 'markAllHubNotificationsRead'])->name('hub.notifications.readAll');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
});