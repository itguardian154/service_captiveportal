<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\SessionLog;
use App\Models\BandwidthLog;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function metrics(Request $request)
    {
        try {
            $period = $request->input('period', 'today');
            
            // TOTAL SEMUA USER
            $totalUsers = User::count();
            
            // PERIODE USERS (SESUAI FILTER)
            $periodUsers = 0;
            if ($period == 'today') {
                $periodUsers = User::whereDate('created_at', Carbon::today())->count();
            } elseif ($period == 'yesterday') {
                $periodUsers = User::whereDate('created_at', Carbon::yesterday())->count();
            } elseif ($period == 'this_week') {
                $periodUsers = User::whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()])->count();
            } elseif ($period == 'this_month') {
                $periodUsers = User::whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()])->count();
            }
            
            // ACTIVE USERS - dari session_logs (visitor_id, started_at, ended_at)
            $activeUsers = 0;
            if (Schema::hasTable('session_logs')) {
                $activeUsers = SessionLog::whereNull('ended_at')
                    ->where('started_at', '>=', Carbon::now()->subMinutes(15))
                    ->distinct('visitor_id')
                    ->count('visitor_id');
            }
            
            // BANDWIDTH
            $bandwidthDisplay = '0 B';
            if (Schema::hasTable('bandwidth_logs')) {
                $totalDownload = BandwidthLog::sum('download_bytes') ?? 0;
                $totalUpload = BandwidthLog::sum('upload_bytes') ?? 0;
                $total = $totalDownload + $totalUpload;
                if ($total > 0) {
                    $bandwidthDisplay = number_format($total / 1024 / 1024 / 1024, 2) . ' GB';
                }
            }
            
            // SESSION - dari session_logs (duration_seconds)
            $sessionDisplay = '0 Mnt';
            if (Schema::hasTable('session_logs')) {
                $avg = SessionLog::whereNotNull('ended_at')->avg('duration_seconds') ?? 0;
                if ($avg > 0) {
                    $sessionDisplay = round($avg / 60) . ' Mnt';
                }
            }
            
            return response()->json([
                'success' => true,
                'totalUsers' => $totalUsers,
                'periodUsers' => $periodUsers,
                'activeUsers' => $activeUsers,
                'visitors' => [
                    'display' => (string) $totalUsers,
                    'period' => (string) $periodUsers,
                    'trend' => '0%',
                    'trend_up' => false,
                ],
                'active' => [
                    'display' => (string) $activeUsers,
                    'trend' => $activeUsers . ' user terhubung',
                    'trend_up' => $activeUsers > 0,
                ],
                'bandwidth' => [
                    'display' => $bandwidthDisplay,
                    'trend' => $bandwidthDisplay,
                ],
                'session' => [
                    'display' => $sessionDisplay,
                    'trend' => $sessionDisplay,
                ],
            ]);
            
        } catch (\Exception $e) {
            Log::error('Dashboard error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function traffic(Request $request)
    {
        try {
            $period = $request->input('period', 'today');
            
            $date = Carbon::today();
            if ($period == 'yesterday') {
                $date = Carbon::yesterday();
            }
            
            $traffic = [];
            for ($i = 0; $i < 24; $i++) {
                $hour = str_pad($i, 2, '0', STR_PAD_LEFT);
                $start = $date->copy()->setHour($i)->setMinute(0)->setSecond(0);
                $end = $date->copy()->setHour($i)->setMinute(59)->setSecond(59);
                
                $traffic[] = [
                    'hour' => $hour,
                    'users' => User::whereBetween('created_at', [$start, $end])->count(),
                ];
            }
            
            return response()->json([
                'success' => true,
                'traffic' => $traffic,
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'traffic' => [],
            ]);
        }
    }
}