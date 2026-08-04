<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    protected $fillable = [
        'sound_enabled',
        'vibration_enabled',
        'browser_enabled',
        'muted_until',
    ];

    protected function casts(): array
    {
        return [
            'sound_enabled' => 'boolean',
            'vibration_enabled' => 'boolean',
            'browser_enabled' => 'boolean',
            'muted_until' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isMuted(): bool
    {
        return $this->muted_until?->isFuture() ?? false;
    }
}
