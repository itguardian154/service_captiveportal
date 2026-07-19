<?php

namespace App\Http\Controllers\Api\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class MarketingAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $admin = DB::table('admin_marketing')
            ->where('email', $request->email)
            ->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            Log::warning('Login marketing gagal:', ['email' => $request->email]);
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah',
            ], 401);
        }

        //UPDATE LAST LOGIN
        DB::table('admin_marketing')
            ->where('id', $admin->id)
            ->update([
                'last_login' => now()
            ]);

        $token = bin2hex(random_bytes(32));

        DB::table('admin_marketing')
            ->where('id', $admin->id)
            ->update(['token' => $token]);

        Log::info('Login marketing berhasil:', [
            'admin_id' => $admin->id,
            'name' => $admin->name
        ]);
        
        // Supaya last_login muncul di dashboard IT
        DB::table('admins')
            ->where('email', $request->email)
            ->update(['last_login' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'token'   => $token,
            'admin'   => [
                'id'   => $admin->id,
                'name' => $admin->name,
                'email'=> $admin->email,
                'role' => 'marketing',
                'last_login' => now(),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        DB::table('admin_marketing')
            ->where('token', $request->bearerToken())
            ->update(['token' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }
}