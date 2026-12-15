<?php

use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\BillPaymentController;
use Illuminate\Support\Facades\Route;

// Every API request needs a token: "Authorization: Bearer <token>".
// Tokens are created on the Settings > API tokens page.
Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::get('bills', [BillController::class, 'index'])->name('bills.index');
    Route::post('bills', [BillController::class, 'store'])->name('bills.store');
    Route::post('bills/{bill}/payments', [BillPaymentController::class, 'store'])->name('bills.payments.store');
});
