<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentNote extends Model
{
    protected $fillable = [
        'appointment_id',
        'author_id',
        'type',
        'body',
        'recipient_id',
        'due_date',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function getTypeLabel(): string
    {
        return match ($this->type) {
            'briefing' => 'Secretary briefing',
            'officer_private' => 'Private preparation',
            'visitor_instruction' => 'Visitor instruction',
            'meeting_outcome' => 'Meeting outcome',
            'follow_up' => 'Follow-up action',
            default => 'Coordination note',
        };
    }

    public function isVisibleTo(User $user, Appointment $appointment): bool
    {
        if ($this->type === 'officer_private') {
            return (int) $appointment->user_id === (int) $user->id;
        }

        if ($this->type === 'follow_up' && (int) $this->recipient_id === (int) $user->id) {
            return true;
        }

        if (! $appointment->isAccessibleBy($user)) {
            return false;
        }

        if ($this->type === 'visitor_instruction') {
            return true;
        }

        $meetingTeam = $user->isAdmin()
            || $user->isDepartmentAdmin()
            || $user->isSecretary()
            || (int) $appointment->user_id === (int) $user->id;

        if ($this->type === 'follow_up') {
            return $meetingTeam || (int) $this->author_id === (int) $user->id;
        }

        return $meetingTeam;
    }
}
