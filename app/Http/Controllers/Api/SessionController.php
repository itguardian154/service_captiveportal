<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\SessionLog;

class SessionController extends Controller
{
    public function stats(Request $request)
    {
        try {
            $period = $request->input('period', 'today');
            
            $data = [
                'success' => true,
                'totalSessions' => 0,
                'activeSessions' => 0,
                'avg' => '0 mnt',
                'longest' => '0 mnt',
                'shortest' => '0 mnt',
                'bounce_rate' => '0%',
                'repeat_users' => 0,
            ];
            
            if (Schema::hasTable('session_logs')) {
                $query = SessionLog::query();
                
                if ($period === 'today') {
                    $query->whereDate('started_at', Carbon::today());
                } elseif ($period === 'yesterday') {
                    $query->whereDate('started_at', Carbon::yesterday());
                } elseif ($period === 'this_week') {
                    $query->whereBetween('started_at', [Carbon::now()->startOfWeek(), Carbon::now()]);
                } elseif ($period === 'this_month') {
                    $query->whereBetween('started_at', [Carbon::now()->startOfMonth(), Carbon::now()]);
                }

                $sessions = $query->whereNotNull('ended_at')->get();
                
                if ($sessions->count() > 0) {
                    $avg = $sessions->avg('duration_seconds') ?? 0;
                    $longest = $sessions->max('duration_seconds') ?? 0;
                    $shortest = $sessions->min('duration_seconds') ?? 0;
                    
                    $bounceCount = $sessions->filter(function ($s) {
                        return $s->duration_seconds < 30;
                    })->count();
                    $bounceRate = $sessions->count() > 0 ? round(($bounceCount / $sessions->count()) * 100) : 0;
                    
                    $repeatUsers = SessionLog::whereNotNull('ended_at')
                        ->select('visitor_id')
                        ->distinct()
                        ->havingRaw('COUNT(visitor_id) > 1')
                        ->groupBy('visitor_id')
                        ->count();

                    $data = [
                        'success' => true,
                        'totalSessions' => $sessions->count(),
                        'activeSessions' => SessionLog::whereNull('ended_at')->count(),
                        'avg' => $avg > 0 ? round($avg / 60) . ' mnt' : '0 mnt',
                        'longest' => $longest > 0 ? round($longest / 60) . ' mnt' : '0 mnt',
                        'shortest' => $shortest > 0 ? round($shortest / 60) . ' mnt' : '0 mnt',
                        'bounce_rate' => $bounceRate > 0 ? $bounceRate . '%' : '0%',
                        'repeat_users' => $repeatUsers,
                    ];
                }
            }

            return response()->json($data);
            
        } catch (\Exception $e) {
            \Log::error('Session stats error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'totalSessions' => 0,
                'activeSessions' => 0,
                'avg' => '0 mnt',
                'longest' => '0 mnt',
                'shortest' => '0 mnt',
                'bounce_rate' => '0%',
                'repeat_users' => 0,
            ]);
        }
    }
}