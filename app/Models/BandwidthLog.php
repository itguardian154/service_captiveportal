<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BandwidthLog extends Model
{
    protected $fillable = [
        'log_date', 'log_hour',
        'download_bytes', 'upload_bytes', 'active_users',
    ];

    protected $casts = [
        'log_date' => 'date',
    ];

    public function getDownloadGbAttribute(): float {
        return round($this->download_bytes / 1073741824, 2);
    }

    public function getUploadGbAttribute(): float {
        return round($this->upload_bytes / 1073741824, 2);
    }
}