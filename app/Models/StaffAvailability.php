<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAvailability extends Model
{
    protected $fillable = [
        'user_id',
        'date',
        'start_time',
        'end_time',
        'type',   // 'available' | 'blocked' | 'leave'
        'reason',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('type', 'available');
    }

    public function scopeBlocked($query)
    {
        return $query->whereIn('type', ['blocked', 'leave']);
    }

    /** Check if a staff member is available on a given date & time */
    public static function isStaffAvailable(int $userId, string $date, string $time): bool
    {
        // Check for any blocking leave/block entries
        $blocked = static::where('user_id', $userId)
                         ->whereDate('date', $date)
                         ->whereIn('type', ['blocked', 'leave'])
                         ->where('start_time', '<=', $time)
                         ->where('end_time', '>=', $time)
                         ->exists();

        return ! $blocked;
    }
}
