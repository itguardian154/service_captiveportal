<?php

namespace App\Http\Controllers;

// ==============================================
// IMPORT YANG DIBUTUHKAN
// ==============================================
use Illuminate\Http\Request;
use App\Models\Admin;
use App\Models\User;           // <-- INI
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;  // <-- INI
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    // ==========================================
    // LOGIN ADMIN
    // ==========================================
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);

            $admin = Admin::where('email', $request->email)->first();

            if (!$admin || !Hash::check($request->password, $admin->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email atau password salah'
                ], 401);
            }

            // Update last login
            $admin->last_login = now();
            $admin->save();

            // Hapus token lama jika ada
            $admin->tokens()->delete();

            $token = $admin->createToken('admin-token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil',
                'token' => $token,
                'admin' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role ?? 'it',
                    'last_login' => $admin->last_login,
                    'created_at' => $admin->created_at,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Login error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // LIST ADMIN - HANYA IT
    // ==========================================
    public function listAdmins(Request $request)
    {
        try {
            $user = $request->user();
            if ($user->role !== 'it') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya IT yang bisa mengakses'
                ], 403);
            }

            $admins = Admin::all();
            
            Log::info('List admins:', ['total' => $admins->count()]);
            
            return response()->json([
                'success' => true,
                'data' => $admins
            ]);
        } catch (\Exception $e) {
            Log::error('List admins error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data admin'
            ], 500);
        }
    }

    // ==========================================
    // REGISTER ADMIN BARU - HANYA IT
    // ==========================================
    public function registerAdmin(Request $request)
    {
        try {
            $user = $request->user();
            if ($user->role !== 'it') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya IT yang bisa menambah admin'
                ], 403);
            }

            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:admins,email',
                'password' => 'required|min:6',
                'role' => 'required|in:it,marketing'
            ]);

            $admin = Admin::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role,
                'last_login' => null,
            ]);

            Log::info('Admin registered:', ['email' => $request->email, 'role' => $request->role]);

            return response()->json([
                'success' => true,
                'message' => 'Admin berhasil ditambahkan',
                'data' => $admin
            ]);
        } catch (\Exception $e) {
            Log::error('Register admin error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambah admin: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // UPDATE ADMIN - HANYA IT
    // ==========================================
    public function updateAdmin(Request $request, $id)
    {
        try {
            $user = $request->user();
            if ($user->role !== 'it') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya IT yang bisa mengupdate admin'
                ], 403);
            }

            $admin = Admin::find($id);
            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            $request->validate([
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:admins,email,' . $id,
            ]);

            if ($request->has('name')) {
                $admin->name = $request->name;
            }
            if ($request->has('email')) {
                $admin->email = $request->email;
            }
            if ($request->has('password') && $request->password) {
                $admin->password = Hash::make($request->password);
            }

            $admin->save();

            Log::info('Admin updated:', ['id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'Admin berhasil diupdate',
                'data' => $admin
            ]);
        } catch (\Exception $e) {
            Log::error('Update admin error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate admin: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // DELETE ADMIN - HANYA IT
    // ==========================================
    public function deleteAdmin(Request $request, $id)
    {
        try {
            Log::info('Delete admin called:', ['admin_id' => $id, 'user_id' => $request->user()?->id]);
            
            $user = $request->user();
            if ($user->role !== 'it') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya IT yang bisa menghapus admin'
                ], 403);
            }

            // Cegah menghapus diri sendiri
            if ($user->id == $id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak bisa menghapus akun sendiri'
                ], 400);
            }

            $admin = Admin::find($id);
            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            // Cegah menghapus jika hanya tersisa 1 admin
            $adminCount = Admin::count();
            if ($adminCount <= 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Minimal harus ada 1 admin'
                ], 400);
            }

            $admin->delete();

            Log::info('Admin deleted successfully:', ['admin_id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'Admin berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            Log::error('Delete admin error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus admin: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // GET USERS - HANYA IT
    // ==========================================
    public function getUsers(Request $request)
    {
        try {
            $user = $request->user();
            if ($user->role !== 'it') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya IT yang bisa mengakses'
                ], 403);
            }

            // ✅ DIURUTKAN DARI YANG TERBARU (created_at DESC)
            $users = User::orderBy('created_at', 'desc')->get();
            
            return response()->json([
                'success' => true,
                'data' => $users
            ]);
        } catch (\Exception $e) {
            Log::error('Get users error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data user'
            ], 500);
        }
    }

    // ==========================================
    // DELETE USER - HANYA IT
    // ==========================================
    public function deleteUser(Request $request, $id)
    {
        try {
            Log::info('Delete user called:', ['user_id' => $id, 'admin_id' => $request->user()?->id]);
            
            $admin = $request->user();
            if ($admin->role !== 'it') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya IT yang bisa menghapus user'
                ], 403);
            }

            // Cari user
            $user = User::find($id);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak ditemukan'
                ], 404);
            }

            // CEK: Apakah user ini adalah admin?
            $isAdmin = Admin::where('id', $id)->exists();
            if ($isAdmin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak bisa menghapus admin melalui endpoint ini. Gunakan endpoint delete admin.'
                ], 400);
            }

            // Hapus user beserta relasinya
            DB::beginTransaction();
            try {
                // Hapus relasi jika ada
                // Contoh: $user->sessions()->delete();
                // $user->bandwidthLogs()->delete();
                // $user->tickets()->delete();

                // ✅ SYNC KE MARKETING: tabel `contacts` adalah salinan tabel
                // `users` (dicocokkan lewat nomor HP: contacts.whatsapp = users.phone).
                // Kalau user dihapus di sini tapi baris di `contacts` tidak ikut
                // dihapus, dashboard marketing masih menampilkan data user yang
                // sebenarnya sudah tidak ada lagi. Hapus juga baris kontak yang
                // cocok supaya data marketing tetap sinkron dengan IT.
                $phone = trim((string) $user->phone);
                $deletedContacts = 0;
                if ($phone !== '') {
                    $deletedContacts = DB::table('contacts')
                        ->where('whatsapp', $phone)
                        ->delete();
                }

                // Hapus user
                $user->delete();
                
                DB::commit();
                
                Log::info('User deleted successfully:', [
                    'user_id' => $id,
                    'contacts_deleted' => $deletedContacts,
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'User berhasil dihapus',
                    'contacts_deleted' => $deletedContacts,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error('Delete user error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus user: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // CEK ROLE ADMIN
    // ==========================================
    public function checkRole(Request $request)
    {
        try {
            $user = $request->user();
            return response()->json([
                'success' => true,
                'role' => $user->role ?? 'it',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role ?? 'it',
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Check role error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal cek role'
            ], 500);
        }
    }

    // ==========================================
    // PROFILE ADMIN
    // ==========================================
    public function profile(Request $request)
    {
        try {
            $user = $request->user();
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role ?? 'it',
                    'last_login' => $user->last_login,
                    'created_at' => $user->created_at,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Profile error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil profile'
            ], 500);
        }
    }

    // ==========================================
    // CHANGE PASSWORD (untuk diri sendiri - semua role)
    // ==========================================
    public function changePassword(Request $request)
    {
        try {
            $request->validate([
                'current_password' => 'required|string',
                'new_password'     => 'required|string|min:8|confirmed',
                // 'confirmed' otomatis cocokkan dengan field new_password_confirmation
            ]);

            $admin = $request->user(); // admin yang sedang login, dari tabel admins

            if (!Hash::check($request->current_password, $admin->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password lama tidak sesuai'
                ], 422);
            }

            if (Hash::check($request->new_password, $admin->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password baru tidak boleh sama dengan password lama'
                ], 422);
            }

            $admin->password = Hash::make($request->new_password);
            $admin->save();

            Log::info('Password admin diubah:', ['admin_id' => $admin->id, 'name' => $admin->name]);

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil diubah'
            ]);
        } catch (\Exception $e) {
            Log::error('Change password error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah password: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // LOGOUT ADMIN
    // ==========================================
    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();
            return response()->json([
                'success' => true,
                'message' => 'Logout berhasil'
            ]);
        } catch (\Exception $e) {
            Log::error('Logout error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal logout'
            ], 500);
        }
    }

    // ==========================================
    // DASHBOARD (untuk admin)
    // ==========================================
    public function dashboard(Request $request)
    {
        try {
            $user = $request->user();
            
            $totalUsers = User::count();
            $totalAdmins = Admin::count();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'total_users' => $totalUsers,
                    'total_admins' => $totalAdmins,
                    'admin' => [
                        'name' => $user->name,
                        'role' => $user->role,
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Dashboard error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data dashboard'
            ], 500);
        }
    }
}