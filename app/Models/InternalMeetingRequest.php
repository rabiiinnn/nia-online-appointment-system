<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternalMeetingRequest extends Model
{
    protected $fillable = [
        'requester_id',
        'target_department_id',
        'target_user_id',
        'meeting_date',
        'meeting_time',
        'subject',
        'agenda',
        'priority',
        'status',
        'remarks',
        'responded_by',
        'responded_at',
    ];

    protected $casts = [
        'meeting_date' => 'date',
        'responded_at' => 'datetime',
    ];

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function targetDepartment()
    {
        return $this->belongsTo(Department::class, 'target_department_id');
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function responder()
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function activities()
    {
        return $this->hasMany(InternalMeetingRequestActivity::class)->latest();
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            'pending' => 'bg-yellow-100 text-yellow-800',
            'accepted' => 'bg-blue-100 text-blue-800',
            'rescheduled' => 'bg-purple-100 text-purple-800',
            'forwarded' => 'bg-indigo-100 text-indigo-800',
            'completed' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }
}
