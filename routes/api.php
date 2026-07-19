<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\VisitorController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\BandwidthController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SponsorController;
use App\Http\Controllers\Api\Marketing\MarketingAuthController;
use App\Http\Controllers\Api\Marketing\WilayahController;
use App\Http\Controllers\Api\Marketing\MarketingUserController;
use App\Http\Controllers\Public\OtpController;
use App\Http\Controllers\Public\UserController as PublicUserController;

/*
|--------------------------------------------------------------------------
| PUBLIC API (Tidak Butuh Token)
|--------------------------------------------------------------------------
*/

Route::get('/login', function() {
    return response()->json([
        'success' => false,
        'message' => 'Unauthenticated. Silakan login terlebih dahulu.'
    ], 401);
})->name('login');

// ==============================================
// DASHBOARD PUBLIC - TAMBAHAN UNTUK FRONTEND
// ==============================================
Route::get('/admin/dashboard/metrics', [DashboardController::class, 'metrics']);
Route::get('/admin/dashboard/traffic', [DashboardController::class, 'traffic']);
Route::get('/admin/sessions/stats', [SessionController::class, 'stats']);

// Dashboard - PUBLIC
Route::get('/dashboard/metrics', [DashboardController::class, 'metrics']);
Route::get('/dashboard/traffic', [DashboardController::class, 'traffic']);

// Visitors - PUBLIC
Route::get('/visitors', [VisitorController::class, 'index']);
Route::get('/visitors/{id}', [VisitorController::class, 'show']);

// Tickets - PUBLIC
Route::get('/tickets', [TicketController::class, 'index']);
Route::get('/tickets/stats', [TicketController::class, 'stats']);

// Bandwidth - PUBLIC
Route::get('/bandwidth', [BandwidthController::class, 'summary']);
Route::get('/bandwidth/log', [BandwidthController::class, 'log']);
Route::get('/bandwidth/detailed', [BandwidthController::class, 'detailed']);

// Sessions - PUBLIC
Route::get('/sessions/stats', [SessionController::class, 'stats']);

// Reports - PUBLIC
Route::get('/reports/data', [ReportController::class, 'data']);

// ==============================================
// SPONSORS / IKLAN - PUBLIC ENDPOINTS
// ==============================================
Route::prefix('sponsors')->group(function () {
    // ✅ UNTUK CAPTIVE PORTAL - TANPA JUDUL & SPONSOR
    Route::get('/active', [SponsorController::class, 'active']);
    Route::get('/file/{id}', [SponsorController::class, 'getFile']);
});

// ==============================================
// CAPTIVE PORTAL - LOGIN USER (digabung dari backend "magang")
// Path sama persis dengan backend lama supaya frontend React
// tidak perlu ubah endpoint, cukup ganti base URL.
// ==============================================
Route::prefix('auth')->group(function () {
    Route::post('/users', [PublicUserController::class, 'store']);
    Route::post('/send-otp', [OtpController::class, 'sendOtp']);
    Route::post('/verify-otp', [OtpController::class, 'verifyOtp']);
    Route::post('/login', [OtpController::class, 'login']);
});

/*
|--------------------------------------------------------------------------
| ADMIN AUTH (Login)
|--------------------------------------------------------------------------
*/
Route::post('/admin/login', [AdminController::class, 'login']);

