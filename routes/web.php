<?php

use App\Http\Controllers\DemoController;
use App\Livewire\Bills\BillForm;
use App\Livewire\Bills\BillList;
use App\Livewire\Bills\BillShow;
use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Each click makes a new account, so limit it to 10 a minute per visitor.
Route::post('demo', [DemoController::class, 'store'])->middleware(['guest', 'throttle:10,1'])->name('demo.store');

// 'auth.session' signs out other devices when the password changes.
Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');

    Route::livewire('bills', BillList::class)->name('bills.index');
    // bills/create must come before bills/{bill}, or "create" would be read as a bill id.
    Route::livewire('bills/create', BillForm::class)->name('bills.create');
    Route::livewire('bills/{bill}', BillShow::class)->name('bills.show');
    Route::livewire('bills/{bill}/edit', BillForm::class)->name('bills.edit');
});

require __DIR__.'/settings.php';
