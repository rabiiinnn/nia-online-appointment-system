<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'department_id',
        'designation',
        'is_active',
        'employee_id',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // ── Relationships ────────────────────────────────────────────

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function availabilities()
    {
        return $this->hasMany(StaffAvailability::class);
    }

    /** Officers whose calendars this secretary is authorized to coordinate. */
    public function secretaryOfficers()
    {
        return $this->belongsToMany(
            User::class,
            'officer_secretary_assignments',
            'secretary_id',
            'officer_id'
        )->withPivot(['assignment_type', 'is_active', 'valid_from', 'valid_until'])
            ->withTimestamps();
    }

    /** Primary and backup secretaries assigned to this officer. */
    public function officerSecretaries()
    {
        return $this->belongsToMany(
            User::class,
            'officer_secretary_assignments',
            'officer_id',
            'secretary_id'
        )->withPivot(['assignment_type', 'is_active', 'valid_from', 'valid_until'])
            ->withTimestamps();
    }

    public function authoredAppointmentNotes()
    {
        return $this->hasMany(AppointmentNote::class, 'author_id');
    }

    public function assignedFollowUps()
    {
        return $this->hasMany(AppointmentNote::class, 'recipient_id');
    }

    public function notificationPreference()
    {
        return $this->hasOne(NotificationPreference::class);
    }

    // ── Helpers ──────────────────────────────────────────────────

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isDepartmentAdmin(): bool
    {
        return $this->hasRole('department_admin');
    }

    public function isReceptionist(): bool
    {
        return $this->hasRole('receptionist');
    }

    public function isSecretary(): bool
    {
        return $this->hasRole('secretary');
    }

    public function isStaff(): bool
    {
        return $this->hasRole('staff');
    }

    /** IDs of officers currently covered by this secretary. */
    public function activeOfficerIds(): array
    {
        return $this->secretaryOfficers()
            ->wherePivot('is_active', true)
            ->where(function ($query) {
                $query->whereNull('officer_secretary_assignments.valid_from')
                    ->orWhere('officer_secretary_assignments.valid_from', '<=', today());
            })
            ->where(function ($query) {
                $query->whereNull('officer_secretary_assignments.valid_until')
                    ->orWhere('officer_secretary_assignments.valid_until', '>=', today());
            })
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** IDs of active secretaries currently authorized to coordinate this officer. */
    public function activeSecretaryIds(): array
    {
        return $this->officerSecretaries()
            ->where('users.is_active', true)
            ->wherePivot('is_active', true)
            ->where(function ($query) {
                $query->whereNull('officer_secretary_assignments.valid_from')
                    ->orWhere('officer_secretary_assignments.valid_from', '<=', today());
            })
            ->where(function ($query) {
                $query->whereNull('officer_secretary_assignments.valid_until')
                    ->orWhere('officer_secretary_assignments.valid_until', '>=', today());
            })
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** Today's confirmed appointments for this staff member */
    public function todayAppointments()
    {
        return $this->appointments()
            ->where('department_id', $this->department_id)
            ->whereDate('appointment_date', today())
            ->whereIn('status', ['confirmed', 'pending'])
            ->orderBy('appointment_time');
    }
}
