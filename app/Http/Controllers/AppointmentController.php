<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $department = Department::findOrFail($request->department_id);

        // Don't allow booking on weekends (Saturday = Nepal holiday)
        $dayOfWeek = \Carbon\Carbon::parse($request->date)->dayOfWeek;
        if ($dayOfWeek === 6) { // Saturday
            return response()->json(['slots' => [], 'message' => 'NIA is closed on Saturdays.']);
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
            'email'           => 'nullable|email|max:100',
            'citizenship_no'  => 'nullable|string|max:50',
            'company_name'    => 'nullable|string|max:100',
            'address'         => 'nullable|string|max:200',
            'department_id'   => 'required|exists:departments,id',
            'appointment_date'=> 'required|date|after_or_equal:today',
            'appointment_time'=> 'required|date_format:H:i',
            'purpose'         => 'required|string|max:500',
        ]);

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

            // Check slot is still available
            $exists = Appointment::where('department_id', $validated['department_id'])
                                 ->whereDate('appointment_date', $validated['appointment_date'])
                                 ->where('appointment_time', $validated['appointment_time'])
                                 ->whereNotIn('status', ['cancelled', 'no_show'])
                                 ->exists();

            if ($exists) {
                return back()
                    ->withInput()
                            ->withErrors([
                                'appointment_time' => 'This time slot has already been booked. Please select another available time.'
        ]);
}

            $appointment = Appointment::create([
                'visitor_id'       => $visitor->id,
                'department_id'    => $validated['department_id'],
                'appointment_date' => $validated['appointment_date'],
                'appointment_time' => $validated['appointment_time'],
                'purpose'          => $validated['purpose'],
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
        if ($request->filled('code')) {
            $appointment = Appointment::where('appointment_code', $request->code)
                                      ->with(['visitor', 'department', 'staff'])
                                      ->first();
        }

        return view('appointments.track', compact('appointment'));
    }

    // ── Admin / Receptionist ──────────────────────────────────────

    public function index(Request $request)
    {
        $this->authorize('view appointments');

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
        $this->authorize('view appointments');
        $appointment->load(['visitor', 'department', 'staff', 'rescheduledFrom']);

        return view('admin.appointments.show', compact('appointment'));
    }

    public function confirm(Appointment $appointment)
    {
        $this->authorize('confirm appointments');
        $appointment->confirm();

        // TODO: Send confirmation notification to visitor
        // Notification::send($appointment->visitor, new AppointmentConfirmed($appointment));

        return back()->with('success', "Appointment {$appointment->appointment_code} confirmed.");
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        $this->authorize('cancel appointments');
        $request->validate(['reason' => 'nullable|string|max:255']);

        $appointment->cancel($request->reason ?? '');

        return back()->with('success', "Appointment {$appointment->appointment_code} cancelled.");
    }

    public function markComplete(Appointment $appointment)
    {
        $this->authorize('mark complete appointments');
        $appointment->markCompleted();

        return back()->with('success', 'Appointment marked as completed.');
    }

    public function markNoShow(Appointment $appointment)
    {
        $this->authorize('mark no-show appointments');
        $appointment->markNoShow();

        return back()->with('success', 'Appointment marked as no-show.');
    }

    /** Walk-in registration by receptionist */
    public function walkin()
    {
        $this->authorize('create appointments');
        $departments = Department::active()->orderBy('name')->get();

        return view('admin.appointments.walkin', compact('departments'));
    }

    public function walkinStore(Request $request)
    {
        $this->authorize('create appointments');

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
                ['full_name' => $validated['full_name'], 'email' => $validated['email'] ?? null]
            );

            $appointment = Appointment::create([
                'visitor_id'       => $visitor->id,
                'department_id'    => $validated['department_id'],
                'appointment_date' => today()->toDateString(),
                'appointment_time' => $validated['appointment_time'],
                'purpose'          => $validated['purpose'],
                'status'           => 'confirmed', // walk-in is immediately confirmed
                'confirmed_at'     => now(),
                'notes'            => 'Walk-in registration',
            ]);
        });

        return redirect()->route('admin.appointments.show', $appointment)
                         ->with('success', "Walk-in registered: {$appointment->appointment_code}");
    }
}