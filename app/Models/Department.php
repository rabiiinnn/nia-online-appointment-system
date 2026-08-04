<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'working_start',
        'working_end',
        'slot_duration',
        'max_appointments_per_day',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'slot_duration' => 'integer',
        'max_appointments_per_day' => 'integer',
    ];

    // ── Relationships ────────────────────────────────────────────

    public function staff()
    {
        return $this->hasMany(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    // ── Helpers ──────────────────────────────────────────────────

    /**
     * Get available time slots for a given date.
     * Returns array of ['time' => '09:00', 'available' => true]
     */
    public function getAvailableSlots(
        string $date,
        ?int $exceptAppointmentId = null,
        ?int $hostUserId = null,
        ?int $exceptInternalRequestId = null
    ): array {
        if (! $this->working_start || ! $this->working_end) {
            return [];
        }

        $slots = [];
        $start = Carbon::parse($date.' '.$this->working_start);
        $end = Carbon::parse($date.' '.$this->working_end);
        $duration = $this->slot_duration;

        $departmentAppointments = $this->appointments()
            ->whereDate('appointment_date', $date)
            ->when(
                $exceptAppointmentId,
                fn ($query) => $query->whereKeyNot($exceptAppointmentId)
            )
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get();

        $appointments = $hostUserId
            ? $departmentAppointments->where('user_id', $hostUserId)
            : $departmentAppointments;

        $internalMeetings = $hostUserId
            ? InternalMeetingRequest::query()
                ->where('target_user_id', $hostUserId)
                ->whereDate('meeting_date', $date)
                ->whereNotNull('meeting_time')
                ->whereIn('status', ['accepted', 'rescheduled'])
                ->when($exceptInternalRequestId, fn ($query) => $query->whereKeyNot($exceptInternalRequestId))
                ->get()
            : collect();

        $dailyLimitReached = $departmentAppointments->count() >= $this->max_appointments_per_day;

        $availabilityRecords = $hostUserId
            ? StaffAvailability::where('user_id', $hostUserId)->whereDate('date', $date)->get()
            : collect();
        $availableWindows = $availabilityRecords->where('type', 'available');
        $blockedWindows = $availabilityRecords->whereIn('type', ['blocked', 'leave']);

        // Normalize database TIME values like 09:00:00 to the UI value 09:00.
        // Convert the Eloquent collections to base collections before merging
        // scalar time values. Eloquent's merge expects models and calls getKey().
        $booked = $appointments
            ->toBase()
            ->map(fn ($appointment) => Carbon::parse($appointment->appointment_time)->format('H:i'))
            ->merge($internalMeetings->toBase()->map(
                fn ($meeting) => Carbon::parse($meeting->meeting_time)->format('H:i')
            ))
            ->countBy();

        while ($start->copy()->addMinutes($duration)->lte($end)) {
            $timeKey = $start->format('H:i');
            $slotEndKey = $start->copy()->addMinutes($duration)->format('H:i');
            $count = (int) ($booked[$timeKey] ?? 0);
            $isPast = $start->lte(now());
            $withinDeclaredAvailability = $availableWindows->isEmpty()
                || $availableWindows->contains(fn ($record) => $timeKey >= substr($record->start_time, 0, 5)
                    && $slotEndKey <= substr($record->end_time, 0, 5));
            $staffBlocked = $blockedWindows->contains(fn ($record) => $timeKey < substr($record->end_time, 0, 5)
                && $slotEndKey > substr($record->start_time, 0, 5));

            $slots[] = [
                'time' => $timeKey,
                'label' => $start->format('h:i A'),
                'available' => ! $isPast
                    && ! $dailyLimitReached
                    && $count < 1
                    && $withinDeclaredAvailability
                    && ! $staffBlocked,
                'count' => $count,
                'past' => $isPast,
                'staff_unavailable' => ! $withinDeclaredAvailability || $staffBlocked,
            ];

            $start->addMinutes($duration);
        }

        return $slots;
    }

    /**
     * Count today's appointments.
     */
    public function todayAppointmentCount(): int
    {
        return $this->appointments()
            ->whereDate('appointment_date', today())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->count();
    }
}
