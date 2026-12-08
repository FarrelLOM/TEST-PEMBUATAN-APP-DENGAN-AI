<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'show'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1'); // anti brute-force
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/barang/ekspor', [ItemController::class, 'export'])->name('items.export');
    Route::post('/barang/analisa-foto', [ItemController::class, 'analyze'])->middleware('throttle:20,1')->name('items.analyze');
    Route::resource('barang', ItemController::class)->parameters(['barang' => 'item'])->names('items');
    Route::post('/barang/{item}/stok', [MovementController::class, 'store'])->name('items.stock');

    Route::middleware('admin')->prefix('pengaturan')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::post('/kategori', [SettingController::class, 'storeCategory'])->name('category.store');
        Route::delete('/kategori/{category}', [SettingController::class, 'destroyCategory'])->name('category.destroy');
        Route::post('/lokasi', [SettingController::class, 'storeLocation'])->name('location.store');
        Route::delete('/lokasi/{location}', [SettingController::class, 'destroyLocation'])->name('location.destroy');
        Route::post('/pengguna', [SettingController::class, 'storeUser'])->name('user.store');
    });
});
