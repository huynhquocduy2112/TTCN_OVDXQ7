<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassSession extends Model
{
    protected $guarded = [];
    protected $casts = ['start_at' => 'datetime', 'end_at' => 'datetime'];

    public function gymClass()
    {
        return $this->belongsTo(GymClass::class);
    }

    public function registrations()
    {
        return $this->hasMany(ClassRegistration::class);
    }
}
