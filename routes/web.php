<?php

use App\Http\Controllers\AttendanceReviewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FinanceBatchController;
use App\Http\Controllers\ManpowerRequestController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PicAttendanceController;
use App\Http\Controllers\PicDivisionController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\RosterActionController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\WorkerAttendanceController;
use App\Http\Controllers\WorkerBookingController;
use App\Http\Controllers\WorkerEarningController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:10,1');

    // Path A: token-gated self-registration (token never exposed in public page/source/API)
    Route::get('/register', [RegistrationController::class, 'showToken'])->name('register.token');
    Route::post('/register/verify-token', [RegistrationController::class, 'verifyToken'])->name('register.verify-token')->middleware('throttle:10,1');
    Route::middleware('registration.token')->group(function () {
        Route::get('/register/form', [RegistrationController::class, 'showForm'])->name('register.form');
        Route::post('/register', [RegistrationController::class, 'store'])->name('register.store')->middleware('throttle:5,1');
    });
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    // Password change (also forced on first login with a temporary password)
    Route::get('password/change', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::post('password/change', [PasswordChangeController::class, 'update'])->name('password.change.update');

    // All other authenticated routes require the temporary password to be replaced
    Route::middleware('must-change-password')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Super Admin only: create internal users, reset passwords, configure PIC divisions & system parameters
        Route::middleware('role:super_admin')->group(function () {
            Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
            Route::get('users/create', [UserManagementController::class, 'create'])->name('users.create');
            Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
            Route::post('users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
            Route::patch('users/{user}/division', [UserManagementController::class, 'updateDivision'])->name('users.update-division');

            Route::get('pic-divisions', [PicDivisionController::class, 'index'])->name('pic-divisions.index');
            Route::post('pic-divisions', [PicDivisionController::class, 'store'])->name('pic-divisions.store');
            Route::delete('pic-divisions/{division}', [PicDivisionController::class, 'destroy'])->name('pic-divisions.destroy');

            Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::post('settings/transfer-fee', [SettingsController::class, 'updateTransferFee'])->name('settings.transfer-fee.update');
            Route::post('settings/payroll-rules', [SettingsController::class, 'updatePayrollRules'])->name('settings.payroll-rules.update');
            Route::post('settings/token-permission/{user}', [SettingsController::class, 'updateTokenPermission'])->name('settings.token-permission.update');
        });

        // Admin registration, KTP verification, and authorized token management
        Route::middleware('role:super_admin,admin')->group(function () {
            Route::get('registration/verifications', [RegistrationController::class, 'verificationIndex'])->name('registration.verifications.index');
            Route::get('registration/verifications/{employee}/ktp', [RegistrationController::class, 'showKtp'])->name('registration.verifications.ktp');
            Route::post('registration/verifications/{employee}/approve', [RegistrationController::class, 'approve'])->name('registration.verifications.approve');
            Route::post('registration/verifications/{employee}/reject', [RegistrationController::class, 'reject'])->name('registration.verifications.reject');

            // Path B: Admin manual registration (immediately Approved)
            Route::get('registration/manual', [RegistrationController::class, 'manualCreate'])->name('registration.manual.create');
            Route::post('registration/manual', [RegistrationController::class, 'manualStore'])->name('registration.manual.store');

            // Token view/rotate gated again in controller by can_manage_registration_token
            Route::get('registration/token', [RegistrationController::class, 'showTokenManagement'])->name('registration.token.index');
            Route::post('registration/token/rotate', [RegistrationController::class, 'rotateToken'])->name('registration.token.rotate');
        });

        Route::middleware('role:super_admin,admin,recruitment')->group(function () {
            Route::resource('employees', EmployeeController::class)->except(['show']);
            Route::resource('divisions', DivisionController::class)->except(['show', 'destroy']);

            Route::get('manpower-requests', [ManpowerRequestController::class, 'index'])->name('manpower-requests.index');
            Route::get('manpower-requests/create', [ManpowerRequestController::class, 'create'])->name('manpower-requests.create');
            Route::post('manpower-requests', [ManpowerRequestController::class, 'store'])->name('manpower-requests.store');
            Route::get('manpower-requests/{manpowerRequest}', [ManpowerRequestController::class, 'show'])->name('manpower-requests.show');
            Route::delete('manpower-requests/{manpowerRequest}', [ManpowerRequestController::class, 'destroy'])->name('manpower-requests.destroy');
            Route::post('manpower-requests/{manpowerRequest}/items', [ManpowerRequestController::class, 'addItem'])->name('manpower-requests.items.store');
            Route::delete('manpower-requests/{manpowerRequest}/items/{item}', [ManpowerRequestController::class, 'deleteItem'])->name('manpower-requests.items.destroy');
            Route::post('manpower-requests/{manpowerRequest}/publish', [ManpowerRequestController::class, 'publish'])->name('manpower-requests.publish');

            Route::post('roster/slots/{slot}/replace', [RosterActionController::class, 'replace'])->name('roster.slots.replace');
            Route::post('roster/manpower-requests/{manpowerRequest}/mark-sent', [RosterActionController::class, 'markSent'])->name('roster.requests.mark-sent');
        });

        // Roster & PIC attendance read view (Borobudur HRD cross-checks per division; read-only for HRD/Admin)
        Route::middleware('role:super_admin,admin,recruitment,pic,hrd')->group(function () {
            Route::get('roster', [RosterController::class, 'index'])->name('roster.index');
            Route::get('pic/attendance', [PicAttendanceController::class, 'index'])->name('pic.attendance.index');
        });

        // Only PIC (and Super Admin / legacy recruitment) operate QR tokens & manual checkout
        Route::middleware('role:super_admin,pic,recruitment')->group(function () {
            Route::post('pic/attendance/token', [PicAttendanceController::class, 'token'])->name('pic.attendance.token');
            Route::post('pic/attendance/{assignment}/checkout', [PicAttendanceController::class, 'checkout'])->name('pic.attendance.checkout');
        });

        // HRD only: review & cross-check all attendance from PIC/divisions, then submit to Finance
        Route::middleware('role:super_admin,admin,recruitment,hrd')->group(function () {
            Route::get('attendance-review', [AttendanceReviewController::class, 'index'])->name('attendance-review.index');
            Route::post('attendance-review/{attendance}/revise', [AttendanceReviewController::class, 'revise'])->name('attendance-review.revise');
            Route::post('attendance-review/submit', [AttendanceReviewController::class, 'submit'])->name('attendance-review.submit');
            Route::delete('attendance-review/{attendance}', [AttendanceReviewController::class, 'destroy'])->name('attendance-review.destroy');
        });

        // Finance batches: Admin (Agency) may view all pending payment totals; only Finance/Super Admin mutate payment status
        Route::middleware('role:super_admin,admin,finance')->group(function () {
            Route::get('finance/batches', [FinanceBatchController::class, 'index'])->name('finance.batches.index');
            Route::get('finance/batches/{batch}', [FinanceBatchController::class, 'show'])->name('finance.batches.show');
            Route::get('finance/batches/{batch}/export', [FinanceBatchController::class, 'export'])->name('finance.batches.export');
        });
        Route::middleware('role:super_admin,finance')->group(function () {
            Route::post('finance/batches/{batch}/mark-paid', [FinanceBatchController::class, 'markPaid'])->name('finance.batches.mark-paid');
            Route::post('finance/batches/{batch}/reject', [FinanceBatchController::class, 'reject'])->name('finance.batches.reject');
        });

        // Legacy/internal payroll pages (admin only). Finance must not mutate/generate payroll.
        Route::middleware('role:super_admin,admin')->group(function () {
            Route::get('payrolls', [PayrollController::class, 'index'])->name('payrolls.index');
            Route::get('payrolls/export', [PayrollController::class, 'export'])->name('payrolls.export');
            Route::post('payrolls/generate', [PayrollController::class, 'generate'])->name('payrolls.generate');
            Route::get('payrolls/{payroll}', [PayrollController::class, 'show'])->name('payrolls.show');
            Route::post('payrolls/{payroll}/finalize', [PayrollController::class, 'finalize'])->name('payrolls.finalize');
            Route::post('payrolls/{payroll}/mark-paid', [PayrollController::class, 'markPaid'])->name('payrolls.mark-paid');
        });

        Route::middleware('role:worker')->group(function () {
            Route::get('worker/slots', [WorkerBookingController::class, 'index'])->name('worker.slots.index');
            Route::post('worker/slots/{item}/book', [WorkerBookingController::class, 'store'])->name('worker.slots.book');

            Route::get('worker/attendance', [WorkerAttendanceController::class, 'show'])->name('worker.attendance.show');
            Route::post('worker/attendance/check-in', [WorkerAttendanceController::class, 'store'])->name('worker.attendance.checkin');
            Route::post('worker/attendance/check-out', [WorkerAttendanceController::class, 'checkout'])->name('worker.attendance.checkout');

            Route::get('worker/earnings', [WorkerEarningController::class, 'index'])->name('worker.earnings.index');
        });
    });
});
