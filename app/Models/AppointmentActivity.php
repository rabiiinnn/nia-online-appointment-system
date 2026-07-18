<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentActivity extends Model
{
    protected $fillable = [
        'appointment_id',
        'actor_id',
        'action',
        'title',
        'description',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
