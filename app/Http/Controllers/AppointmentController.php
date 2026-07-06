<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\Visitor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;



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
            'date'          => 'required|date|after_or_equal:today',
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
            'full_name'       => 'required|string|max:100',
            'phone'           => ['required', 'string', 'regex:/^9[678]\d{8}$/'],
            'email'           => 'required|email|max:100',
            'citizenship_no'  => 'nullable|string|max:50',
            'company_name'    => 'nullable|string|max:100',
            'address'         => 'nullable|string|max:200',
            'department_id'   => 'required|exists:departments,id',
            'appointment_date'=> 'required|date|after_or_equal:today',
            'appointment_time'=> 'required|date_format:H:i',
            'purpose'         => 'required|string|max:500',
            'agenda'          => 'required|string|max:1000',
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
                    'full_name'      => $validated['full_name'],
                    'email'          => $validated['email'] ?? null,
                    'citizenship_no' => $validated['citizenship_no'] ?? null,
                    'company_name'   => $validated['company_name'] ?? null,
                    'address'        => $validated['address'] ?? null,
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
                'visitor_id'       => $visitor->id,
                'department_id'    => $validated['department_id'],
                'appointment_date' => $validated['appointment_date'],
                'appointment_time' => $validated['appointment_time'],
                'purpose'          => $validated['purpose'],
                 'agenda'           => $validated['agenda'],
                'status'           => 'pending',
            ]);
        });

        return redirect()->route('appointments.confirmation', $appointment->appointment_code);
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

    if ($request->code) {

        $appointment = Appointment::with([
            'visitor',
            'department'
        ])
        ->where(
            'appointment_code',
            $request->code
        )
        ->first();
    }

    return view('appointments.track',compact('appointment'));
}

    // ── Admin / Receptionist ──────────────────────────────────────

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view appointments'), 403);

        $query = Appointment::with(['visitor', 'department', 'staff'])
                            ->latest('appointment_date');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->date);
        }
        if ($request->filled('search')) {
            $query->whereHas('visitor', fn ($q) =>
                $q->where('full_name', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%')
            )->orWhere('appointment_code', 'like', '%' . $request->search . '%');
        }

        $appointments = $query->paginate(20)->withQueryString();
        $departments  = Department::active()->get();

        return view('admin.appointments.index', compact('appointments', 'departments'));
    }

    public function show(Appointment $appointment)
{
    abort_unless(auth()->user()->can('view appointments'), 403);

    $appointment->load([
        'visitor',
        'department',
        'staff',
        'rescheduledFrom'
    ]);

    return view('admin.appointments.show', compact('appointment'));
}
public function assign(Appointment $appointment)
{
    $users = User::where('is_active', true)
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
    $request->validate([
        'user_id' => 'required|exists:users,id',
    ]);

    $appointment->update([
    'user_id' => $request->user_id,
    'approval_token' => Str::random(64),
]);

    $officer = User::findOrFail($request->user_id);
    $approveUrl =
    route('officer.approve', $appointment)
    . '?token='
    . $appointment->approval_token;

$rejectUrl =
    route('officer.reject', $appointment)
    . '?token='
    . $appointment->approval_token;

    \Mail::html(
    
    "
    <div style='background:#0f4c81;color:white;padding:15px;border-radius:5px;'>
        <h2 style='margin:0;'>Nepal Insurance Authority (NIA)</h2>
        <p style='margin:5px 0 0 0;'>Appointment Management System</p>
    </div>

    <br>

    <h2>New Appointment Assigned</h2>

    <p>Dear {$officer->name},</p>

    <p>
        A new appointment has been assigned to you for review.
    </p>

    <hr>

    <div style='background:#f3f4f6;padding:10px;border-radius:6px;margin:10px 0;'>
    <strong>Appointment Code:</strong>
    {$appointment->appointment_code}
    </div>

    <div style='background:#fff3cd;padding:10px;border-radius:6px;margin:10px 0;'>
    <strong>Status:</strong> Pending Review
    </div>
   <p>
    <strong>Phone:</strong><br>
    {$appointment->visitor->phone}
    </p>

    <p>
    <strong>Email:</strong><br>
    {$appointment->visitor->email}
</p>

    <p>
        <strong>Department:</strong><br>
        {$appointment->department->name}
    </p>

    <p>
        <strong>Date:</strong><br>
        {$appointment->appointment_date->format('d M Y')}
    </p>

    <p>
        <strong>Time:</strong><br>
        " . \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') . "
    </p>

    <p>
        <strong>Purpose:</strong><br>
        {$appointment->purpose}
    </p>

    <p>
        <strong>Agenda:</strong><br>
        {$appointment->agenda}
    </p>

    <hr>

    <p>
        Please review this appointment and take the necessary action.
    </p>
    
    <hr>

    <p>
    <a href='{$approveUrl}'
    style='background:#16a34a;color:white;padding:12px 20px;text-decoration:none;border-radius:6px;'>
    APPROVE APPOINTMENT
    </a>
    </p>

    <p>
    <a href='{$rejectUrl}'
    style='background:#dc2626;color:white;padding:12px 20px;text-decoration:none;border-radius:6px;'>
    REJECT APPOINTMENT
    </a>
    </p>

<hr>
    <br>

    <p>
        Regards,
    </p>

    <p>
        <strong>Nepal Insurance Authority (NIA)</strong><br>
        Appointment Management System<br>
        Beema Samiti Marg, Kathmandu, Nepal
    </p>
    ",
    function ($message) use ($officer, $appointment) {
        $message->to($officer->email)
                ->subject("[NIA] New Appointment Assigned - {$appointment->appointment_code}");
    }
);

    return redirect()
        ->route('admin.appointments.index')
        ->with('success', 'Officer assigned successfully and email sent.');
}

    public function confirm(Appointment $appointment)
{
    abort_unless(auth()->user()->can('confirm appointments'), 403);

    $appointment->confirm();

    if ($appointment->visitor && $appointment->visitor->email) {

        \Mail::raw(
            "Dear {$appointment->visitor->full_name},

Your appointment has been CONFIRMED.

Appointment Code: {$appointment->appointment_code}

Department: {$appointment->department->name}

Date: {$appointment->appointment_date->format('d M Y')}

Time: " . \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') . "

Please arrive 10 minutes before your appointment.

Regards,
Nepal Insurance Authority (NIA)",
            function ($message) use ($appointment) {
                $message->to($appointment->visitor->email)
                        ->subject("Appointment Confirmed - {$appointment->appointment_code}");
            }
        );
    }

    return back()->with(
        'success',
        "Appointment {$appointment->appointment_code} confirmed and email sent."
    );
}

    public function cancel(Request $request, Appointment $appointment)
    {
        abort_unless(auth()->user()->can('cancel appointments'), 403);
        $request->validate(['reason' => 'nullable|string|max:255']);

        $appointment->cancel($request->reason ?? '');

        return back()->with('success', "Appointment {$appointment->appointment_code} cancelled.");
    }

    public function markComplete(Appointment $appointment)
    {
        abort_unless(auth()->user()->can('mark complete appointments'), 403);
        $appointment->markCompleted();

        return back()->with('success', 'Appointment marked as completed.');
    }

    public function markNoShow(Appointment $appointment)
    {
        abort_unless(auth()->user()->can('mark no-show appointments'), 403);
        $appointment->markNoShow();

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
        'full_name'       => 'required|string|max:100',
        'phone'           => ['required', 'string', 'regex:/^9[678]\d{8}$/'],
        'email'           => 'nullable|email',
        'department_id'   => 'required|exists:departments,id',
        'appointment_time'=> 'required|date_format:H:i',
        'purpose'         => 'required|string|max:500',
    ]);

    DB::transaction(function () use ($validated, &$appointment) {

        $visitor = Visitor::firstOrCreate(
            ['phone' => $validated['phone']],
            [
                'full_name' => $validated['full_name'],
                'email'     => $validated['email'] ?? null,
            ]
        );

        $appointment = Appointment::create([
            'visitor_id'       => $visitor->id,
            'department_id'    => $validated['department_id'],
            'appointment_date' => today()->toDateString(),
            'appointment_time' => $validated['appointment_time'],
            'purpose'          => $validated['purpose'],
            'status'           => 'confirmed',
            'confirmed_at'     => now(),
            'notes'            => 'Walk-in registration',
        ]);
    });

    

    return redirect()
        ->route('admin.appointments.show', $appointment)
        ->with('success', "Walk-in registered: {$appointment->appointment_code}");
}

