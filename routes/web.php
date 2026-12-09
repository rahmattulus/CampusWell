<?php

use App\Http\Controllers\Admin\AdminPortalController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Doctor\DoctorPortalController;
use App\Http\Controllers\Student\ConsultationController as StudentConsultationController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\HabitController as StudentHabitController;
use App\Http\Controllers\Student\HistoryController as StudentHistoryController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Services\CdsEvaluatorService;
use Illuminate\Support\Facades\Route;

// Redirect root to login
Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication Routes (AUTH-01, AUTH-02, AUTH-03)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/login/staff', [AuthController::class, 'showStaffLoginForm'])->name('login.staff');

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Pending Verification Notice (AUTH-05)
Route::get('/verification/notice', function () {
    return view('auth.pending-verification');
})->name('verification.notice')->middleware('auth');

// Protected Routes with RBAC Middleware (AUTH-04)
Route::middleware(['auth'])->group(function () {
    // Student Routes (Protected by role:student and verified_student)
    Route::prefix('student')->name('student.')->middleware(['role:student', 'verified_student'])->group(function () {
        Route::get('/home', [StudentDashboardController::class, 'index'])->name('home');
        Route::post('/habit-logs', [StudentHabitController::class, 'store'])->name('habit-logs.store');
        Route::post('/alerts/dismiss', [StudentHabitController::class, 'dismissAlert'])->name('alerts.dismiss');

        Route::get('/help', function (CdsEvaluatorService $evaluator) {
            return view('student.help', ['safetyTexts' => $evaluator->safetyTexts()]);
        })->name('help');

        Route::get('/history', [StudentHistoryController::class, 'index'])->name('history');
        Route::get('/history/{habitLog}', [StudentHistoryController::class, 'show'])
            ->whereNumber('habitLog')
            ->name('history.show');

        Route::get('/consultation', [StudentConsultationController::class, 'index'])->name('consultation');
        Route::post('/consultations', [StudentConsultationController::class, 'store'])->name('consultations.store');
        Route::get('/consultations/{ticket}/waiting', [StudentConsultationController::class, 'waiting'])
            ->whereNumber('ticket')
            ->name('consultations.waiting');
        Route::get('/consultations/{ticket}/status', [StudentConsultationController::class, 'statusJson'])
            ->whereNumber('ticket')
            ->name('consultations.status');
        Route::get('/consultations/{ticket}', [StudentConsultationController::class, 'show'])
            ->whereNumber('ticket')
            ->name('consultations.show');
        Route::get('/consultations/{ticket}/messages', [StudentConsultationController::class, 'messagesJson'])
            ->whereNumber('ticket')
            ->name('consultations.messages');
        Route::post('/consultations/{ticket}/messages', [StudentConsultationController::class, 'sendMessage'])
            ->whereNumber('ticket')
            ->name('consultations.messages.store');
        Route::get('/consultation-history', [StudentConsultationController::class, 'history'])
            ->name('consultations.history');

        Route::get('/notifications', [StudentConsultationController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [StudentConsultationController::class, 'markNotificationsRead'])
            ->name('notifications.read');

        Route::get('/profile', [StudentProfileController::class, 'edit'])->name('profile');
        Route::put('/profile', [StudentProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/clinical', [StudentProfileController::class, 'updateClinical'])
            ->name('profile.clinical.update');
        Route::put('/profile/password', [StudentProfileController::class, 'updatePassword'])
            ->name('profile.password.update');
    });

    // Doctor Routes (Protected by role:doctor)
    Route::prefix('doctor')->name('doctor.')->middleware(['role:doctor'])->group(function () {
        Route::get('/dashboard', [DoctorPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/requests', [DoctorPortalController::class, 'requests'])->name('requests');
        Route::post('/requests/{ticket}/accept', [DoctorPortalController::class, 'acceptRequest'])
            ->whereNumber('ticket')
            ->name('requests.accept');
        Route::post('/requests/{ticket}/decline', [DoctorPortalController::class, 'declineRequest'])
            ->whereNumber('ticket')
            ->name('requests.decline');

        Route::get('/consultation', [DoctorPortalController::class, 'consultation'])->name('consultation');
        Route::get('/consultation/{ticket}', [DoctorPortalController::class, 'consultation'])
            ->whereNumber('ticket')
            ->name('consultation.show');
        Route::get('/consultation/{ticket}/messages', [DoctorPortalController::class, 'messagesJson'])
            ->whereNumber('ticket')
            ->name('consultation.messages');
        Route::post('/consultation/{ticket}/messages', [DoctorPortalController::class, 'sendMessage'])
            ->whereNumber('ticket')
            ->name('consultation.messages.store');
        Route::post('/consultation/{ticket}/close', [DoctorPortalController::class, 'closeSession'])
            ->whereNumber('ticket')
            ->name('consultation.close');

        Route::get('/patients', [DoctorPortalController::class, 'patients'])->name('patients');
        Route::get('/schedule', [DoctorPortalController::class, 'schedule'])->name('schedule');
        Route::post('/status/toggle', [DoctorPortalController::class, 'toggleStatus'])->name('status.toggle');
        Route::put('/schedule', [DoctorPortalController::class, 'updateSchedule'])->name('schedule.update');

        Route::get('/cases', [DoctorPortalController::class, 'cases'])->name('cases');
        Route::post('/cases/{cdsCase}/review', [DoctorPortalController::class, 'reviewCase'])
            ->whereNumber('cdsCase')
            ->name('cases.review');
    });

    // Admin Routes (Protected by role:admin)
    Route::prefix('admin')->name('admin.')->middleware(['role:admin'])->group(function () {
        Route::get('/dashboard', [AdminPortalController::class, 'dashboard'])->name('dashboard');

        Route::get('/users', [AdminPortalController::class, 'users'])->name('users');
        Route::post('/users/bulk-verify', [AdminPortalController::class, 'bulkVerify'])->name('users.bulk-verify');
        Route::post('/users/doctors', [AdminPortalController::class, 'storeDoctor'])->name('users.doctors.store');
        Route::post('/users/{user}/verify', [AdminPortalController::class, 'verifyUser'])
            ->whereNumber('user')
            ->name('users.verify');
        Route::post('/users/{user}/toggle-active', [AdminPortalController::class, 'toggleUserActive'])
            ->whereNumber('user')
            ->name('users.toggle-active');

        Route::get('/cds-rules', [AdminPortalController::class, 'cdsRules'])->name('cds-rules');
        Route::put('/cds-rules', [AdminPortalController::class, 'updateCdsRules'])->name('cds-rules.update');
        Route::post('/cds-rules/{configVersion}/rollback', [AdminPortalController::class, 'rollbackCdsRules'])
            ->whereNumber('configVersion')
            ->name('cds-rules.rollback');

        Route::get('/audit-log', [AdminPortalController::class, 'auditLog'])->name('audit-log');
        Route::get('/audit-log/export', [AdminPortalController::class, 'exportAuditLog'])->name('audit-log.export');

        Route::get('/system', [AdminPortalController::class, 'system'])->name('system');
        Route::put('/system', [AdminPortalController::class, 'updateSystem'])->name('system.update');
        Route::post('/system/backup', [AdminPortalController::class, 'triggerBackup'])->name('system.backup');
    });
});
