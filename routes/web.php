<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\backend\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {


    Route::controller(UserController::class)->group(function () {
        Route::get('/dashboard', 'Dashboard')->name('dashboard');
        Route::get('/profile', 'Profile')->name('profile.edit');
        Route::post('/user/logout', 'UserLogout')->name('user.logout');
    });

    // Supplier Controller
    Route::controller(SupplierController::class)->group(function () {
        Route::get('/all/supplier', 'AllSuppliers')->name('all.suppliers');
        Route::post('/all/supplier', 'StoreSupplier')->name('suppliers.store');
        Route::patch('/all/supplier/{supplierId}', 'UpdateSupplier')->name('suppliers.update');
        Route::delete('/all/supplier/{supplierId}', 'DeleteSupplier')->name('suppliers.destroy');
    });

    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
