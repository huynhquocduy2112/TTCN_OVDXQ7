<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MembershipPlan extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['allow_freeze' => 'boolean', 'is_active' => 'boolean'];
}
