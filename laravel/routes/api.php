<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\GymSettingsController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\DashboardController;

Route::get('/user', function (Request $request) {
    return response()->json([
        'user' => $request->user()->load('role'),
        'session_active' => true
    ]);
})->middleware('auth:sanctum');

Route::middleware(['web'])->group(function () {
    // Limit login attempts to 5 per minute per IP/user
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::post('/logout', [AuthController::class, 'logout']);

    // Stricter limit for password resets (e.g., 3 requests per minute)
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:3,1');
        
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:3,1');
});

Route::middleware(['auth:sanctum'])->group(function () {

    Route::put('/user/update-password', [AuthController::class, 'updatePassword']); //mandatory password change for new users endpoint

    // Dashboard Financial Overview & Analytics
    Route::get('/dashboard/overview', [DashboardController::class, 'overview']);
    
    Route::middleware(['can:get-active-fee-rates'])->group(function (){

        // Fetch current active fee rates (accessible by Staff + Admin)
        Route::get('/gym-settings', [GymSettingsController::class, 'index']);

         // Central Payment Ledger & Transaction History (Staff + Admin)
        Route::get('/payments', [PaymentController::class, 'index']);  

        //Financial Reporting endpoint for payment dashboard
        Route::get('/payments/summary', [PaymentController::class, 'summary']);

        //Financial reporting for the printable sales summary
        Route::get('/payments/sales-summary', [PaymentController::class, 'salesSummary']);

        //Financial reporting for the sales summary email
        Route::post('/reports/sales-summary/email', [PaymentController::class, 'emailSalesSummary']);

        //Export Payments to CSV endpoint
        Route::get('/payments/export', [PaymentController::class, 'export']);

        

    });

    // admin routes only
    Route::middleware(['can:admin-only'])->group(function () {

        // routes for GET, POST, PUT /api/users
        Route::apiResource('users', UserController::class);

        //custom route for toggling user status (active/deactivated)
        Route::put('users/{user}/toggle-status', [UserController::class, 'toggleStatus']);

        //route for resending the email for temporary password
        Route::post('/users/{user}/resend-temporary-password', [UserController::class, 'resendTemporaryPassword']);

        // Fee Management (Admin Only)
        Route::put('/gym-settings', [GymSettingsController::class, 'update']);

        // fetch audit history for gym rate settings
        Route::get('/gym-settings/history', [GymSettingsController::class, 'auditHistory']);

        // Membership day adjustments (Admin only)
        Route::put('/members/{member}/adjust-days', [MemberController::class, 'adjustDays']);
        
    });

    // staff routes only
    Route::middleware(['can:access-front-desk'])->group(function () {

        //preview member details for the attendance modal
        Route::get('/members/lookup', [AttendanceController::class, 'lookup']); 

        // Autocomplete lookup route
        Route::get('/attendance/search', [AttendanceController::class, 'search']);

        //custom route for toggling member status
        Route::put('members/{member}/toggle-status', [MemberController::class, 'toggleStatus']);
        Route::put('/members/{member}/renew', [MemberController::class, 'renewMembership']);
       
        // QR Routes
        Route::get('/members/{member}/qr-code', [MemberController::class, 'getQrCode'])->name('api.members.getQrCode');
        Route::post('/members/{member}/regenerate-qr', [MemberController::class, 'regenerateQrToken'])->name('api.members.regenerateQrToken');
        Route::post('/members/{member}/send-qr-email', [MemberController::class, 'sendQrCodeEmail']);

        // routes for GET, POST, PUT, DELETE /api/users
        Route::apiResource('members', MemberController::class);
    
        // Core RESTful Attendance API Endpoints (handles index and store)
        Route::apiResource('attendance', AttendanceController::class)->only(['index', 'store']);
    });
    
});
