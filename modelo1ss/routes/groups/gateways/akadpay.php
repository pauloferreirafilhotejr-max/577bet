<?php


use App\Http\Controllers\Gateway\AkadPayController;
use Illuminate\Support\Facades\Route;


Route::prefix('akadpay')
    ->group(function () {
        Route::post('callback', [AkadPayController::class, 'callbackMethod']);
        Route::post('webhook', [AkadPayController::class, 'webhook']);
        Route::post('payment', [AkadPayController::class, 'callbackMethodPayment']);

        Route::middleware(['admin.filament', 'admin'])
            ->group(function () {
                Route::get('withdrawal/{id}/{action}', [AkadPayController::class, 'withdrawalFromModal'])->name('akadpay.withdrawal');
                Route::get('cancelwithdrawal/{id}/{action}', [AkadPayController::class, 'cancelWithdrawalFromModal'])->name('akadpay.cancelwithdrawal');
            });
    });
