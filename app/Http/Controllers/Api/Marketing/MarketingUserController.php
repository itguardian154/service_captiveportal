<?php

namespace App\Http\Controllers\Api\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketingUserController extends Controller
{
    // Daftar user WiFi mentah (dari tabel users)
    public function index()
    {
        $users = DB::table('users')
            ->select('id', 'name', 'phone', 'provinsi', 'kabupaten', 'is_verified', 'created_at')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $users,
        ]);
    }

    public function import($id)
    {
        $user = DB::table('users')->find($id);

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User tidak ditemukan'], 404);
        }

        $exists = DB::table('contacts')->where('whatsapp', $user->phone)->first();

        if ($exists) {
            return response()->json(['success' => false, 'message' => 'User sudah ada di daftar kontak'], 409);
        }

        $newId = DB::table('contacts')->insertGetId([
            'name'         => $user->name,
            'whatsapp'     => $user->phone,
            'provinsi'     => $user->provinsi,
            'kabupaten'    => $user->kabupaten,
            'is_contacted' => false,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil diimport ke kontak',
            'data'    => DB::table('contacts')->find($newId),
        ]);
    }

    // ============================================
    // CRUD KONTAK (tabel contacts) - dipakai PageKontak, PageDashboard, dll
    // ============================================

    public function contacts()
    {
        // ✅ AUTO-SYNC: bawa semua user captive portal (tabel users) yang
        // belum ada di tabel contacts, supaya data marketing selalu sama
        // dengan data IT (captive portal) tanpa perlu import manual.
        $existingPhones = DB::table('contacts')
            ->whereNotNull('whatsapp')
            ->pluck('whatsapp')
            ->map(fn ($p) => trim((string) $p))
            ->toArray();

        $rawUsers = DB::table('users')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get(['name', 'phone', 'provinsi', 'kabupaten', 'created_at']);

        $seen = $existingPhones;
        foreach ($rawUsers as $u) {
            $phone = trim((string) $u->phone);
            if ($phone === '' || in_array($phone, $seen, true)) {
                continue;
            }

            DB::table('contacts')->insert([
                'name'         => $u->name,
                'whatsapp'     => $phone,
                'provinsi'     => $u->provinsi,
                'kabupaten'    => $u->kabupaten,
                'is_contacted' => false,
                'created_at'   => $u->created_at ?? now(),
                'updated_at'   => now(),
            ]);

            $seen[] = $phone;
        }

        $contacts = DB::table('contacts')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $contacts,
        ]);
    }

    public function storeContact(Request $request)
    {
        $validated = $request->validate([
            'name'      => 'required|string',
            'phone'     => 'required|string', // dikirim dari frontend sebagai "phone"
            'provinsi'  => 'nullable|string',
            'kabupaten' => 'nullable|string',
        ]);

        $id = DB::table('contacts')->insertGetId([
            'name'         => $validated['name'],
            'whatsapp'     => $validated['phone'],
            'provinsi'     => $validated['provinsi'] ?? null,
            'kabupaten'    => $validated['kabupaten'] ?? null,
            'is_contacted' => false,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return response()->json([
            'success' => true,
            'data'    => DB::table('contacts')->find($id),
        ]);
    }

    public function updateContact(Request $request, $id)
    {
        $contact = DB::table('contacts')->find($id);

        if (!$contact) {
            return response()->json(['success' => false, 'message' => 'Kontak tidak ditemukan'], 404);
        }

        $data = $request->only(['name', 'provinsi', 'kabupaten', 'is_contacted']);

        // frontend kirim "phone", tabel pakai "whatsapp"
        if ($request->has('phone')) {
            $data['whatsapp'] = $request->input('phone');
        }
        $data['updated_at'] = now();

        DB::table('contacts')->where('id', $id)->update($data);

        return response()->json([
            'success' => true,
            'data'    => DB::table('contacts')->find($id),
        ]);
    }

    public function destroyContact($id)
    {
        $deleted = DB::table('contacts')->where('id', $id)->delete();

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Kontak tidak ditemukan'], 404);
        }

        return response()->json(['success' => true]);
    }
}