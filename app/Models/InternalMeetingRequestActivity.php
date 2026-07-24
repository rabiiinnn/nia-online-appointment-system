<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternalMeetingRequestActivity extends Model
{
    protected $fillable = [
        'internal_meeting_request_id',
        'actor_id',
        'action',
        'title',
        'description',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function internalRequest()
    {
        return $this->belongsTo(InternalMeetingRequest::class, 'internal_meeting_request_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
