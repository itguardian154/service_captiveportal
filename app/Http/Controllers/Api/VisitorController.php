<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class VisitorController extends Controller
{
    public function index(Request $request)
    {
        $limit = $request->input('limit', 20);
        $period = $request->input('period', 'today');
        $search = $request->input('search');

        $query = User::query()->latest('created_at');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('provinsi', 'like', "%{$search}%")
                  ->orWhere('kabupaten', 'like', "%{$search}%");
            });
        }

        if ($period === 'today') {
            $query->whereDate('created_at', Carbon::today());
        } elseif ($period === 'yesterday') {
            $query->whereDate('created_at', Carbon::yesterday());
        } elseif ($period === 'this_week') {
            $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()]);
        } elseif ($period === 'this_month') {
            $query->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()]);
        }

        $users = $query->paginate($limit);

        $visitors = $users->map(function ($user) {
            $isOnline = Carbon::parse($user->created_at)->isToday();

            return [
            'id' => $user->id,
            'name' => $user->name ?? 'Unknown',
            'email' => $user->email ?? '-',
            'device' => '-',
            'ip_address' => $user->ip_address ?? '-',
            'mac_address' => $user->mac_address ?? '-',
            'login_time' => $user->created_at ? Carbon::parse($user->created_at)->format('H:i') : '-',
            'logout_time' => null,
            'duration' => '-',
            'status' => $isOnline ? 'Online' : 'Offline',
            'created_at' => $user->created_at,
            'phone' => $user->phone ?? '-',
            'provinsi' => $user->provinsi ?? '-',
            'kabupaten' => $user->kabupaten ?? '-',
            'is_verified' => (bool) $user->is_verified,
            ];
        });

        return response()->json([
        'success' => true,
        'data' => $visitors,
        'pagination' => [
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'per_page' => $users->perPage(),
            'total' => $users->total(),
        ],
    ]);
    }

    public function show($id)
    {
        $user = User::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'device' => '-',
                'ip_address' => $user->ip_address ?? '-',
                'mac_address' => $user->mac_address ?? '-',
                'provinsi' => $user->provinsi ?? '-',
                'kabupaten' => $user->kabupaten ?? '-',
                'is_verified' => (bool) $user->is_verified,
                'status' => Carbon::parse($user->created_at)->isToday() ? 'Online' : 'Offline',
                'created_at' => $user->created_at?->toIso8601String(),
                'updated_at' => $user->updated_at?->toIso8601String(),
            ],
        ]);
    }
}