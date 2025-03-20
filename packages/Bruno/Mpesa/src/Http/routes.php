<?php
use Illuminate\Support\Facades\Route;
use Wontonee\Paytm\Http\Controllers\PaytmController;
use Bruno\Mpesa\Http\Controllers\MpesaController;


Route::group([
    //   'prefix'     => 'payu',
    'middleware' => ['web', 'theme', 'locale', 'currency']
], function () { 
    
    // Mpesa Routes
    Route::prefix('mpesa')->group(function () {
        Route::match(['get', 'post'], 'process', [MpesaController::class, 'initiateSTK'])->name('mpesa.process');
        Route::get('waiting/{orderId}', function($orderId) {
            return view('mpesa::stk-waiting', compact('orderId'));
        })->name('mpesa.waiting');
        Route::get('status/{orderId}', [MpesaController::class, 'checkStatus'])->name('mpesa.status');
        Route::post('callback', [MpesaController::class, 'callback'])->name('mpesa.callback');
    });
});

