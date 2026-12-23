<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GymClass extends Model
{
    protected $table = 'gym_classes';
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function trainer()
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function sessions()
    {
        return $this->hasMany(ClassSession::class);
    }
}
