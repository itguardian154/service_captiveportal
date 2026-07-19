<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\SessionLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function data(Request $request)
    {
        $period = $request->input('period', 'this_month');
        $reportType = $request->input('report_type', 'visitors');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // Ambil data users
        $query = User::query();

        if ($period === 'today') {
            $query->whereDate('created_at', Carbon::today());
        } elseif ($period === 'yesterday') {
            $query->whereDate('created_at', Carbon::yesterday());
        } elseif ($period === 'this_week') {
            $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()]);
        } elseif ($period === 'last_week') {
            $query->whereBetween('created_at', [Carbon::now()->subWeek()->startOfWeek(), Carbon::now()->subWeek()->endOfWeek()]);
        } elseif ($period === 'this_month') {
            $query->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()]);
        } elseif ($period === 'last_month') {
            $query->whereBetween('created_at', [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()]);
        } elseif ($period === 'this_year') {
            $query->whereYear('created_at', Carbon::now()->year);
        } elseif ($period === 'custom' && $dateFrom && $dateTo) {
            $query->whereBetween('created_at', [Carbon::parse($dateFrom)->startOfDay(), Carbon::parse($dateTo)->endOfDay()]);
        }

        $users = $query->orderBy('created_at')->get();
        
        // Group by tanggal
        $grouped = $users->groupBy(function ($user) {
            return Carbon::parse($user->created_at)->format('d/m');
        });

        $reportData = [];
        foreach ($grouped as $date => $items) {
            $reportData[] = [
                'date' => $date,
                'visitors' => $items->count(),
                'bandwidth_gb' => $items->count() * 0.01,
                'sessions' => $items->count(),
            ];
        }

        $totalUsers = User::count();
        $todayUsers = User::whereDate('created_at', Carbon::today())->count();
        $verifiedUsers = User::where('is_verified', true)->count();
        $returningUsers = User::where('login_count', '>', 1)->count();
        

        return response()->json([
            'success' => true,
            'summary' => [
                'total_visitors' => $totalUsers,
                'total_bandwidth_gb' => 0,
                'avg_session_minutes' => 0,
                'validasi_rate' => $totalUsers > 0 ? round(($verifiedUsers / $totalUsers) * 100) : 0,
                'total_users' => $totalUsers,
                'active_users' => $todayUsers,
                'returning_users' => $returningUsers,
            ],
            'data' => $reportData,
        ]);
    }
}