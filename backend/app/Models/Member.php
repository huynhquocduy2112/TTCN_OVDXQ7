<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['dob' => 'date:Y-m-d', 'join_date' => 'date:Y-m-d'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    // Gói đang dùng: đang hoạt động hoặc đang bảo lưu
    public function currentMembership(): ?Membership
    {
        return $this->memberships()->with('plan')->whereIn('status', ['active', 'frozen'])->latest('id')->first();
    }

    public static function codeFor(int $id): string
    {
        return 'HV' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }
}
