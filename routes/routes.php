<?php
use Illuminate\Support\Facades\Route;
use Webkul\Mpesa\Http\Controllers\MpesaController;

// Customer-facing routes
Route::prefix('mpesa')->group(function () {
    // STK Push Initiation
    Route::post('/initiate', [MpesaController::class, 'initiate'])
        ->name('mpesa.initiate');

    // Payment Success/Cancel
    Route::get('/success', [MpesaController::class, 'success'])
        ->name('mpesa.success');
        
    Route::get('/cancel', [MpesaController::class, 'cancel'])
        ->name('mpesa.cancel');
});

// M-Pesa Server Callbacks (exclude CSRF protection)
Route::withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class])
    ->prefix('mpesa')->group(function () {
        Route::post('/callback', [MpesaController::class, 'callback'])
            ->name('mpesa.callback');
            
        Route::post('/ipn', [MpesaController::class, 'ipn'])
            ->name('mpesa.ipn');
    });
