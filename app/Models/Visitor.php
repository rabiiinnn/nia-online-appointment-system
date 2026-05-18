<?php
// ============================================================
// FILE: app/Models/Visitor.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'citizenship_no',
        'company_name',
        'address',
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function latestAppointment()
    {
        return $this->hasOne(Appointment::class)->latestOfMany();
    }
}