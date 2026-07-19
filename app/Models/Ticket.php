<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'visitor_id', 'code', 'validation_method',
        'status', 'used_at', 'expires_at',
    ];

    protected $casts = [
        'used_at'    => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function visitor() {
        return $this->belongsTo(Visitor::class);
    }
}