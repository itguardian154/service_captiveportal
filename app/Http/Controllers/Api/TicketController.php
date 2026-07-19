<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function stats(Request $request)
    {
        $period = $request->input('period', 'today');
        
        // Cek apakah ada data real di tickets
        if (\Illuminate\Support\Facades\Schema::hasTable('tickets')) {
            $query = \App\Models\Ticket::query();
            
            if ($period === 'today') {
                $query->whereDate('created_at', Carbon::today());
            } elseif ($period === 'yesterday') {
                $query->whereDate('created_at', Carbon::yesterday());
            } elseif ($period === 'this_week') {
                $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()]);
            } elseif ($period === 'this_month') {
                $query->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()]);
            }

            $total = $query->count();
            $validated = $query->where('status', 'valid')->count();
            $bypass = $query->where('status', 'bypass')->count();
            
            if ($total > 0) {
                return response()->json([
                    'success' => true,
                    'valid_pct' => round(($validated / $total) * 100),
                    'bypass_pct' => round(($bypass / $total) * 100),
                ]);
            }
        }

        // Jika tidak ada data, gunakan dari users
        $totalUsers = User::count();
        $verifiedUsers = User::where('is_verified', true)->count();
        
        $validPct = $totalUsers > 0 ? round(($verifiedUsers / $totalUsers) * 100) : 0;
        $bypassPct = 100 - $validPct;

        return response()->json([
            'success' => true,
            'valid_pct' => $validPct,
            'bypass_pct' => $bypassPct,
        ]);
    }

    public function index(Request $request)
    {
        $users = User::all();
        
        $tickets = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'phone' => $user->phone,
                'is_validated' => (bool) $user->is_verified,
                'is_bypass' => false,
                'created_at' => $user->created_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $tickets,
        ]);
    }
}