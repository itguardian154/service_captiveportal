<?php

namespace App\Http\Controllers\Api\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    // ambil semua user dari captive portal
    public function index()
    {
        $users = DB::table('users')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    // statistik user
    public function stats()
    {
        $total = DB::table('users')->count();

        $sebaranProvinsi = DB::table('users')
            ->selectRaw('provinsi, count(*) as total')
            ->whereNotNull('provinsi')
            ->groupBy('provinsi')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'sebaran_provinsi' => $sebaranProvinsi,
        ]);
    }
}