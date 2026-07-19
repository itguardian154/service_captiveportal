<?php
 
namespace App\Http\Controllers\Public;
 
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log; // TAMBAHKAN INI
 
class OtpController extends Controller
{
    // =========================
    // FORMAT NOMOR (62 ONLY)
    // =========================
    private function formatPhone($phone)
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
 
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        }
 
        if (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }
 
        return $phone;
    }
 
    // =========================
    // SEND OTP
    // =========================
    public function sendOtp(Request $request)
    {
        try {
            // LOG: Endpoint dipanggil
            Log::info('=== SEND OTP DIPANGGIL ===');
            Log::info('Request phone: ' . $request->phone);
            
            $request->validate([
                'phone' => 'required'
            ]);
 
            $phone = $this->formatPhone($request->phone);
            Log::info('Formatted phone: ' . $phone);
 
            // Buat user baru jika belum ada
            $user = User::firstOrCreate(
                ['phone' => $phone],
                ['name' => 'Guest', 'is_verified' => 0]
            );
 
            // reset OTP lama
            $user->update([
                'otp' => null,
                'is_verified' => 0
            ]);
 
            // generate OTP
            $otp = strval(random_int(100000, 999999));
            Log::info("OTP generated for {$phone}: {$otp}"); // LOG OTP
 
            $user->update([
                'otp' => $otp
            ]);
 
            // kirim WhatsApp (Fonnte)
            $fonnteToken = env('FONNTE_TOKEN');
            Log::info('Fonnte Token exists: ' . ($fonnteToken ? 'Yes' : 'No'));
            
            if ($fonnteToken && $fonnteToken !== 'null' && $fonnteToken !== '') {
                Log::info('Sending OTP via Fonnte to: ' . $phone);
                
                $response = Http::timeout(10)->withHeaders([
                    'Authorization' => $fonnteToken
                ])->post('https://api.fonnte.com/send', [
                    'target' => $phone,
                    'message' => "Kode OTP kamu adalah: $otp"
                ]);
 
                Log::info('Fonnte response status: ' . $response->status());
                Log::info('Fonnte response body: ' . $response->body());
 
                if (!$response->successful()) {
                    Log::warning('Fonnte gagal, tapi OTP tetap tersimpan di database');
                    return response()->json([
                        'success' => true,
                        'message' => 'OTP terkirim (WA gagal, cek log)',
                        'phone' => $phone,
                        'otp_debug' => $otp
                    ]);
                }
            } else {
                Log::info('Fonnte token tidak ada, OTP hanya di database');
            }
 
            return response()->json([
                'success' => true,
                'message' => 'OTP terkirim',
                'phone' => $phone,
                'otp_debug' => $otp // HAPUS kalau sudah production
            ]);
            
        } catch (\Exception $e) {
            Log::error('Send OTP error: ' . $e->getMessage());
            Log::error('Send OTP trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim OTP: ' . $e->getMessage()
            ], 500);
        }
    }
 
    // =========================
    // VERIFY OTP
    // =========================
    public function verifyOtp(Request $request)
    {
        try {
            Log::info('=== VERIFY OTP DIPANGGIL ===');
            Log::info('Request phone: ' . $request->phone);
            Log::info('Request otp: ' . $request->otp);
            
            $request->validate([
                'phone' => 'required',
                'otp'   => 'required'
            ]);
 
            $phone = $this->formatPhone($request->phone);
            $user  = User::where('phone', $phone)->first();
 
            Log::info('User found: ' . ($user ? 'Yes' : 'No'));
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak ditemukan'
                ], 404);
            }
 
            Log::info('OTP in database: ' . $user->otp);
 
            if (!$user->otp) {
                return response()->json([
                    'success' => false,
                    'message' => 'OTP sudah dipakai / tidak valid'
                ], 400);
            }
 
            $inputOtp = preg_replace('/[^0-9]/', '', $request->otp);
            Log::info('Comparing - DB: ' . $user->otp . ', Input: ' . $inputOtp);
 
            if ((string)$user->otp !== (string)$inputOtp) {
                return response()->json([
                    'success' => false,
                    'message' => 'OTP salah'
                ], 400);
            }
 
            $user->update([
                'otp' => null,
                'is_verified' => 1
            ]);
 
            Log::info('OTP verified successfully for: ' . $phone);
 
            return response()->json([
                'success' => true,
                'message' => 'OTP benar'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Verify OTP error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal verifikasi OTP: ' . $e->getMessage()
            ], 500);
        }
    }
 
    // =========================
    // LOGIN
    // =========================
    public function login(Request $request)
    {
        try {
            Log::info('=== LOGIN DIPANGGIL ===');
            Log::info('Login data: ' . json_encode($request->all()));
            
            $request->validate([
                'phone' => 'required'
            ]);
 
            $phone = $this->formatPhone($request->phone);
            $user  = User::where('phone', $phone)->first();
 
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor tidak terdaftar. Silakan daftar dulu.'
                ], 404);
            }
 
            if ((int)$user->is_verified !== 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan verifikasi OTP dulu'
                ], 403);
            }

            $user->increment('login_count');
            $user->update(['last_login_at' => now()]);
 
            // Update name, provinsi, kabupaten jika dikirim
            $updateData = [];
            if ($request->filled('name')) {
                $updateData['name'] = $request->name;
            }
            if ($request->filled('provinsi')) {
                $updateData['provinsi'] = $request->provinsi;
            }
            if ($request->filled('kabupaten')) {
                $updateData['kabupaten'] = $request->kabupaten;
            }
            
            if (!empty($updateData)) {
                $user->update($updateData);
                $user->refresh();
            }
 
            Log::info('Login success for: ' . $phone);
 
            return response()->json([
                'success' => true,
                'message' => 'Login sukses',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'provinsi' => $user->provinsi,
                    'kabupaten' => $user->kabupaten,
                    'is_verified' => $user->is_verified,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Login error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal login: ' . $e->getMessage()
            ], 500);
        }
    }
}