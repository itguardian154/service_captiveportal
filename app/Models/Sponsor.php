<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sponsor extends Model
{
    protected $fillable = [
        'title', 'sponsor_name', 'duration', 'is_active',
        'expired_at', 'file_path', 'file_type', 'file_name', 'views_count',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'expired_at' => 'datetime',
    ];
}