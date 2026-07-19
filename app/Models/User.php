<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'device',
        'ip_address',
        'mac_address',
        'provinsi',
        'kabupaten',
        'is_verified',
        'otp',
    ];

    protected $hidden = [
        'password',
    ];
}