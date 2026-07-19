<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class BandwidthController extends Controller
{
    public function summary(Request $request)
    {
        $period = $request->input('period', 'today');
        
        // Cek apakah ada data real
        if (Schema::hasTable('bandwidth_logs')) {
            $query = \App\Models\BandwidthLog::query();
            
            if ($period === 'today') {
                $query->whereDate('created_at', Carbon::today());
            } elseif ($period === 'yesterday') {
                $query->whereDate('created_at', Carbon::yesterday());
            }

            $totalDownload = $query->sum('download_bytes');
            $totalUpload = $query->sum('upload_bytes');
            
            if ($totalDownload > 0 || $totalUpload > 0) {
                $downloadGB = $totalDownload / 1024 / 1024 / 1024;
                $uploadGB = $totalUpload / 1024 / 1024 / 1024;

                return response()->json([
                    'success' => true,
                    'download' => [
                        'gb' => $downloadGB,
                        'formatted' => number_format($downloadGB, 2) . ' GB',
                    ],
                    'upload' => [
                        'gb' => $uploadGB,
                        'formatted' => number_format($uploadGB, 2) . ' GB',
                    ],
                ]);
            }
        }

        // Jika tidak ada data, return 0
        return response()->json([
            'success' => true,
            'download' => [
                'gb' => 0,
                'formatted' => '0 B',
            ],
            'upload' => [
                'gb' => 0,
                'formatted' => '0 B',
            ],
        ]);
    }

    public function detailed(Request $request)
    {
        $period = $request->input('period', 'today');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // Cek apakah ada data real
        if (Schema::hasTable('bandwidth_logs')) {
            $query = \App\Models\BandwidthLog::query();
            
            if ($period === 'today') {
                $query->whereDate('created_at', Carbon::today());
            } elseif ($period === 'yesterday') {
                $query->whereDate('created_at', Carbon::yesterday());
            } elseif ($period === 'this_week') {
                $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()]);
            } elseif ($period === 'this_month') {
                $query->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()]);
            } elseif ($period === 'custom' && $dateFrom && $dateTo) {
                $query->whereBetween('created_at', [Carbon::parse($dateFrom)->startOfDay(), Carbon::parse($dateTo)->endOfDay()]);
            }

            $totalDownload = $query->sum('download_bytes');
            $totalUpload = $query->sum('upload_bytes');
            $peakDownload = $query->max('download_bytes') ?? 0;
            $peakUpload = $query->max('upload_bytes') ?? 0;
            $avgDownload = $query->avg('download_bytes') ?? 0;
            $avgUpload = $query->avg('upload_bytes') ?? 0;

            if ($totalDownload > 0 || $totalUpload > 0) {
                // History per jam
                $history = [];
                for ($i = 0; $i < 24; $i++) {
                    $hour = str_pad($i, 2, '0', STR_PAD_LEFT) . ':00';
                    $hourQuery = clone $query;
                    $history[] = [
                        'hour' => $hour,
                        'download' => $hourQuery->whereBetween('created_at', [
                            Carbon::today()->setHour($i)->setMinute(0),
                            Carbon::today()->setHour($i)->setMinute(59)
                        ])->sum('download_bytes') / 1024 / 1024,
                        'upload' => $hourQuery->whereBetween('created_at', [
                            Carbon::today()->setHour($i)->setMinute(0),
                            Carbon::today()->setHour($i)->setMinute(59)
                        ])->sum('upload_bytes') / 1024 / 1024,
                    ];
                }

                return response()->json([
                    'success' => true,
                    'summary' => [
                        'total_download' => $totalDownload / 1024 / 1024 / 1024,
                        'total_upload' => $totalUpload / 1024 / 1024 / 1024,
                        'peak_download' => $peakDownload / 1024 / 1024,
                        'peak_upload' => $peakUpload / 1024 / 1024,
                        'average_download' => $avgDownload / 1024 / 1024,
                        'average_upload' => $avgUpload / 1024 / 1024,
                    ],
                    'history' => $history,
                    'top_users' => [],
                ]);
            }
        }

        // Jika tidak ada data
        $history = [];
        for ($i = 0; $i < 24; $i++) {
            $hour = str_pad($i, 2, '0', STR_PAD_LEFT) . ':00';
            $history[] = [
                'hour' => $hour,
                'download' => 0,
                'upload' => 0,
            ];
        }

        return response()->json([
            'success' => true,
            'summary' => [
                'total_download' => 0,
                'total_upload' => 0,
                'peak_download' => 0,
                'peak_upload' => 0,
                'average_download' => 0,
                'average_upload' => 0,
            ],
            'history' => $history,
            'top_users' => [],
        ]);
    }

    public function log(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => [],
        ]);
    }

    private function formatBytes($bytes)
    {
        if ($bytes === 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = floor(log($bytes, 1024));
        return round($bytes / pow(1024, $i), 2) . ' ' . $units[$i];
    }
}