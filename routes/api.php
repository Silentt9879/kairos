<?php

use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\BillPaymentController;
use App\Http\Controllers\Api\SendRemindersController;
use Illuminate\Support\Facades\Route;

// Every request for bills needs a user's token: "Authorization: Bearer <token>".
// Tokens are created on the Settings > API tokens page. Each account can make 60 requests a minute.
Route::middleware(['auth:sanctum', 'throttle:60,1'])->name('api.')->group(function () {
    Route::get('bills', [BillController::class, 'index'])->name('bills.index');
    Route::post('bills', [BillController::class, 'store'])->name('bills.store');
    Route::post('bills/{bill}/payments', [BillPaymentController::class, 'store'])->name('bills.payments.store');
});

// Called once a day by a GitHub job. It has its own token: REMINDERS_TOKEN in .env.
Route::post('reminders', SendRemindersController::class)->middleware('throttle:10,1')->name('api.reminders.send');