public function officerApprove(
    Request $request,
    Appointment $appointment
)
{
    if (
        $request->token !==
        $appointment->approval_token
    ) {
        abort(403);
    }

    $appointment->update([
        'status' => 'confirmed',
        'officer_reviewed_at' => now(),
    ]);
    Mail::html(
"
<h2>Appointment Confirmed</h2>

<p>Dear {$appointment->visitor->full_name},</p>

<p>
Your appointment request has been approved.
</p>

<p>
<strong>Appointment Code:</strong>
{$appointment->appointment_code}
</p>

<p>
<strong>Department:</strong>
{$appointment->department->name}
</p>

<p>
<strong>Date:</strong>
{$appointment->appointment_date->format('d M Y')}
</p>

<p>
<strong>Time:</strong>
" . \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') . "
</p>

<br>

<p>
Regards,
</p>

<p>
<strong>Nepal Insurance Authority (NIA)</strong><br>
Appointment Management System
</p>
",
function ($message) use ($appointment) {
    $message->to($appointment->visitor->email)
            ->subject('[NIA] Appointment Confirmed');
}
);

    

    return view('admin.appointments.officer-approved');
}

public function officerReject(
    Request $request,
    Appointment $appointment
)
{
    if (
        $request->token !==
        $appointment->approval_token
    ) {
        abort(403);
    }

    $appointment->update([
        'status' => 'cancelled',
        'officer_reviewed_at' => now(),
    ]);

    Mail::html(
"
<h2>Appointment Rejected</h2>

<p>
Dear {$appointment->visitor->full_name},
</p>

<p>
Unfortunately your appointment request could not be approved.
</p>

<p>
<strong>Appointment Code:</strong>
{$appointment->appointment_code}
</p>

<br>

<p>
Regards,
</p>

<p>
<strong>Nepal Insurance Authority (NIA)</strong><br>
Appointment Management System
</p>
",
function ($message) use ($appointment) {
    $message->to($appointment->visitor->email)
            ->subject('[NIA] Appointment Rejected');
}
);

   return view('admin.appointments.officer-rejected');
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
