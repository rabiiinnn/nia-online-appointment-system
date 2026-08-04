<?php

namespace App\Http\Controllers;

use App\Models\StaffAvailability;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StaffAvailabilityController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('manage own availability'), 403);

        $availabilities = $request->user()->availabilities()
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        return view('staff-availability.index', compact('availabilities'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->can('manage own availability'), 403);

        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'type' => ['required', 'in:available,blocked,leave'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $overlaps = $request->user()->availabilities()
            ->whereDate('date', $validated['date'])
            ->where('start_time', '<', $validated['end_time'])
            ->where('end_time', '>', $validated['start_time'])
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'start_time' => 'This availability period overlaps an existing entry. Edit the schedule by deleting the old entry first.',
            ]);
        }

        $request->user()->availabilities()->create($validated);

        return back()->with('success', 'Availability updated. Generated appointment slots now follow this schedule.');
    }

    public function destroy(Request $request, StaffAvailability $availability)
    {
        abort_unless($request->user()->can('manage own availability'), 403);
        abort_unless((int) $availability->user_id === (int) $request->user()->id, 403);

        $availability->delete();

        return back()->with('success', 'Availability entry removed.');
    }
}
