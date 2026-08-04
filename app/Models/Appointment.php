<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Appointment extends Model
{
    protected $fillable = [
        'appointment_code',
        'visitor_id',
        'department_id',
        'user_id',
        'created_by',
        'appointment_date',
        'appointment_time',
        'status',
        'source',
        'authorized_by',
        'purpose',
        'notes',
        'visitor_instructions',
        'rescheduled_from',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
        'agenda',
        'approval_token',
        'officer_reviewed_at',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'officer_reviewed_at' => 'datetime',
    ];

    // ── Boot ─────────────────────────────────────────────────────

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($appointment) {
            if (empty($appointment->appointment_code)) {
                $appointment->appointment_code = static::generateCode();
            }
        });
    }

    public static function generateCode(): string
    {
        $year = now()->year;

        do {
            $code = "NIA-{$year}-".Str::upper(Str::random(8));
        } while (static::where('appointment_code', $code)->exists());

        return $code;
    }

    // ── Relationships ────────────────────────────────────────────

    public function visitor()
    {
        return $this->belongsTo(Visitor::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rescheduledFrom()
    {
        return $this->belongsTo(Appointment::class, 'rescheduled_from');
    }

    public function activities()
    {
        return $this->hasMany(AppointmentActivity::class)->latest();
    }

    public function meetingNotes()
    {
        return $this->hasMany(AppointmentNote::class)->latest();
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('appointment_date', today());
    }

    public function scopeUpcoming($query)
    {
        return $query->whereDate('appointment_date', '>=', today());
    }

    /**
     * Restrict appointments to the records the authenticated office user may see.
     *
     * Staff access intentionally requires both assignment and department ownership.
     * This prevents a stale or incorrectly forwarded assignment from exposing another
     * department's visitor information.
     */
    public function scopeAccessibleBy($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if (($user->isDepartmentAdmin() || $user->isReceptionist()) && $user->department_id) {
            return $query->where('department_id', $user->department_id);
        }

        if ($user->isSecretary() && $user->department_id) {
            $officerIds = $user->activeOfficerIds();

            return $query
                ->where('department_id', $user->department_id)
                ->whereIn('user_id', $officerIds ?: [0]);
        }

        if ($user->isStaff() && $user->department_id) {
            return $query
                ->where('department_id', $user->department_id)
                ->where('user_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    // ── Helpers ──────────────────────────────────────────────────

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            'pending' => 'bg-yellow-100 text-yellow-800',
            'confirmed' => 'bg-blue-100 text-blue-800',
            'completed' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-red-100 text-red-800',
            'rescheduled' => 'bg-purple-100 text-purple-800',
            'no_show' => 'bg-gray-100 text-gray-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isDepartmentAdmin() || $user->isReceptionist()) {
            return $user->department_id !== null
                && (int) $this->department_id === (int) $user->department_id;
        }

        if ($user->isSecretary()) {
            return $user->department_id !== null
                && (int) $this->department_id === (int) $user->department_id
                && in_array((int) $this->user_id, $user->activeOfficerIds(), true);
        }

        if ($user->isStaff()) {
            return $user->department_id !== null
                && (int) $this->department_id === (int) $user->department_id
                && (int) $this->user_id === (int) $user->id;
        }

        return false;
    }

    public function getSourceLabel(): string
    {
        return match ($this->source) {
            'walk_in' => 'Walk-in',
            'pre_approved' => 'Pre-approved',
            default => 'Online request',
        };
    }

    public function confirm(): void
    {
        $this->update(['status' => 'confirmed', 'confirmed_at' => now()]);
    }

    public function cancel(string $reason = ''): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);
    }

    public function markCompleted(): void
    {
        $this->update(['status' => 'completed']);
    }

    public function markNoShow(): void
    {
        $this->update(['status' => 'no_show']);
    }
}
