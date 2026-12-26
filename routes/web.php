<?php

use App\Http\Controllers\AttendanceReviewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FinanceBatchController;
use App\Http\Controllers\ManpowerRequestController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PicAttendanceController;
use App\Http\Controllers\RosterActionController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\WorkerAttendanceController;
use App\Http\Controllers\WorkerBookingController;
use App\Http\Controllers\WorkerEarningController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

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

    Route::middleware('role:super_admin,admin,recruitment,pic')->group(function () {
        Route::get('roster', [RosterController::class, 'index'])->name('roster.index');
        Route::get('pic/attendance', [PicAttendanceController::class, 'index'])->name('pic.attendance.index');
        Route::post('pic/attendance/token', [PicAttendanceController::class, 'token'])->name('pic.attendance.token');
        Route::post('pic/attendance/{assignment}/checkout', [PicAttendanceController::class, 'checkout'])->name('pic.attendance.checkout');

        // HRD/PIC review + submit to finance (otoritas final sebelum finance)
        Route::get('attendance-review', [AttendanceReviewController::class, 'index'])->name('attendance-review.index');
        Route::post('attendance-review/{attendance}/revise', [AttendanceReviewController::class, 'revise'])->name('attendance-review.revise');
        Route::post('attendance-review/submit', [AttendanceReviewController::class, 'submit'])->name('attendance-review.submit');
        Route::delete('attendance-review/{attendance}', [AttendanceReviewController::class, 'destroy'])->name('attendance-review.destroy');
    });

    Route::middleware('role:super_admin,admin,finance')->group(function () {
        // Finance reads HRD-submitted batches only (no attendance/payroll mutation)
        Route::get('finance/batches', [FinanceBatchController::class, 'index'])->name('finance.batches.index');
        Route::get('finance/batches/{batch}', [FinanceBatchController::class, 'show'])->name('finance.batches.show');
        Route::get('finance/batches/{batch}/export', [FinanceBatchController::class, 'export'])->name('finance.batches.export');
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