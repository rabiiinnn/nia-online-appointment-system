<?php

use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InternalMeetingRequestController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// ── PUBLIC ROUTES ────────────────────────────────────────────────

Route::redirect('/', '/appointment/book');

// Online Appointment Booking (no login required)
Route::prefix('appointment')->name('appointments.')->group(function () {
    Route::get('/book', [AppointmentController::class, 'book'])->middleware('throttle:60,1')->name('book');
    Route::post('/book', [AppointmentController::class, 'store'])->middleware('throttle:5,1')->name('store');
    Route::get('/slots', [AppointmentController::class, 'getSlots'])->middleware('throttle:60,1')->name('slots');  // AJAX
    Route::get('/track', [AppointmentController::class, 'track'])->middleware('throttle:20,1')->name('track');
    Route::get('/confirmation/{code}', [AppointmentController::class, 'confirmation'])->name('confirmation');
});

// ── AUTHENTICATED ROUTES ─────────────────────────────────────────

Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('internal-requests')->name('internal-requests.')->group(function () {
        Route::get('/', [InternalMeetingRequestController::class, 'index'])->name('index');
        Route::get('/create', [InternalMeetingRequestController::class, 'create'])->name('create');
        Route::post('/', [InternalMeetingRequestController::class, 'store'])->name('store');
        Route::get('/{internalRequest}', [InternalMeetingRequestController::class, 'show'])->name('show');
        Route::post('/{internalRequest}/status', [InternalMeetingRequestController::class, 'updateStatus'])->name('status');
        Route::post('/{internalRequest}/forward', [InternalMeetingRequestController::class, 'forward'])->name('forward');
        Route::post('/{internalRequest}/reschedule', [InternalMeetingRequestController::class, 'reschedule'])->name('reschedule');
    });

    // ── Admin / Receptionist Panel ────────────────────────────────
    Route::prefix('admin')->name('admin.')->group(function () {

        // Departments (Admin only)
        Route::resource('departments', DepartmentController::class);
        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

        Route::get('reports', ReportController::class)->name('reports.index');

        // Appointments management
        Route::prefix('appointments')->name('appointments.')->group(function () {
            Route::get('/', [AppointmentController::class, 'index'])->name('index');
            Route::get('/verify', [AppointmentController::class, 'verify'])->name('verify');
            Route::get('/walkin/new', [AppointmentController::class, 'walkin'])->name('walkin');
            Route::post('/walkin/new', [AppointmentController::class, 'walkinStore'])->name('walkin.store');
            Route::get('/{appointment}', [AppointmentController::class, 'show'])->name('show');
            Route::get('/{appointment}/assign', [AppointmentController::class, 'assign'])->name('assign');
            Route::post('/{appointment}/assign', [AppointmentController::class, 'assignStore'])->name('assign.store');
            Route::get('/{appointment}/forward', [AppointmentController::class, 'forward'])->name('forward');
            Route::post('/{appointment}/forward', [AppointmentController::class, 'forwardStore'])->name('forward.store');
            Route::get('/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('reschedule');
            Route::post('/{appointment}/reschedule', [AppointmentController::class, 'rescheduleStore'])->name('reschedule.store');
            Route::post('/{appointment}/confirm', [AppointmentController::class, 'confirm'])->name('confirm');
            Route::post('/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('cancel');
            Route::post('/{appointment}/complete', [AppointmentController::class, 'markComplete'])->name('complete');
            Route::post('/{appointment}/no-show', [AppointmentController::class, 'markNoShow'])->name('no-show');

        });
    });

});

Route::middleware(['signed', 'throttle:10,1'])->group(function () {
    Route::get('/officer/review/{appointment}', [AppointmentController::class, 'officerReview'])
        ->name('officer.review');
    Route::post('/officer/approve/{appointment}', [AppointmentController::class, 'officerApprove'])
        ->name('officer.approve');
    Route::post('/officer/reject/{appointment}', [AppointmentController::class, 'officerReject'])
        ->name('officer.reject');
});

require __DIR__.'/auth.php';
