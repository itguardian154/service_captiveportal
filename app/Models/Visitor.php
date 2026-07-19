<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    protected $fillable = [
        'name', 'device', 'ip_address', 'mac_address',
        'status', 'connected_at', 'disconnected_at',
    ];

    protected $casts = [
        'connected_at'    => 'datetime',
        'disconnected_at' => 'datetime',
    ];

    public function tickets() {
        return $this->hasMany(Ticket::class);
    }

    public function sessionLogs() {
        return $this->hasMany(SessionLog::class);
    }

    // Format durasi "1j 12m" otomatis
    public function getDurationAttribute(): string {
        $start   = $this->connected_at ?? $this->created_at;
        $minutes = (int) $start->diffInMinutes(now());
        if ($minutes >= 60) {
            $h = intdiv($minutes, 60);
            $m = $minutes % 60;
            return "{$h}j {$m}m";
        }
        return "{$minutes}m";
    }
}