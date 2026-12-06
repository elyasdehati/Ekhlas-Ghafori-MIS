<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\backend\SupplierController;
use App\Http\Controllers\backend\ProductController;
use App\Http\Controllers\backend\PurchaseController;
use App\Http\Controllers\backend\WarehouseController;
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
        Route::post('/store/supplier', 'StoreSupplier')->name('suppliers.store');
        Route::patch('/update/supplier/{supplierId}', 'UpdateSupplier')->name('suppliers.update');
        Route::delete('/delete/supplier/{supplierId}', 'DeleteSupplier')->name('suppliers.destroy');
    });

    // Product Controller
    Route::controller(ProductController::class)->group(function () {
        Route::get('/all/product', 'AllProduct')->name('all.product');
        Route::post('/store/product', 'StoreProduct')->name('products.store');
        Route::patch('/update/product/{productId}', 'UpdateProduct')->name('products.update');
        Route::delete('/delete/product/{productId}', 'DeleteProduct')->name('products.destroy');
    });

    // Purchase Controller
    Route::controller(PurchaseController::class)->group(function () {
        Route::get('/all/purchase', 'AllPurchases')->name('all.purchases');
        Route::post('/all/purchase', 'StorePurchase')->name('purchases.store');
        Route::get('/all/purchase/{purchaseId}', 'ViewPurchase')->name('purchases.show');
        Route::patch('/all/purchase/{purchaseId}', 'UpdatePurchase')->name('purchases.update');
        Route::delete('/all/purchase/{purchaseId}', 'DeletePurchase')->name('purchases.destroy');
    });

    // Warehouse Controller
    Route::controller(WarehouseController::class)->group(function () {
        Route::get('/all/warehouses', 'AllWarehouses')->name('all.warehouses');
        Route::post('/store/warehouse', 'StoreWarehouse')->name('warehouses.store');
        Route::patch('/update/warehouse/{warehouseId}', 'UpdateWarehouse')->name('warehouses.update');
        Route::delete('/delete/warehouse/{warehouseId}', 'DeleteWarehouse')->name('warehouses.destroy');
    });

    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
