<?php

use App\Http\Controllers\CashierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MenuManageController;
use App\Http\Controllers\MenuOrderController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SISI PELANGGAN (dibuka lewat scan QR di meja)
|--------------------------------------------------------------------------
| Parameter {table} otomatis di-bind lewat kolom "token" (uuid).
*/
Route::get('/m/{table}', [MenuOrderController::class, 'show'])->name('menu.show');
Route::post('/m/{table}/order', [MenuOrderController::class, 'store'])->name('order.store');

Route::get('/m/{table}/pay/{order}', [PaymentController::class, 'show'])->name('payment.show');
Route::post('/m/{table}/pay/{order}', [PaymentController::class, 'pay'])->name('payment.pay');
Route::get('/m/{table}/status/{order}', [PaymentController::class, 'status'])->name('order.status');

/*
|--------------------------------------------------------------------------
| SISI STAF (dashboard) — LINDUNGI dengan auth di produksi!
|--------------------------------------------------------------------------
| Tambahkan ->middleware('auth') setelah kamu pasang login staf.
*/
Route::prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'kitchen'])->name('dashboard.kitchen');
    Route::get('/queue', [DashboardController::class, 'queue'])->name('dashboard.queue');
    Route::post('/orders/{order}/advance', [DashboardController::class, 'advance'])->name('dashboard.advance');
    Route::post('/orders/{order}/revert', [DashboardController::class, 'revert'])->name('dashboard.revert');
    Route::post('/orders/{order}/call', [DashboardController::class, 'call'])->name('dashboard.call');
    Route::post('/orders/{order}/pickup', [DashboardController::class, 'pickup'])->name('dashboard.pickup');

    Route::get('/kasir', [CashierController::class, 'menu'])->name('dashboard.kasir');
    Route::post('/kasir/order', [CashierController::class, 'store'])->name('dashboard.kasir.order');

    Route::get('/menu', [MenuManageController::class, 'index'])->name('dashboard.menu');
    Route::post('/menu/items/{item}', [MenuManageController::class, 'update'])->name('dashboard.menu.update');
});

Route::get('/', fn () => redirect()->route('dashboard.kitchen'));
