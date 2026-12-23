<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassRegistration extends Model
{
    protected $guarded = [];
    protected $casts = ['cancelled_at' => 'datetime'];

    public function session()
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
