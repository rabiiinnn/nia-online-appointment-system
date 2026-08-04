<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InternalMeetingRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffAvailabilityController;
use Illuminate\Support\Facades\Route;

// ── PUBLIC ROUTES ────────────────────────────────────────────────

Route::redirect('/', '/appointment/book');

// Online Appointment Booking (no login required)
Route::prefix('appointment')->name('appointments.')->group(function () {
    Route::get('/book', [AppointmentController::class, 'book'])->middleware('throttle:60,1')->name('book');
    Route::post('/book', [AppointmentController::class, 'store'])->middleware('throttle:appointment-booking')->name('store');
    Route::get('/slots', [AppointmentController::class, 'getSlots'])->middleware('throttle:60,1')->name('slots');  // AJAX
    Route::get('/track', [AppointmentController::class, 'track'])->middleware('throttle:20,1')->name('track');
    Route::get('/confirmation/{code}', [AppointmentController::class, 'confirmation'])
        ->middleware(['signed', 'throttle:20,1'])
        ->name('confirmation');
});

Route::view('/privacy', 'privacy')->name('privacy');

// ── AUTHENTICATED ROUTES ─────────────────────────────────────────

Route::middleware(['auth', 'active', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/feed', [NotificationController::class, 'feed'])->name('feed');
        Route::patch('/preferences', [NotificationController::class, 'updatePreferences'])->name('preferences');
        Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
        Route::get('/{notification}/open', [NotificationController::class, 'open'])->name('open');
        Route::post('/{notification}/read', [NotificationController::class, 'read'])->name('read');
    });

    Route::get('/availability', [StaffAvailabilityController::class, 'index'])->name('availability.index');
    Route::post('/availability', [StaffAvailabilityController::class, 'store'])->name('availability.store');
    Route::delete('/availability/{availability}', [StaffAvailabilityController::class, 'destroy'])->name('availability.destroy');

    Route::prefix('internal-requests')->name('internal-requests.')->group(function () {
        Route::get('/', [InternalMeetingRequestController::class, 'index'])->name('index');
        Route::get('/create', [InternalMeetingRequestController::class, 'create'])->name('create');
        Route::post('/', [InternalMeetingRequestController::class, 'store'])->name('store');
        Route::get('/{internalRequest}', [InternalMeetingRequestController::class, 'show'])->name('show');
        Route::post('/{internalRequest}/status', [InternalMeetingRequestController::class, 'updateStatus'])->name('status');
        Route::post('/{internalRequest}/forward', [InternalMeetingRequestController::class, 'forward'])->name('forward');
        Route::get('/{internalRequest}/slots', [InternalMeetingRequestController::class, 'slots'])->name('slots');
        Route::post('/{internalRequest}/reschedule', [InternalMeetingRequestController::class, 'reschedule'])->name('reschedule');
    });

    // ── Admin / Receptionist Panel ────────────────────────────────
    Route::prefix('admin')->name('admin.')->group(function () {

        // Departments (Admin only)
        Route::resource('departments', DepartmentController::class);
        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

        Route::get('reports', ReportController::class)->name('reports.index');
        Route::get('audit-logs', AuditLogController::class)->name('audit-logs.index');

        // Appointments management
        Route::prefix('appointments')->name('appointments.')->group(function () {
            Route::get('/', [AppointmentController::class, 'index'])->name('index');
            Route::get('/verify', [AppointmentController::class, 'verify'])->name('verify');
            Route::get('/walkin/new', [AppointmentController::class, 'walkin'])->name('walkin');
            Route::post('/walkin/new', [AppointmentController::class, 'walkinStore'])->name('walkin.store');
            Route::get('/pre-approved/new', [AppointmentController::class, 'manual'])->name('manual');
            Route::get('/pre-approved/slots', [AppointmentController::class, 'manualSlots'])->name('manual.slots');
            Route::post('/pre-approved/new', [AppointmentController::class, 'manualStore'])->name('manual.store');
            Route::get('/{appointment}', [AppointmentController::class, 'show'])->name('show');
            Route::get('/{appointment}/assign', [AppointmentController::class, 'assign'])->name('assign');
            Route::post('/{appointment}/assign', [AppointmentController::class, 'assignStore'])->name('assign.store');
            Route::get('/{appointment}/forward', [AppointmentController::class, 'forward'])->name('forward');
            Route::post('/{appointment}/forward', [AppointmentController::class, 'forwardStore'])->name('forward.store');
            Route::get('/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('reschedule');
            Route::get('/{appointment}/reschedule-slots', [AppointmentController::class, 'rescheduleSlots'])->name('reschedule.slots');
            Route::post('/{appointment}/reschedule', [AppointmentController::class, 'rescheduleStore'])->name('reschedule.store');
            Route::post('/{appointment}/confirm', [AppointmentController::class, 'confirm'])->name('confirm');
            Route::post('/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('cancel');
            Route::post('/{appointment}/complete', [AppointmentController::class, 'markComplete'])->name('complete');
            Route::post('/{appointment}/no-show', [AppointmentController::class, 'markNoShow'])->name('no-show');
            Route::post('/{appointment}/remarks', [AppointmentController::class, 'addRemark'])->name('remarks.store');
            Route::post('/notes/{note}/complete', [AppointmentController::class, 'completeFollowUp'])->name('notes.complete');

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
    Route::post('/officer/reschedule-slots/{appointment}', [AppointmentController::class, 'officerRescheduleSlots'])
        ->name('officer.reschedule.slots');
    Route::post('/officer/reschedule/{appointment}', [AppointmentController::class, 'officerReschedule'])
        ->name('officer.reschedule');
});

require __DIR__.'/auth.php';
