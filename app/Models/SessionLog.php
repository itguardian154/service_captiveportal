<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionLog extends Model
{
    protected $fillable = [
        'visitor_id', 'started_at', 'ended_at',
        'duration_seconds', 'is_bounce', 'is_repeat',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
        'is_bounce'  => 'boolean',
        'is_repeat'  => 'boolean',
    ];

    public function visitor() {
        return $this->belongsTo(Visitor::class);
    }

    public function getFormattedDurationAttribute(): string {
        $min = intdiv($this->duration_seconds ?? 0, 60);
        if ($min >= 60) {
            $h = intdiv($min, 60);
            $m = $min % 60;
            return "{$h}j " . str_pad($m, 2, '0', STR_PAD_LEFT) . "m";
        }
        return "{$min}m";
    }
}