<?php

use App\Http\Controllers\Api\MobileV1Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Auth Customer & Driver
    Route::post('/auth/register/customer', [MobileV1Controller::class, 'registerCustomer']);
    Route::post('/auth/register/driver', [MobileV1Controller::class, 'registerDriver']);
    Route::post('/auth/login', [MobileV1Controller::class, 'login']);
    Route::get('/auth/me', [MobileV1Controller::class, 'me']);
    Route::post('/auth/logout', [MobileV1Controller::class, 'logout']);

    // Layanan & Estimasi
    Route::get('/services', [MobileV1Controller::class, 'services']);
    Route::post('/orders/estimate', [MobileV1Controller::class, 'estimate']);

    // Customer Mobile App
    Route::get('/customer/dashboard', [MobileV1Controller::class, 'customerDashboard']);
    Route::post('/customer/topups', [MobileV1Controller::class, 'requestTopup']);
    Route::post('/customer/orders', [MobileV1Controller::class, 'createOrder']);
    Route::post('/customer/orders/{order}/toggle-qr', [MobileV1Controller::class, 'toggleOrderQr']);
    Route::post('/customer/orders/{order}/cancel', [MobileV1Controller::class, 'cancelOrder']);

    // Driver Mobile App
    Route::post('/driver/verify-identity', [MobileV1Controller::class, 'driverVerifyIdentity']);
    Route::get('/driver/dashboard', [MobileV1Controller::class, 'driverDashboard']);
    Route::post('/driver/toggle-online', [MobileV1Controller::class, 'driverToggleOnline']);
    Route::post('/driver/bank-account', [MobileV1Controller::class, 'driverSaveBankAccount']);
    Route::post('/driver/orders/{order}/accept', [MobileV1Controller::class, 'driverAcceptOrder']);
    Route::post('/driver/orders/{order}/scan-qr', [MobileV1Controller::class, 'driverScanQr']);
    Route::post('/driver/orders/{order}/status', [MobileV1Controller::class, 'driverUpdateOrderStatus']);
    Route::post('/driver/withdrawals', [MobileV1Controller::class, 'driverRequestWithdrawal']);
});
