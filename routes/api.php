<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StaffAdminController;
use App\Http\Controllers\Api\StaffAuthController;
use App\Http\Controllers\Api\StaffCsController;
use App\Http\Controllers\Api\StaffLogisticsController;
use App\Http\Controllers\Api\StaffManagerController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\WebhookController;
use App\Models\KategoriBarang;
use App\Models\Stasiun;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (session-based, same domain SPA)
|--------------------------------------------------------------------------
*/

// Public endpoints
Route::get('/home-stats', [HomeController::class, 'stats']);
Route::get('/home-feed', [HomeController::class, 'feed']);
Route::get('/stations', fn () => Stasiun::where('active', true)->orderBy('nama')->get(['id', 'kode', 'nama', 'lin', 'jam_layanan', 'alamat_posko', 'kode_pos', 'telepon_posko', 'active']));
Route::get('/categories', fn () => KategoriBarang::where('active', true)->get(['id', 'nama', 'ikon', 'shippable']));
Route::get('/payment/config', function (PaymentGatewayService $pg) {
    return response()->json([
        'enabled'           => $pg->isConfigured() && ! empty($pg->clientKey()),
        'server_configured' => $pg->isConfigured(),
        'is_production'     => $pg->isProduction(),
        'client_key'        => $pg->clientKey(),
        'snap_js_url'       => $pg->snapJsUrl(),
        'override_amount'   => $pg->overrideAmount(),
    ]);
});

// Auth (rate limited)
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/auth/otp/send', [AuthController::class, 'sendOtp'])->middleware('throttle:10,1');
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth');
Route::get('/auth/user', [AuthController::class, 'user']);

// Production Webhooks (Signature / Secret Verified, GET supported for dashboard endpoint checks)
Route::match(['get', 'post'], '/webhooks/payment', [WebhookController::class, 'payment']);
Route::match(['get', 'post'], '/webhooks/shipping', [WebhookController::class, 'shipping']);

// Protected passenger & authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/upload', [UploadController::class, 'upload'])->middleware('throttle:15,1');
    Route::get('/private-files/ktp/{filename}', [UploadController::class, 'showKtp']);
    Route::get('/notifications', [ReportController::class, 'notifications']);
    Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::delete('/auth/account', [AuthController::class, 'deleteAccount']);
    Route::get('/transactions', [AuthController::class, 'transactions']);
    Route::delete('/transactions/{id}', [AuthController::class, 'deleteTransaction']);
    Route::get('/reports', [ReportController::class, 'index']);
    Route::post('/reports', [ReportController::class, 'store']);
    Route::post('/reports/check-duplicate', [ReportController::class, 'checkDuplicate']);
    Route::post('/reports/cancel', [ReportController::class, 'cancel']);
    Route::post('/reports/merge', [ReportController::class, 'merge']);
    Route::patch('/reports/{kode}', [ReportController::class, 'update']);
    Route::post('/reports/{kode}/reactivate', [ReportController::class, 'reactivate']);
    Route::get('/reports/{kode}/candidates', [ReportController::class, 'candidates']);
    Route::post('/reports/{kode}/reject-candidates', [ReportController::class, 'rejectCandidates']);
    Route::post('/reports/{kode}/claim', [ReportController::class, 'claim']);
    Route::post('/reports/{kode}/bast', [ReportController::class, 'bast']);
    Route::post('/reports/{kode}/bast/sync-payment', [ReportController::class, 'syncPayment']);
    Route::post('/reports/{kode}/bast/cancel-payment', [ReportController::class, 'cancelPayment']);
    Route::post('/reports/{kode}/bast/sync-shipping', [ReportController::class, 'syncShipping']);
    Route::post('/reports/{kode}/bast/confirm-received', [ReportController::class, 'confirmReceived']);
    Route::post('/reports/{kode}/bast/report-issue', [ReportController::class, 'reportDeliveryIssue']);
    Route::post('/shipping/rates', [ReportController::class, 'shippingRates']);
});

/*
|--------------------------------------------------------------------------
| Staff API Routes (RBAC Protected)
|--------------------------------------------------------------------------
*/
// Staff Auth
Route::post('/staff/auth/login', [StaffAuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/staff/auth/logout', [StaffAuthController::class, 'logout'])->middleware('auth');
Route::get('/staff/auth/user', [StaffAuthController::class, 'user']);

// Protected Staff routes
Route::middleware('auth')->prefix('staff')->group(function () {
    // CS routes (Manager read-only for GET; mutations strictly CS & Admin)
    Route::middleware('staff.role:cs,admin,manager')->group(function () {
        Route::get('/cs/dashboard', [StaffCsController::class, 'dashboard']);
        Route::get('/cs/reports', [StaffCsController::class, 'activeReports']);
    });
    Route::middleware('staff.role:cs,admin')->group(function () {
        Route::post('/cs/found-items', [StaffCsController::class, 'storeFoundItem']);
        Route::patch('/cs/found-items/{kode}', [StaffCsController::class, 'updateFoundItem']);
        Route::post('/cs/found-items/{kode}/status', [StaffCsController::class, 'changeStatus']);
        Route::post('/cs/found-items/{kode}/match', [StaffCsController::class, 'manualMatch']);
        Route::post('/cs/claims/{id}/verify', [StaffCsController::class, 'verifyClaim']);
        Route::post('/cs/bast/handover', [StaffCsController::class, 'handover']);
    });

    // Logistics routes (Manager read-only for GET; mutations strictly Logistik & Admin)
    Route::middleware('staff.role:logistik,admin,manager')->group(function () {
        Route::get('/logistics/inventory', [StaffLogisticsController::class, 'inventory']);
    });
    Route::middleware('staff.role:logistik,admin')->group(function () {
        Route::patch('/logistics/found-items/{id}', [StaffLogisticsController::class, 'updateItem']);
        Route::post('/logistics/shipments/{id}/ship', [StaffLogisticsController::class, 'shipOrder']);
        Route::post('/logistics/shipments/{id}/sync-tracking', [StaffLogisticsController::class, 'syncTracking']);
    });

    // Admin routes (Manager read-only for GET/audit-logs; mutations strictly Admin)
    Route::middleware('staff.role:admin,manager')->group(function () {
        Route::get('/admin/users', [StaffAdminController::class, 'users']);
        Route::get('/admin/categories', [StaffAdminController::class, 'categories']);
        Route::get('/admin/stations', [StaffAdminController::class, 'stations']);
        Route::get('/admin/audit-logs', [StaffAdminController::class, 'auditLogs']);
    });
    Route::middleware('staff.role:admin')->group(function () {
        Route::post('/admin/users', [StaffAdminController::class, 'storeUser']);
        Route::patch('/admin/users/{id}', [StaffAdminController::class, 'updateUser']);
        Route::post('/admin/categories', [StaffAdminController::class, 'storeCategory']);
        Route::patch('/admin/categories/{id}', [StaffAdminController::class, 'updateCategory']);
        Route::delete('/admin/categories/{id}', [StaffAdminController::class, 'deleteCategory']);
        Route::post('/admin/stations', [StaffAdminController::class, 'storeStation']);
        Route::patch('/admin/stations/{id}', [StaffAdminController::class, 'updateStation']);
        Route::delete('/admin/stations/{id}', [StaffAdminController::class, 'deleteStation']);
    });

    // Manager routes
    Route::middleware('staff.role:manager,admin')->group(function () {
        Route::get('/manager/stats', [StaffManagerController::class, 'stats']);
    });
});
