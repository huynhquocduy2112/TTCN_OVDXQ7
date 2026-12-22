<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = ['name', 'phone', 'email', 'password', 'role', 'specialty', 'status'];

    protected $hidden = ['password'];

    protected $casts = ['password' => 'hashed'];

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['receptionist', 'admin'], true);
    }

    public function isTrainer(): bool
    {
        return $this->role === 'trainer';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
