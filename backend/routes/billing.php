<?php

use App\Http\Controllers\Web\BackupController;
use App\Http\Controllers\Web\BillingController;
use Illuminate\Support\Facades\Route;

Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
Route::post('billing/quote', [BillingController::class, 'quote'])->name('billing.quote');
Route::post('billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');

Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
