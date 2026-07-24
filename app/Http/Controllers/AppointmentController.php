<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\User;
use App\Models\Visitor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AppointmentController extends Controller
{
    // ── Public: Booking (no auth) ─────────────────────────────────

    /** Step 1: Show booking form */
    public function book()
    {
        $departments = Department::active()->orderBy('name')->get();

        return view('appointments.book', compact('departments'));
    }

    /** Step 2: Get available slots for selected department + date (AJAX) */
    public function getSlots(Request $request)
    {
        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'date' => 'required|date|after_or_equal:today',
        ]);

        $department = Department::active()->findOrFail($request->department_id);

        if ($message = $this->closedDateMessage($request->date)) {
            return response()->json(['slots' => [], 'message' => $message]);
        }

        $slots = $department->getAvailableSlots($request->date);

        return response()->json(['slots' => $slots]);
    }

    /** Step 3: Submit booking */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'regex:/^9[678]\d{8}$/'],
            'email' => 'required|email|max:100',
            'citizenship_no' => 'nullable|string|max:50',
            'company_name' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:200',
            'department_id' => 'required|exists:departments,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required|date_format:H:i',
            'purpose' => 'required|string|max:500',
            'agenda' => 'required|string|max:1000',
        ]);

        $department = Department::active()->findOrFail($validated['department_id']);
        $this->ensureDateIsOpen($validated['appointment_date']);
        $this->ensureSlotIsAvailable(
            $department,
            $validated['appointment_date'],
            $validated['appointment_time']
        );

        DB::transaction(function () use ($validated, &$appointment) {
            // Find or create visitor by phone
            $visitor = Visitor::firstOrCreate(
                ['phone' => $validated['phone']],
                [
                    'full_name' => $validated['full_name'],
                    'email' => $validated['email'] ?? null,
                    'citizenship_no' => $validated['citizenship_no'] ?? null,
                    'company_name' => $validated['company_name'] ?? null,
                    'address' => $validated['address'] ?? null,
                ]
            );

            $slotAlreadyBooked = Appointment::where('department_id', $validated['department_id'])
                ->whereDate('appointment_date', $validated['appointment_date'])
                ->where('appointment_time', $validated['appointment_time'])
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->exists();

            if ($slotAlreadyBooked) {
                throw ValidationException::withMessages([
                    'appointment_time' => 'This time slot has already been booked. Please choose another available slot.',
                ]);
            }

            $appointment = Appointment::create([
                'visitor_id' => $visitor->id,
                'department_id' => $validated['department_id'],
                'appointment_date' => $validated['appointment_date'],
                'appointment_time' => $validated['appointment_time'],
                'purpose' => $validated['purpose'],
                'agenda' => $validated['agenda'],
                'status' => 'pending',
            ]);

            $this->recordActivity(
                $appointment,
                'created',
                'Appointment requested',
                'Visitor submitted a public appointment request.',
                null,
                ['source' => 'public']
            );
        });

        $appointment->load(['visitor', 'department']);
        $this->sendVisitorMailAfterResponse(
            $appointment,
            'emails.appointment-requested',
            "[NIA] Appointment Request Received - {$appointment->appointment_code}",
            ['trackingUrl' => $this->trackingUrl($appointment)],
            'Visitor request email failed',
            'The appointment was saved, but the request received email could not be sent.'
        );

        return redirect()
            ->route('appointments.confirmation', $appointment->appointment_code)
            ->with('success', 'Appointment request submitted. Please save your appointment code. Email notification will be sent shortly.');
    }

    /** Show confirmation page */
    public function confirmation(string $code)
    {
        $appointment = Appointment::where('appointment_code', $code)
            ->with(['visitor', 'department'])
            ->firstOrFail();

        return view('appointments.confirmation', compact('appointment'));
    }

    /** Public: check appointment status by code */
    public function track(Request $request)
    {
        $appointment = null;
        $trackingErrors = collect();

        if ($request->filled('code') && $request->filled('phone')) {
            $validator = Validator::make($request->only(['code', 'phone']), [
                'code' => 'required|string|max:20',
                'phone' => ['required', 'string', 'regex:/^9[678]\d{8}$/'],
            ]);

            if ($validator->passes()) {
                $validated = $validator->validated();

                $appointment = Appointment::with([
                    'visitor',
                    'department',
                ])
                    ->where('appointment_code', $validated['code'])
                    ->whereHas('visitor', fn ($query) => $query->where('phone', $validated['phone']))
                    ->first();
            } else {
                $trackingErrors = collect($validator->errors()->all());
            }
        }

        return view('appointments.track', compact('appointment', 'trackingErrors'));
    }

    // ── Admin / Receptionist ──────────────────────────────────────

    public function index(Request $request)
    {
        $user = auth()->user();

        abort_unless($user->can('view appointments'), 403);

        $query = Appointment::with(['visitor', 'department', 'staff'])
            ->latest('appointment_date');

        $this->scopeAppointmentsForUser($query, $user);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('department_id') && ! $user->isDepartmentAdmin()) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->date);
        }
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($query) use ($search) {
                $query->whereHas('visitor', fn ($q) => $q->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                )->orWhere('appointment_code', 'like', '%'.$search.'%');
            });
        }

        $appointments = $query->paginate(20)->withQueryString();
        $departments = Department::active()
            ->when($user->isDepartmentAdmin(), fn ($query) => $query->where('id', $user->department_id))
            ->get();

        return view('admin.appointments.index', compact('appointments', 'departments'));
    }

    public function show(Appointment $appointment)
    {
        $user = auth()->user();

        abort_unless($user->can('view appointments'), 403);

        $this->authorizeAppointmentVisible($appointment, $user);

        $appointment->load([
            'visitor',
            'department',
            'staff',
            'rescheduledFrom',
            'activities.actor',
        ]);

        return view('admin.appointments.show', compact('appointment'));
    }

    public function verify(Request $request)
    {
        $user = $request->user();

        abort_unless($user->can('view appointments'), 403);

        $appointment = null;

        if ($request->filled('code')) {
            $validated = $request->validate([
                'code' => ['required', 'string', 'max:20'],
            ]);

            $appointment = Appointment::with(['visitor', 'department', 'staff'])
                ->where('appointment_code', $validated['code'])
                ->first();

            if ($appointment) {
                $this->authorizeAppointmentVisible($appointment, $user);
            }
        }

        return view('admin.appointments.verify', compact('appointment'));
    }

    public function assign(Appointment $appointment)
    {
        abort_unless(auth()->user()->can('edit appointments'), 403);
        $this->authorizeAppointmentManagedByUser($appointment, auth()->user());
        $this->ensureAppointmentStatus($appointment, ['pending', 'rescheduled']);

        $appointment->load(['visitor', 'department']);

        $users = User::role('staff')
            ->where('is_active', true)
            ->where(
                'department_id',
                $appointment->department_id
            )
            ->orderBy('name')
            ->get();

        return view(
            'admin.appointments.assign',
            compact('appointment', 'users')
        );
    }

    public function assignStore(Request $request, Appointment $appointment)
    {
        abort_unless(auth()->user()->can('edit appointments'), 403);
        $this->authorizeAppointmentManagedByUser($appointment, $request->user());
        $this->ensureAppointmentStatus($appointment, ['pending', 'rescheduled']);

        $request->validate([
            'user_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) use ($appointment) {
                    $validOfficer = User::role('staff')
                        ->where('id', $value)
                        ->where('is_active', true)
                        ->where('department_id', $appointment->department_id)
                        ->exists();

                    if (! $validOfficer) {
                        $fail('Please choose an active officer from the appointment department.');
                    }
                },
            ],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $appointment->load(['visitor', 'department']);

        $appointment->update([
            'user_id' => $request->user_id,
            'approval_token' => Str::random(64),
        ]);

        $officer = User::findOrFail($request->user_id);

        $this->recordActivity(
            $appointment,
            'assigned',
            'Officer assigned',
            trim("Assigned to {$officer->name}.".($request->filled('remarks') ? "\n\nRemarks: {$request->remarks}" : '')),
            $request->user(),
            [
                'officer_id' => $officer->id,
                'officer_email' => $officer->email,
                'remarks' => $request->remarks,
            ]
        );

        $reviewUrl = URL::temporarySignedRoute(
            'officer.review',
            now()->addDays(2),
            [
                'appointment' => $appointment,
                'token' => $appointment->approval_token,
            ]
        );

        $emailSent = $this->sendMailSafely(
            'emails.appointment-assigned',
            [
                'appointment' => $appointment,
                'officer' => $officer,
                'reviewUrl' => $reviewUrl,
                'remarks' => $request->remarks,
            ],
            function ($message) use ($officer, $appointment) {
                $message->to($officer->email)
                    ->subject("[NIA] Appointment Review Required - {$appointment->appointment_code}");
            }
        );

        $message = $emailSent
            ? 'Officer assigned successfully and email sent.'
            : 'Officer assigned successfully, but email could not be sent. Please check Railway SMTP variables.';

        if (! $emailSent) {
            $this->recordActivity(
                $appointment,
                'email_failed',
                'Officer email failed',
                'The officer assignment was saved, but the review email could not be sent.',
                $request->user(),
                ['officer_id' => $officer->id, 'officer_email' => $officer->email]
            );
        }

        return redirect()
            ->route('admin.appointments.index')
            ->with($emailSent ? 'success' : 'warning', $message);
    }

    public function forward(Appointment $appointment)
    {
        $this->authorizeAppointmentForward($appointment);
        $this->ensureAppointmentStatus($appointment, ['pending', 'confirmed', 'rescheduled']);

        $appointment->load(['visitor', 'department', 'staff']);
        $departments = Department::active()
            ->when(
                auth()->user()->isDepartmentAdmin() || auth()->user()->isReceptionist(),
                fn ($query) => $query->where('id', auth()->user()->department_id)
            )
            ->orderBy('name')
            ->get();
        $selectedDepartmentId = request('department_id', old('department_id', $appointment->department_id));
        if (auth()->user()->isDepartmentAdmin() || auth()->user()->isReceptionist()) {
            $selectedDepartmentId = auth()->user()->department_id;
        }
        $users = $this->forwardableUsers($appointment, $selectedDepartmentId)->get();

        return view('admin.appointments.forward', compact('appointment', 'departments', 'selectedDepartmentId', 'users'));
    }

    public function forwardStore(Request $request, Appointment $appointment)
    {
        $this->authorizeAppointmentForward($appointment);
        $this->ensureAppointmentStatus($appointment, ['pending', 'confirmed', 'rescheduled']);

        $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'user_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) use ($appointment, $request) {
                    $validOfficer = $this->forwardableUsers($appointment, $request->department_id)
                        ->where('id', $value)
                        ->exists();

                    if (! $validOfficer) {
                        $fail('Please choose an active officer, secretary, or employee from the selected department.');
                    }
                },
            ],
            'remarks' => 'required|string|max:1000',
        ]);

        if ($request->user()->isDepartmentAdmin() || $request->user()->isReceptionist()) {
            abort_unless((int) $request->department_id === (int) $request->user()->department_id, 403);
        }

        $appointment->load(['visitor', 'staff', 'department']);
        $previousOfficer = $appointment->staff;
        $newOfficer = User::findOrFail($request->user_id);

        $appointment->update([
            'user_id' => $newOfficer->id,
            'department_id' => $request->department_id,
            'approval_token' => in_array($appointment->status, ['pending', 'rescheduled'], true) ? Str::random(64) : null,
        ]);

        $this->recordActivity(
            $appointment,
            'forwarded',
            'Appointment forwarded',
            $request->remarks,
            $request->user(),
            [
                'from_user_id' => $previousOfficer?->id,
                'from_user_name' => $previousOfficer?->name,
                'to_user_id' => $newOfficer->id,
                'to_user_name' => $newOfficer->name,
                'to_user_email' => $newOfficer->email,
                'to_department_id' => $request->department_id,
                'to_department_name' => $newOfficer->department?->name,
            ]
        );

        $reviewUrl = in_array($appointment->status, ['pending', 'rescheduled'], true)
            ? URL::temporarySignedRoute(
                'officer.review',
                now()->addDays(2),
                [
                    'appointment' => $appointment,
                    'token' => $appointment->approval_token,
                ]
            )
            : null;

        $emailSent = $this->sendMailSafely(
            'emails.appointment-forwarded',
            [
                'appointment' => $appointment,
                'officer' => $newOfficer,
                'reviewUrl' => $reviewUrl,
                'remarks' => $request->remarks,
            ],
            function ($message) use ($newOfficer, $appointment) {
                $message->to($newOfficer->email)
                    ->subject("[NIA] Appointment Forwarded for Review - {$appointment->appointment_code}");
            }
        );

        if (! $emailSent) {
            $this->recordActivity(
                $appointment,
                'email_failed',
                'Forward email failed',
                'The appointment was forwarded, but the review email could not be sent.',
                $request->user(),
                ['to_user_id' => $newOfficer->id, 'to_user_email' => $newOfficer->email]
            );
        }

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with(
                $emailSent ? 'success' : 'warning',
                $emailSent
                    ? "Appointment forwarded to {$newOfficer->name} and email sent."
                    : "Appointment forwarded to {$newOfficer->name}, but email could not be sent."
            );
    }

    public function reschedule(Appointment $appointment)
    {
        $this->authorizeAppointmentReschedule($appointment);
        $this->ensureAppointmentStatus($appointment, ['pending', 'confirmed', 'rescheduled']);

        $appointment->load(['visitor', 'department', 'staff']);

        return view('admin.appointments.reschedule', compact('appointment'));
    }

    public function rescheduleStore(Request $request, Appointment $appointment)
    {
        $this->authorizeAppointmentReschedule($appointment);
        $this->ensureAppointmentStatus($appointment, ['pending', 'confirmed', 'rescheduled']);

        $validated = $request->validate([
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required|date_format:H:i',
            'reason' => 'required|string|max:1000',
        ]);

        $appointment->load(['department']);
        $this->ensureDateIsOpen($validated['appointment_date']);
        $this->ensureSlotIsAvailableForAppointment(
            $appointment,
            $validated['appointment_date'],
            $validated['appointment_time']
        );

        $oldDate = $appointment->appointment_date->format('d M Y');
        $oldTime = Carbon::parse($appointment->appointment_time)->format('h:i A');

        $appointment->update([
            'appointment_date' => $validated['appointment_date'],
            'appointment_time' => $validated['appointment_time'],
            'status' => 'rescheduled',
            'notes' => trim(($appointment->notes ? $appointment->notes."\n\n" : '').'Reschedule reason: '.$validated['reason']),
        ]);

        $newDate = Carbon::parse($validated['appointment_date'])->format('d M Y');
        $newTime = Carbon::parse($validated['appointment_time'])->format('h:i A');

        $this->recordActivity(
            $appointment,
            'rescheduled',
            'Appointment rescheduled',
            $validated['reason'],
            $request->user(),
            [
                'old_date' => $oldDate,
                'old_time' => $oldTime,
                'new_date' => $newDate,
                'new_time' => $newTime,
            ]
        );

        if ($appointment->visitor?->email) {
            $emailSent = $this->sendVisitorMail(
                $appointment,
                'emails.appointment-rescheduled',
                "[NIA] Appointment Rescheduled - {$appointment->appointment_code}",
                [
                    'reason' => $validated['reason'],
                    'trackingUrl' => $this->trackingUrl($appointment),
                ]
            );

            if (! $emailSent) {
                $this->recordActivity(
                    $appointment,
                    'email_failed',
                    'Visitor reschedule email failed',
                    'The appointment was rescheduled, but the visitor email could not be sent.',
                    $request->user(),
                    ['visitor_email' => $appointment->visitor->email]
                );
            }
        }

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with(
                isset($emailSent) && ! $emailSent ? 'warning' : 'success',
                isset($emailSent) && ! $emailSent
                    ? "Appointment rescheduled to {$newDate} at {$newTime}, but visitor email could not be sent."
                    : "Appointment rescheduled to {$newDate} at {$newTime} and visitor notified."
            );
    }

    public function confirm(Request $request, Appointment $appointment)
    {
        $this->authorizeAppointmentDecision($appointment, $request->user(), 'confirm appointments');
        $this->ensureAppointmentStatus($appointment, ['pending', 'rescheduled']);

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $appointment->confirm();

        $this->recordActivity(
            $appointment,
            'confirmed',
            'Appointment confirmed',
            $validated['remarks'] ?? 'Appointment was confirmed.',
            $request->user()
        );

        if ($appointment->visitor && $appointment->visitor->email) {
            $emailSent = $this->sendMailSafely(
                'emails.appointment-confirmed',
                compact('appointment'),
                function ($message) use ($appointment) {
                    $message->to($appointment->visitor->email)
                        ->subject("[NIA] Appointment Confirmed - {$appointment->appointment_code}");
                }
            );
        }

        if (isset($emailSent) && ! $emailSent) {
            $this->recordActivity(
                $appointment,
                'email_failed',
                'Visitor email failed',
                'The appointment was confirmed, but the visitor email could not be sent.',
                auth()->user(),
                ['visitor_email' => $appointment->visitor->email]
            );
        }

        $message = isset($emailSent) && ! $emailSent
            ? "Appointment {$appointment->appointment_code} confirmed, but email could not be sent."
            : "Appointment {$appointment->appointment_code} confirmed and email sent.";

        return back()->with(
            isset($emailSent) && ! $emailSent ? 'warning' : 'success',
            $message
        );
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        $this->authorizeAppointmentDecision($appointment, $request->user(), 'cancel appointments');
        $this->ensureAppointmentStatus($appointment, ['pending', 'confirmed', 'rescheduled']);
        $validated = $request->validate(['reason' => 'required|string|max:1000']);

        $appointment->cancel($validated['reason']);

        $this->recordActivity(
            $appointment,
            'cancelled',
            'Appointment cancelled',
            $validated['reason'],
            $request->user()
        );

        if ($appointment->visitor?->email) {
            $emailSent = $this->sendVisitorMail(
                $appointment,
                'emails.appointment-cancelled',
                "[NIA] Appointment Cancelled - {$appointment->appointment_code}",
                ['reason' => $validated['reason']]
            );

            if (! $emailSent) {
                $this->recordActivity(
                    $appointment,
                    'email_failed',
                    'Visitor cancellation email failed',
                    'The appointment was cancelled, but the visitor email could not be sent.',
                    $request->user(),
                    ['visitor_email' => $appointment->visitor->email]
                );
            }
        }

        return back()->with(
            isset($emailSent) && ! $emailSent ? 'warning' : 'success',
            isset($emailSent) && ! $emailSent
                ? "Appointment {$appointment->appointment_code} cancelled, but visitor email could not be sent."
                : "Appointment {$appointment->appointment_code} cancelled and visitor notified."
        );
    }

    public function markComplete(Appointment $appointment)
    {
        abort_unless(auth()->user()->can('mark complete appointments'), 403);
        $this->authorizeAppointmentManagedByUser($appointment, auth()->user());
        $this->ensureAppointmentStatus($appointment, ['confirmed']);
        $appointment->markCompleted();

        $this->recordActivity(
            $appointment,
            'completed',
            'Appointment completed',
            'Appointment was marked completed.',
            auth()->user()
        );

        return back()->with('success', 'Appointment marked as completed.');
    }

    public function markNoShow(Appointment $appointment)
    {
        abort_unless(auth()->user()->can('mark no-show appointments'), 403);
        $this->authorizeAppointmentManagedByUser($appointment, auth()->user());
        $this->ensureAppointmentStatus($appointment, ['confirmed']);
        $appointment->markNoShow();

        $this->recordActivity(
            $appointment,
            'no_show',
            'Marked no-show',
            'Visitor did not attend the appointment.',
            auth()->user()
        );

        return back()->with('success', 'Appointment marked as no-show.');
    }

    /** Walk-in registration by receptionist */
    public function walkin()
    {
        abort_unless(auth()->user()->can('create appointments'), 403);
        $departments = Department::active()->orderBy('name')->get();

        return view('admin.appointments.walkin', compact('departments'));
    }

    public function walkinStore(Request $request)
    {
        abort_unless(auth()->user()->can('create appointments'), 403);

        $validated = $request->validate([
            'full_name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'regex:/^9[678]\d{8}$/'],
            'email' => 'nullable|email',
            'department_id' => 'required|exists:departments,id',
            'appointment_time' => 'required|date_format:H:i',
            'purpose' => 'required|string|max:500',
            'agenda' => 'nullable|string|max:1000',
        ]);

        $department = Department::active()->findOrFail($validated['department_id']);
        $appointmentDate = today()->toDateString();

        $this->ensureDateIsOpen($appointmentDate);
        $this->ensureSlotIsAvailable($department, $appointmentDate, $validated['appointment_time']);

        DB::transaction(function () use ($validated, $appointmentDate, &$appointment) {

            $visitor = Visitor::firstOrCreate(
                ['phone' => $validated['phone']],
                [
                    'full_name' => $validated['full_name'],
                    'email' => $validated['email'] ?? null,
                ]
            );

            $slotAlreadyBooked = Appointment::where('department_id', $validated['department_id'])
                ->whereDate('appointment_date', $appointmentDate)
                ->where('appointment_time', $validated['appointment_time'])
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->exists();

            if ($slotAlreadyBooked) {
                throw ValidationException::withMessages([
                    'appointment_time' => 'This time slot has already been booked. Please choose another available slot.',
                ]);
            }

            $appointment = Appointment::create([
                'visitor_id' => $visitor->id,
                'department_id' => $validated['department_id'],
                'appointment_date' => $appointmentDate,
                'appointment_time' => $validated['appointment_time'],
                'purpose' => $validated['purpose'],
                'agenda' => $validated['agenda'] ?? null,
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'notes' => 'Walk-in registration',
            ]);

            $this->recordActivity(
                $appointment,
                'created',
                'Walk-in appointment registered',
                'Appointment was registered at the reception desk.',
                auth()->user(),
                ['source' => 'walk-in']
            );

            $this->recordActivity(
                $appointment,
                'confirmed',
                'Walk-in appointment confirmed',
                'Walk-in appointment was confirmed immediately.',
                auth()->user()
            );
        });

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with('success', "Walk-in registered: {$appointment->appointment_code}");
    }

    public function officerReview(Request $request, Appointment $appointment)
    {
        $this->ensureValidOfficerToken($request, $appointment);

        $appointment->load(['visitor', 'department', 'staff']);

        $approveUrl = URL::temporarySignedRoute(
            'officer.approve',
            now()->addDays(2),
            ['appointment' => $appointment, 'token' => $appointment->approval_token]
        );
        $rejectUrl = URL::temporarySignedRoute(
            'officer.reject',
            now()->addDays(2),
            ['appointment' => $appointment, 'token' => $appointment->approval_token]
        );

        return view('admin.appointments.officer-review', compact('appointment', 'approveUrl', 'rejectUrl'));
    }

    public function officerApprove(Request $request, Appointment $appointment)
    {
        $this->ensureValidOfficerToken($request, $appointment);

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $appointment->load(['visitor', 'department']);

        $appointment->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
            'officer_reviewed_at' => now(),
            'approval_token' => null,
        ]);

        $this->recordActivity(
            $appointment,
            'approved',
            'Officer approved appointment',
            $validated['remarks'] ?? 'Assigned officer approved the appointment through the secure review link.',
            null
        );

        if ($appointment->visitor?->email) {
            $this->sendMailSafely(
                'emails.appointment-confirmed',
                compact('appointment'),
                function ($message) use ($appointment) {
                    $message->to($appointment->visitor->email)
                        ->subject("[NIA] Appointment Confirmed - {$appointment->appointment_code}");
                }
            );
        }

        return view('admin.appointments.officer-approved');
    }

    public function officerReject(Request $request, Appointment $appointment)
    {
        $this->ensureValidOfficerToken($request, $appointment);

        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:1000'],
        ]);

        $appointment->load(['visitor', 'department']);

        $appointment->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['remarks'],
            'officer_reviewed_at' => now(),
            'approval_token' => null,
        ]);

        $this->recordActivity(
            $appointment,
            'rejected',
            'Officer rejected appointment',
            $validated['remarks'],
            null
        );

        if ($appointment->visitor?->email) {
            $this->sendMailSafely(
                'emails.appointment-rejected',
                compact('appointment'),
                function ($message) use ($appointment) {
                    $message->to($appointment->visitor->email)
                        ->subject("[NIA] Appointment Rejected - {$appointment->appointment_code}");
                }
            );
        }

        return view('admin.appointments.officer-rejected');
    }

    private function ensureValidOfficerToken(Request $request, Appointment $appointment): void
    {
        if (! $appointment->approval_token || ! hash_equals($appointment->approval_token, (string) $request->token)) {
            abort(403);
        }

        if ($appointment->officer_reviewed_at || ! in_array($appointment->status, ['pending', 'rescheduled'], true)) {
            throw ValidationException::withMessages([
                'appointment' => 'This appointment has already been reviewed.',
            ]);
        }
    }

    private function sendMailSafely(string $view, array $data, callable $callback): bool
    {
        try {
            Mail::send($view, $data, $callback);

            return true;
        } catch (Throwable $exception) {
            Log::error('Appointment email could not be sent.', [
                'view' => $view,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function sendVisitorMail(Appointment $appointment, string $view, string $subject, array $data = []): bool
    {
        if (! $appointment->visitor?->email) {
            return true;
        }

        return $this->sendMailSafely(
            $view,
            ['appointment' => $appointment, ...$data],
            function ($message) use ($appointment, $subject) {
                $message->to($appointment->visitor->email)
                    ->subject($subject);
            }
        );
    }

    private function sendVisitorMailAfterResponse(
        Appointment $appointment,
        string $view,
        string $subject,
        array $data = [],
        ?string $failureTitle = null,
        ?string $failureDescription = null
    ): void {
        if (! $appointment->visitor?->email) {
            return;
        }

        $appointmentId = $appointment->id;

        dispatch(function () use ($appointmentId, $view, $subject, $data, $failureTitle, $failureDescription) {
            $appointment = Appointment::with(['visitor', 'department'])->find($appointmentId);

            if (! $appointment?->visitor?->email) {
                return;
            }

            try {
                Mail::send(
                    $view,
                    ['appointment' => $appointment, ...$data],
                    function ($message) use ($appointment, $subject) {
                        $message->to($appointment->visitor->email)
                            ->subject($subject);
                    }
                );
            } catch (Throwable $exception) {
                Log::error('Appointment email could not be sent after response.', [
                    'appointment_id' => $appointment->id,
                    'view' => $view,
                    'message' => $exception->getMessage(),
                ]);

                if ($failureTitle) {
                    try {
                        $appointment->activities()->create([
                            'actor_id' => null,
                            'action' => 'email_failed',
                            'title' => $failureTitle,
                            'description' => $failureDescription,
                            'metadata' => ['visitor_email' => $appointment->visitor->email],
                        ]);
                    } catch (Throwable $activityException) {
                        Log::warning('Appointment email failure activity could not be recorded.', [
                            'appointment_id' => $appointment->id,
                            'message' => $activityException->getMessage(),
                        ]);
                    }
                }
            }
        })->afterResponse();
    }

    private function trackingUrl(Appointment $appointment): string
    {
        return route('appointments.track', [
            'code' => $appointment->appointment_code,
            'phone' => $appointment->visitor?->phone,
        ]);
    }

    private function ensureAppointmentStatus(Appointment $appointment, array $allowedStatuses): void
    {
        if (! in_array($appointment->status, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'appointment' => 'This action is not allowed for the current appointment status.',
            ]);
        }
    }

    private function authorizeAppointmentForward(Appointment $appointment): void
    {
        $user = auth()->user();
        abort_unless($user->can('edit appointments') || $user->isStaff(), 403);

        if ($user->isDepartmentAdmin() || $user->isReceptionist()) {
            $this->authorizeAppointmentManagedByUser($appointment, $user);

            return;
        }

        if ($user->isStaff() && ! $user->isAdmin() && ! $user->isReceptionist()) {
            abort_unless($appointment->user_id === $user->id, 403);
        }
    }

    private function authorizeAppointmentReschedule(Appointment $appointment): void
    {
        $user = auth()->user();
        abort_unless($user->can('edit appointments') || $user->isStaff(), 403);

        if ($user->isDepartmentAdmin() || $user->isReceptionist()) {
            $this->authorizeAppointmentManagedByUser($appointment, $user);

            return;
        }

        if ($user->isStaff() && ! $user->isAdmin() && ! $user->isReceptionist()) {
            abort_unless($appointment->user_id === $user->id, 403);
        }
    }

    private function forwardableUsers(Appointment $appointment, int|string|null $departmentId = null)
    {
        return User::role('staff')
            ->with('department')
            ->where('is_active', true)
            ->where('department_id', $departmentId ?: $appointment->department_id)
            ->where('id', '!=', $appointment->user_id)
            ->orderBy('name');
    }

    private function scopeAppointmentsForUser($query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isDepartmentAdmin()) {
            $query->where('department_id', $user->department_id);

            return;
        }

        if ($user->isReceptionist() && $user->department_id) {
            $query->where('department_id', $user->department_id);

            return;
        }

        if ($user->isStaff()) {
            $query->where('user_id', $user->id);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    private function authorizeAppointmentVisible(Appointment $appointment, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isDepartmentAdmin() || $user->isReceptionist()) {
            abort_unless((int) $appointment->department_id === (int) $user->department_id, 403);

            return;
        }

        if ($user->isStaff()) {
            abort_unless((int) $appointment->user_id === (int) $user->id, 403);

            return;
        }

        abort(403);
    }

    private function authorizeAppointmentManagedByUser(Appointment $appointment, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isDepartmentAdmin() || $user->isReceptionist()) {
            abort_unless((int) $appointment->department_id === (int) $user->department_id, 403);

            return;
        }

        abort(403);
    }

    private function authorizeAppointmentDecision(Appointment $appointment, User $user, string $permission): void
    {
        if ($user->can($permission)) {
            $this->authorizeAppointmentManagedByUser($appointment, $user);

            return;
        }

        if ($user->isStaff() && (int) $appointment->user_id === (int) $user->id) {
            return;
        }

        abort(403);
    }

    private function recordActivity(
        Appointment $appointment,
        string $action,
        string $title,
        ?string $description = null,
        ?User $actor = null,
        array $metadata = []
    ): void {
        try {
            $appointment->activities()->create([
                'actor_id' => $actor?->id,
                'action' => $action,
                'title' => $title,
                'description' => $description,
                'metadata' => $metadata ?: null,
            ]);
        } catch (Throwable $exception) {
            Log::warning('Appointment activity could not be recorded.', [
                'appointment_id' => $appointment->id,
                'action' => $action,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function ensureDateIsOpen(string $date): void
    {
        if ($message = $this->closedDateMessage($date)) {
            throw ValidationException::withMessages([
                'appointment_date' => $message,
            ]);
        }
    }

    private function ensureSlotIsAvailable(Department $department, string $date, string $time): void
    {
        $slot = collect($department->getAvailableSlots($date))
            ->firstWhere('time', $time);

        if (! $slot) {
            throw ValidationException::withMessages([
                'appointment_time' => 'Please choose a valid time slot for the selected department.',
            ]);
        }

        if (! $slot['available']) {
            throw ValidationException::withMessages([
                'appointment_time' => 'This time slot has already been booked. Please choose another available slot.',
            ]);
        }
    }

    private function ensureSlotIsAvailableForAppointment(Appointment $appointment, string $date, string $time): void
    {
        $slot = collect($appointment->department->getAvailableSlots($date))
            ->firstWhere('time', $time);

        if (! $slot) {
            throw ValidationException::withMessages([
                'appointment_time' => 'Please choose a valid time slot for the selected department.',
            ]);
        }

        $slotAlreadyBooked = Appointment::where('department_id', $appointment->department_id)
            ->whereDate('appointment_date', $date)
            ->where('appointment_time', $time)
            ->where('id', '!=', $appointment->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->exists();

        if ($slotAlreadyBooked) {
            throw ValidationException::withMessages([
                'appointment_time' => 'This time slot has already been booked. Please choose another available slot.',
            ]);
        }

        $dailyCount = Appointment::where('department_id', $appointment->department_id)
            ->whereDate('appointment_date', $date)
            ->where('id', '!=', $appointment->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->count();

        if ($dailyCount >= $appointment->department->max_appointments_per_day) {
            throw ValidationException::withMessages([
                'appointment_date' => 'The selected department has reached its appointment limit for this date.',
            ]);
        }
    }

    private function closedDateMessage(string $date): ?string
    {
        $dayOfWeek = Carbon::parse($date)->dayOfWeek;

        if ($dayOfWeek === Carbon::SATURDAY) {
            return 'NIA is closed on Saturdays.';
        }

        $holiday = Holiday::active()
            ->whereDate('holiday_date', $date)
            ->first();

        if ($holiday) {
            return "NIA is closed on {$holiday->name_en}.";
        }

        return null;
    }
}
