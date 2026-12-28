<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\backend\SupplierController;
use App\Http\Controllers\backend\ProductController;
use App\Http\Controllers\backend\PurchaseController;
use App\Http\Controllers\backend\WarehouseController;
use App\Http\Controllers\backend\StockController;
use App\Http\Controllers\backend\BranchController;
use App\Http\Controllers\backend\CustomerController;
use App\Http\Controllers\backend\DueController;
use App\Http\Controllers\backend\ExpenseController;
use App\Http\Controllers\backend\AccountController;
use App\Http\Controllers\backend\EmployeeController;
use App\Http\Controllers\backend\EmployeeSalaryController;
use App\Http\Controllers\backend\ReportController;
use App\Http\Controllers\backend\BackupController;
use App\Http\Controllers\backend\UserAccessController;
use App\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {

    Route::get('/reports', [ReportController::class, 'index'])->middleware('module:reports')->name('reports.index');
    Route::get('/reports/detailed', [ReportController::class, 'detailed'])->middleware('module:reports')->name('reports.detailed');
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
    Route::delete('/backups/{filename}', [BackupController::class, 'destroy'])
        ->where('filename', 'db_backup_[A-Za-z0-9_-]+\.sql\.gz')->name('backups.destroy');
    Route::get('/backups/download/{filename}', [BackupController::class, 'download'])
        ->where('filename', 'db_backup_[A-Za-z0-9_-]+\.sql\.gz')->name('backups.download');


    Route::controller(UserController::class)->group(function () {
        Route::get('/dashboard', 'Dashboard')->middleware('module:dashboard')->name('dashboard');
        Route::get('/profile', 'Profile')->name('profile.edit');
        Route::post('/user/logout', 'UserLogout')->name('user.logout');
    });

    // Supplier Controller
    Route::middleware('module:suppliers')->controller(SupplierController::class)->group(function () {
        Route::get('/all/supplier', 'AllSuppliers')->name('all.suppliers');
        Route::post('/store/supplier', 'StoreSupplier')->name('suppliers.store');
        Route::patch('/update/supplier/{supplierId}', 'UpdateSupplier')->name('suppliers.update');
        Route::delete('/delete/supplier/{supplierId}', 'DeleteSupplier')->name('suppliers.destroy');
    });

    // Product Controller
    Route::middleware('module:products')->controller(ProductController::class)->group(function () {
        Route::get('/all/product', 'AllProduct')->name('all.product');
        Route::post('/store/product', 'StoreProduct')->name('products.store');
        Route::patch('/update/product/{productId}', 'UpdateProduct')->name('products.update');
        Route::delete('/delete/product/{productId}', 'DeleteProduct')->name('products.destroy');
    });

    // Purchase Controller
    Route::middleware('module:purchases')->controller(PurchaseController::class)->group(function () {
        Route::get('/all/purchase', 'AllPurchases')->name('all.purchases');
        Route::post('/all/purchase', 'StorePurchase')->name('purchases.store');
        Route::get('/all/purchase/{purchaseId}', 'ViewPurchase')->name('purchases.show');
        Route::post('/all/purchase/{purchaseId}/payment', 'RecordPayment')->name('purchases.payments.store');
        Route::patch('/all/purchase/{purchaseId}', 'UpdatePurchase')->name('purchases.update');
        Route::patch('/all/purchase/{purchaseId}/notification-status', 'UpdateStatusFromNotification')->name('purchases.notification-status');
        Route::delete('/all/purchase/{purchaseId}', 'DeletePurchase')->name('purchases.destroy');
    });

    // Warehouse Controller
    Route::middleware('module:warehouses')->controller(WarehouseController::class)->group(function () {
        Route::get('/all/warehouses', 'AllWarehouses')->name('all.warehouses');
        Route::post('/store/warehouse', 'StoreWarehouse')->name('warehouses.store');
        Route::patch('/update/warehouse/{warehouseId}', 'UpdateWarehouse')->name('warehouses.update');
        Route::delete('/delete/warehouse/{warehouseId}', 'DeleteWarehouse')->name('warehouses.destroy');
    });

    // Stock and Stock Transfer Controller
    Route::middleware('module:stocks')->controller(StockController::class)->group(function () {
        Route::get('/all/stocks', 'AllStocks')->name('all.stocks');
        Route::post('/store/stock-transfer', 'StoreTransfer')->name('stock-transfers.store');
        Route::patch('/update/stock-transfer/{transferId}', 'UpdateTransfer')->name('stock-transfers.update');
        Route::post('/cancel/stock-transfer/{transferId}', 'CancelTransfer')->name('stock-transfers.cancel');
        Route::delete('/delete/stock-transfer/{transferId}', 'DeleteCancelledTransfer')->name('stock-transfers.destroy');
    });

    // Branch Controller
    Route::middleware('module:branches')->controller(BranchController::class)->group(function () {
        Route::get('/all/branches', 'AllBranches')->name('all.branches');
        Route::post('/store/branch', 'StoreBranch')->name('branches.store');
        Route::get('/all/branches/{branchId}', 'ShowBranch')->name('branches.show');
        Route::patch('/update/branch/{branchId}', 'UpdateBranch')->name('branches.update');
        Route::patch('/set-main-branch/{branchId}', 'SetMainBranch')->name('branches.set-main');
        Route::delete('/delete/branch/{branchId}', 'DeleteBranch')->name('branches.destroy');
    });

    // Customer Controller
    Route::middleware('module:customers')->controller(CustomerController::class)->group(function () {
        Route::get('/all/customers', 'AllCustomers')->name('all.customers');
        Route::post('/store/customer', 'StoreCustomer')->name('customers.store');
        Route::get('/all/customers/{customerId}', 'ShowCustomer')->name('customers.show');
        Route::patch('/update/customer/{customerId}', 'UpdateCustomer')->name('customers.update');
        Route::delete('/delete/customer/{customerId}', 'DeleteCustomer')->name('customers.destroy');
    });

    // Sale Controller
    Route::middleware('module:sales')->controller(SaleController::class)->group(function () {
        Route::get('/all/sales', 'AllSales')->name('all.sales');
        Route::get('/all/sales/create', 'CreateSale')->name('sales.create');
        Route::post('/store/sale', 'StoreSale')->name('sales.store');
        Route::get('/all/sales/{saleId}/edit', 'EditSale')->name('sales.edit');
        Route::patch('/all/sales/{saleId}', 'UpdateSale')->name('sales.update');
        Route::delete('/all/sales/{saleId}', 'DeleteSale')->name('sales.destroy');
        Route::get('/all/sales/{saleId}', 'ShowSale')->name('sales.show');
        Route::post('/all/sales/{saleId}/payment', 'RecordPayment')->name('sales.payments.store');
        Route::post('/all/sales/{saleId}/returns', 'ReturnSale')->name('sales.returns.store');
    });

    // Due Controller
    Route::middleware('module:dues')->controller(DueController::class)->group(function () {
        Route::get('/all/dues', 'AllDues')->name('all.dues');
        Route::get('/all/dues/create', 'CreateDue')->name('dues.create');
        Route::post('/store/due', 'StoreDue')->name('dues.store');
        Route::get('/all/dues/{dueId}/edit', 'EditDue')->name('dues.edit');
        Route::patch('/all/dues/{dueId}', 'UpdateDue')->name('dues.update');
        Route::delete('/all/dues/{dueId}', 'DeleteDue')->name('dues.destroy');
        Route::post('/all/dues/{dueId}/payment', 'RecordPayment')->name('dues.payments.store');
        Route::get('/all/dues/{dueId}', 'ShowDue')->name('dues.show');
    });

    // Expense Controller
    Route::middleware('module:expenses')->controller(ExpenseController::class)->group(function () {
        Route::get('/all/expenses', 'AllExpenses')->name('all.expenses');
        Route::get('/all/expenses/create', 'CreateExpense')->name('expenses.create');
        Route::post('/store/expense', 'StoreExpense')->name('expenses.store');
        Route::get('/all/expenses/{expenseId}/edit', 'EditExpense')->name('expenses.edit');
        Route::patch('/update/expense/{expenseId}', 'UpdateExpense')->name('expenses.update');
        Route::delete('/delete/expense/{expenseId}', 'DeleteExpense')->name('expenses.destroy');
        Route::get('/all/expenses/{expenseId}', 'ShowExpense')->name('expenses.show');
    });

    // Employee and salary management
    Route::get('/employees/{employeeId}/salaries', [EmployeeSalaryController::class, 'employeeDetails'])->middleware('module:salaries')->name('employees.salaries.show');
    Route::middleware('module:employees')->controller(EmployeeController::class)->prefix('/employees')->name('employees.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('/{employeeId}', 'update')->name('update');
        Route::delete('/{employeeId}', 'destroy')->name('destroy');
    });
    Route::middleware('module:salaries')->controller(EmployeeSalaryController::class)->prefix('/salaries')->name('salaries.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/pay', 'pay')->name('pay');
        Route::post('/manual-payment', 'manualPay')->name('manual-pay');
    });

    Route::middleware('module:accounts')->controller(AccountController::class)->prefix('/accounts')->name('accounts.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/transactions', 'transactions')->name('transactions');
        Route::post('/exchange-rate/refresh', 'refreshExchangeRate')->middleware('throttle:4,1')->name('exchange-rate.refresh');
        Route::patch('/exchange-rate', 'updateExchangeRate')->name('exchange-rate.update');
        Route::post('/{accountId}/deposit', 'deposit')->name('deposit');
        Route::post('/{accountId}/withdraw', 'withdraw')->name('withdraw');
        Route::get('/{accountId}', 'show')->name('show');
        Route::post('/{accountId}/exchange', 'exchange')->name('exchange');
        Route::patch('/{accountId}', 'update')->name('update');
        Route::delete('/{accountId}', 'destroy')->name('destroy');
    });

    Route::get('/users', [UserAccessController::class, 'index'])->name('users.index');
    Route::post('/users', [UserAccessController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserAccessController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserAccessController::class, 'destroy'])->name('users.destroy');

    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
