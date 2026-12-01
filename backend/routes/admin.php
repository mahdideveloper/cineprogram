<?php

use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
Route::get('tenants', [AdminController::class, 'tenants'])->name('tenants');
Route::patch('tenants/{tenant}', [AdminController::class, 'updateTenant'])->name('tenants.update');
Route::get('plans', [AdminController::class, 'plans'])->name('plans');
Route::post('plans', [AdminController::class, 'savePlan'])->name('plans.store');
Route::post('plans/{plan}', [AdminController::class, 'savePlan'])->name('plans.update');
Route::post('coupons', [AdminController::class, 'saveCoupon'])->name('coupons.store');
Route::post('coupons/{coupon}/toggle', [AdminController::class, 'toggleCoupon'])->name('coupons.toggle');
Route::get('backups', [AdminController::class, 'backups'])->name('backups');
Route::post('backups', [AdminController::class, 'runBackup'])->name('backups.run');
Route::post('restore', [AdminController::class, 'restore'])->name('restore');
