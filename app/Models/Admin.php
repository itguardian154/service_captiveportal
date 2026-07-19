<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Helper
    public function isIT(): bool
    {
        return $this->role === 'it';
    }

    public function isMarketing(): bool
    {
        return $this->role === 'marketing';
    }
}