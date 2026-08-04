<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentNote;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\User;
use App\Models\Visitor;
use App\Services\AppointmentNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AppointmentController extends Controller
{
    public function __construct(private readonly AppointmentNotificationService $appointmentNotifications) {}

    // ── Public: Booking (no auth) ─────────────────────────────────

    /** Step 1: Show booking form */
    public function book(Request $request)
    {
        $this->ensureProductionCaptchaIsReady();

        $departments = Department::active()->orderBy('name')->get();
        $hosts = User::with('department')
            ->where('is_active', true)
            ->whereNotNull('department_id')
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['staff', 'department_admin']))
            ->orderBy('name')
            ->get();
        $recaptchaSiteKey = $this->recaptchaSiteKey();
        $captcha = $recaptchaSiteKey ? null : $this->createBookingCaptcha($request);

        return view('appointments.book', compact('departments', 'hosts', 'captcha', 'recaptchaSiteKey'));
    }

    /** Step 2: Get available slots for selected department + date (AJAX) */
    public function getSlots(Request $request)
    {
        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'host_user_id' => ['nullable', 'exists:users,id'],
            'date' => 'required|date|after_or_equal:today',
        ]);

        $department = Department::active()->findOrFail($request->department_id);
        $hostUserId = $this->validatedHostId($request->input('host_user_id'), $department->id);

        if ($message = $this->closedDateMessage($request->date)) {
            return response()->json(['slots' => [], 'message' => $message]);
        }

        $slots = $department->getAvailableSlots($request->date, null, $hostUserId);

        return response()->json(['slots' => $slots]);
    }

    /** Step 3: Submit booking */
    public function store(Request $request)
    {
        $this->ensureProductionCaptchaIsReady();

        $captchaEnabled = (bool) config('appointments.booking.captcha_enabled', true);
        $usesRecaptcha = $captchaEnabled && $this->recaptchaIsConfigured();
        $captchaIsValid = ! $captchaEnabled || $usesRecaptcha || $this->consumeBookingCaptcha(
            $request,
            (string) $request->input('captcha_token'),
            (string) $request->input('captcha_answer')
        );

        $rules = [
            'full_name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'regex:/^9[678]\d{8}$/'],
            'email' => 'required|email|max:100',
            'citizenship_no' => 'nullable|string|max:50',
            'company_name' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:200',
            'department_id' => 'required|exists:departments,id',
            'host_user_id' => [
                'nullable',
                'exists:users,id',
                function ($attribute, $value, $fail) use ($request) {
                    if (! $value) {
                        return;
                    }

                    $validHost = User::whereKey($value)
                        ->where('is_active', true)
                        ->where('department_id', $request->department_id)
                        ->whereHas('roles', fn ($query) => $query->whereIn('name', ['staff', 'department_admin']))
                        ->exists();

                    if (! $validHost) {
                        $fail('Please choose an active meeting host from the selected department.');
                    }
                },
            ],
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required|date_format:H:i',
            'purpose' => 'required|string|max:500',
            'agenda' => 'required|string|max:1000',
            'privacy_acknowledged' => ['accepted'],
        ];

        if ($usesRecaptcha) {
            $rules['g-recaptcha-response'] = ['required', 'string', 'max:4096'];
        } elseif ($captchaEnabled) {
            $rules['captcha_token'] = ['required', 'string', 'size:40'];
            $rules['captcha_answer'] = [
                'required',
                'integer',
                function (string $attribute, mixed $value, $fail) use ($captchaIsValid) {
                    if (! $captchaIsValid) {
                        $fail('The human verification answer is incorrect or has expired. Please try the new question.');
                    }
                },
            ];
        }

        $validated = $request->validate($rules, [
            'captcha_answer.required' => 'Please answer the human verification question.',
            'captcha_token.required' => 'The human verification question is missing. Please reload the booking page.',
            'g-recaptcha-response.required' => 'Please complete the “I’m not a robot” verification.',
        ]);

        if ($usesRecaptcha) {
            $this->verifyRecaptcha($validated['g-recaptcha-response'], $request->ip());
        }

        $this->ensurePhoneCanBook($validated['phone']);

        $department = Department::active()->findOrFail($validated['department_id']);
        $this->ensureDateIsOpen($validated['appointment_date']);
        $this->ensureSlotIsAvailable(
            $department,
            $validated['appointment_date'],
            $validated['appointment_time'],
            isset($validated['host_user_id']) ? (int) $validated['host_user_id'] : null
        );

        DB::transaction(function () use ($validated, &$appointment) {
            $lockedDepartment = Department::whereKey($validated['department_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureSlotIsAvailable(
                $lockedDepartment,
                $validated['appointment_date'],
                $validated['appointment_time'],
                isset($validated['host_user_id']) ? (int) $validated['host_user_id'] : null
            );

            // Keep an appointment-time snapshot instead of silently reusing or
            // overwriting personal details from an earlier visit with this phone.
            $visitor = Visitor::create([
                'phone' => $validated['phone'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'] ?? null,
                'citizenship_no' => $validated['citizenship_no'] ?? null,
                'company_name' => $validated['company_name'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);

            $slotAlreadyBooked = Appointment::where('department_id', $validated['department_id'])
                ->whereDate('appointment_date', $validated['appointment_date'])
                ->where('appointment_time', $validated['appointment_time'])
                ->when(
                    ! empty($validated['host_user_id']),
                    fn ($query) => $query->where('user_id', $validated['host_user_id'])
                )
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
                'user_id' => $validated['host_user_id'] ?? null,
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

        RateLimiter::hit($this->bookingPhoneRateLimitKey($validated['phone']), 86400);

        $appointment->load(['visitor', 'department']);
        $this->appointmentNotifications->requested($appointment);
        $this->sendVisitorMailAfterResponse(
            $appointment,
            'emails.appointment-requested',
            "[NIA] Appointment Request Received - {$appointment->appointment_code}",
            ['trackingUrl' => $this->trackingUrl($appointment)],
            'Visitor request email failed',
            'The appointment was saved, but the request received email could not be sent.'
        );

        $confirmationUrl = URL::temporarySignedRoute(
            'appointments.confirmation',
            now()->addMinutes(30),
            ['code' => $appointment->appointment_code]
        );

        return redirect()
            ->to($confirmationUrl)
            ->with('success', 'Appointment request submitted. Please save your appointment code. Email notification will be sent shortly.');
    }

    /** Show confirmation page */
    public function confirmation(string $code)
    {
        $appointment = Appointment::where('appointment_code', $code)
            ->with(['visitor', 'department'])
            ->firstOrFail();

        $trackingUrl = $this->trackingUrl($appointment);

        return view('appointments.confirmation', compact('appointment', 'trackingUrl'));
    }

    /** Public: check appointment status by code */
    public function track(Request $request)
    {
        $appointment = null;
        $trackingErrors = collect();

        if ($request->hasValidSignature() && $request->filled('code')) {
            $appointment = Appointment::with(['visitor', 'department'])
                ->where('appointment_code', $request->string('code'))
                ->first();
        } elseif ($request->filled('code') && $request->filled('phone')) {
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
        if ($request->filled('department_id') && $user->isAdmin()) {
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
            ->when(! $user->isAdmin(), fn ($query) => $query->where('id', $user->department_id))
            ->get();
        $canFilterDepartments = $user->isAdmin();

        return view('admin.appointments.index', compact('appointments', 'departments', 'canFilterDepartments'));
    }

    public function show(Appointment $appointment)
    {
        $user = auth()->user();

        abort_unless($user->can('view appointments'), 403);

        $this->authorizeAppointmentVisible($appointment, $user);

        $appointment->load([
            'visitor',
            'department',
            'staff.officerSecretaries',
            'creator',
            'rescheduledFrom',
            'activities.actor',
            'meetingNotes.author',
            'meetingNotes.recipient',
        ]);

        $visibleMeetingNotes = $appointment->meetingNotes
            ->filter(fn (AppointmentNote $note) => $note->isVisibleTo($user, $appointment));
        $visibleActivities = $appointment->activities->filter(function ($activity) use ($appointment, $user) {
            $visibility = $activity->metadata['visibility'] ?? null;

            if ($visibility === 'officer_private') {
                return (int) $appointment->user_id === (int) $user->id;
            }

            if ($user->isReceptionist() && $visibility === 'internal') {
                return false;
            }

            return true;
        });
        $followUpRecipients = User::where('is_active', true)
            ->where('department_id', $appointment->department_id)
            ->orderBy('name')
            ->get();

        return view('admin.appointments.show', compact('appointment', 'visibleMeetingNotes', 'visibleActivities', 'followUpRecipients'));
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
            'officer_reviewed_at' => null,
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

        $this->appointmentNotifications->assigned($appointment->fresh(['staff.officerSecretaries']), $request->user());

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
        $user = auth()->user();
        $this->authorizeAppointmentForward($appointment);
        $this->ensureAppointmentStatus($appointment, ['pending', 'confirmed', 'rescheduled']);

        $appointment->load(['visitor', 'department', 'staff']);
        $departments = Department::active()
            ->when(
                ! $user->isAdmin(),
                fn ($query) => $query->where('id', $user->department_id)
            )
            ->orderBy('name')
            ->get();
        $selectedDepartmentId = request('department_id', old('department_id', $appointment->department_id));
        if (! $user->isAdmin()) {
            $selectedDepartmentId = $user->department_id;
        }
        $users = $this->forwardableUsers($appointment, $selectedDepartmentId)->get();
        $canTransferDepartment = $user->isAdmin();

        return view('admin.appointments.forward', compact('appointment', 'departments', 'selectedDepartmentId', 'users', 'canTransferDepartment'));
    }

    public function forwardStore(Request $request, Appointment $appointment)
    {
        $this->authorizeAppointmentForward($appointment);
        $this->ensureAppointmentStatus($appointment, ['pending', 'confirmed', 'rescheduled']);

        if (! $request->user()->isAdmin()) {
            abort_unless(
                $request->user()->department_id !== null
                && (int) $appointment->department_id === (int) $request->user()->department_id
                && (int) $request->input('department_id') === (int) $request->user()->department_id,
                403
            );
        }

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

        $appointment->load(['visitor', 'staff', 'department']);
        $previousOfficer = $appointment->staff;
        $newOfficer = User::findOrFail($request->user_id);

        $appointment->update([
            'user_id' => $newOfficer->id,
            'department_id' => $request->department_id,
            'approval_token' => in_array($appointment->status, ['pending', 'rescheduled'], true) ? Str::random(64) : null,
            'officer_reviewed_at' => null,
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

        $this->appointmentNotifications->forwarded($appointment->fresh(['staff.officerSecretaries']), $request->user());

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

    public function rescheduleSlots(Request $request, Appointment $appointment)
    {
        $this->authorizeAppointmentReschedule($appointment);
        $this->ensureAppointmentStatus($appointment, ['pending', 'confirmed', 'rescheduled']);

        return $this->rescheduleSlotsResponse($request, $appointment);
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

        $result = $this->performReschedule($appointment, $validated, $request->user());

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with(
                ! $result['email_sent'] ? 'warning' : 'success',
                ! $result['email_sent']
                    ? "Appointment rescheduled to {$result['new_date']} at {$result['new_time']}, but visitor email could not be sent."
                    : ($result['visitor_has_email']
                        ? "Appointment rescheduled to {$result['new_date']} at {$result['new_time']} and visitor notified."
                        : "Appointment rescheduled to {$result['new_date']} at {$result['new_time']}. No visitor email is available, so please notify them manually.")
            );
    }

    public function confirm(Request $request, Appointment $appointment)
    {
        $this->authorizeAppointmentDecision($appointment, $request->user(), 'confirm appointments');

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $appointment = DB::transaction(function () use ($appointment, $request, $validated) {
            $lockedAppointment = Appointment::with(['visitor', 'staff'])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeAppointmentDecision($lockedAppointment, $request->user(), 'confirm appointments');
            $this->ensureAppointmentStatus($lockedAppointment, ['pending', 'rescheduled']);
            $lockedAppointment->confirm();

            $this->recordActivity(
                $lockedAppointment,
                'confirmed',
                'Appointment confirmed',
                $validated['remarks'] ?? 'Appointment was confirmed.',
                $request->user()
            );

            return $lockedAppointment;
        });

        $this->appointmentNotifications->statusChanged(
            $appointment->fresh(['staff.officerSecretaries']),
            'appointment_confirmed',
            'Appointment confirmed',
            "Appointment {$appointment->appointment_code} has been confirmed.",
            'action',
            true,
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
        $validated = $request->validate(['reason' => 'required|string|max:1000']);

        $appointment = DB::transaction(function () use ($appointment, $request, $validated) {
            $lockedAppointment = Appointment::with(['visitor', 'staff'])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeAppointmentDecision($lockedAppointment, $request->user(), 'cancel appointments');
            $this->ensureAppointmentStatus($lockedAppointment, ['pending', 'confirmed', 'rescheduled']);
            $lockedAppointment->cancel($validated['reason']);

            $this->recordActivity(
                $lockedAppointment,
                'cancelled',
                'Appointment cancelled',
                $validated['reason'],
                $request->user()
            );

            return $lockedAppointment;
        });

        $this->appointmentNotifications->statusChanged(
            $appointment->fresh(['staff.officerSecretaries']),
            'appointment_cancelled',
            'Appointment cancelled',
            "Appointment {$appointment->appointment_code} has been cancelled.",
            'urgent',
            true,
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
        $user = auth()->user();
        abort_unless($user->can('mark complete appointments'), 403);
        $this->authorizeAppointmentManagedByUser($appointment, $user);

        $appointment = DB::transaction(function () use ($appointment, $user) {
            $lockedAppointment = Appointment::whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeAppointmentManagedByUser($lockedAppointment, $user);
            $this->ensureAppointmentStatus($lockedAppointment, ['confirmed']);
            $lockedAppointment->markCompleted();

            $this->recordActivity(
                $lockedAppointment,
                'completed',
                'Appointment completed',
                'Appointment was marked completed.',
                $user
            );

            return $lockedAppointment;
        });

        $this->appointmentNotifications->statusChanged(
            $appointment->fresh(['staff.officerSecretaries']),
            'appointment_completed',
            'Appointment completed',
            "Appointment {$appointment->appointment_code} was marked completed.",
            'information',
            false,
            $user
        );

        return back()->with('success', 'Appointment marked as completed.');
    }

    public function markNoShow(Appointment $appointment)
    {
        $user = auth()->user();
        abort_unless($user->can('mark no-show appointments'), 403);
        $this->authorizeAppointmentManagedByUser($appointment, $user);

        $appointment = DB::transaction(function () use ($appointment, $user) {
            $lockedAppointment = Appointment::whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeAppointmentManagedByUser($lockedAppointment, $user);
            $this->ensureAppointmentStatus($lockedAppointment, ['confirmed']);
            $lockedAppointment->markNoShow();

            $this->recordActivity(
                $lockedAppointment,
                'no_show',
                'Marked no-show',
                'Visitor did not attend the appointment.',
                $user
            );

            return $lockedAppointment;
        });

        $this->appointmentNotifications->statusChanged(
            $appointment->fresh(['staff.officerSecretaries']),
            'appointment_no_show',
            'Visitor marked as no-show',
            "Appointment {$appointment->appointment_code} was marked as a no-show.",
            'action',
            true,
            $user
        );

        return back()->with('success', 'Appointment marked as no-show.');
    }

    /** Walk-in registration by receptionist */
    public function walkin()
    {
        $user = auth()->user();
        abort_unless($user->can('create appointments'), 403);
        $departments = Department::active()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('id', $user->department_id))
            ->orderBy('name')
            ->get();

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

        if (! $request->user()->isAdmin()) {
            abort_unless(
                $request->user()->department_id !== null
                && (int) $validated['department_id'] === (int) $request->user()->department_id,
                403
            );
        }

        $department = Department::active()->findOrFail($validated['department_id']);
        $appointmentDate = today()->toDateString();

        $this->ensureDateIsOpen($appointmentDate);
        $this->ensureSlotIsAvailable($department, $appointmentDate, $validated['appointment_time']);

        DB::transaction(function () use ($validated, $appointmentDate, &$appointment) {
            $lockedDepartment = Department::whereKey($validated['department_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureSlotIsAvailable($lockedDepartment, $appointmentDate, $validated['appointment_time']);

            $visitor = Visitor::create([
                'phone' => $validated['phone'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'] ?? null,
            ]);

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
                'created_by' => auth()->id(),
                'appointment_date' => $appointmentDate,
                'appointment_time' => $validated['appointment_time'],
                'purpose' => $validated['purpose'],
                'agenda' => $validated['agenda'] ?? null,
                'status' => 'confirmed',
                'source' => 'walk_in',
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

        $this->appointmentNotifications->statusChanged(
            $appointment->fresh(['staff.officerSecretaries']),
            'walk_in_registered',
            'Walk-in visitor registered',
            "Walk-in appointment {$appointment->appointment_code} has been registered.",
            'action',
            true,
            $request->user()
        );

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with('success', "Walk-in registered: {$appointment->appointment_code}");
    }

    /** Register a future appointment that a director/officer already authorized. */
    public function manual()
    {
        $user = auth()->user();
        abort_unless($user->can('create appointments'), 403);

        $departments = Department::active()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('id', $user->department_id))
            ->orderBy('name')
            ->get();
        $hosts = User::with('department')
            ->where('is_active', true)
            ->whereNotNull('department_id')
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['staff', 'department_admin']))
            ->when(! $user->isAdmin(), fn ($query) => $query->where('department_id', $user->department_id))
            ->when($user->isSecretary(), fn ($query) => $query->whereIn('id', $user->activeOfficerIds() ?: [0]))
            ->orderBy('name')
            ->get();

        return view('admin.appointments.manual', compact('departments', 'hosts'));
    }

    public function manualSlots(Request $request)
    {
        $user = $request->user();
        abort_unless($user->can('create appointments'), 403);

        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'host_user_id' => ['nullable', 'exists:users,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        if (! $user->isAdmin()) {
            abort_unless(
                $user->department_id !== null
                && (int) $validated['department_id'] === (int) $user->department_id,
                403
            );
        }

        $department = Department::active()->findOrFail($validated['department_id']);
        $hostUserId = $this->validatedHostId($validated['host_user_id'] ?? null, $department->id);

        if ($message = $this->closedDateMessage($validated['date'])) {
            return response()->json(['slots' => [], 'message' => $message]);
        }

        return response()->json(['slots' => $department->getAvailableSlots($validated['date'], null, $hostUserId)]);
    }

    public function manualStore(Request $request)
    {
        $user = $request->user();
        abort_unless($user->can('create appointments'), 403);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^9[678]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'citizenship_no' => ['nullable', 'string', 'max:50'],
            'company_name' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:200'],
            'department_id' => ['required', 'exists:departments,id'],
            'host_user_id' => [
                'nullable',
                'exists:users,id',
                function ($attribute, $value, $fail) use ($request) {
                    if (! $value) {
                        return;
                    }

                    $validHost = User::whereKey($value)
                        ->where('is_active', true)
                        ->where('department_id', $request->department_id)
                        ->whereHas('roles', fn ($query) => $query->whereIn('name', ['staff', 'department_admin']))
                        ->exists();

                    if (! $validHost) {
                        $fail('Please choose an active host from the selected department.');
                    }
                },
            ],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'purpose' => ['required', 'string', 'max:500'],
            'agenda' => ['nullable', 'string', 'max:1000'],
            'authorized_by' => ['required', 'string', 'max:255'],
            'internal_remarks' => ['nullable', 'string', 'max:2000'],
            'visitor_instructions' => ['nullable', 'string', 'max:1500'],
        ]);

        if (! $user->isAdmin()) {
            abort_unless(
                $user->department_id !== null
                && (int) $validated['department_id'] === (int) $user->department_id,
                403
            );
        }

        if ($user->isSecretary() && ! in_array((int) ($validated['host_user_id'] ?? 0), $user->activeOfficerIds(), true)) {
            throw ValidationException::withMessages([
                'host_user_id' => 'Choose one of the officers assigned to this secretary account.',
            ]);
        }

        $department = Department::active()->findOrFail($validated['department_id']);
        $this->ensureDateIsOpen($validated['appointment_date']);
        $this->ensureSlotIsAvailable(
            $department,
            $validated['appointment_date'],
            $validated['appointment_time'],
            isset($validated['host_user_id']) ? (int) $validated['host_user_id'] : null
        );

        $appointment = null;

        DB::transaction(function () use ($validated, $user, &$appointment) {
            $lockedDepartment = Department::whereKey($validated['department_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureSlotIsAvailable(
                $lockedDepartment,
                $validated['appointment_date'],
                $validated['appointment_time'],
                isset($validated['host_user_id']) ? (int) $validated['host_user_id'] : null
            );

            $visitor = Visitor::create(array_filter([
                'phone' => $validated['phone'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'] ?? null,
                'citizenship_no' => $validated['citizenship_no'] ?? null,
                'company_name' => $validated['company_name'] ?? null,
                'address' => $validated['address'] ?? null,
            ], fn ($value) => $value !== null && $value !== ''));

            $slotAlreadyBooked = Appointment::where('department_id', $validated['department_id'])
                ->whereDate('appointment_date', $validated['appointment_date'])
                ->where('appointment_time', $validated['appointment_time'])
                ->when(
                    ! empty($validated['host_user_id']),
                    fn ($query) => $query->where('user_id', $validated['host_user_id'])
                )
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->exists();

            if ($slotAlreadyBooked) {
                throw ValidationException::withMessages([
                    'appointment_time' => 'This time slot has already been booked. Please choose another generated slot.',
                ]);
            }

            $appointment = Appointment::create([
                'visitor_id' => $visitor->id,
                'department_id' => $validated['department_id'],
                'user_id' => $validated['host_user_id'] ?? null,
                'created_by' => $user->id,
                'appointment_date' => $validated['appointment_date'],
                'appointment_time' => $validated['appointment_time'],
                'status' => 'confirmed',
                'source' => 'pre_approved',
                'authorized_by' => $validated['authorized_by'],
                'purpose' => $validated['purpose'],
                'agenda' => $validated['agenda'] ?? null,
                'notes' => $validated['internal_remarks'] ?? null,
                'visitor_instructions' => $validated['visitor_instructions'] ?? null,
                'confirmed_at' => now(),
            ]);

            $this->recordActivity(
                $appointment,
                'pre_approved_created',
                'Pre-approved appointment registered',
                $validated['internal_remarks'] ?? 'Appointment recorded by the secretary on behalf of the visitor.',
                $user,
                [
                    'source' => 'pre_approved',
                    'authorized_by' => $validated['authorized_by'],
                    'host_user_id' => $validated['host_user_id'] ?? null,
                    'visitor_instructions' => $validated['visitor_instructions'] ?? null,
                ]
            );
        });

        $appointment->load(['visitor', 'department', 'staff']);
        $this->appointmentNotifications->statusChanged(
            $appointment,
            'pre_approved_scheduled',
            'Pre-approved appointment scheduled',
            "Pre-approved appointment {$appointment->appointment_code} has been placed on the calendar.",
            'action',
            true,
            $user
        );
        $this->sendVisitorMailAfterResponse(
            $appointment,
            'emails.appointment-confirmed',
            "[NIA] Pre-approved Appointment Confirmed - {$appointment->appointment_code}",
            ['trackingUrl' => $this->trackingUrl($appointment)],
            'Pre-approved appointment email failed',
            'The appointment was saved, but its confirmation email could not be sent.'
        );

        $message = $appointment->visitor->email
            ? "Pre-approved appointment {$appointment->appointment_code} was created and the visitor will receive confirmation."
            : "Pre-approved appointment {$appointment->appointment_code} was created. The visitor has no email, so please provide the code by phone or in person.";

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with('success', $message);
    }

    public function addRemark(Request $request, Appointment $appointment)
    {
        $user = $request->user();
        abort_unless($user->can('view appointments'), 403);
        $this->authorizeAppointmentVisible($appointment, $user);

        $validated = $request->validate([
            'remark_type' => ['required', 'in:internal,coordination,briefing,officer_private,visitor_instruction,meeting_outcome,follow_up'],
            'remark' => ['required', 'string', 'max:2000'],
            'recipient_id' => ['nullable', 'required_if:remark_type,follow_up', 'exists:users,id'],
            'due_date' => ['nullable', 'required_if:remark_type,follow_up', 'date', 'after_or_equal:today'],
        ]);

        $noteType = $validated['remark_type'] === 'internal' ? 'coordination' : $validated['remark_type'];
        $allowedTypes = match (true) {
            $user->isAdmin(), $user->isDepartmentAdmin() => ['coordination', 'briefing', 'visitor_instruction', 'meeting_outcome', 'follow_up'],
            $user->isSecretary() => ['coordination', 'briefing', 'visitor_instruction', 'follow_up'],
            $user->isReceptionist() => ['visitor_instruction', 'follow_up'],
            $user->isStaff() => ['coordination', 'officer_private', 'visitor_instruction', 'meeting_outcome', 'follow_up'],
            default => [],
        };

        abort_unless(in_array($noteType, $allowedTypes, true), 403);

        if ($noteType === 'officer_private') {
            abort_unless((int) $appointment->user_id === (int) $user->id, 403);
        }

        if ($noteType === 'follow_up') {
            $validRecipient = User::whereKey($validated['recipient_id'])
                ->where('is_active', true)
                ->where('department_id', $appointment->department_id)
                ->exists();
            if (! $validRecipient) {
                throw ValidationException::withMessages([
                    'recipient_id' => 'Choose an active follow-up owner from the appointment department.',
                ]);
            }
        }

        $labels = [
            'coordination' => 'Coordination note',
            'briefing' => 'Secretary briefing',
            'officer_private' => 'Private preparation note',
            'visitor_instruction' => 'Visitor instruction',
            'meeting_outcome' => 'Meeting outcome',
            'follow_up' => 'Follow-up action',
        ];
        $label = $labels[$noteType];

        if ($noteType === 'visitor_instruction') {
            $appointment->update([
                'visitor_instructions' => trim(
                    ($appointment->visitor_instructions ? $appointment->visitor_instructions."\n\n" : '')
                    .$validated['remark']
                ),
            ]);
        } elseif (in_array($noteType, ['coordination', 'meeting_outcome'], true)) {
            $appointment->update([
                'notes' => trim(
                    ($appointment->notes ? $appointment->notes."\n\n" : '')
                    ."{$label}: {$validated['remark']}"
                ),
            ]);
        }

        $note = AppointmentNote::create([
            'appointment_id' => $appointment->id,
            'author_id' => $user->id,
            'type' => $noteType,
            'body' => $validated['remark'],
            'recipient_id' => $noteType === 'follow_up' ? $validated['recipient_id'] : null,
            'due_date' => $noteType === 'follow_up' ? $validated['due_date'] : null,
        ]);

        $note->loadMissing('recipient');
        $this->appointmentNotifications->noteAdded(
            $appointment->fresh(['staff.officerSecretaries']),
            $note,
            $user
        );

        $this->recordActivity(
            $appointment,
            $noteType,
            $label.' added',
            $noteType === 'officer_private' ? 'A private officer preparation note was added.' : "A {$label} was added.",
            $user,
            [
                'visibility' => $noteType === 'visitor_instruction' ? 'visitor' : ($noteType === 'officer_private' ? 'officer_private' : 'internal'),
                'recipient_id' => $validated['recipient_id'] ?? null,
            ]
        );

        if ($noteType === 'visitor_instruction') {
            $appointment->loadMissing(['visitor', 'department']);
            $this->sendVisitorMailAfterResponse(
                $appointment,
                'emails.appointment-instructions-updated',
                "[NIA] Appointment Instructions Updated - {$appointment->appointment_code}",
                ['trackingUrl' => $this->trackingUrl($appointment)],
                'Visitor instruction email failed',
                'The instruction was saved, but its notification email could not be sent.'
            );
        }

        return back()->with('success', "{$label} saved successfully.");
    }

    public function completeFollowUp(Request $request, AppointmentNote $note)
    {
        abort_unless($note->type === 'follow_up', 404);
        abort_unless(
            (int) $note->recipient_id === (int) $request->user()->id
            || (int) $note->author_id === (int) $request->user()->id
            || $request->user()->isAdmin(),
            403
        );

        $note->update(['completed_at' => now()]);
        $this->appointmentNotifications->followUpCompleted($note, $request->user());

        return back()->with('success', 'Follow-up action marked complete.');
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
        $rescheduleUrl = URL::temporarySignedRoute(
            'officer.reschedule',
            now()->addDays(2),
            ['appointment' => $appointment, 'token' => $appointment->approval_token]
        );
        $rescheduleSlotsUrl = URL::temporarySignedRoute(
            'officer.reschedule.slots',
            now()->addDays(2),
            ['appointment' => $appointment, 'token' => $appointment->approval_token]
        );

        return view('admin.appointments.officer-review', compact(
            'appointment',
            'approveUrl',
            'rejectUrl',
            'rescheduleUrl',
            'rescheduleSlotsUrl'
        ));
    }

    public function officerApprove(Request $request, Appointment $appointment)
    {
        $this->ensureValidOfficerToken($request, $appointment);

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $appointment = DB::transaction(function () use ($appointment, $request, $validated) {
            $lockedAppointment = Appointment::with(['visitor', 'department', 'staff'])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureValidOfficerToken($request, $lockedAppointment);

            $lockedAppointment->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'officer_reviewed_at' => now(),
                'approval_token' => null,
            ]);

            $this->recordActivity(
                $lockedAppointment,
                'approved',
                'Officer approved appointment',
                $validated['remarks'] ?? 'Assigned officer approved the appointment through the secure review link.',
                null
            );

            return $lockedAppointment;
        });

        $this->appointmentNotifications->statusChanged(
            $appointment->fresh(['staff.officerSecretaries']),
            'appointment_confirmed',
            'Appointment confirmed',
            "Appointment {$appointment->appointment_code} has been confirmed.",
            'action',
            true,
            $appointment->staff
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

        $appointment = DB::transaction(function () use ($appointment, $request, $validated) {
            $lockedAppointment = Appointment::with(['visitor', 'department', 'staff'])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensureValidOfficerToken($request, $lockedAppointment);

            $lockedAppointment->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $validated['remarks'],
                'officer_reviewed_at' => now(),
                'approval_token' => null,
            ]);

            $this->recordActivity(
                $lockedAppointment,
                'rejected',
                'Officer rejected appointment',
                $validated['remarks'],
                null
            );

            return $lockedAppointment;
        });

        $this->appointmentNotifications->statusChanged(
            $appointment->fresh(['staff.officerSecretaries']),
            'appointment_rejected',
            'Appointment rejected',
            "Appointment {$appointment->appointment_code} has been rejected.",
            'urgent',
            true,
            $appointment->staff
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

    public function officerRescheduleSlots(Request $request, Appointment $appointment)
    {
        $this->ensureValidOfficerToken($request, $appointment);

        return $this->rescheduleSlotsResponse($request, $appointment);
    }

    public function officerReschedule(Request $request, Appointment $appointment)
    {
        $this->ensureValidOfficerToken($request, $appointment);

        $validated = $request->validate([
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required|date_format:H:i',
            'reason' => 'required|string|max:1000',
        ]);

        $result = $this->performReschedule(
            $appointment,
            $validated,
            null,
            completeOfficerReview: true,
            officerToken: (string) $request->token
        );
        $appointment->refresh();

        return view('admin.appointments.officer-rescheduled', [
            'appointment' => $appointment,
            'emailSent' => $result['email_sent'],
            'visitorHasEmail' => $result['visitor_has_email'],
        ]);
    }

    private function ensureValidOfficerToken(Request $request, Appointment $appointment): void
    {
        $this->ensureValidOfficerTokenValue((string) $request->token, $appointment);
    }

    private function ensureValidOfficerTokenValue(string $token, Appointment $appointment): void
    {
        if (! $appointment->approval_token || ! hash_equals($appointment->approval_token, $token)) {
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
        return URL::temporarySignedRoute(
            'appointments.track',
            now()->addDays(30),
            ['code' => $appointment->appointment_code]
        );
    }

    private function rescheduleSlotsResponse(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'date' => 'required|date|after_or_equal:today',
        ]);

        if ($message = $this->closedDateMessage($validated['date'])) {
            return response()->json(['slots' => [], 'message' => $message]);
        }

        $appointment->loadMissing('department');
        $currentDate = $appointment->appointment_date->toDateString();
        $currentTime = Carbon::parse($appointment->appointment_time)->format('H:i');

        $slots = collect(
            $appointment->department->getAvailableSlots(
                $validated['date'],
                $appointment->id,
                $appointment->user_id
            )
        )->map(function (array $slot) use ($validated, $currentDate, $currentTime) {
            $slot['current'] = $validated['date'] === $currentDate
                && $slot['time'] === $currentTime;

            return $slot;
        })->values();

        return response()->json(['slots' => $slots]);
    }

    private function performReschedule(
        Appointment $appointment,
        array $validated,
        ?User $actor,
        bool $completeOfficerReview = false,
        ?string $officerToken = null
    ): array {
        $schedule = DB::transaction(function () use ($appointment, $validated, $completeOfficerReview, $officerToken) {
            $lockedAppointment = Appointment::with(['visitor', 'staff'])
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($completeOfficerReview) {
                $this->ensureValidOfficerTokenValue((string) $officerToken, $lockedAppointment);
            }

            $this->ensureAppointmentStatus($lockedAppointment, ['pending', 'confirmed', 'rescheduled']);

            $lockedDepartment = Department::whereKey($lockedAppointment->department_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedAppointment->setRelation('department', $lockedDepartment);

            $this->ensureDateIsOpen($validated['appointment_date']);
            $this->ensureScheduleChanged(
                $lockedAppointment,
                $validated['appointment_date'],
                $validated['appointment_time']
            );
            $this->ensureSlotIsAvailableForAppointment(
                $lockedAppointment,
                $validated['appointment_date'],
                $validated['appointment_time']
            );

            $oldDate = $lockedAppointment->appointment_date->format('d M Y');
            $oldTime = Carbon::parse($lockedAppointment->appointment_time)->format('h:i A');
            $newDate = Carbon::parse($validated['appointment_date'])->format('d M Y');
            $newTime = Carbon::parse($validated['appointment_time'])->format('h:i A');

            $updates = [
                'appointment_date' => $validated['appointment_date'],
                'appointment_time' => $validated['appointment_time'],
                'status' => 'rescheduled',
                'confirmed_at' => null,
                'notes' => trim(($lockedAppointment->notes ? $lockedAppointment->notes."\n\n" : '').'Reschedule reason: '.$validated['reason']),
            ];

            if ($completeOfficerReview) {
                $updates['officer_reviewed_at'] = now();
                $updates['approval_token'] = null;
            }

            $lockedAppointment->update($updates);

            return compact('lockedAppointment', 'oldDate', 'oldTime', 'newDate', 'newTime');
        });

        /** @var Appointment $appointment */
        $appointment = $schedule['lockedAppointment'];
        $oldDate = $schedule['oldDate'];
        $oldTime = $schedule['oldTime'];
        $newDate = $schedule['newDate'];
        $newTime = $schedule['newTime'];

        $this->recordActivity(
            $appointment,
            'rescheduled',
            $completeOfficerReview ? 'Officer rescheduled appointment' : 'Appointment rescheduled',
            $validated['reason'],
            $actor,
            [
                'old_date' => $oldDate,
                'old_time' => $oldTime,
                'new_date' => $newDate,
                'new_time' => $newTime,
                'source' => $completeOfficerReview ? 'secure-officer-review' : 'internal-dashboard',
                'officer_id' => $completeOfficerReview ? $appointment->user_id : null,
                'officer_name' => $completeOfficerReview ? $appointment->staff?->name : null,
            ]
        );

        $notificationActor = $actor ?: ($completeOfficerReview ? $appointment->staff : null);
        $this->appointmentNotifications->statusChanged(
            $appointment->fresh(['staff.officerSecretaries']),
            'appointment_rescheduled',
            'Appointment rescheduled',
            "Appointment {$appointment->appointment_code} has been rescheduled to {$newDate} at {$newTime}.",
            'action',
            true,
            $notificationActor
        );

        $emailSent = true;
        $visitorHasEmail = (bool) $appointment->visitor?->email;

        if ($visitorHasEmail) {
            $emailSent = $this->sendVisitorMail(
                $appointment,
                'emails.appointment-rescheduled',
                "[NIA] Appointment Rescheduled - {$appointment->appointment_code}",
                [
                    'reason' => $validated['reason'],
                    'trackingUrl' => $this->trackingUrl($appointment),
                    'oldDate' => $oldDate,
                    'oldTime' => $oldTime,
                ]
            );

            if (! $emailSent) {
                $this->recordActivity(
                    $appointment,
                    'email_failed',
                    'Visitor reschedule email failed',
                    'The appointment was rescheduled, but the visitor email could not be sent.',
                    $actor,
                    ['visitor_email' => $appointment->visitor->email]
                );
            }
        }

        return [
            'old_date' => $oldDate,
            'old_time' => $oldTime,
            'new_date' => $newDate,
            'new_time' => $newTime,
            'email_sent' => $emailSent,
            'visitor_has_email' => $visitorHasEmail,
        ];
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
        abort_if($user->isSecretary(), 403, 'Secretaries coordinate notes and schedules; appointment ownership is delegated by the officer or management.');

        $this->authorizeAppointmentVisible($appointment, $user);
    }

    private function authorizeAppointmentReschedule(Appointment $appointment): void
    {
        $user = auth()->user();
        abort_unless($user->can('edit appointments') || $user->isStaff(), 403);

        $this->authorizeAppointmentVisible($appointment, $user);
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
        $query->accessibleBy($user);
    }

    private function authorizeAppointmentVisible(Appointment $appointment, User $user): void
    {
        abort_unless($appointment->isAccessibleBy($user), 403);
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

        if ($user->isSecretary()) {
            abort_unless($appointment->isAccessibleBy($user), 403);

            return;
        }

        if ($user->isStaff()) {
            abort_unless($appointment->isAccessibleBy($user), 403);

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

        if ($user->isStaff() && $appointment->isAccessibleBy($user)) {
            return;
        }

        abort(403);
    }

    private function recaptchaIsConfigured(): bool
    {
        return config('appointments.booking.captcha_enabled', true)
            && strtolower((string) config('appointments.booking.captcha_driver', 'recaptcha')) === 'recaptcha'
            && filled(config('services.recaptcha.site_key'))
            && filled(config('services.recaptcha.secret_key'));
    }

    private function ensureProductionCaptchaIsReady(): void
    {
        $expectsRecaptcha = config('appointments.booking.captcha_enabled', true)
            && strtolower((string) config('appointments.booking.captcha_driver', 'recaptcha')) === 'recaptcha';

        if (app()->environment('production') && $expectsRecaptcha && ! $this->recaptchaIsConfigured()) {
            abort(503, 'Online appointment booking is temporarily unavailable because security verification is not configured.');
        }
    }

    private function recaptchaSiteKey(): ?string
    {
        return $this->recaptchaIsConfigured()
            ? (string) config('services.recaptcha.site_key')
            : null;
    }

    private function verifyRecaptcha(string $token, ?string $ipAddress): void
    {
        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(8)
                ->post((string) config('services.recaptcha.verify_url'), [
                    'secret' => (string) config('services.recaptcha.secret_key'),
                    'response' => $token,
                    'remoteip' => $ipAddress,
                ]);
        } catch (Throwable $exception) {
            Log::warning('Google reCAPTCHA verification request failed.', [
                'message' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'Security verification is temporarily unavailable. Please try again shortly.',
            ]);
        }

        if (! $response->successful() || ! $response->json('success')) {
            Log::notice('Google reCAPTCHA rejected an appointment request.', [
                'error_codes' => $response->json('error-codes', []),
            ]);

            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'The “I’m not a robot” verification was unsuccessful or expired. Please try again.',
            ]);
        }
    }

    private function createBookingCaptcha(Request $request): ?array
    {
        if (! config('appointments.booking.captcha_enabled', true)) {
            $request->session()->forget('appointment_booking_captchas');

            return null;
        }

        $ttlMinutes = max(1, (int) config('appointments.booking.captcha_ttl_minutes', 10));
        $now = now()->timestamp;
        $challenges = array_filter(
            (array) $request->session()->get('appointment_booking_captchas', []),
            fn ($challenge) => is_array($challenge) && ($challenge['expires_at'] ?? 0) > $now
        );

        while (count($challenges) >= 5) {
            array_shift($challenges);
        }

        $firstNumber = random_int(2, 9);
        $secondNumber = random_int(1, 9);
        $token = Str::random(40);
        $expiresAt = now()->addMinutes($ttlMinutes)->timestamp;

        $challenges[$token] = [
            'answer' => $firstNumber + $secondNumber,
            'expires_at' => $expiresAt,
        ];

        $request->session()->put('appointment_booking_captchas', $challenges);

        return [
            'token' => $token,
            'question' => "{$firstNumber} + {$secondNumber}",
            'ttl_minutes' => $ttlMinutes,
        ];
    }

    private function consumeBookingCaptcha(Request $request, string $token, string $answer): bool
    {
        $challenges = (array) $request->session()->get('appointment_booking_captchas', []);
        $challenge = $challenges[$token] ?? null;

        unset($challenges[$token]);
        $request->session()->put('appointment_booking_captchas', $challenges);

        if (! is_array($challenge) || ($challenge['expires_at'] ?? 0) < now()->timestamp) {
            return false;
        }

        return hash_equals((string) ($challenge['answer'] ?? ''), trim($answer));
    }

    private function ensurePhoneCanBook(string $phone): void
    {
        $maxAttempts = max(1, (int) config('appointments.booking.rate_limits.per_phone_per_day', 3));
        $key = $this->bookingPhoneRateLimitKey($phone);

        if (! RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return;
        }

        $retryHours = max(1, (int) ceil(RateLimiter::availableIn($key) / 3600));

        throw ValidationException::withMessages([
            'phone' => "This phone number has reached the limit of {$maxAttempts} appointment requests in 24 hours. Please try again in about {$retryHours} hour(s) or contact NIA.",
        ]);
    }

    private function bookingPhoneRateLimitKey(string $phone): string
    {
        return 'appointment-booking-phone:'.hash('sha256', $phone);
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

    private function ensureSlotIsAvailable(Department $department, string $date, string $time, ?int $hostUserId = null): void
    {
        $slot = collect($department->getAvailableSlots($date, null, $hostUserId))
            ->firstWhere('time', $time);

        if (! $slot) {
            throw ValidationException::withMessages([
                'appointment_time' => 'Please choose a valid time slot for the selected department.',
            ]);
        }

        if (! $slot['available']) {
            if ($slot['staff_unavailable'] ?? false) {
                throw ValidationException::withMessages([
                    'appointment_time' => 'The selected officer is unavailable at this time. Please choose another generated slot.',
                ]);
            }

            throw ValidationException::withMessages([
                'appointment_time' => 'This time slot has already been booked. Please choose another available slot.',
            ]);
        }
    }

    private function ensureSlotIsAvailableForAppointment(Appointment $appointment, string $date, string $time): void
    {
        $slot = collect($appointment->department->getAvailableSlots($date, $appointment->id, $appointment->user_id))
            ->firstWhere('time', $time);

        if (! $slot) {
            throw ValidationException::withMessages([
                'appointment_time' => 'Please choose a valid time slot for the selected department.',
            ]);
        }

        if ($slot['count'] > 0) {
            throw ValidationException::withMessages([
                'appointment_time' => 'This time slot has already been booked. Please choose another available slot.',
            ]);
        }

        if (! $slot['available']) {
            if ($slot['staff_unavailable'] ?? false) {
                throw ValidationException::withMessages([
                    'appointment_time' => 'The meeting officer is unavailable at this time. Please choose another generated slot.',
                ]);
            }

            throw ValidationException::withMessages([
                'appointment_date' => 'The selected department has reached its appointment limit for this date.',
            ]);
        }
    }

    private function validatedHostId(mixed $hostUserId, int $departmentId): ?int
    {
        if (! $hostUserId) {
            return null;
        }

        $valid = User::whereKey($hostUserId)
            ->where('is_active', true)
            ->where('department_id', $departmentId)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['staff', 'department_admin']))
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'host_user_id' => 'Please choose an active meeting host from the selected department.',
            ]);
        }

        return (int) $hostUserId;
    }

    private function ensureScheduleChanged(Appointment $appointment, string $date, string $time): void
    {
        $currentDate = $appointment->appointment_date->toDateString();
        $currentTime = Carbon::parse($appointment->appointment_time)->format('H:i');

        if ($date === $currentDate && $time === $currentTime) {
            throw ValidationException::withMessages([
                'appointment_time' => 'Please choose a different date or time from the current appointment schedule.',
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
