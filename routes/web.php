<?php

use App\Livewire\Bills\BillForm;
use App\Livewire\Bills\BillList;
use App\Livewire\Bills\BillShow;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('bills', BillList::class)->name('bills.index');
    // bills/create must come before bills/{bill}, or "create" would be read as a bill id.
    Route::livewire('bills/create', BillForm::class)->name('bills.create');
    Route::livewire('bills/{bill}', BillShow::class)->name('bills.show');
    Route::livewire('bills/{bill}/edit', BillForm::class)->name('bills.edit');
});

require __DIR__.'/settings.php';
