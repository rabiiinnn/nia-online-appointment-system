<?php

namespace App\Models;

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
        'status'                    => 'boolean',
        'slot_duration'             => 'integer',
        'max_appointments_per_day'  => 'integer',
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
    public function getAvailableSlots(string $date): array
    {
        if (! $this->working_start || ! $this->working_end) {
            return [];
        }

        $slots    = [];
        $start    = \Carbon\Carbon::parse($date . ' ' . $this->working_start);
        $end      = \Carbon\Carbon::parse($date . ' ' . $this->working_end);
        $duration = $this->slot_duration;

        $appointments = $this->appointments()
            ->whereDate('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get();

        $dailyLimitReached = $appointments->count() >= $this->max_appointments_per_day;

        // Normalize database TIME values like 09:00:00 to the UI value 09:00.
        $booked = $appointments->groupBy(
            fn ($appointment) => \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i')
        );

        while ($start < $end) {
            $timeKey = $start->format('H:i');
            $count   = isset($booked[$timeKey]) ? $booked[$timeKey]->count() : 0;

            $slots[] = [
                'time'      => $timeKey,
                'label'     => $start->format('h:i A'),
                'available' => ! $dailyLimitReached && $count < 1, // one appointment per slot
                'count'     => $count,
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
