<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    protected $table = 'check_ins';

    protected $guarded = [];

    protected $casts = ['checked_at' => 'datetime'];
}
