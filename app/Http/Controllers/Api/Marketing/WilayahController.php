<?php

namespace App\Http\Controllers\Api\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class WilayahController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | SUMMARY WILAYAH (UNTUK DASHBOARD)
    |--------------------------------------------------------------------------
    */
    public function full()
    {
        $total_user = DB::table('contacts')->count();

        // Sebaran provinsi
        $provinsi = DB::table('contacts')
            ->selectRaw('provinsi, COUNT(*) as total_user')
            ->whereNotNull('provinsi')
            ->groupBy('provinsi')
            ->orderByDesc('total_user')
            ->get();

        // Sebaran kabupaten
        $kabupaten = DB::table('contacts')
            ->selectRaw('provinsi, kabupaten, COUNT(*) as total_user')
            ->whereNotNull('provinsi')
            ->whereNotNull('kabupaten')
            ->groupBy('provinsi', 'kabupaten')
            ->orderByDesc('total_user')
            ->get();

        return response()->json([
            'success'    => true,
            'total_user' => $total_user,
            'provinsi'   => $provinsi,
            'kabupaten'  => $kabupaten,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DRILLDOWN PROVINSI → KABUPATEN
    |--------------------------------------------------------------------------
    */
    public function detailProvinsi($provinsi)
    {
        $total = DB::table('contacts')
            ->where('provinsi', $provinsi)
            ->count();

        $kabupaten = DB::table('contacts')
            ->selectRaw('kabupaten, COUNT(*) as total_user')
            ->where('provinsi', $provinsi)
            ->whereNotNull('kabupaten')
            ->groupBy('kabupaten')
            ->orderByDesc('total_user')
            ->get();

        $users = DB::table('contacts')
            ->where('provinsi', $provinsi)
            ->select('id', 'name', 'whatsapp', 'provinsi', 'kabupaten', 'is_contacted')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success'    => true,
            'provinsi'   => $provinsi,
            'total_user' => $total,
            'kabupaten'  => $kabupaten,
            'users'      => $users,
        ]);
    }
}