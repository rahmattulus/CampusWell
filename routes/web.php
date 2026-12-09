<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Doctor\SafetyContextController;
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
        Route::get('/dashboard', function () {
            return view('doctor.dashboard');
        })->name('dashboard');

        Route::get('/requests', function () {
            return view('doctor.requests');
        })->name('requests');

        Route::get('/consultation', [SafetyContextController::class, 'index'])->name('consultation');
        Route::get('/consultation/{ticket}', [SafetyContextController::class, 'show'])
            ->whereNumber('ticket')
            ->name('consultation.show');

        Route::get('/patients', function () {
            return view('doctor.patients');
        })->name('patients');

        Route::get('/schedule', function () {
            return view('doctor.schedule');
        })->name('schedule');
    });

    // Admin Routes (Protected by role:admin)
    Route::prefix('admin')->name('admin.')->middleware(['role:admin'])->group(function () {
        Route::get('/dashboard', function () {
            return view('admin.dashboard');
        })->name('dashboard');

        Route::get('/users', function () {
            return view('admin.users');
        })->name('users');

        Route::get('/cds-rules', function () {
            return view('admin.cds-rules');
        })->name('cds-rules');

        Route::get('/audit-log', function () {
            return view('admin.audit-log');
        })->name('audit-log');

        Route::get('/system', function () {
            return view('admin.system');
        })->name('system');
    });
});
