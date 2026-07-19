<?php

namespace App\Http\Controllers\Api\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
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

    public function update(Request $request, $id)
    {
        $user = DB::table('users')->find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak ditemukan'
            ], 404);
        }

        DB::table('users')->where('id', $id)->update([
            'is_contacted' => $request->is_contacted ?? $user->is_contacted,
            'updated_at'   => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil diupdate',
            'data' => DB::table('users')->find($id),
        ]);
    }

    public function destroy($id)
    {
        $user = DB::table('users')->find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak ditemukan'
            ], 404);
        }

        DB::table('users')->where('id', $id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'User berhasil dihapus'
        ]);
    }

    public function stats()
    {
        $total = DB::table('users')->count();

        $contacted = DB::table('users')
            ->where('is_contacted', true)
            ->count();

        $uncontacted = $total - $contacted;

        $provinsi = DB::table('users')
            ->distinct()
            ->whereNotNull('provinsi')
            ->count('provinsi');

        $kabupaten = DB::table('users')
            ->distinct()
            ->whereNotNull('kabupaten')
            ->count('kabupaten');

        $sebaranProvinsi = DB::table('users')
            ->selectRaw('provinsi, count(*) as total')
            ->whereNotNull('provinsi')
            ->groupBy('provinsi')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'contacted' => $contacted,
            'uncontacted' => $uncontacted,
            'total_provinsi' => $provinsi,
            'total_kabupaten' => $kabupaten,
            'sebaran_provinsi' => $sebaranProvinsi,
        ]);
    }
}