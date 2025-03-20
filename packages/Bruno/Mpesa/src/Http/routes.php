<?php
use Illuminate\Support\Facades\Route;
use Bruno\Mpesa\Http\Controllers\MpesaController;


Route::group([
    //   'prefix'     => 'payu',
    'middleware' => ['web', 'theme', 'locale', 'currency']
], function () {
    Route::get('mpesa/process', [MpesaController::class, 'initiateSTK'])->name('mpesa.process');
    Route::post('mpesa/callback', [MpesaController::class, 'handleCallback'])->name('mpesa.callback');
    Route::get('mpesa/confirm/{orderId}', [MpesaController::class, 'confirmPayment'])->name('mpesa.confirm');
});