/*
|--------------------------------------------------------------------------
| ADMIN PROTECTED ROUTES (Butuh Token) - HANYA IT
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'admin.role:it'])->group(function () {

    // MANAJEMEN ADMIN - HANYA IT
    Route::get('/admin/list', [AdminController::class, 'listAdmins']);
    Route::post('/admin/register', [AdminController::class, 'registerAdmin']);
    Route::put('/admin/users/{id}', [AdminController::class, 'updateAdmin']);
    Route::delete('/admin/admins/{id}', [AdminController::class, 'deleteAdmin']);

    // MANAJEMEN USER BIASA - HANYA IT
    Route::get('/admin/users', [AdminController::class, 'getUsers']);
    Route::delete('/admin/users/{id}', [AdminController::class, 'deleteUser']);

    // DASHBOARD / MONITORING - HANYA IT
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard']);
    Route::get('/admin/profile', [AdminController::class, 'profile']);
    Route::post('/admin/logout', [AdminController::class, 'logout']);
});

/*
|--------------------------------------------------------------------------
| SPONSOR / IKLAN - BISA DIAKSES IT & MARKETING
| (Grup TERPISAH/SEJAJAR, bukan nested di dalam grup IT di atas)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'admin.role:it,marketing'])->group(function () {
    Route::prefix('admin/sponsors')->group(function () {
        Route::get('/', [SponsorController::class, 'index']);
        Route::post('/', [SponsorController::class, 'store']);
        Route::get('/{id}', [SponsorController::class, 'show']);
        Route::put('/{id}', [SponsorController::class, 'update']);
        Route::delete('/{id}', [SponsorController::class, 'destroy']);
        Route::patch('/{id}/toggle', [SponsorController::class, 'toggle']);
        
        // ✅ UNTUK DASHBOARD ADMIN - DENGAN JUDUL & SPONSOR
        Route::get('/active', [SponsorController::class, 'activeForAdmin']);
    });
});

/*
|--------------------------------------------------------------------------
| ADMIN PROTECTED ROUTES (SEMUA ADMIN BISA AKSES - IT MAUPUN MARKETING)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum'])->group(function () {

    // CEK ROLE ADMIN (untuk frontend)
    Route::get('/admin/check-role', [AdminController::class, 'checkRole']);

     Route::put('/admin/change-password', [AdminController::class, 'changePassword']);
    // DASHBOARD METRICS - SEMUA ADMIN BISA LIHAT
    // DI-COMMENT KARENA SUDAH ADA DI PUBLIC
    // Route::get('/dashboard/metrics', [DashboardController::class, 'metrics']);
    // Route::get('/dashboard/traffic', [DashboardController::class, 'traffic']);
    // Route::get('/admin/dashboard/metrics', [DashboardController::class, 'metrics']);
    // Route::get('/admin/dashboard/traffic', [DashboardController::class, 'traffic']);

    // VISITORS - SEMUA ADMIN BISA LIHAT
    Route::get('/admin/visitors', [VisitorController::class, 'index']);
    Route::get('/admin/visitors/{id}', [VisitorController::class, 'show']);

    // BANDWIDTH - SEMUA ADMIN BISA LIHAT
    Route::get('/admin/bandwidth', [BandwidthController::class, 'summary']);
    Route::get('/admin/bandwidth/detailed', [BandwidthController::class, 'detailed']);

    // SESSIONS - SEMUA ADMIN BISA LIHAT
    // DI-COMMENT KARENA SUDAH ADA DI PUBLIC
    // Route::get('/admin/sessions/stats', [SessionController::class, 'stats']);

    // TICKETS - SEMUA ADMIN BISA LIHAT
    Route::get('/admin/tickets/stats', [TicketController::class, 'stats']);

    // REPORTS - SEMUA ADMIN BISA LIHAT
    Route::get('/admin/reports/data', [ReportController::class, 'data']);
});

/*
|--------------------------------------------------------------------------
| MARKETING MODULE
|--------------------------------------------------------------------------
*/
Route::prefix('marketing')->group(function () {
    Route::post('/login', [MarketingAuthController::class, 'login']);
    Route::post('/logout', [MarketingAuthController::class, 'logout']);
    Route::get('/wilayah/full', [WilayahController::class, 'full']);
    Route::get('/wilayah/provinsi/{provinsi}', [WilayahController::class, 'detailProvinsi']);

    // ✅ Diganti dari 'auth.marketing' (token manual, baca tabel admin_marketing
    // yang terpisah dari sistem login utama) ke auth:sanctum + admin.role,
    // SAMA seperti yang sudah terbukti jalan di endpoint sponsors.
    Route::middleware(['auth:sanctum', 'admin.role:it,marketing'])->group(function () {
        // Daftar user WiFi mentah (untuk pilih siapa yang diimport)
        Route::get('/users', [MarketingUserController::class, 'index']);
        Route::post('/users/{id}/import', [MarketingUserController::class, 'import']);

        // CRUD kontak hasil import (dipakai dashboard, kontak, wilayah, laporan)
        Route::get('/contacts', [MarketingUserController::class, 'contacts']);
        Route::post('/contacts', [MarketingUserController::class, 'storeContact']);
        Route::put('/contacts/{id}', [MarketingUserController::class, 'updateContact']);
        Route::delete('/contacts/{id}', [MarketingUserController::class, 'destroyContact']);
    });
});